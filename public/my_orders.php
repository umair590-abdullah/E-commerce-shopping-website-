<?php
/**
 * my_orders.php
 * ------------------------------------------------------------------
 * Customer-scoped order history fragment, fetched via AJAX by the
 * "My Orders" tab on shop.php.
 *
 * FIX (H-02 / M-07): this replaces the old public/orders.php, which was
 * literally a copy-paste of the admin order console (require_admin()-gated,
 * showed every customer's orders) sitting at a customer-facing URL and
 * wired to an un-CSRF-protected admin/orderstatus.php lookalike. Because
 * it required admin, a logged-out visitor got the login page and a
 * logged-in customer got a 403 — both HTML documents were then dumped
 * straight into a <div> via innerHTML. This endpoint instead:
 *   - requires a logged-in, non-admin customer,
 *   - returns ONLY that customer's own orders (WHERE UserID = :uid),
 *   - returns a small self-contained HTML fragment (no full <html> doc),
 *   - is read-only (no order-status mutation capability at all).
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

header('Content-Type: text/html; charset=UTF-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo '<div class="orders-empty"><i class="fa-solid fa-lock"></i><h3>Please log in</h3><p>Log in to see your order history.</p></div>';
    exit;
}

if (is_admin()) {
    http_response_code(403);
    echo '<div class="orders-empty"><i class="fa-solid fa-triangle-exclamation"></i><h3>Not available for admin accounts</h3><p>Admin accounts manage orders from the admin panel.</p></div>';
    exit;
}

$stmt = $conn->prepare(
    'SELECT OrderID, OrderDate, PaymentMethod, Status, PaymentStatus, ShippingMethodName, Total
     FROM Orders WHERE UserID = :uid ORDER BY OrderDate DESC'
);
$stmt->execute([':uid' => current_user_id()]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$itemsStmt = $conn->prepare('SELECT * FROM OrderItems WHERE OrderID = :oid');

$paymentLabels = [];
foreach ($conn->query('SELECT Code, Label FROM PaymentMethods')->fetchAll(PDO::FETCH_ASSOC) as $pm) {
    $paymentLabels[$pm['Code']] = $pm['Label'];
}

function my_orders_status_class(string $status): string {
    return 'status-' . strtolower(preg_replace('/[^a-zA-Z]/', '', $status));
}
?>
<style>
.my-orders-card { background:#fff; border-radius:14px; box-shadow:0 6px 16px rgba(0,0,0,0.05); padding:20px 22px; margin-bottom:14px; }
.my-orders-top { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; border-bottom:1px solid #eee; padding-bottom:12px; margin-bottom:12px; }
.my-orders-id { font-weight:700; color:var(--ink); }
.my-orders-date { font-size:12.5px; color:#a9b3ad; margin-top:2px; }
.my-orders-line { display:flex; justify-content:space-between; font-size:13.5px; color:var(--ink-soft); padding:3px 0; }
.my-orders-bottom { display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; padding-top:10px; border-top:1px dashed #eee; font-size:13px; color:var(--ink-soft); }
.status-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700; }
.status-pending { background:#fff4e0; color:#b06a00; }
.status-processing { background:#e6f0ff; color:#1a56c4; }
.status-shipped { background:#f0e7ff; color:#6b32c4; }
.status-delivered { background:#eaf7ee; color:#1e7a37; }
.status-cancelled { background:#fdecea; color:#b42318; }
.pay-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700; background:#eef2ee; color:#455249; }
.pay-Paid { background:#eaf7ee; color:#1e7a37; }
.pay-Unpaid { background:#fff4e0; color:#b06a00; }
.pay-Refunded { background:#eef2ee; color:#455249; }
.pay-Failed { background:#fdecea; color:#b42318; }
</style>
<?php if (empty($orders)): ?>
    <div class="orders-empty">
        <i class="fa-solid fa-box-open"></i>
        <h3>No orders yet</h3>
        <p>When you place an order it will show up here.</p>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <?php
            $itemsStmt->execute([':oid' => $order['OrderID']]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <div class="my-orders-card">
            <div class="my-orders-top">
                <div>
                    <div class="my-orders-id">Order #<?= (int) $order['OrderID'] ?></div>
                    <div class="my-orders-date"><?= htmlspecialchars((new DateTime($order['OrderDate']))->format('M j, Y g:ia')) ?></div>
                </div>
                <div style="text-align:right;">
                    <span class="status-badge <?= my_orders_status_class($order['Status']) ?>"><?= htmlspecialchars($order['Status']) ?></span>
                    <span class="pay-badge pay-<?= htmlspecialchars($order['PaymentStatus']) ?>"><?= htmlspecialchars($order['PaymentStatus']) ?></span>
                </div>
            </div>
            <?php foreach ($items as $item): ?>
                <div class="my-orders-line">
                    <span><?= htmlspecialchars($item['ProductName']) ?> &times; <?= (int) $item['Quantity'] ?></span>
                    <span>$<?= number_format($item['LineTotal'], 2) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="my-orders-bottom">
                <span><?= htmlspecialchars($paymentLabels[$order['PaymentMethod']] ?? $order['PaymentMethod']) ?><?= $order['ShippingMethodName'] ? ' · ' . htmlspecialchars($order['ShippingMethodName']) : '' ?></span>
                <span><strong>Total: $<?= number_format($order['Total'], 2) ?></strong></span>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
