<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

$errors = [];
$success = false;
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$tokenHash = $token !== '' ? hash('sha256', $token) : '';

function find_valid_reset(PDO $conn, string $tokenHash): ?array {
    if ($tokenHash === '') return null;
    $stmt = $conn->prepare(
        'SELECT * FROM PasswordResets WHERE TokenHash = :hash AND UsedAt IS NULL AND ExpiresAt > NOW()'
    );
    $stmt->execute([':hash' => $tokenHash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

$reset = find_valid_reset($conn, $tokenHash);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
    require_csrf();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (strlen($password) < 12) {
        $errors[] = 'Password must be at least 12 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        try {
            $conn->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->prepare('UPDATE Users SET PasswordHash = :hash WHERE UserID = :uid')
                 ->execute([':hash' => $hash, ':uid' => $reset['UserID']]);
            // FIX (M-11): single-use — mark this token consumed so it can't
            // be replayed even though it hasn't expired yet.
            $conn->prepare('UPDATE PasswordResets SET UsedAt = NOW() WHERE ResetID = :id')
                 ->execute([':id' => $reset['ResetID']]);
            $conn->commit();
            audit_log($conn, (int) $reset['UserID'], 'password.reset', 'User', $reset['UserID']);
            $success = true;
        } catch (PDOException $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            error_log('reset_password.php: ' . $e->getMessage());
            $errors[] = 'Something went wrong. Please request a new reset link.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
body { display:flex; align-items:center; justify-content:center; min-height:100vh; background:#f4f6f4; padding:20px; }
.auth-card { width:100%; max-width:420px; background:#fff; border-radius:18px; box-shadow:0 25px 60px rgba(0,0,0,0.12); padding:40px 34px; }
.auth-card h1 { font-size:22px; margin-bottom:8px; color:var(--ink); }
.auth-card p { color:var(--ink-soft); font-size:14px; margin-bottom:20px; line-height:1.6; }
.auth-card input { width:100%; padding:12px 14px; border:1.5px solid #e2e6e3; border-radius:8px; margin-bottom:14px; font-family:inherit; }
.auth-card button { width:100%; padding:12px; border:none; border-radius:40px; background:var(--forest); color:#fff; font-weight:600; cursor:pointer; }
.auth-errors { background:#fdecea; color:#b42318; padding:10px 14px; border-radius:8px; margin-bottom:14px; font-size:13.5px; }
.auth-notice { background:#eaf7ee; color:#1e7a37; padding:14px; border-radius:8px; margin-bottom:14px; font-size:13.5px; }
</style>
</head>
<body>
<div class="auth-card">
<?php if ($success): ?>
    <h1>Password updated</h1>
    <div class="auth-notice">Your password has been changed. You can now log in with your new password.</div>
    <a href="<?= BASE_URL ?>/auth/login.php">Go to login</a>
<?php elseif (!$reset): ?>
    <h1>Link expired or invalid</h1>
    <p>This password reset link is invalid, expired, or has already been used.</p>
    <a href="<?= BASE_URL ?>/auth/forgot_password.php">Request a new link</a>
<?php else: ?>
    <h1>Choose a new password</h1>
    <?php if (!empty($errors)): ?>
        <div class="auth-errors"><?= htmlspecialchars(implode(' ', $errors)) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="password" name="password" placeholder="New password (min. 12 characters)" required minlength="12">
        <input type="password" name="confirm" placeholder="Confirm new password" required minlength="12">
        <button type="submit">Update password</button>
    </form>
<?php endif; ?>
</div>
</body>
</html>
