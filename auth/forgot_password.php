<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

$submitted = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $conn->prepare('SELECT UserID FROM Users WHERE Email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Only generate/store a token if the account actually exists, but
            // NEVER let that difference show up in the response — the page
            // says the same thing either way (H-05: closes the account-
            // enumeration channel that checkout.php's email gate had).
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

                $insert = $conn->prepare(
                    'INSERT INTO PasswordResets (UserID, TokenHash, ExpiresAt) VALUES (:uid, :hash, :exp)'
                );
                $insert->execute([':uid' => $user['UserID'], ':hash' => $tokenHash, ':exp' => $expiresAt]);

                $resetLink = BASE_URL . '/auth/reset_password.php?token=' . $token;

                // ------------------------------------------------------------
                // NOTE FOR DEPLOYMENT: this project has no outbound email
                // configured. In production, send $resetLink to $email via
                // your mail provider (SES, Postmark, SMTP, etc.) instead of
                // writing it to the log. It's logged here only so the flow
                // is testable end-to-end in development.
                // ------------------------------------------------------------
                error_log('PASSWORD RESET (would be emailed to ' . $email . '): ' . $resetLink);
            }
        } catch (PDOException $e) {
            error_log('forgot_password.php: ' . $e->getMessage());
        }
        $submitted = true; // shown regardless of whether $user was found
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password | SigmaBuys</title>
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
    <h1>Forgot your password?</h1>
    <?php if ($submitted): ?>
        <div class="auth-notice">If an account exists for that email, we've sent a link to reset your password. It expires in 1 hour.</div>
        <a href="<?= BASE_URL ?>/auth/login.php">Back to login</a>
    <?php else: ?>
        <p>Enter your account email and we'll send you a link to reset your password.</p>
        <?php if (!empty($errors)): ?>
            <div class="auth-errors"><?= htmlspecialchars(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="email" name="email" placeholder="you@example.com" required>
            <button type="submit">Send reset link</button>
        </form>
        <p><a href="<?= BASE_URL ?>/auth/login.php">Back to login</a></p>
    <?php endif; ?>
</div>
</body>
</html>
