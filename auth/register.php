<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/public/index.php');
    exit;
}

$errors = [];
$fullName = '';
$phone = '';
$email = trim((string)($_GET['email'] ?? ''));
$fromCheckout = isset($_GET['checkout']) || isset($_POST['checkout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($fullName === '') $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($phone !== '' && !preg_match('/^\+?[0-9\s\-()]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (strlen($password) < 8) $errors[] = 'Choose a password with at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'The passwords do not match. Re-enter them and try again.';

    if (!$errors) {
        try {
            $check = $conn->prepare('SELECT UserID FROM Users WHERE Email = :email LIMIT 1');
            $check->execute([':email' => $email]);
            if ($check->fetch(PDO::FETCH_ASSOC)) {
                $errors[] = 'An account already uses this email. Sign in instead or use password recovery.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO Users (FullName, Email, PasswordHash, Phone) VALUES (:name, :email, :hash, :phone)');
                $stmt->execute([
                    ':name' => $fullName,
                    ':email' => $email,
                    ':hash' => $hash,
                    ':phone' => $phone !== '' ? $phone : null,
                ]);

                $loginUrl = BASE_URL . '/auth/login.php?registered=1';
                if ($fromCheckout) $loginUrl .= '&checkout=1';
                header('Location: ' . $loginUrl);
                exit;
            }
        } catch (PDOException $e) {
            error_log('SigmaBuys registration database error: ' . $e->getMessage());
            $driverCode = (int)($e->errorInfo[1] ?? 0);
            if ($driverCode === 1364 || $driverCode === 1366) {
                $errors[] = 'The users table is not ready for new accounts: its UserID column must generate IDs automatically. Ask the administrator to repair users.UserID AUTO_INCREMENT in phpMyAdmin.';
            } elseif ($driverCode === 1062 || $e->getCode() === '23000') {
                $errors[] = 'An account with this email may already exist. Try signing in instead.';
            } else {
                $errors[] = 'We could not save your account because the database request failed. Please try again; if it continues, ask the administrator to check the PHP error log.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#154d33">
<title>Create account | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/css/auth-polish.css">
</head>
<body class="auth-body">
<a class="auth-skip-link" href="#registerForm">Skip to registration form</a>
<main class="auth-page auth-register-page">
    <section class="auth-form-panel" aria-labelledby="registerTitle">
        <div class="auth-card">
            <a href="<?= htmlspecialchars(BASE_URL) ?>/public/index.php" class="auth-back-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to store</a>
            <div class="auth-mobile-brand"><span class="auth-logo-mark"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span> SigmaBuys</div>
            <div class="auth-card-top">
                <span class="auth-eyebrow">JOIN THE WORKSHOP</span>
                <h1 id="registerTitle">Create your account</h1>
                <p>Save your details, track orders and pick up your next DIY project whenever you're ready.</p>
            </div>
            <?php if ($fromCheckout): ?>
                <div class="auth-notice" role="status"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i><span>Create an account to continue with checkout.</span></div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="auth-errors" role="alert" aria-live="assertive" tabindex="-1"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><div><strong>Your account wasn't created</strong><ul><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div></div>
            <?php endif; ?>
            <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/auth/register.php" id="registerForm" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <?php if ($fromCheckout): ?><input type="hidden" name="checkout" value="1"><?php endif; ?>
                <div class="auth-field"><label for="full_name">Full name</label><div class="auth-input-wrap"><i class="fa-regular fa-user" aria-hidden="true"></i><input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" placeholder="Your name" autocomplete="name" required></div></div>
                <div class="auth-field"><label for="email">Email address</label><div class="auth-input-wrap"><i class="fa-regular fa-envelope" aria-hidden="true"></i><input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" required></div></div>
                <div class="auth-field"><label for="phone">Phone number <span class="auth-optional">(optional)</span></label><div class="auth-input-wrap"><i class="fa-solid fa-phone" aria-hidden="true"></i><input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" placeholder="+92 300 1234567" autocomplete="tel"></div></div>
                <div class="auth-field"><label for="password">Password</label><div class="auth-input-wrap has-toggle"><i class="fa-solid fa-lock" aria-hidden="true"></i><input type="password" id="password" name="password" placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required><button type="button" class="auth-password-toggle" data-toggle-password="password" aria-label="Show password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></div></div>
                <div class="auth-field"><label for="confirm_password">Confirm password</label><div class="auth-input-wrap has-toggle"><i class="fa-solid fa-lock" aria-hidden="true"></i><input type="password" id="confirm_password" name="confirm_password" placeholder="Enter the same password again" minlength="8" autocomplete="new-password" required><button type="button" class="auth-password-toggle" data-toggle-password="confirm_password" aria-label="Show password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></div></div>
                <button type="submit" class="auth-submit"><span>Create account</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="auth-alt auth-register-alt">Already have an account? <a href="<?= htmlspecialchars(BASE_URL) ?>/auth/login.php">Sign in</a></p>
            <p class="auth-secure-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> Your password is stored as a secure hash.</p>
        </div>
    </section>
</main>
<script>
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.innerHTML = show ? '<i class="fa-regular fa-eye-slash" aria-hidden="true"></i>' : '<i class="fa-regular fa-eye" aria-hidden="true"></i>';
    });
});
const error = document.querySelector('.auth-errors');
if (error) error.focus();
</script>
</body>
</html>
