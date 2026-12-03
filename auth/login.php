<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', '/umair/sigmabuys');
}

if (is_logged_in()) {
    header('Location: ' . (!empty($_SESSION['is_admin']) ? BASE_URL . '/admin/orders.php' : BASE_URL . '/public/index.php'));
    exit;
}

$errors = [];
$email = trim((string)($_GET['email'] ?? ''));
$justRegistered = isset($_GET['registered']);
$fromCheckout = isset($_GET['checkout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Enter your email address and password to continue.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address, for example name@example.com.';
    } else {
        try {
            $stmt = $conn->prepare('SELECT UserID, FullName, Email, PasswordHash, IsAdmin FROM Users WHERE Email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $errors[] = 'No account was found for this email address. Check the spelling or create an account.';
            } else {
                $passwordIsValid = is_string($user['PasswordHash']) && password_verify($password, $user['PasswordHash']);

                // The supplied MySQL seed script stores the default admin password as plain text
                // ('admin123') instead of a password_hash() value. Upgrade only that known seed
                // credential on its first successful sign-in, then use password_verify normally.
                $isLegacySeedAdmin = strtolower((string)$user['Email']) === 'admin@sigmabuys.com'
                    && (string)$user['PasswordHash'] === 'admin123'
                    && $password === 'admin123';
                if (!$passwordIsValid && $isLegacySeedAdmin) {
                    $upgradedHash = password_hash($password, PASSWORD_DEFAULT);
                    $upgrade = $conn->prepare("UPDATE Users SET PasswordHash = :hash WHERE UserID = :id AND PasswordHash = 'admin123'");
                    $upgrade->execute([':hash' => $upgradedHash, ':id' => (int)$user['UserID']]);
                    if ($upgrade->rowCount() === 1) {
                        $passwordIsValid = true;
                        $user['PasswordHash'] = $upgradedHash;
                    } else {
                        // If another request upgraded it first, verify the value now stored.
                        $refresh = $conn->prepare('SELECT PasswordHash FROM Users WHERE UserID = :id');
                        $refresh->execute([':id' => (int)$user['UserID']]);
                        $storedHash = $refresh->fetchColumn();
                        $passwordIsValid = is_string($storedHash) && password_verify($password, $storedHash);
                    }
                }

                if (!$passwordIsValid) {
                    $errors[] = 'The password does not match this account. Check it and try again, or reset your password.';
                } else {
                    log_user_in((int)$user['UserID'], (string)$user['FullName'], (string)$user['Email']);
                $_SESSION['is_admin'] = !empty($user['IsAdmin']);

                $defaultRedirect = $_SESSION['is_admin']
                    ? BASE_URL . '/admin/orders.php'
                    : BASE_URL . '/public/index.php';
                $candidate = $_SESSION['login_redirect'] ?? '';
                unset($_SESSION['login_redirect']);
                // Only allow redirects back into this application.
                $redirect = (is_string($candidate) && strpos($candidate, BASE_URL . '/') === 0 && strpos($candidate, '//') !== 0)
                    ? $candidate
                    : $defaultRedirect;

                    header('Location: ' . $redirect);
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('SigmaBuys login database error: ' . $e->getMessage());
            $errors[] = 'We could not reach the account database. Please try again in a moment. If the problem continues, contact the store administrator.';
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
<title>Sign in | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/css/auth-polish.css">
</head>
<body class="auth-body">
<a class="auth-skip-link" href="#loginForm">Skip to sign in form</a>
<main class="auth-page">
    <section class="auth-brand" aria-label="SigmaBuys introduction">
        <a class="auth-brand-logo" href="<?= htmlspecialchars(BASE_URL) ?>/public/index.php" aria-label="SigmaBuys home">
            <span class="auth-logo-mark"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
            <span>Sigma<span>Buys</span></span>
        </a>
        <div class="auth-brand-copy">
            <span class="auth-eyebrow">MADE FOR MAKERS</span>
            <h1>Good to have you back.</h1>
            <p>Sign in to keep your projects moving. Your orders, saved details and shopping journey are all in one place.</p>
            <ul class="auth-benefits">
                <li><i class="fa-solid fa-box" aria-hidden="true"></i><span><strong>Order updates</strong><small>See the latest status of every purchase.</small></span></li>
                <li><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i><span><strong>Your shopping, together</strong><small>Pick up where you left off.</small></span></li>
                <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span><strong>Protected account</strong><small>Your sign-in details stay private.</small></span></li>
            </ul>
        </div>
        <p class="auth-brand-foot">&copy; <?= date('Y') ?> SigmaBuys. Built for curious minds and creative hands.</p>
    </section>

    <section class="auth-form-panel" aria-labelledby="loginTitle">
        <div class="auth-card">
            <a href="<?= htmlspecialchars(BASE_URL) ?>/public/index.php" class="auth-back-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to store</a>
            <div class="auth-mobile-brand"><span class="auth-logo-mark"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span> SigmaBuys</div>
            <div class="auth-card-top">
                <span class="auth-eyebrow">WELCOME BACK</span>
                <h1 id="loginTitle">Sign in to your account</h1>
                <p>Enter the email and password linked to your SigmaBuys account.</p>
            </div>

            <?php if ($justRegistered): ?>
                <div class="auth-notice" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>Your account was created. Sign in below to continue.</span></div>
            <?php elseif ($fromCheckout): ?>
                <div class="auth-notice" role="status"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i><span>Sign in to continue securely with your checkout.</span></div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="auth-errors" role="alert" aria-live="assertive" tabindex="-1">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <div><strong>We couldn't sign you in</strong><ul><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/auth/login.php" id="loginForm" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <div class="auth-field">
                    <label for="email">Email address</label>
                    <div class="auth-input-wrap">
                        <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" required aria-describedby="emailHint">
                    </div>
                    <small id="emailHint">Use the email address you registered with.</small>
                </div>
                <div class="auth-field">
                    <div class="auth-label-row"><label for="password">Password</label><a href="<?= htmlspecialchars(BASE_URL) ?>/auth/forgot_password.php">Forgot password?</a></div>
                    <div class="auth-input-wrap has-toggle">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" class="auth-password-toggle" id="togglePassword" aria-label="Show password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button type="submit" class="auth-submit"><span>Sign in</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>

            <div class="auth-divider"><span>NEW TO SIGMABUYS?</span></div>
            <p class="auth-alt">Don't have an account? <a href="<?= htmlspecialchars(BASE_URL) ?>/auth/register.php<?= $fromCheckout ? '?checkout=1' : '' ?>">Create an account</a></p>
            <p class="auth-secure-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> Your connection is protected. We never display your password.</p>
        </div>
    </section>
</main>
<script>
(() => {
    const toggle = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    if (!toggle || !password) return;
    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.innerHTML = show ? '<i class="fa-regular fa-eye-slash" aria-hidden="true"></i>' : '<i class="fa-regular fa-eye" aria-hidden="true"></i>';
    });
    const error = document.querySelector('.auth-errors');
    if (error) error.focus();
})();
</script>
</body>
</html>
