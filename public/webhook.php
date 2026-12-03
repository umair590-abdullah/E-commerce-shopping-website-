<?php
/**
 * webhook.php
 * ------------------------------------------------------------------
 * Stripe webhook endpoint (H-03).
 *
 * The rest of this app confirms a payment "in the moment" — the browser
 * tells checkout.php a PaymentIntent ID and checkout.php asks Stripe if
 * it succeeded. Stripe's own guidance is that this is a reasonable UX
 * step but should NEVER be the only source of truth: a dropped
 * connection, a closed tab on the 3-D Secure screen, or an order INSERT
 * failing after a successful charge (see the old C-05 bug) all leave a
 * charge with no order and nobody finding out.
 *
 * This endpoint independently reconciles payment_intent.succeeded events
 * against the Orders table:
 *   - If a matching Order already exists (checkout.php's normal flow
 *     completed) → nothing to do, this is just a confirmation.
 *   - If NO matching Order exists → the customer's card was charged but
 *     the order was never recorded. That is an orphan charge and gets
 *     written loudly to the error log / AuditLog so an operator can find
 *     it and manually complete or refund it. Auto-refunding is left as a
 *     deliberate operator decision rather than done silently here.
 *
 * SETUP REQUIRED before this endpoint is useful in production:
 *   1. In the Stripe Dashboard, add an endpoint pointing at
 *      https://yourdomain.com/public/webhook.php listening for at least
 *      the payment_intent.succeeded event.
 *   2. Copy the "Signing secret" Stripe gives you and set it as the
 *      STRIPE_WEBHOOK_SECRET environment variable (see config.php /
 *      config.local.php.example) — without it this endpoint will refuse
 *      every request, by design, rather than trust unverified input.
 * ------------------------------------------------------------------
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

header('Content-Type: application/json');

$payload   = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
$webhookSecret = getenv('STRIPE_WEBHOOK_SECRET') ?: '';

if ($webhookSecret === '') {
    error_log('webhook.php: STRIPE_WEBHOOK_SECRET is not configured — refusing all webhook events.');
    http_response_code(500);
    echo json_encode(['error' => 'Webhook not configured']);
    exit;
}

if (!stripe_verify_webhook_signature($payload, $sigHeader, $webhookSecret)) {
    error_log('webhook.php: signature verification failed');
    http_response_code(400);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

$event = json_decode($payload, true);
if (json_last_error() !== JSON_ERROR_NONE || !isset($event['type'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Malformed payload']);
    exit;
}

if ($event['type'] === 'payment_intent.succeeded') {
    $intent = $event['data']['object'] ?? [];
    $paymentIntentId = $intent['id'] ?? null;

    if ($paymentIntentId) {
        $stmt = $conn->prepare('SELECT OrderID FROM Orders WHERE StripePaymentID = :pid');
        $stmt->execute([':pid' => $paymentIntentId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            // Orphan charge: Stripe confirms money moved, but no order exists.
            error_log('ORPHAN CHARGE (webhook): PaymentIntent ' . $paymentIntentId
                . ' succeeded with no matching Order. Amount received: '
                . ($intent['amount_received'] ?? '?') . ' ' . ($intent['currency'] ?? '?')
                . '. Metadata: ' . json_encode($intent['metadata'] ?? []));

            audit_log($conn, null, 'payment.orphan_charge_detected', 'StripePaymentIntent', $paymentIntentId, null, [
                'amount_received' => $intent['amount_received'] ?? null,
                'currency'        => $intent['currency'] ?? null,
                'metadata'        => $intent['metadata'] ?? null,
            ]);
        }
    }
}

http_response_code(200);
echo json_encode(['received' => true]);
