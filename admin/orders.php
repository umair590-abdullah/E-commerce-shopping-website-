
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

require_admin();

$allowedStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

$statusFilter = $_GET['status'] ?? 'All';
$search       = trim($_GET['q'] ?? '');

$sql = 'SELECT o.*, u.FullName AS CustomerName, u.Email AS CustomerEmail
        FROM Orders o
        JOIN Users u ON u.UserID = o.UserID
        WHERE 1=1';
$params = [];

if (in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= ' AND o.Status = :status';
    $params[':status'] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (CAST(o.OrderID AS VARCHAR(20)) LIKE :search OR u.Email LIKE :search OR u.FullName LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$sql .= ' ORDER BY o.OrderDate DESC';

$ordersStmt = $conn->prepare($sql);
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

$itemsStmt = $conn->prepare('SELECT * FROM OrderItems WHERE OrderID = :oid');

// Quick counts per status for the summary chips (unfiltered by search, all orders)
$countsStmt = $conn->query('SELECT Status, COUNT(*) AS Cnt FROM Orders GROUP BY Status');
$statusCounts = array_fill_keys($allowedStatuses, 0);
foreach ($countsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($statusCounts[$row['Status']])) {
        $statusCounts[$row['Status']] = (int) $row['Cnt'];
    }
}
$totalOrders = array_sum($statusCounts);

$paymentLabels = ['cod' => 'Cash on Delivery', 'visa' => 'Visa Card', 'debit' => 'Debit Card'];

function statusClass(string $status): string {
    return 'status-' . strtolower($status);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Management | SigmaBuys Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">
<style>
* { box-sizing: border-box; }
body { background: #f4f6f4; }

.admin-shell { display: flex; min-height: 100vh; }

/* -------- Sidebar -------- */
.admin-sidebar {
    width: 230px;
    flex-shrink: 0;
    background: var(--ink);
    color: #fff;
    padding: 26px 20px;
}
.admin-logo { display: flex; align-items: center; gap: 10px; font-size: 19px; font-weight: 700; margin-bottom: 6px; }
.admin-logo i { color: #6FE0A6; }
.admin-badge { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.5); margin-bottom: 30px; }
.admin-nav { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 4px; }
.admin-nav a {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 14px; border-radius: 8px;
    color: rgba(255,255,255,0.75); font-size: 14px; font-weight: 500;
}
.admin-nav a.active, .admin-nav a:hover { background: rgba(255,255,255,0.08); color: #fff; }
.admin-sidebar-foot { margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
.admin-sidebar-foot a { color: rgba(255,255,255,0.6); font-size: 13px; display: flex; align-items: center; gap: 8px; }
.admin-sidebar-foot a:hover { color: #fff; }

/* -------- Main -------- */
.admin-main { flex: 1; padding: 30px 40px; max-width: 1200px; }
.admin-topbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 26px; }
.admin-topbar h1 { font-size: 24px; color: var(--ink); font-weight: 700; }
.admin-topbar p { color: var(--ink-soft); font-size: 13.5px; }
.admin-user { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--ink-soft); }
.admin-user strong { color: var(--ink); }

/* -------- Stat chips -------- */
.status-chips { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px; }
.status-chip {
    background: #fff; border: 1.5px solid #e2e6e3; border-radius: 12px;
    padding: 12px 18px; min-width: 110px; text-decoration: none; transition: 0.2s;
}
.status-chip:hover { border-color: var(--forest); }
.status-chip.active { border-color: var(--forest); background: #f4faf6; }
.status-chip .chip-count { font-size: 20px; font-weight: 700; color: var(--ink); display: block; }
.status-chip .chip-label { font-size: 12px; color: var(--ink-soft); text-transform: uppercase; letter-spacing: 0.5px; }

/* -------- Toolbar -------- */
.admin-toolbar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 22px; }
.admin-toolbar input[type="text"] {
    flex: 1; min-width: 220px; padding: 11px 16px; border: 1.5px solid #e2e6e3; border-radius: 10px;
    font-family: inherit; font-size: 14px; background: #fff;
}
.admin-toolbar input[type="text"]:focus { outline: none; border-color: var(--forest); }
.admin-toolbar button {
    padding: 11px 20px; border-radius: 10px; border: none; background: var(--forest);
    color: #fff; font-weight: 600; font-size: 14px; cursor: pointer;
}
.admin-toolbar button:hover { background: var(--forest-deep); }

/* -------- Order cards -------- */
.admin-order-card {
    background: #fff; border-radius: 14px; box-shadow: 0 6px 16px rgba(0,0,0,0.05);
    padding: 22px; margin-bottom: 16px;
}
.admin-order-top {
    display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;
    border-bottom: 1px solid #eee; padding-bottom: 14px; margin-bottom: 14px;
}
.admin-order-id { font-size: 15px; font-weight: 700; color: var(--ink); }
.admin-order-customer { font-size: 13px; color: var(--ink-soft); margin-top: 3px; }
.admin-order-date { font-size: 12.5px; color: #a9b3ad; margin-top: 3px; }

.status-badge { display: inline-block; padding: 5px 13px; border-radius: 20px; font-size: 12px; font-weight: 700; }
.status-pending { background: #fff4e0; color: #b06a00; }
.status-processing { background: #e6f0ff; color: #1a56c4; }
.status-shipped { background: #f0e7ff; color: #6b32c4; }
.status-delivered { background: #eaf7ee; color: #1e7a37; }
.status-cancelled { background: #fdecea; color: #b42318; }

.admin-order-items { margin-bottom: 14px; }
.admin-order-line { display: flex; justify-content: space-between; font-size: 13.5px; color: var(--ink-soft); padding: 4px 0; }

.admin-order-bottom { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; padding-top: 10px; border-top: 1px dashed #eee; }
.admin-order-meta { font-size: 13px; color: var(--ink-soft); }
.admin-order-meta strong { color: var(--ink); }

.status-update-form { display: flex; gap: 8px; align-items: center; }
.status-update-form select {
    padding: 9px 12px; border-radius: 8px; border: 1.5px solid #e2e6e3; font-family: inherit; font-size: 13.5px;
}
.status-update-btn {
    padding: 9px 16px; border-radius: 8px; border: none; background: var(--ink); color: #fff;
    font-weight: 600; font-size: 13px; cursor: pointer; display: flex; align-items: center; gap: 6px;
}
.status-update-btn:hover { background: #000; }
.status-update-btn:disabled { opacity: 0.6; cursor: default; }
.status-update-note { font-size: 12.5px; color: var(--forest); display: none; align-items: center; gap: 5px; }
.status-update-note.show { display: flex; }

.admin-empty { text-align: center; padding: 60px 20px; background: #fff; border-radius: 14px; color: var(--ink-soft); }
.admin-empty i { font-size: 32px; margin-bottom: 12px; display: block; }

/* -------- Responsive -------- */
@media (max-width: 900px) {
    .admin-shell { flex-direction: column; }
    .admin-sidebar { width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; }
    .admin-badge { display: none; }
    .admin-nav { flex-direction: row; }
    .admin-sidebar-foot { margin: 0; padding: 0; border: none; }
    .admin-main { padding: 22px 18px; }
}

@media (max-width: 600px) {
    .admin-order-top { flex-direction: column; }
    .admin-order-bottom { flex-direction: column; align-items: stretch; }
    .status-update-form { width: 100%; }
    .status-update-form select { flex: 1; }
    .admin-nav span { display: none; }
}
</style>
</head>
<body>

<div class="admin-shell">

    <!-- ================= SIDEBAR ================= -->
    <aside class="admin-sidebar">
        <div class="admin-logo"><i class="fa-solid fa-screwdriver-wrench"></i> SigmaBuys</div>
        <div class="admin-badge">Admin Panel</div>
        <ul class="admin-nav">
            <li><a href="orders.php" class="active"><i class="fa-solid fa-receipt"></i> <span>Orders</span></a></li>
            <li><a href="shipping.php"><i class="fa-solid fa-truck"></i> <span>Shipping</span></a></li>
            <li><a href="payments.php"><i class="fa-solid fa-credit-card"></i> <span>Payments</span></a></li>
            <li><a href="messages.php"><i class="fa-regular fa-comments"></i> <span>Customer Messages</span></a></li>
            <li><a href="tickets.php"><i class="fa-solid fa-headset"></i> <span>Support Tickets</span></a></li>
            <li><a href="<?= BASE_URL ?>/public/shop.php"><i class="fa-solid fa-store"></i> <span>View Store</span></a></li>
        </ul>
        <div class="admin-sidebar-foot">
            <a href="/umair/sigmabuys/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </aside>

    <!-- ================= MAIN ================= -->
    <main class="admin-main">

        <div class="admin-topbar">
            <div>
                <h1>Order Management</h1>
                <p>Update order status as items are processed, shipped, and delivered.</p>
            </div>
            <div class="admin-user">
                <i class="fa-solid fa-circle-user"></i> <strong><?= htmlspecialchars(current_user_name()) ?></strong>
            </div>
        </div>

        <!-- Status summary chips -->
        <div class="status-chips">
            <a href="orders.php" class="status-chip <?= $statusFilter === 'All' ? 'active' : '' ?>">
                <span class="chip-count"><?= $totalOrders ?></span>
                <span class="chip-label">All</span>
            </a>
            <?php foreach ($allowedStatuses as $s): ?>
            <a href="orders.php?status=<?= urlencode($s) ?>" class="status-chip <?= $statusFilter === $s ? 'active' : '' ?>">
                <span class="chip-count"><?= $statusCounts[$s] ?></span>
                <span class="chip-label"><?= htmlspecialchars($s) ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Search -->
        <form class="admin-toolbar" method="GET" action="orders.php">
            <?php if ($statusFilter !== 'All'): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
            <?php endif; ?>
            <input type="text" name="q" placeholder="Search by Order ID, customer name, or email…" value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        </form>

        <!-- Orders -->
        <?php if (empty($orders)): ?>
            <div class="admin-empty">
                <i class="fa-solid fa-box-open"></i>
                <p>No orders match this view.</p>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <?php
                    $itemsStmt->execute([':oid' => $order['OrderID']]);
                    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div class="admin-order-card" data-order-id="<?= $order['OrderID'] ?>">
                    <div class="admin-order-top">
                        <div>
                            <div class="admin-order-id">Order #<?= htmlspecialchars($order['OrderID']) ?></div>
                            <div class="admin-order-customer"><?= htmlspecialchars($order['CustomerName']) ?> — <?= htmlspecialchars($order['CustomerEmail']) ?></div>
                            <div class="admin-order-date"><?= htmlspecialchars((new DateTime($order['OrderDate']))->format('M j, Y g:ia')) ?></div>
                        </div>
                        <span class="status-badge <?= statusClass($order['Status']) ?>" data-role="status-badge"><?= htmlspecialchars($order['Status']) ?></span>
                    </div>

                    <div class="admin-order-items">
                        <?php foreach ($items as $item): ?>
                            <div class="admin-order-line">
                                <span><?= htmlspecialchars($item['ProductName']) ?> &times; <?= (int) $item['Quantity'] ?></span>
                                <span>$<?= number_format($item['LineTotal'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="admin-order-bottom">
                        <div class="admin-order-meta">
                            Deliver to <strong><?= htmlspecialchars($order['AddressLine'] . ', ' . $order['City']) ?></strong>
                            &nbsp;·&nbsp; <?= htmlspecialchars($paymentLabels[$order['PaymentMethod']] ?? $order['PaymentMethod']) ?>
                            &nbsp;·&nbsp; Total <strong>$<?= number_format($order['Total'], 2) ?></strong>
                        </div>

                        <div class="status-update-form">
                            <select data-role="status-select">
                                <?php foreach ($allowedStatuses as $s): ?>
                                    <option value="<?= htmlspecialchars($s) ?>" <?= $order['Status'] === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="status-update-btn" data-role="status-update-btn">
                                <i class="fa-solid fa-check"></i> Update
                            </button>
                            <span class="status-update-note" data-role="status-note"><i class="fa-solid fa-circle-check"></i> Updated</span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>
</div>

<script>
document.querySelectorAll('.admin-order-card').forEach(card => {
    const orderId = card.dataset.orderId;
    const select = card.querySelector('[data-role="status-select"]');
    const btn = card.querySelector('[data-role="status-update-btn"]');
    const badge = card.querySelector('[data-role="status-badge"]');
    const note = card.querySelector('[data-role="status-note"]');

    btn.addEventListener('click', () => {
        const newStatus = select.value;
        btn.disabled = true;
        note.classList.remove('show');

        fetch('orderstatus.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ order_id: orderId, status: newStatus })
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            if (!data.success) {
                alert(data.error || 'Could not update the order.');
                return;
            }
            badge.textContent = data.status;
            badge.className = 'status-badge status-' + data.status.toLowerCase();
            note.classList.add('show');
            setTimeout(() => note.classList.remove('show'), 2200);
        })
        .catch(() => {
            btn.disabled = false;
            alert('Network error — please try again.');
        });
    });
});
</script>

</body>
</html>
