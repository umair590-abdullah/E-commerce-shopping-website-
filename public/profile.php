<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

// Fallback so this page still works even if config.php doesn't define BASE_URL yet.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/umair/sigmabuys');
}

require_login(BASE_URL . '/public/profile.php');
block_admin_from_customer_area();

$userId = current_user_id();

$ordersStmt = $conn->prepare('SELECT * FROM Orders WHERE UserID = :uid ORDER BY OrderDate DESC');
$ordersStmt->execute([':uid' => $userId]);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

$itemsStmt = $conn->prepare('SELECT * FROM OrderItems WHERE OrderID = :oid');

$paymentLabels = [];
foreach ($conn->query('SELECT Code, Label FROM PaymentMethods')->fetchAll(PDO::FETCH_ASSOC) as $pm) {
    $paymentLabels[$pm['Code']] = $pm['Label'];
}

function orderStatusClass(string $status): string {
    return 'status-' . strtolower($status);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Account | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.profile-wrap { max-width: 900px; margin: 0 auto; padding: 50px 20px; }
.profile-header { display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px; }
.profile-header h1 { font-size: 26px; color: var(--ink); }
.order-card { background:#fff; border-radius:15px; box-shadow:0 8px 20px rgba(0,0,0,0.06); padding:25px; margin-bottom:20px; }
.order-card-top { display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:15px; }
.order-status { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; background:#eaf7ee; color:#1e7a37; }
.order-status.status-pending { background: #fff4e0; color: #b06a00; }
.order-status.status-processing { background: #e6f0ff; color: #1a56c4; }
.order-status.status-shipped { background: #f0e7ff; color: #6b32c4; }
.order-status.status-delivered { background: #eaf7ee; color: #1e7a37; }
.order-status.status-cancelled { background: #fdecea; color: #b42318; }
.order-line { display:flex; justify-content:space-between; font-size:14px; color:var(--ink-soft); padding:6px 0; }
.no-orders { text-align:center; padding: 60px 20px; background:#fff; border-radius:15px; box-shadow:0 8px 20px rgba(0,0,0,0.06); }
</style>
</head>
<body>

<header>
<div class="top-header">
    <div class="logo"><h2>SigmaBuys</h2></div>
    <div class="header-icons">
        <a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
        <a href="<?= BASE_URL ?>/public/cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart</a>
    </div>
</div>
<nav>
    <div class="container">
        <ul>
            <li><a href="<?= BASE_URL ?>/public/index.php">Home</a></li>
            <li><a href="<?= BASE_URL ?>/public/shop.php">Shop</a></li>
            <li><a href="<?= BASE_URL ?>/public/about.php">About</a></li>
            <li><a href="<?= BASE_URL ?>/public/contact.php">Contact</a></li>
        </ul>
    </div>
</nav>
</header>

<div class="profile-wrap">
    <div class="profile-header">
        <h1>Hi, <?= htmlspecialchars(current_user_name()) ?></h1>
        <span style="color:var(--ink-soft);"><?= htmlspecialchars(current_user_email()) ?></span>
    </div>

    <h3 style="margin-bottom:15px;">Order History</h3>

    <?php if (empty($orders)): ?>
        <div class="no-orders">
            <i class="fa-solid fa-box-open" style="font-size:40px;color:var(--ink-soft);margin-bottom:15px;"></i>
            <p>You haven't placed any orders yet.</p>
            <a href="<?= BASE_URL ?>/public/shop.php" class="btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
                $itemsStmt->execute([':oid' => $order['OrderID']]);
                $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <div class="order-card">
                <div class="order-card-top">
                    <div>
                        <strong>Order #<?= $order['OrderID'] ?></strong><br>
                        <span style="font-size:13px;color:var(--ink-soft);">
                            <?= htmlspecialchars((new DateTime($order['OrderDate']))->format('M j, Y g:ia')) ?>
                        </span>
                    </div>
                    <div>
                        <span class="order-status <?= orderStatusClass($order['Status']) ?>"><?= htmlspecialchars($order['Status']) ?></span>
                    </div>
                </div>

                <?php foreach ($items as $item): ?>
                    <div class="order-line">
                        <span><?= htmlspecialchars($item['ProductName']) ?> × <?= $item['Quantity'] ?></span>
                        <span>$<?= number_format($item['LineTotal'], 2) ?></span>
                    </div>
                <?php endforeach; ?>

                <div class="order-line" style="border-top:1px solid #eee;margin-top:8px;padding-top:12px;">
                    <span>Payment: <?= htmlspecialchars($paymentLabels[$order['PaymentMethod']] ?? $order['PaymentMethod']) ?>
                        <?= $order['CardLast4'] ? ' (**** ' . htmlspecialchars($order['CardLast4']) . ')' : '' ?>
                        <?= isset($order['PaymentFee']) && (float) $order['PaymentFee'] > 0 ? ' (+$' . number_format($order['PaymentFee'], 2) . ' fee)' : '' ?>
                    </span>
                    <strong>Total: $<?= number_format($order['Total'], 2) ?></strong>
                </div>
                <div class="order-line">
                    <span>Shipping: <?= htmlspecialchars($order['ShippingMethodName'] ?? 'Standard') ?>
                        <?= (float) $order['ShippingCost'] > 0 ? ' ($' . number_format($order['ShippingCost'], 2) . ')' : ' (Free)' ?>
                    </span>
                </div>
                <div class="order-line">
                    <span>Deliver to: <?= htmlspecialchars($order['AddressLine'] . ', ' . $order['City']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>