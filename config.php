<?php
/**
 * Core config: environment flag, error handling, secure session setup,
 * and the database connection.
 *
 * IMPORTANT: set APP_ENV to 'production' before this goes live on a real
 * server. In production, PHP errors are logged (not shown to visitors),
 * which prevents leaking file paths / stack traces to attackers.
 */

// ---------------------------------------------------------------
// Local-only environment overrides (never committed to git)
// ---------------------------------------------------------------
// If a config.local.php file exists next to this one, load it first so it
// can putenv() machine-specific / secret values (DB_HOST, DB_NAME,
// DB_USER, DB_PASSWORD, STRIPE_PUBLISHABLE_KEY, STRIPE_SECRET_KEY,
// APP_BASE_URL, APP_ENV) before anything below reads them with getenv().
// Add config.local.php to .gitignore. Example contents:
//
//   <?php
//   putenv('DB_HOST=127.0.0.1');
//   putenv('DB_NAME=sigmabuys');
//   putenv('STRIPE_PUBLISHABLE_KEY=pk_test_xxx');
//   putenv('STRIPE_SECRET_KEY=sk_test_xxx');
//
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

define('APP_ENV', getenv('APP_ENV') ?: 'development'); // change to 'production' when live

// ---------------------------------------------------------------
// Base URL
// ---------------------------------------------------------------
// Single place to change if the app ever moves to a different
// subfolder or domain root. Every hardcoded "/umair/sigmabuys/..."
// path elsewhere in the app should be replaced with BASE_URL.
define('BASE_URL', getenv('APP_BASE_URL') ?: '/umair/sigmabuys');

// ---------------------------------------------------------------
// Stripe Payment Gateway Keys
// ---------------------------------------------------------------
// 1. Log in to https://dashboard.stripe.com/test/apikeys
// 2. Copy your "Publishable key" (pk_test_...) and "Secret key" (sk_test_...)
// 3. Set STRIPE_PUBLISHABLE_KEY / STRIPE_SECRET_KEY via config.local.php's
//    putenv() calls (see above) — NEVER paste real keys into this file.
//    getenv() only takes the variable NAME, e.g. getenv('STRIPE_SECRET_KEY'),
//    not "NAME=value" — that syntax belongs to putenv(), not getenv().
define('STRIPE_PUBLISHABLE_KEY', getenv('STRIPE_PUBLISHABLE_KEY') ?: '');
define('STRIPE_SECRET_KEY',      getenv('STRIPE_SECRET_KEY')      ?: '');

if (STRIPE_PUBLISHABLE_KEY === '' || STRIPE_SECRET_KEY === '') {
    if (APP_ENV === 'production') {
        error_log('Stripe keys are not configured (STRIPE_PUBLISHABLE_KEY / STRIPE_SECRET_KEY env vars missing).');
        http_response_code(503);
        die('Sorry, the site is temporarily unavailable. Please try again shortly.');
    } else {
        // Non-production: keep running so pages that don't touch Stripe still work,
        // but make the missing configuration obvious rather than silently using a
        // real (or fake) key.
        trigger_error('STRIPE_PUBLISHABLE_KEY / STRIPE_SECRET_KEY are not set. Set them as environment variables before testing checkout.', E_USER_WARNING);
    }
}

if (APP_ENV === 'production') {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/php-error.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// ---------------------------------------------------------------
// Secure session configuration (must run BEFORE session_start())
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,            // expires when browser closes
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,     // only send cookie over HTTPS in production
        'httponly' => true,         // JavaScript cannot read the session cookie (mitigates XSS session theft)
        'samesite' => 'Lax',        // mitigates CSRF via cross-site requests
    ]);
    ini_set('session.use_strict_mode', '1'); // rejects uninitialized session IDs
    session_start();
}

// ---------------------------------------------------------------
// Database connection (MySQL / MariaDB via PDO)
// ---------------------------------------------------------------
$dbHost   = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort   = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_NAME') ?: 'sigmabuys';

// XAMPP default: user "root" with an empty password.
$username = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';

try {
    $conn = new PDO(
        "mysql:host=$dbHost;port=$dbPort;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Emulated prepares are required here: several queries reuse the
            // same named placeholder (e.g. :search) more than once, which
            // native MySQL prepared statements do not allow.
            PDO::ATTR_EMULATE_PREPARES   => true,
        ]
    );
    $conn->exec("SET time_zone = '" . date('P') . "'"); // keep NOW() consistent with PHP's date()
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(503);
        die('Sorry, the site is temporarily unavailable. Please try again shortly.');
    }
    die("Database connection failed: " . htmlspecialchars($e->getMessage()) . "<br><br>Make sure MySQL is running in XAMPP and that the database '" . htmlspecialchars($database) . "' exists (import ecommerce_mysql.sql in phpMyAdmin).");
}
