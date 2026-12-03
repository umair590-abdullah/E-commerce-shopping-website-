
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

require_admin();

$errors = [];
$notice = null;

function readPaymentInput(): array {
    return [
        'code'          => strtolower(trim($_POST['code'] ?? '')),
        'label'         => trim($_POST['label'] ?? ''),
        'description'   => trim($_POST['description'] ?? ''),
        'icon'          => trim($_POST['icon'] ?? ''),
        'requires_card' => isset($_POST['requires_card']) ? 1 : 0,
        'extra_fee'     => $_POST['extra_fee'] ?? '0',
        'sort_order'    => $_POST['sort_order'] ?? '0',
    ];
}

function validatePaymentInput(array $in, bool $isNew, array &$errors): ?array {
    if ($isNew && !preg_match('/^[a-z0-9_-]{2,20}$/', $in['code'])) {
        $errors[] = 'Code must be 2-20 characters: lowercase letters, numbers, "-" or "_" only (e.g. "paypal").';
    }
    if ($in['label'] === '') {
        $errors[] = 'Label is required.';
    }
    if (!is_numeric($in['extra_fee']) || (float) $in['extra_fee'] < 0) {
        $errors[] = 'Extra fee must be a number of 0 or more.';
    }
    if (!is_numeric($in['sort_order'])) {
        $errors[] = 'Sort order must be a number.';
    }
    if (!empty($errors)) return null;

    return [
        'code'          => $in['code'],
        'label'         => $in['label'],
        'description'   => $in['description'] !== '' ? $in['description'] : null,
        'icon'          => $in['icon'] !== '' ? $in['icon'] : null,
        'requires_card' => $in['requires_card'],
        'extra_fee'     => round((float) $in['extra_fee'], 2),
        'sort_order'    => (int) $in['sort_order'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['form_action'] ?? '';

    if ($action === 'add') {
        $clean = validatePaymentInput(readPaymentInput(), true, $errors);
        if ($clean !== null) {
            try {
                $check = $conn->prepare('SELECT 1 FROM PaymentMethods WHERE Code = :code');
                $check->execute([':code' => $clean['code']]);
                if ($check->fetch()) {
                    $errors[] = 'That code is already in use — pick a different one.';
                } else {
                    $stmt = $conn->prepare(
                        'INSERT INTO PaymentMethods (Code, Label, Description, Icon, RequiresCard, ExtraFee, SortOrder)
                         VALUES (:code, :label, :description, :icon, :requires_card, :extra_fee, :sort_order)'
                    );
                    $stmt->execute([
                        ':code' => $clean['code'], ':label' => $clean['label'], ':description' => $clean['description'],
                        ':icon' => $clean['icon'], ':requires_card' => $clean['requires_card'],
                        ':extra_fee' => $clean['extra_fee'], ':sort_order' => $clean['sort_order'],
                    ]);
                    $notice = 'Payment method added.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Could not save that payment method. Please try again.';
            }
        }
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $clean = validatePaymentInput(readPaymentInput(), false, $errors);
        if ($clean !== null) {
            try {
                $stmt = $conn->prepare(
                    'UPDATE PaymentMethods
                     SET Label = :label, Description = :description, Icon = :icon,
                         RequiresCard = :requires_card, ExtraFee = :extra_fee, SortOrder = :sort_order
                     WHERE PaymentMethodID = :id'
                );
                $stmt->execute([
                    ':label' => $clean['label'], ':description' => $clean['description'], ':icon' => $clean['icon'],
                    ':requires_card' => $clean['requires_card'], ':extra_fee' => $clean['extra_fee'],
                    ':sort_order' => $clean['sort_order'], ':id' => $id,
                ]);
                $notice = 'Payment method updated.';
            } catch (PDOException $e) {
                $errors[] = 'Could not save that payment method. Please try again.';
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $current = $conn->prepare('SELECT IsActive FROM PaymentMethods WHERE PaymentMethodID = :id');
            $current->execute([':id' => $id]);
            $row = $current->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                $errors[] = 'Payment method not found.';
            } else {
                $newStatus = $row['IsActive'] ? 0 : 1;
                $conn->prepare('UPDATE PaymentMethods SET IsActive = :new_status WHERE PaymentMethodID = :id')
                     ->execute([':new_status' => $newStatus, ':id' => $id]);
                $notice = 'Payment method status updated.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Could not update that payment method.';
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $conn->prepare('DELETE FROM PaymentMethods WHERE PaymentMethodID = :id')->execute([':id' => $id]);
            $notice = 'Payment method deleted.';
        } catch (PDOException $e) {
            $errors[] = 'Could not delete that payment method — it\'s likely referenced by past orders. Deactivate it instead.';
        }
    }
}

$methods = $conn->query('SELECT * FROM PaymentMethods ORDER BY SortOrder ASC, PaymentMethodID ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment Management | SigmaBuys Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
* { box-sizing: border-box; }
body { background: #f4f6f4; }
.admin-shell { display: flex; min-height: 100vh; }
.admin-sidebar { width: 230px; flex-shrink: 0; background: var(--ink); color: #fff; padding: 26px 20px; }
.admin-logo { display: flex; align-items: center; gap: 10px; font-size: 19px; font-weight: 700; margin-bottom: 6px; }
.admin-logo i { color: #6FE0A6; }
.admin-badge { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.5); margin-bottom: 30px; }
.admin-nav { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 4px; }
.admin-nav a { display: flex; align-items: center; gap: 10px; padding: 11px 14px; border-radius: 8px; color: rgba(255,255,255,0.75); font-size: 14px; font-weight: 500; }
.admin-nav a.active, .admin-nav a:hover { background: rgba(255,255,255,0.08); color: #fff; }
.admin-sidebar-foot { margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
.admin-sidebar-foot a { color: rgba(255,255,255,0.6); font-size: 13px; display: flex; align-items: center; gap: 8px; }
.admin-sidebar-foot a:hover { color: #fff; }
.admin-main { flex: 1; padding: 30px 40px; max-width: 1100px; }
.admin-topbar h1 { font-size: 24px; color: var(--ink); font-weight: 700; }
.admin-topbar p { color: var(--ink-soft); font-size: 13.5px; margin-bottom: 24px; }

.notice-box { padding: 13px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
.notice-ok { background: #eaf7ee; border: 1px solid #b9e6c4; color: #1e7a37; }
.notice-err { background: #fdecea; border: 1px solid #f5c2c0; color: #b42318; }

.card { background: #fff; border-radius: 14px; box-shadow: 0 6px 16px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 20px; }
.card h3 { font-size: 16px; color: var(--ink); margin-bottom: 16px; }
.form-grid { display: grid; grid-template-columns: 1fr 1.4fr 1.4fr 1fr 0.9fr 0.7fr auto; gap: 12px; align-items: end; }
.form-grid .form-group { display: flex; flex-direction: column; gap: 5px; }
.form-grid label { font-size: 12px; font-weight: 600; color: var(--ink-soft); text-transform: uppercase; letter-spacing: 0.4px; }
.form-grid input[type="text"] { padding: 10px 12px; border: 1.5px solid #e2e6e3; border-radius: 8px; font-family: inherit; font-size: 13.5px; width: 100%; }
.checkbox-group { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--ink-soft); }
.btn { padding: 10px 18px; border-radius: 8px; border: none; font-weight: 600; font-size: 13.5px; cursor: pointer; white-space: nowrap; }
.btn-primary { background: var(--forest); color: #fff; }
.btn-primary:hover { background: var(--forest-deep); }
.btn-ghost { background: #f0f1ef; color: var(--ink); }
.btn-ghost:hover { background: #e4e6e2; }
.btn-danger { background: #fdecea; color: #b42318; }
.btn-danger:hover { background: #fbdad7; }

.method-row { border-bottom: 1px solid #eee; padding: 16px 0; }
.method-row:last-child { border-bottom: none; }
.method-grid { display: grid; grid-template-columns: 1fr 1.4fr 1.4fr 1fr 0.9fr 0.7fr; gap: 12px; margin-bottom: 10px; }
.method-grid .form-group { display: flex; flex-direction: column; gap: 5px; }
.method-grid label { font-size: 11px; font-weight: 600; color: var(--ink-soft); text-transform: uppercase; letter-spacing: 0.4px; }
.method-grid input[type="text"] { padding: 9px 11px; border: 1.5px solid #e2e6e3; border-radius: 8px; font-family: inherit; font-size: 13.5px; width: 100%; }
.method-row-bottom { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.code-pill { font-family: monospace; background: #f0f1ef; padding: 4px 10px; border-radius: 6px; font-size: 12.5px; color: var(--ink); }
.status-pill { padding: 4px 11px; border-radius: 20px; font-size: 12px; font-weight: 700; }
.status-active { background: #eaf7ee; color: #1e7a37; }
.status-inactive { background: #f1f1ef; color: #77807a; }
.row-actions { display: flex; gap: 8px; }
.row-actions button { padding: 8px 14px; font-size: 12.5px; }
@media (max-width: 900px) {
    .admin-shell { flex-direction: column; }
    .admin-sidebar { width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; }
    .admin-badge { display: none; }
    .admin-nav { flex-direction: row; }
    .admin-sidebar-foot { margin: 0; padding: 0; border: none; }
    .admin-main { padding: 22px 18px; }
    .form-grid, .method-grid { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-logo"><i class="fa-solid fa-screwdriver-wrench"></i> SigmaBuys</div>
        <div class="admin-badge">Admin Panel</div>
        <ul class="admin-nav">
            <li><a href="orders.php"><i class="fa-solid fa-receipt"></i> <span>Orders</span></a></li>
            <li><a href="shipping.php"><i class="fa-solid fa-truck"></i> <span>Shipping</span></a></li>
            <li><a href="payments.php" class="active"><i class="fa-solid fa-credit-card"></i> <span>Payments</span></a></li>
            <li><a href="messages.php"><i class="fa-regular fa-comments"></i> <span>Customer Messages</span></a></li>
            <li><a href="tickets.php"><i class="fa-solid fa-headset"></i> <span>Support Tickets</span></a></li>
            <li><a href="<?= BASE_URL ?>/public/shop.php"><i class="fa-solid fa-store"></i> <span>View Store</span></a></li>
        </ul>
        <div class="admin-sidebar-foot">
            <a href="<?= BASE_URL ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1>Payment Management</h1>
            <p>Control which payment options appear at checkout, whether they need card details, and any surcharge.</p>
        </div>

        <?php if ($notice): ?><div class="notice-box notice-ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($notice) ?></div><?php endif; ?>
        <?php foreach ($errors as $err): ?><div class="notice-box notice-err"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div><?php endforeach; ?>

        <div class="card">
            <h3><i class="fa-solid fa-plus"></i> Add a payment method</h3>
            <form method="POST" action="payments.php">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="add">
                <div class="form-grid">
                    <div class="form-group"><label>Code</label><input type="text" name="code" placeholder="paypal" required></div>
                    <div class="form-group"><label>Label</label><input type="text" name="label" placeholder="PayPal" required></div>
                    <div class="form-group"><label>Description</label><input type="text" name="description" placeholder="Pay via your PayPal account"></div>
                    <div class="form-group"><label>Icon (Font Awesome class)</label><input type="text" name="icon" placeholder="fa-brands fa-paypal"></div>
                    <div class="form-group"><label>Extra fee ($)</label><input type="text" name="extra_fee" value="0"></div>
                    <div class="form-group"><label>Sort</label><input type="text" name="sort_order" value="0"></div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add</button>
                </div>
                <label class="checkbox-group" style="margin-top:12px;">
                    <input type="checkbox" name="requires_card"> Requires card details at checkout
                </label>
            </form>
        </div>

        <div class="card">
            <h3><i class="fa-solid fa-list"></i> Existing payment methods</h3>
            <?php if (empty($methods)): ?>
                <p style="color:var(--ink-soft);font-size:14px;">No payment methods yet — add one above. Checkout will show nothing until at least one is active.</p>
            <?php else: ?>
                <?php foreach ($methods as $m): ?>
                    <div class="method-row">
                        <form method="POST" action="payments.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['PaymentMethodID'] ?>">
                            <div class="method-grid">
                                <div class="form-group"><label>Code</label><span class="code-pill"><?= htmlspecialchars($m['Code']) ?></span></div>
                                <div class="form-group"><label>Label</label><input type="text" name="label" value="<?= htmlspecialchars($m['Label']) ?>"></div>
                                <div class="form-group"><label>Description</label><input type="text" name="description" value="<?= htmlspecialchars($m['Description'] ?? '') ?>"></div>
                                <div class="form-group"><label>Icon</label><input type="text" name="icon" value="<?= htmlspecialchars($m['Icon'] ?? '') ?>"></div>
                                <div class="form-group"><label>Extra fee ($)</label><input type="text" name="extra_fee" value="<?= htmlspecialchars($m['ExtraFee']) ?>"></div>
                                <div class="form-group"><label>Sort</label><input type="text" name="sort_order" value="<?= (int) $m['SortOrder'] ?>"></div>
                            </div>
                            <div class="method-row-bottom">
                                <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                                    <label class="checkbox-group">
                                        <input type="checkbox" name="requires_card" <?= $m['RequiresCard'] ? 'checked' : '' ?>> Requires card details
                                    </label>
                                    <span class="status-pill <?= $m['IsActive'] ? 'status-active' : 'status-inactive' ?>">
                                        <?= $m['IsActive'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </div>
                                <div class="row-actions">
                                    <button type="submit" name="form_action" value="update" class="btn btn-ghost"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                                    <button type="submit" name="form_action" value="toggle" class="btn btn-ghost"><?= $m['IsActive'] ? 'Deactivate' : 'Activate' ?></button>
                                    <button type="submit" name="form_action" value="delete" class="btn btn-danger" onclick="return confirm('Delete this payment method?');"><i class="fa-solid fa-trash"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

</body>
</html>
