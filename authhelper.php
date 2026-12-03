<?php

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function current_user_name(): ?string {
    return $_SESSION['user_name'] ?? null;
}

function current_user_email(): ?string {
    return $_SESSION['user_email'] ?? null;
}

/** True if the current session belongs to a logged-in admin/staff user. */
function is_admin(): bool {
    return is_logged_in() && !empty($_SESSION['is_admin']);
}

/** Log a verified user in (called by auth/login.php after password_verify). */
function log_user_in(int $userId, string $fullName, string $email): void {
    session_regenerate_id(true);
    $_SESSION['user_id']    = $userId;
    $_SESSION['user_name']  = $fullName;
    $_SESSION['user_email'] = $email;
}

function log_user_out(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Gate a page behind login. If not logged in, remembers where the user
 * was headed and sends them to the login page.
 */
function require_login(string $redirectToUrl): void {
    if (!is_logged_in()) {
        $_SESSION['login_redirect'] = $redirectToUrl;
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Guard for admin-only pages. Non-admins are bounced to the login page
 * (or given a 403 if they're logged in as a regular customer).
 * 
 * FIX: Uses BASE_URL constant instead of hardcoded path
 */
function require_admin(): void {
    if (!is_logged_in()) {
        $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'] ?? BASE_URL . '/admin/orders.php';
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
    if (empty($_SESSION['is_admin'])) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Access Denied</title></head>
        <body style="font-family:sans-serif;text-align:center;padding:80px 20px;">
        <h1>403 — Access Denied</h1>
        <p>This area is restricted to SigmaBuys staff.</p>
        <a href="' . BASE_URL . '/public/index.php">Return to store</a>
        </body></html>';
        exit;
    }
}

/**
 * Admin accounts manage orders — they don't shop or place them. Call this
 * at the top of any customer-only page (cart, checkout, profile/order
 * history) right after authhelper.php is required. Non-admins pass
 * straight through; logged-in admins get bounced to the admin panel.
 * Browsing pages (shop, product, about, contact) are intentionally left
 * open to admins via the "View Store" sidebar link.
 * 
 * FIX: Uses BASE_URL constant instead of hardcoded path
 */
function block_admin_from_customer_area(): void {
    if (is_logged_in() && is_admin()) {
        header('Location: ' . BASE_URL . '/admin/orders.php');
        exit;
    }
}

/**
 * Same restriction as block_admin_from_customer_area(), but for JSON/AJAX
 * endpoints (e.g. cart_action.php) where a redirect can't be followed.
 * Returns a JSON error and stops execution instead.
 */
function block_admin_from_customer_ajax(): void {
    if (is_logged_in() && is_admin()) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Admin accounts cannot shop. Use the admin panel to manage orders.']);
        exit;
    }
}

/**
 * ============================================================
 *  CSRF PROTECTION
 * ============================================================
 * One random token per session. Every state-changing form (login,
 * register, checkout, cart actions, admin status updates) must submit
 * this token back to us — either as a POST field named "csrf_token" or
 * an "X-CSRF-Token" header for AJAX/fetch calls. Requests without a
 * valid, matching token are rejected before any DB write happens.
 */

/** Get (and lazily create) this session's CSRF token. Safe to call from HTML forms/JS. */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Convenience for embedding the token as a hidden form field. */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/** True if the given token matches this session's token (constant-time compare). */
function csrf_verify(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Pull a submitted token from POST body or the X-CSRF-Token header. */
function csrf_token_from_request(): ?string {
    return $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
}

/**
 * Gate a normal (HTML-rendering) POST handler behind a valid CSRF token.
 * Renders a plain error page and stops execution if the token is missing
 * or wrong — this only ever happens for forged/replayed/expired submissions.
 */
function require_csrf(): void {
    if (!csrf_verify(csrf_token_from_request())) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Session Expired</title></head>
        <body style="font-family:sans-serif;text-align:center;padding:80px 20px;">
        <h1>Your session expired</h1>
        <p>Please go back, refresh the page, and try again.</p>
        </body></html>';
        exit;
    }
}

/**
 * Gate a JSON/AJAX POST handler (e.g. cart_action.php, orderstatus.php)
 * behind a valid CSRF token. Returns a JSON error instead of HTML.
 */
function require_csrf_ajax(): void {
    if (!csrf_verify(csrf_token_from_request())) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Your session expired. Please refresh the page and try again.']);
        exit;
    }
}


/** Require a signed-in customer, never a guest or admin. */
function require_customer(string $redirectToUrl = ''): void {

    if (!is_logged_in()) {

        $_SESSION['login_redirect'] =
            $redirectToUrl !== ''
            ? $redirectToUrl
            : ($_SERVER['REQUEST_URI'] ?? BASE_URL . '/public/shop.php');

        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }

    if (is_admin()) {

        http_response_code(403);

        echo '<!doctype html>
        <html lang="en">
        <meta charset="utf-8">
        <title>Customer access only</title>
        <body style="font-family:system-ui;text-align:center;padding:4rem">
        <h1>Customer account required</h1>
        <p>Administrator accounts cannot use shopping tools.</p>
        <a href="' . BASE_URL . '/admin/orders.php">
        Return to admin panel</a>
        </body></html>';

        exit;
    }
}

/** JSON guard for customer-only AJAX endpoints. */
function require_customer_ajax(): void {

    header('Content-Type: application/json; charset=utf-8');

    if (!is_logged_in()) {

        http_response_code(401);

        echo json_encode([
            'success'=>false,
            'error'=>'Please sign in with a customer account to continue.',
            'login'=>BASE_URL . '/auth/login.php'
        ]);

        exit;
    }

    if (is_admin()) {

        http_response_code(403);

        echo json_encode([
            'success'=>false,
            'error'=>'Administrator accounts cannot use cart, wishlist or comparison features.'
        ]);

        exit;
    }
}
