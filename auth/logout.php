<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

// Fallback so this page still works even if config.php doesn't define BASE_URL yet.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/umair/sigmabuys');
}

unset($_SESSION['is_admin']);
log_user_out();

$redirectUrl = BASE_URL . '/auth/login.php';
$homeUrl = BASE_URL . '/public/index.php';
$redirectSeconds = 4;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="<?= $redirectSeconds ?>;url=<?= htmlspecialchars($redirectUrl) ?>">
<title>Logged Out | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">
<style>
* { box-sizing: border-box; }

body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background:
        linear-gradient(160deg, rgba(15, 40, 25, 0.9), rgba(15, 25, 20, 0.94)),
        url("/umair/sigmabuys/assets/images/product3.jpg");
    background-size: cover;
    background-position: center;
    padding: 20px;
}

.logout-card {
    width: 100%;
    max-width: 420px;
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 25px 60px rgba(0,0,0,0.35);
    padding: 48px 36px;
    text-align: center;
}

.logout-icon {
    width: 78px;
    height: 78px;
    margin: 0 auto 24px;
    border-radius: 50%;
    background: #eaf7ee;
    color: var(--forest);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    animation: pop 0.4s ease;
}

@keyframes pop {
    from { transform: scale(0.6); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.logout-card h1 {
    font-size: 24px;
    color: var(--ink);
    font-weight: 700;
    margin-bottom: 10px;
}

.logout-card p {
    color: var(--ink-soft);
    font-size: 14.5px;
    line-height: 1.6;
    margin-bottom: 8px;
}

.logout-redirect-note {
    font-size: 13px;
    color: #a9b3ad;
    margin-bottom: 26px;
}

.logout-redirect-note span {
    font-weight: 700;
    color: var(--forest);
}

.logout-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.logout-btn-primary {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px;
    background: var(--forest);
    color: #fff;
    border-radius: 40px;
    font-weight: 600;
    font-size: 14.5px;
    transition: 0.25s;
}

.logout-btn-primary:hover {
    background: var(--forest-deep);
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(39, 174, 96, 0.25);
}

.logout-btn-secondary {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px;
    background: #fff;
    border: 1.5px solid #e2e6e3;
    color: var(--ink);
    border-radius: 40px;
    font-weight: 600;
    font-size: 14.5px;
    transition: 0.25s;
}

.logout-btn-secondary:hover {
    border-color: var(--forest);
    color: var(--forest);
}

.progress-track {
    width: 100%;
    height: 4px;
    background: #eef1ee;
    border-radius: 4px;
    overflow: hidden;
    margin: 22px 0 0;
}

.progress-fill {
    height: 100%;
    width: 100%;
    background: var(--forest);
    border-radius: 4px;
    transform-origin: left;
    animation: shrink <?= $redirectSeconds ?>s linear forwards;
}

@keyframes shrink {
    from { transform: scaleX(1); }
    to { transform: scaleX(0); }
}

@media (max-width: 480px) {
    .logout-card { padding: 36px 24px; border-radius: 14px; }
    .logout-card h1 { font-size: 21px; }
    .logout-icon { width: 66px; height: 66px; font-size: 26px; }
}
</style>
</head>
<body>

<div class="logout-card">
    <div class="logout-icon"><i class="fa-solid fa-check"></i></div>
    <h1>You've been logged out</h1>
    <p>Thanks for stopping by SigmaBuys. Your session has ended safely.</p>
    <p class="logout-redirect-note">Redirecting to login in <span id="countdown"><?= $redirectSeconds ?></span>s…</p>

    <div class="logout-actions">
        <a href="<?= htmlspecialchars($redirectUrl) ?>" class="logout-btn-primary">
            <i class="fa-solid fa-right-to-bracket"></i> Log In Again
        </a>
        <a href="<?= htmlspecialchars($homeUrl) ?>" class="logout-btn-secondary">
            <i class="fa-solid fa-house"></i> Back to Home
        </a>
    </div>

    <div class="progress-track"><div class="progress-fill"></div></div>
</div>

<script>
let seconds = <?= $redirectSeconds ?>;
const countdownEl = document.getElementById('countdown');
const timer = setInterval(() => {
    seconds -= 1;
    if (countdownEl) countdownEl.textContent = Math.max(seconds, 0);
    if (seconds <= 0) clearInterval(timer);
}, 1000);
</script>

</body>
</html>