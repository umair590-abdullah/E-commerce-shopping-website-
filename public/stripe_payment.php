<?php
/**
 * stripe_payment.php
 * ------------------------------------------------------------------
 * AJAX endpoint: called by checkout.js to create a PaymentIntent.
 * Returns JSON: { client_secret, payment_intent_id } on success,
 *               { error: "..." } on failure.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/../stripe_helper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

header('Content-Type: application/json');

// Must be a POST AJAX call from a logged-in customer
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_csrf_ajax();
block_admin_from_customer_ajax();

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'You must be logged in to checkout']);
    exit;
}

// Calculate totals from the actual session cart (never trust client-supplied amount)
$cartItems = cart_items($products);
if (empty($cartItems)) {
    http_response_code(400);
    echo json_encode(['error' => 'Your cart is empty']);
    exit;
}

$subtotal = cart_subtotal($products);
$shipping = ($subtotal > 0 && $subtotal < 50) ? 6.99 : 0.0;
$total    = $subtotal + $shipping;

// Stripe requires amount in cents (integer)
$amountCents = (int) round($total * 100);

if ($amountCents < 50) { // Stripe minimum is $0.50
    http_response_code(400);
    echo json_encode(['error' => 'Order total is too small to process online payment']);
    exit;
}

try {
    $intent = stripe_create_payment_intent(
        $amountCents,
        'usd',
        'SigmaBuys order for user #' . current_user_id()
    );

    echo json_encode([
        'client_secret'     => $intent['client_secret'],
        'payment_intent_id' => $intent['id'],
        'amount_cents'      => $amountCents,
    ]);
} catch (RuntimeException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
