
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

require_customer();

/*
|--------------------------------------------------------------------------
| Load cart data using the actual carthelper.php functions
|--------------------------------------------------------------------------
*/
$cartItems = cart_items($products);
$subtotal = cart_subtotal($products);
$cartCount = cart_count();

$freeShippingThreshold = 50;
$shipping = ($subtotal > 0 && $subtotal < $freeShippingThreshold) ? 6.99 : 0;
$total = $subtotal + $shipping;

function cart_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Your Cart | SigmaBuys</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/cart.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">

<style>
.cart-page-wrapper {
    max-width: 1200px;
    margin: 35px auto 70px;
    padding: 0 22px;
}

.cart-page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.cart-page-heading h1 {
    color: #173d2c;
    font-size: 30px;
    margin: 0;
}

.cart-page-heading p {
    color: #718078;
    margin-top: 7px;
}

.continue-shopping {
    color: #24543b;
    text-decoration: none;
    font-weight: 600;
}

.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 24px;
    align-items: start;
}

.cart-items-panel,
.cart-summary {
    background: #fff;
    border: 1px solid #e2e9e3;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(20,45,29,.06);
}

.cart-items-panel {
    padding: 20px;
}

.cart-item {
    display: grid;
    grid-template-columns: 105px minmax(0,1fr) auto;
    gap: 18px;
    align-items: center;
    padding: 18px 0;
    border-bottom: 1px solid #edf0ed;
}

.cart-item:first-child {
    padding-top: 0;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-item-image {
    width: 105px;
    height: 105px;
    object-fit: contain;
    background: #f6f8f6;
    border-radius: 12px;
}

.cart-item h3 {
    color: #24392c;
    font-size: 16px;
    margin: 0 0 6px;
}

.cart-item a {
    color: inherit;
    text-decoration: none;
}

.cart-item a:hover {
    color: #27834c;
}

.cart-category {
    display: block;
    color: #718078;
    font-size: 12px;
    margin-bottom: 5px;
}

.cart-unit-price {
    color: #557061;
    font-size: 14px;
}

.cart-controls {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 12px;
}

.quantity-control {
    display: inline-flex;
    align-items: center;
    border: 1px solid #dce5de;
    border-radius: 9px;
    overflow: hidden;
}

.quantity-control button {
    width: 34px;
    height: 34px;
    border: 0;
    background: #f4f7f4;
    color: #173d2c;
    cursor: pointer;
    font-size: 18px;
}

.quantity-control button:hover {
    background: #e4eee6;
}

.quantity-control input {
    width: 45px;
    height: 34px;
    border: 0;
    text-align: center;
    font: inherit;
    outline: none;
}

.remove-cart-item {
    border: 0;
    background: transparent;
    color: #bd4550;
    cursor: pointer;
    padding: 7px;
    font: inherit;
}

.remove-cart-item:hover {
    color: #8e1725;
}

.cart-line-total {
    color: #173d2c;
    font-weight: 700;
    white-space: nowrap;
}

.cart-summary {
    padding: 23px;
    position: sticky;
    top: 20px;
}

.cart-summary h2 {
    color: #173d2c;
    font-size: 20px;
    margin: 0 0 18px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 0;
    color: #65746a;
    font-size: 14px;
}

.summary-row strong {
    color: #24392c;
}

.summary-total {
    border-top: 1px solid #e7ece8;
    margin-top: 10px;
    padding-top: 17px;
    color: #173d2c;
    font-size: 18px;
    font-weight: 700;
}

.shipping-message {
    margin-top: 15px;
    padding: 12px;
    border-radius: 9px;
    background: #f2f8f3;
    color: #45654f;
    font-size: 12px;
    line-height: 1.6;
}

.shipping-progress {
    height: 7px;
    background: #e5eee7;
    border-radius: 10px;
    margin-top: 10px;
    overflow: hidden;
}

.shipping-progress-fill {
    height: 100%;
    width: 0;
    background: #27834c;
    transition: width .25s ease;
}

.checkout-button {
    display: block;
    width: 100%;
    margin-top: 20px;
    padding: 13px 18px;
    border: 0;
    border-radius: 10px;
    background: #173d2c;
    color: white;
    text-align: center;
    text-decoration: none;
    font: inherit;
    font-weight: 600;
    cursor: pointer;
}

.checkout-button:hover {
    background: #24543b;
}

.empty-cart {
    text-align: center;
    padding: 65px 20px;
    background: #f6f8f6;
    border-radius: 15px;
}

.empty-cart i {
    font-size: 45px;
    color: #8b9a90;
}

.empty-cart h2 {
    color: #173d2c;
    margin: 15px 0 8px;
}

.empty-cart p {
    color: #718078;
}

.empty-cart a {
    display: inline-block;
    margin-top: 18px;
    padding: 12px 24px;
    background: #173d2c;
    color: white;
    text-decoration: none;
    border-radius: 9px;
}

.cart-alert {
    display: none;
    margin-bottom: 16px;
    padding: 12px 15px;
    background: #fff0ef;
    color: #a83232;
    border-radius: 9px;
}

.cart-alert.show {
    display: block;
}

button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

@media(max-width: 850px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }

    .cart-summary {
        position: static;
    }
}

@media(max-width: 520px) {
    .cart-page-wrapper {
        padding: 0 13px;
    }

    .cart-item {
        grid-template-columns: 75px minmax(0,1fr);
        gap: 12px;
    }

    .cart-item-image {
        width: 75px;
        height: 75px;
    }

    .cart-item-end {
        grid-column: 2;
    }

    .cart-page-heading h1 {
        font-size: 25px;
    }
}
</style>
</head>

<body>

<a href="#cartMain" class="skip-link">Skip to cart</a>

<header>
    <div class="top-header">
        <div class="logo">
            <h2>SigmaBuys</h2>
        </div>

        <div class="header-icons">
            <a href="<?= BASE_URL ?>/public/shop.php">
                <i class="fa-solid fa-store"></i> Shop
            </a>

            <a href="<?= BASE_URL ?>/public/wishlist.php">
                <i class="fa-regular fa-heart"></i> Wishlist
            </a>

            <a href="<?= BASE_URL ?>/public/messages.php">
                <i class="fa-regular fa-comments"></i> Messages
            </a>

            <a href="<?= BASE_URL ?>/public/cart.php">
                <i class="fa-solid fa-cart-shopping"></i>
                Cart (<span id="cartCount"><?= $cartCount ?></span>)
            </a>

            <a href="<?= BASE_URL ?>/auth/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>

        <button class="hamburger" id="hamburgerBtn"
                type="button" aria-label="Toggle menu"
                aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </div>

    <nav>
        <div class="container">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>
    </nav>
</header>

<main class="cart-page-wrapper" id="cartMain">

    <div class="cart-page-heading">
        <div>
            <h1>My Shopping Cart</h1>
            <p>
                <?= $cartCount ?>
                item<?= $cartCount === 1 ? '' : 's' ?>
                in your cart.
            </p>
        </div>

        <a href="shop.php" class="continue-shopping">
            <i class="fa-solid fa-arrow-left"></i>
            Continue shopping
        </a>
    </div>

    <div id="cartAlert" class="cart-alert" role="alert"></div>

    <?php if (empty($cartItems)): ?>

        <section class="empty-cart">
            <i class="fa-solid fa-cart-shopping"></i>
            <h2>Your cart is empty</h2>
            <p>Browse our products and add your favourites to your cart.</p>

            <a href="shop.php">Explore Products</a>
        </section>

    <?php else: ?>

        <div class="cart-layout">

            <section class="cart-items-panel" id="cartItemsPanel"
                     aria-label="Shopping cart products">

                <?php foreach ($cartItems as $item): ?>

                    <article class="cart-item"
                             data-id="<?= (int)$item['id'] ?>"
                             data-price="<?= (float)$item['price'] ?>">

                        <img
                            class="cart-item-image"
                            src="<?= cart_escape($item['image']) ?>"
                            alt="<?= cart_escape($item['name']) ?>"
                        >

                        <div class="cart-item-details">

                            <span class="cart-category">
                                <?= cart_escape($item['category']) ?>
                            </span>

                            <h3>
                                <a href="product.php?id=<?= (int)$item['id'] ?>">
                                    <?= cart_escape($item['name']) ?>
                                </a>
                            </h3>

                            <div class="cart-unit-price">
                                $<?= number_format((float)$item['price'], 2) ?> each
                            </div>

                            <div class="cart-controls">

                                <div class="quantity-control">
                                    <button type="button"
                                            data-action="minus"
                                            aria-label="Decrease quantity">
                                        −
                                    </button>

                                    <input
                                        type="number"
                                        class="quantity-input"
                                        min="1"
                                        max="99"
                                        value="<?= (int)$item['qty'] ?>"
                                        aria-label="Product quantity"
                                    >

                                    <button type="button"
                                            data-action="plus"
                                            aria-label="Increase quantity">
                                        +
                                    </button>
                                </div>

                                <button type="button"
                                        class="remove-cart-item"
                                        data-action="remove">
                                    <i class="fa-regular fa-trash-can"></i>
                                    Remove
                                </button>

                            </div>
                        </div>

                        <div class="cart-item-end">
                            <div class="cart-line-total">
                                $<?= number_format((float)$item['line_total'], 2) ?>
                            </div>
                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

            <aside class="cart-summary">

                <h2>Order Summary</h2>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong id="summarySubtotal">
                        $<?= number_format($subtotal, 2) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span>Shipping</span>
                    <strong id="summaryShipping">
                        <?= $shipping > 0 ? '$' . number_format($shipping, 2) : 'Free' ?>
                    </strong>
                </div>

                <div class="summary-row summary-total">
                    <span>Total</span>
                    <strong id="summaryTotal">
                        $<?= number_format($total, 2) ?>
                    </strong>
                </div>

                <div class="shipping-message" id="shippingNote">
                    <?php if ($subtotal >= $freeShippingThreshold): ?>
                        <i class="fa-solid fa-circle-check"></i>
                        You have unlocked free shipping!
                    <?php else: ?>
                        <i class="fa-solid fa-truck-fast"></i>
                        Add $<?= number_format($freeShippingThreshold - $subtotal, 2) ?>
                        more to unlock free shipping.
                    <?php endif; ?>

                    <div class="shipping-progress">
                        <div class="shipping-progress-fill"
                             id="shippingBarFill"
                             style="width:<?= min(100, ($subtotal / $freeShippingThreshold) * 100) ?>%">
                        </div>
                    </div>
                </div>

                <a href="checkout.php" class="checkout-button"
                   id="checkoutButton">
                    Proceed to Checkout
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <a href="shop.php" class="continue-shopping"
                   style="display:inline-block;margin-top:18px">
                    Continue shopping
                </a>

            </aside>

        </div>

    <?php endif; ?>

</main>

<script>
const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
const FREE_SHIPPING_THRESHOLD = <?= json_encode($freeShippingThreshold) ?>;
const SHIPPING_COST = 6.99;

const alertBox = document.getElementById('cartAlert');

function showCartAlert(message) {
    alertBox.textContent = message;
    alertBox.classList.add('show');
}

function hideCartAlert() {
    alertBox.textContent = '';
    alertBox.classList.remove('show');
}

function money(amount) {
    return '$' + Number(amount).toFixed(2);
}

/*
|--------------------------------------------------------------------------
| Send cart actions to the PHP endpoint
|--------------------------------------------------------------------------
*/
async function sendCartAction(action, id, qty = 1) {

    const response = await fetch('cart_action.php', {
        method: 'POST',

        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },

        body: new URLSearchParams({
            action: action,
            id: id,
            qty: qty,
            csrf_token: CSRF_TOKEN
        })
    });

    const data = await response.json();

    if (!response.ok || !data.success) {
        throw new Error(data.error || 'Cart operation failed.');
    }

    return data;
}

/*
|--------------------------------------------------------------------------
| Update header cart count
|--------------------------------------------------------------------------
*/
function updateHeaderCount(count) {

    const countElement = document.getElementById('cartCount');

    if (countElement) {
        countElement.textContent = count;
    }
}

/*
|--------------------------------------------------------------------------
| Recalculate visible totals
|--------------------------------------------------------------------------
*/
function updateSummary() {

    const rows = document.querySelectorAll('.cart-item');

    let subtotal = 0;
    let count = 0;

    rows.forEach(row => {

        const price = Number(row.dataset.price);
        const input = row.querySelector('.quantity-input');

        const qty = Math.max(
            1,
            Math.min(99, Number(input.value) || 1)
        );

        const lineTotal = price * qty;

        row.querySelector('.cart-line-total').textContent =
            money(lineTotal);

        subtotal += lineTotal;
        count += qty;
    });

    const shipping =
        subtotal > 0 && subtotal < FREE_SHIPPING_THRESHOLD
            ? SHIPPING_COST
            : 0;

    const total = subtotal + shipping;

    document.getElementById('summarySubtotal').textContent =
        money(subtotal);

    document.getElementById('summaryShipping').textContent =
        shipping > 0 ? money(shipping) : 'Free';

    document.getElementById('summaryTotal').textContent =
        money(total);

    updateHeaderCount(count);

    const progress = document.getElementById('shippingBarFill');

    if (progress) {
        progress.style.width =
            Math.min(100, subtotal / FREE_SHIPPING_THRESHOLD * 100) + '%';
    }

    const note = document.getElementById('shippingNote');

    if (note) {

        if (subtotal >= FREE_SHIPPING_THRESHOLD) {

            note.innerHTML =
                '<i class="fa-solid fa-circle-check"></i> ' +
                'You have unlocked free shipping!';

        } else if (subtotal > 0) {

            note.innerHTML =
                '<i class="fa-solid fa-truck-fast"></i> ' +
                'Add ' +
                money(FREE_SHIPPING_THRESHOLD - subtotal) +
                ' more to unlock free shipping.';

        } else {

            note.textContent =
                'Add products to your cart to continue.';
        }

        if (progress) {
            note.appendChild(progress.parentElement);
        }
    }

    if (rows.length === 0) {
        window.location.reload();
    }
}

/*
|--------------------------------------------------------------------------
| Bind quantity and remove controls
|--------------------------------------------------------------------------
*/
document.querySelectorAll('.cart-item').forEach(row => {

    const productId = row.dataset.id;
    const quantityInput = row.querySelector('.quantity-input');

    async function changeQuantity(newQuantity) {

        hideCartAlert();

        const qty = Math.max(
            1,
            Math.min(99, Number(newQuantity) || 1)
        );

        quantityInput.value = qty;

        row.querySelectorAll('button').forEach(button => {
            button.disabled = true;
        });

        try {

            await sendCartAction('update', productId, qty);

            window.location.reload();

        } catch (error) {

            showCartAlert(error.message);

            row.querySelectorAll('button').forEach(button => {
                button.disabled = false;
            });
        }
    }

    row.querySelector('[data-action="minus"]')
        .addEventListener('click', () => {
            changeQuantity(Number(quantityInput.value) - 1);
        });

    row.querySelector('[data-action="plus"]')
        .addEventListener('click', () => {
            changeQuantity(Number(quantityInput.value) + 1);
        });

    quantityInput.addEventListener('change', () => {
        changeQuantity(quantityInput.value);
    });

    row.querySelector('[data-action="remove"]')
        .addEventListener('click', async () => {

            if (!confirm('Are you sure you want to remove this product?')) {
                return;
            }

            hideCartAlert();

            try {

                await sendCartAction('remove', productId);

                row.remove();

                updateSummary();

            } catch (error) {

                showCartAlert(error.message);
            }
        });
});

/*
|--------------------------------------------------------------------------
| Mobile navigation
|--------------------------------------------------------------------------
*/
const hamburger = document.getElementById('hamburgerBtn');

if (hamburger) {
    hamburger.addEventListener('click', () => {

        const header = document.querySelector('header');

        const expanded =
            hamburger.getAttribute('aria-expanded') === 'true';

        hamburger.setAttribute(
            'aria-expanded',
            String(!expanded)
        );

        hamburger.classList.toggle('active');

        if (header) {
            header.classList.toggle('menu-open');
        }
    });
}
</script>

</body>
</html>
