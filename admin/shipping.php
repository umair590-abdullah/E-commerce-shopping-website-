
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

require_admin();

$errors = [];
$notice = null;

function readShippingInput(): array {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $cost        = $_POST['cost'] ?? '';
    $freeOver    = trim($_POST['free_over'] ?? '');
    $sortOrder   = $_POST['sort_order'] ?? '0';

    return [
        'name'        => $name,
        'description' => $description !== '' ? $description : null,
        'cost'        => $cost,
        'free_over'   => $freeOver !== '' ? $freeOver : null,
        'sort_order'  => $sortOrder,
    ];
}

function validateShippingInput(array $in, array &$errors): ?array {
    if ($in['name'] === '') {
        $errors[] = 'Shipping method name is required.';
    }
    if (!is_numeric($in['cost']) || (float) $in['cost'] < 0) {
        $errors[] = 'Cost must be a number of 0 or more.';
    }
    if ($in['free_over'] !== null && (!is_numeric($in['free_over']) || (float) $in['free_over'] < 0)) {
        $errors[] = 'Free-shipping threshold must be empty or a number of 0 or more.';
    }
    if (!is_numeric($in['sort_order'])) {
        $errors[] = 'Sort order must be a number.';
    }
    if (!empty($errors)) return null;

    return [
        'name'        => $in['name'],
        'description' => $in['description'],
        'cost'        => round((float) $in['cost'], 2),
        'free_over'   => $in['free_over'] !== null ? round((float) $in['free_over'], 2) : null,
        'sort_order'  => (int) $in['sort_order'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['form_action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $clean = validateShippingInput(readShippingInput(), $errors);

        if ($clean !== null) {
            try {
                if ($action === 'add') {
                    $stmt = $conn->prepare(
                        'INSERT INTO ShippingMethods (Name, Description, Cost, FreeOverAmount, SortOrder)
                         VALUES (:name, :description, :cost, :free_over, :sort_order)'
                    );
                    $stmt->execute([
                        ':name' => $clean['name'], ':description' => $clean['description'],
                        ':cost' => $clean['cost'], ':free_over' => $clean['free_over'],
                        ':sort_order' => $clean['sort_order'],
                    ]);
                    $notice = 'Shipping method added.';
                } else {
                    $id = (int) ($_POST['id'] ?? 0);
                    $stmt = $conn->prepare(
                        'UPDATE ShippingMethods
                         SET Name = :name, Description = :description, Cost = :cost,
                             FreeOverAmount = :free_over, SortOrder = :sort_order
                         WHERE ShippingMethodID = :id'
                    );
                    $stmt->execute([
                        ':name' => $clean['name'], ':description' => $clean['description'],
                        ':cost' => $clean['cost'], ':free_over' => $clean['free_over'],
                        ':sort_order' => $clean['sort_order'], ':id' => $id,
                    ]);
                    $notice = 'Shipping method updated.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Could not save that shipping method. Please try again.';
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $current = $conn->prepare('SELECT IsActive FROM ShippingMethods WHERE ShippingMethodID = :id');
            $current->execute([':id' => $id]);
            $row = $current->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                $errors[] = 'Shipping method not found.';
            } else {
                $newStatus = $row['IsActive'] ? 0 : 1;
                $conn->prepare('UPDATE ShippingMethods SET IsActive = :new_status WHERE ShippingMethodID = :id')
                     ->execute([':new_status' => $newStatus, ':id' => $id]);
                $notice = 'Shipping method status updated.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Could not update that shipping method.';
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $conn->prepare('DELETE FROM ShippingMethods WHERE ShippingMethodID = :id')->execute([':id' => $id]);
            $notice = 'Shipping method deleted.';
        } catch (PDOException $e) {
            $errors[] = 'Could not delete that shipping method — it may be referenced by past orders.';
        }
    }
}

$methods = $conn->query('SELECT * FROM ShippingMethods ORDER BY SortOrder ASC, ShippingMethodID ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shipping Management | SigmaBuys Admin</title>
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
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; align-items: end; }
.form-grid .form-group { display: flex; flex-direction: column; gap: 5px; }
.form-grid label { font-size: 12px; font-weight: 600; color: var(--ink-soft); text-transform: uppercase; letter-spacing: 0.4px; }
.form-grid input { padding: 10px 12px; border: 1.5px solid #e2e6e3; border-radius: 8px; font-family: inherit; font-size: 13.5px; }
.form-grid input:focus { outline: none; border-color: var(--forest); }
.btn { padding: 10px 18px; border-radius: 8px; border: none; font-weight: 600; font-size: 13.5px; cursor: pointer; white-space: nowrap; }
.btn-primary { background: var(--forest); color: #fff; }
.btn-primary:hover { background: var(--forest-deep); }
.btn-ghost { background: #f0f1ef; color: var(--ink); }
.btn-ghost:hover { background: #e4e6e2; }
.btn-danger { background: #fdecea; color: #b42318; }
.btn-danger:hover { background: #fbdad7; }

.method-row { border-bottom: 1px solid #eee; padding: 16px 0; }
.method-row:last-child { border-bottom: none; }
.method-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 10px; }
.method-grid .form-group { display: flex; flex-direction: column; gap: 5px; }
.method-grid label { font-size: 11px; font-weight: 600; color: var(--ink-soft); text-transform: uppercase; letter-spacing: 0.4px; }
.method-grid input { padding: 9px 11px; border: 1.5px solid #e2e6e3; border-radius: 8px; font-family: inherit; font-size: 13.5px; }
.method-row-bottom { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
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
            <li><a href="shipping.php" class="active"><i class="fa-solid fa-truck"></i> <span>Shipping</span></a></li>
            <li><a href="payments.php"><i class="fa-solid fa-credit-card"></i> <span>Payments</span></a></li>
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
            <h1>Shipping Management</h1>
            <p>Control which shipping options appear at checkout, their cost, and free-shipping thresholds.</p>
        </div>

        <?php if ($notice): ?><div class="notice-box notice-ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($notice) ?></div><?php endif; ?>
        <?php foreach ($errors as $err): ?><div class="notice-box notice-err"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div><?php endforeach; ?>

        <div class="card">
            <h3><i class="fa-solid fa-plus"></i> Add a shipping method</h3>
            <form method="POST" action="shipping.php" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="add">
                <div class="form-group"><label>Name</label><input type="text" name="name" placeholder="e.g. Overnight Shipping" required></div>
                <div class="form-group"><label>Description</label><input type="text" name="description" placeholder="e.g. Next business day"></div>
                <div class="form-group"><label>Cost ($)</label><input type="text" name="cost" placeholder="9.99" required></div>
                <div class="form-group"><label>Free over ($)</label><input type="text" name="free_over" placeholder="optional"></div>
                <div class="form-group"><label>Sort</label><input type="text" name="sort_order" value="0"></div>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add</button>
            </form>
        </div>

        <div class="card">
            <h3><i class="fa-solid fa-list"></i> Existing shipping methods</h3>
            <?php if (empty($methods)): ?>
                <p style="color:var(--ink-soft);font-size:14px;">No shipping methods yet — add one above. Checkout will show nothing until at least one is active.</p>
            <?php else: ?>
                <?php foreach ($methods as $m): ?>
                    <div class="method-row">
                        <form method="POST" action="shipping.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['ShippingMethodID'] ?>">
                            <div class="method-grid">
                                <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= htmlspecialchars($m['Name']) ?>"></div>
                                <div class="form-group"><label>Description</label><input type="text" name="description" value="<?= htmlspecialchars($m['Description'] ?? '') ?>"></div>
                                <div class="form-group"><label>Cost ($)</label><input type="text" name="cost" value="<?= htmlspecialchars($m['Cost']) ?>"></div>
                                <div class="form-group"><label>Free over ($)</label><input type="text" name="free_over" value="<?= htmlspecialchars($m['FreeOverAmount'] ?? '') ?>" placeholder="—"></div>
                                <div class="form-group"><label>Sort</label><input type="text" name="sort_order" value="<?= (int) $m['SortOrder'] ?>"></div>
                            </div>
                            <div class="method-row-bottom">
                                <span class="status-pill <?= $m['IsActive'] ? 'status-active' : 'status-inactive' ?>">
                                    <?= $m['IsActive'] ? 'Active' : 'Inactive' ?>
                                </span>
                                <div class="row-actions">
                                    <button type="submit" name="form_action" value="update" class="btn btn-ghost"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                                    <button type="submit" name="form_action" value="toggle" class="btn btn-ghost"><?= $m['IsActive'] ? 'Deactivate' : 'Activate' ?></button>
                                    <button type="submit" name="form_action" value="delete" class="btn btn-danger" onclick="return confirm('Delete this shipping method?');"><i class="fa-solid fa-trash"></i></button>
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
