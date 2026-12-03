<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/../stripe_helper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

block_admin_from_customer_area();

/* =========================================================
   LOGIN CHECK
========================================================= */

if (!is_logged_in()) {
    $gateErrors = [];
    $gateEmail = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_email'])) {
        require_csrf();

        $gateEmail = trim($_POST['email'] ?? '');

        if (!filter_var($gateEmail, FILTER_VALIDATE_EMAIL)) {
            $gateErrors[] = 'Please enter a valid email address.';
        } else {
            try {
                $checkStmt = $conn->prepare(
                    'SELECT UserID FROM Users WHERE Email = :email'
                );
                $checkStmt->execute([':email' => $gateEmail]);
                $existingUser = $checkStmt->fetch();

                $_SESSION['login_redirect'] =
                    '/umair/sigmabuys/public/checkout.php';

                $target = $existingUser
                    ? '/umair/sigmabuys/auth/login.php'
                    : '/umair/sigmabuys/auth/register.php';

                header('Location: ' . $target . '?checkout=1&email=' . urlencode($gateEmail));
                exit;

            } catch (PDOException $e) {
                error_log('CHECKOUT EMAIL ERROR: ' . $e->getMessage());
                $gateErrors[] = 'Something went wrong. Please try again.';
            }
        }
    }

    $cartCount = cart_count();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Checkout | SigmaBuys</title>
        <link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">
        <link rel="stylesheet" href="/umair/sigmabuys/assets/css/i18n.css">
        <link rel="stylesheet" href="/umair/sigmabuys/assets/css/chat_widget.css">
        <style>
            .gate-wrap {
                max-width: 460px;
                margin: 70px auto;
                padding: 0 20px;
            }
            .gate-card {
                background: white;
                border-radius: 15px;
                padding: 40px 35px;
                text-align: center;
                box-shadow: 0 10px 30px rgba(0,0,0,.08);
            }
            .gate-card h1 { margin-bottom: 10px; }
            .form-group { margin-bottom: 18px; text-align: left; }
            .form-group label {
                display: block;
                margin-bottom: 6px;
            }
            .form-group input {
                width: 100%;
                padding: 12px;
                border: 1px solid #ddd;
                border-radius: 8px;
            }
            .gate-submit {
                width: 100%;
                padding: 13px;
                background: var(--forest);
                color: white;
                border: none;
                border-radius: 30px;
                cursor: pointer;
            }
            .gate-errors {
                background: #fdecea;
                color: #b42318;
                padding: 14px;
                margin-bottom: 20px;
                border-radius: 8px;
            }
        </style>
    </head>
    <body>

    <div class="gate-wrap">
        <div class="gate-card">
            <h1>Almost there</h1>
            <p>Enter your email to continue to checkout.</p>

            <?php if (!empty($gateErrors)): ?>
                <div class="gate-errors">
                    <?php foreach ($gateErrors as $err): ?>
                        <div><?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="checkout.php">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($gateEmail) ?>"
                        required
                    >
                </div>

                <button type="submit" name="check_email" value="1" class="gate-submit">
                    Continue
                </button>
            </form>
        </div>
    </div>

    </body>
    </html>
    <?php
    exit;
}

/* =========================================================
   CART CALCULATIONS
========================================================= */

$errors = [];
$orderPlaced = false;
$placedOrderId = null;

function getCartTotals(array $products): array {
    $items = cart_items($products);
    $subtotal = cart_subtotal($products);
    $shipping = ($subtotal > 0 && $subtotal < 50) ? 6.99 : 0;
    $total = $subtotal + $shipping;

    return [$items, $subtotal, $shipping, $total];
}

[$cartItems, $subtotal, $shipping, $total] = getCartTotals($products);

/* =========================================================
   PLACE ORDER
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    require_csrf();

    if (empty($cartItems)) {
        $errors[] = 'Your cart is empty.';
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    if ($phone === '') {
        $errors[] = 'Phone number is required.';
    }

    if ($address === '') {
        $errors[] = 'Delivery address is required.';
    }

    if ($city === '') {
        $errors[] = 'City is required.';
    }

    if ($postalCode === '') {
        $errors[] = 'Postal code is required.';
    }

    if (!in_array($paymentMethod, ['cod', 'stripe'], true)) {
        $errors[] = 'Please select a valid payment method.';
    }

    $stripePaymentId = null;

    if ($paymentMethod === 'stripe') {
        $stripePaymentId = trim($_POST['stripe_payment_intent_id'] ?? '');

        if (
            empty($stripePaymentId) ||
            !str_starts_with($stripePaymentId, 'pi_')
        ) {
            $errors[] = 'Payment could not be verified. Please try again.';
        } elseif (function_exists('stripe_get_payment_intent')) {
            try {
                $intent = stripe_get_payment_intent($stripePaymentId);
                $expectedCents = (int) round($total * 100);

                if (
                    !isset($intent['status']) ||
                    $intent['status'] !== 'succeeded'
                ) {
                    $errors[] = 'Payment has not completed successfully.';
                } elseif (
                    isset($intent['amount']) &&
                    (int) $intent['amount'] !== $expectedCents
                ) {
                    $errors[] = 'Payment amount does not match your cart total.';
                }

            } catch (RuntimeException $e) {
                $errors[] = 'We could not verify your Stripe payment.';
            }
        }
    }

    /* =====================================================
       SAVE ORDER IN DATABASE
    ===================================================== */

    if (empty($errors)) {
        try {

            $conn->beginTransaction();

            // Use the canonical column names defined by the repaired MySQL schema.
            $orderSql = '
                INSERT INTO `Orders` (
                    `UserID`, `FullName`, `Phone`, `AddressLine`, `City`,
                    `PostalCode`, `PaymentMethod`, `CardHolderName`, `CardLast4`,
                    `Subtotal`, `ShippingCost`, `Total`, `Status`
                )
                VALUES (
                    :user_id, :full_name, :phone, :address, :city,
                    :postal_code, :payment_method, :card_holder, :card_last4,
                    :subtotal, :shipping, :total, :status
                )
            ';

            $orderStmt = $conn->prepare($orderSql);

            $status = ($paymentMethod === 'cod') ? 'Pending' : 'Paid';

            $orderStmt->execute([
                ':user_id'        => current_user_id(),
                ':full_name'      => $fullName,
                ':phone'          => $phone,
                ':address'        => $address,
                ':city'           => $city,
                ':postal_code'    => $postalCode,
                ':payment_method' => $paymentMethod,
                ':card_holder'    => null,
                ':card_last4'     => null,
                ':subtotal'       => $subtotal,
                ':shipping'       => $shipping,
                ':total'          => $total,
                ':status'         => $status
            ]);

            $orderId = (int) $conn->lastInsertId();

            if ($orderId <= 0) {
                throw new Exception('Could not retrieve the new order ID.');
            }

            /* Save Stripe Payment ID if applicable */

            if ($paymentMethod === 'stripe' && !empty($stripePaymentId)) {
                $stripeSql = '
                    UPDATE `Orders`
                    SET `StripePaymentID` = :payment_id
                    WHERE `OrderID` = :order_id
                ';

                $stripeStmt = $conn->prepare($stripeSql);
                $stripeStmt->execute([
                    ':payment_id' => $stripePaymentId,
                    ':order_id' => $orderId
                ]);
            }

            /* =================================================
               SAVE ORDER ITEMS
            ================================================= */

            $itemSql = '
                INSERT INTO `OrderItems` (
                    `OrderID`,
                    `ProductID`,
                    `ProductName`,
                    `UnitPrice`,
                    `Quantity`,
                    `LineTotal`
                )
                VALUES (
                    :order_id,
                    :product_id,
                    :product_name,
                    :unit_price,
                    :qty,
                    :line_total
                )
            ';

            $itemStmt = $conn->prepare($itemSql);

            foreach ($cartItems as $item) {

                $itemStmt->execute([
                    ':order_id'     => $orderId,
                    ':product_id'   => $item['id'],
                    ':product_name' => $item['name'],
                    ':unit_price'   => $item['price'],
                    ':qty'          => $item['qty'],
                    ':line_total'   => $item['line_total']
                ]);
            }

            /* Complete transaction */

            $conn->commit();

            $_SESSION['cart'] = [];

            $orderPlaced = true;
            $placedOrderId = $orderId;

            [$cartItems, $subtotal, $shipping, $total] =
                getCartTotals($products);

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log('ORDER PLACEMENT ERROR: ' . $e->getMessage());

            $errors[] = 'We could not place your order. Please try again.';
        }
    }
}

$cartCount = cart_count();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout | SigmaBuys</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/cart.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/i18n.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/chat_widget.css">

<script src="https://js.stripe.com/v3/"></script>

<style>

.checkout-layout {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 40px;
    align-items: start;
}

.checkout-form-card,
.cart-summary {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,.06);
    padding: 30px;
}

.checkout-form-card h3 {
    margin-bottom: 18px;
    font-size: 18px;
    color: var(--ink);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-size: 14px;
    font-weight: 500;
    color: var(--ink);
}

.form-group input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
}

.payment-options {
    display: grid;
    gap: 12px;
    margin-bottom: 18px;
}

.payment-option {
    border: 1px solid #ddd;
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
}

.payment-option.active {
    border-color: var(--forest);
    background: #f4faf6;
}

.payment-option input {
    width: auto;
}

.payment-option i {
    font-size: 20px;
    color: var(--forest);
    width: 24px;
    text-align: center;
}

.checkout-errors {
    background: #fdecea;
    border: 1px solid #f5c2c0;
    color: #b42318;
    padding: 14px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.order-success {
    background: #fff;
    border-radius: 15px;
    padding: 60px 30px;
    text-align: center;
}

.order-success i {
    font-size: 60px;
    color: var(--forest);
    margin-bottom: 20px;
}

.place-order-btn {
    width: 100%;
    padding: 14px;
    background: var(--forest);
    color: #fff;
    border: none;
    border-radius: 40px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    margin-top: 10px;
}

.card-fields {
    display: none;
    margin-top: 16px;
}

@media(max-width: 900px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }

    .form-row {
        grid-template-columns: 1fr;
    }
}

</style>
</head>

<body>

<header>

<div class="top-header">

    <div class="logo">
        <h2>SigmaBuys</h2>
    </div>

    <div class="header-icons">

        <span style="font-size:14px;color:var(--ink-soft);">
            <i class="fa-solid fa-circle-user"></i>
            <?= htmlspecialchars(current_user_name()) ?>
        </span>

        <a href="/umair/sigmabuys/auth/logout.php">
            Logout
        </a>

        <a href="/umair/sigmabuys/public/cart.php">
            <i class="fa-solid fa-cart-shopping"></i>
            Cart (<?= $cartCount ?>)
        </a>

        <div id="lang-switcher"></div>

    </div>
</div>

<nav>
    <div class="container">
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="shop.php">Shop</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="support.php">Support</a></li>
        </ul>
    </div>
</nav>

</header>

<section class="page-title cart-page-title">
    <div class="container">
        <h1>Checkout</h1>
        <p>Almost there — confirm your delivery and payment details.</p>
    </div>
</section>

<section class="cart-section">

<div class="container">

<?php if ($orderPlaced): ?>

    <div class="order-success">

        <i class="fa-solid fa-circle-check"></i>

        <h2>Order Placed!</h2>

        <p>
            Your order
            <strong>#<?= $placedOrderId ?></strong>
            has been received and is being processed.
        </p>

        <a href="profile.php" class="btn-primary">
            View My Orders
        </a>

        <a href="shop.php" class="continue-shopping" style="display:block;margin-top:15px;">
            Continue Shopping
        </a>

    </div>

<?php elseif (empty($cartItems)): ?>

    <div class="cart-empty">
        <i class="fa-solid fa-box-open"></i>
        <h3>Your cart is empty</h3>
        <p>Add a few products before checking out.</p>
        <a href="shop.php" class="btn-primary">Browse the Shop</a>
    </div>

<?php else: ?>

    <?php if (!empty($errors)): ?>
        <div class="checkout-errors">
            <?php foreach ($errors as $err): ?>
                <div><?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" class="checkout-layout" novalidate>

        <?= csrf_field() ?>

        <div class="checkout-form-card">

            <h3>
                <i class="fa-solid fa-truck"></i>
                Delivery Details
            </h3>

            <div class="form-group">

                <label for="full_name">Full Name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= htmlspecialchars($_POST['full_name'] ?? current_user_name()) ?>"
                    required
                >

            </div>

            <div class="form-row">

                <div class="form-group">

                    <label for="phone">Phone Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="postal_code">Postal Code</label>

                    <input
                        type="text"
                        id="postal_code"
                        name="postal_code"
                        value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>"
                        required
                    >

                </div>

            </div>

            <div class="form-group">

                <label for="address">Address</label>

                <input
                    type="text"
                    id="address"
                    name="address"
                    value="<?= htmlspecialchars($_POST['address'] ?? '') ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="city">City</label>

                <input
                    type="text"
                    id="city"
                    name="city"
                    value="<?= htmlspecialchars($_POST['city'] ?? '') ?>"
                    required
                >

            </div>

            <h3 style="margin-top:30px;">
                <i class="fa-solid fa-credit-card"></i>
                Payment Method
            </h3>

            <div class="payment-options">

                <label class="payment-option" data-method="cod">

                    <input
                        type="radio"
                        name="payment_method"
                        id="pm_cod"
                        value="cod"
                        <?= (($_POST['payment_method'] ?? 'cod') === 'cod') ? 'checked' : '' ?>
                    >

                    <i class="fa-solid fa-money-bill-wave"></i>

                    <div>
                        <strong>Cash on Delivery</strong>
                        <div style="font-size:13px;color:var(--ink-soft);">
                            Pay with cash when your order arrives
                        </div>
                    </div>

                </label>

                <label class="payment-option" data-method="stripe">

                    <input
                        type="radio"
                        name="payment_method"
                        id="pm_stripe"
                        value="stripe"
                        <?= (($_POST['payment_method'] ?? '') === 'stripe') ? 'checked' : '' ?>
                    >

                    <i class="fa-brands fa-stripe" style="font-size:26px;"></i>

                    <div>
                        <strong>Pay Online (Card)</strong>
                        <div style="font-size:13px;color:var(--ink-soft);">
                            Secure payment via Stripe
                        </div>
                    </div>

                </label>

            </div>

            <input
                type="hidden"
                id="stripe_payment_intent_id"
                name="stripe_payment_intent_id"
                value=""
            >

            <div class="card-fields" id="cardFields">

                <div class="form-group">

                    <label for="stripe-card-element">
                        Card Details
                    </label>

                    <div
                        id="stripe-card-element"
                        style="border:1px solid #ddd;border-radius:9px;padding:13px;"
                    ></div>

                    <div
                        id="stripe-card-errors"
                        style="color:#b42318;font-size:13px;margin-top:8px;"
                    ></div>

                </div>

                <p style="font-size:12px;color:var(--ink-soft);">
                    Secured by Stripe. We never store your card number.
                </p>

            </div>

        </div>

        <aside class="cart-summary">

            <h3>Order Summary</h3>

            <?php foreach ($cartItems as $item): ?>

                <div class="summary-row">

                    <span>
                        <?= htmlspecialchars($item['name']) ?>
                        × <?= (int) $item['qty'] ?>
                    </span>

                    <span>
                        $<?= number_format($item['line_total'], 2) ?>
                    </span>

                </div>

            <?php endforeach; ?>

            <div class="summary-row">
                <span>Subtotal</span>
                <span>$<?= number_format($subtotal, 2) ?></span>
            </div>

            <div class="summary-row">
                <span>Shipping</span>
                <span>
                    <?= $shipping > 0
                        ? '$' . number_format($shipping, 2)
                        : 'Free' ?>
                </span>
            </div>

            <div class="summary-row summary-total">
                <span>Total</span>
                <span>$<?= number_format($total, 2) ?></span>
            </div>

            <button
                type="submit"
                name="place_order"
                value="1"
                class="place-order-btn"
                id="placeOrderBtn"
            >
                <i class="fa-solid fa-lock"></i>
                Place Order
            </button>

            <div class="summary-secure">
                <i class="fa-solid fa-shield-halved"></i>
                Secure checkout, 100% encrypted
            </div>

        </aside>

    </form>

<?php endif; ?>

</div>
</section>

<footer>
    <div class="footer-bottom">
        <p>&copy; 2026 SigmaBuys | All Rights Reserved.</p>
    </div>
</footer>

<script>

/* =========================================================
   STRIPE SETUP
========================================================= */

const STRIPE_PK =
    '<?= defined("STRIPE_PUBLISHABLE_KEY") ? htmlspecialchars(STRIPE_PUBLISHABLE_KEY) : "" ?>';

let stripe = null;
let cardElement = null;

if (
    STRIPE_PK &&
    STRIPE_PK !== '' &&
    !STRIPE_PK.includes('REPLACE')
) {

    stripe = Stripe(STRIPE_PK);

    const elements = stripe.elements();

    cardElement = elements.create('card', {
        hidePostalCode: false
    });

    cardElement.mount('#stripe-card-element');

    cardElement.on('change', ({ error }) => {

        const display = document.getElementById('stripe-card-errors');

        if (display) {
            display.textContent = error ? error.message : '';
        }

    });
}

/* =========================================================
   PAYMENT METHOD TOGGLE
========================================================= */

const paymentOptions = document.querySelectorAll('.payment-option');
const cardFields = document.getElementById('cardFields');

function updatePaymentUI() {

    let selected = 'cod';

    paymentOptions.forEach(option => {

        const input = option.querySelector('input');

        option.classList.toggle('active', input.checked);

        if (input.checked) {
            selected = option.dataset.method;
        }

    });

    if (cardFields) {
        cardFields.style.display =
            selected === 'stripe' ? 'block' : 'none';
    }

}

paymentOptions.forEach(option => {

    option.querySelector('input').addEventListener(
        'change',
        updatePaymentUI
    );

});

updatePaymentUI();

/* =========================================================
   STRIPE FORM SUBMISSION
========================================================= */

const checkoutForm = document.querySelector('form.checkout-layout');
const placeOrderBtn = document.getElementById('placeOrderBtn');

if (checkoutForm) {

    checkoutForm.addEventListener('submit', async function(e) {

        const selected = document.querySelector(
            'input[name="payment_method"]:checked'
        )?.value;

        // Cash on Delivery submits normally.
        if (selected !== 'stripe') {
            return;
        }

        e.preventDefault();

        if (!stripe || !cardElement) {
            alert('Stripe is not configured. Please check config.php.');
            return;
        }

        placeOrderBtn.disabled = true;
        placeOrderBtn.innerHTML = 'Processing...';

        try {

            const csrfInput = document.querySelector(
                'input[name="csrf_token"]'
            );

            if (!csrfInput) {
                throw new Error('CSRF token not found.');
            }

            const response = await fetch('stripe_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    csrf_token: csrfInput.value
                })
            });

            const paymentData = await response.json();

            if (paymentData.error) {
                throw new Error(paymentData.error);
            }

            const result = await stripe.confirmCardPayment(
                paymentData.client_secret,
                {
                    payment_method: {
                        card: cardElement
                    }
                }
            );

            if (result.error) {
                throw new Error(result.error.message);
            }

            document.getElementById(
                'stripe_payment_intent_id'
            ).value = result.paymentIntent.id;

            checkoutForm.submit();

        } catch (error) {

            document.getElementById(
                'stripe-card-errors'
            ).textContent = error.message;

            placeOrderBtn.disabled = false;
            placeOrderBtn.innerHTML =
                '<i class="fa-solid fa-lock"></i> Place Order';

        }

    });

}

</script>

<script src="/umair/sigmabuys/assets/js/i18n.js"></script>
<script src="/umair/sigmabuys/assets/js/translations/en.js"></script>
<script src="/umair/sigmabuys/assets/js/translations/fr.js"></script>
<script src="/umair/sigmabuys/assets/js/translations/es.js"></script>
<script src="/umair/sigmabuys/assets/js/translations/ar.js"></script>
<script src="/umair/sigmabuys/assets/js/translations/ur.js"></script>
<script src="/umair/sigmabuys/assets/js/chat_widget.js"></script>

</body>
</html>