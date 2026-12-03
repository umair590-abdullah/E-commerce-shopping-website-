<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

// Fallback so this page still works even if config.php doesn't define BASE_URL yet.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/umair/sigmabuys');
}

require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

$cartCount = cart_count();
$canShop = is_logged_in() && empty($_SESSION['is_admin']);
$isAdmin = is_admin();
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if (!isset($products[$product_id])) {
    // Fallback if ID is invalid
    $product_id = 1; 
}
$product = $products[$product_id];
$isWishlisted = false;
if ($canShop) {
    $conn->exec("CREATE TABLE IF NOT EXISTS Wishlists (
        WishlistID INT AUTO_INCREMENT PRIMARY KEY, UserID INT NOT NULL, ProductID INT NOT NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_wishlist_user_product (UserID, ProductID), INDEX idx_wishlist_user (UserID)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $wishCheck = $conn->prepare('SELECT 1 FROM Wishlists WHERE UserID=? AND ProductID=?');
    $wishCheck->execute([current_user_id(), $product_id]);
    $isWishlisted = (bool)$wishCheck->fetchColumn();
}

$categoryIcons = [
    'Woodworking' => 'fa-hammer',
    'Electronics Kits' => 'fa-microchip',
    'Craft Kits' => 'fa-box-open',
    'Home Decor' => 'fa-lightbulb',
    'Gardening' => 'fa-seedling',
    'Painting' => 'fa-palette',
    'Fashion' => 'fa-shirt',
    'Audio & Headphones' => 'fa-headphones-simple',
    'Laptops' => 'fa-laptop',
];
$categoryIcon = $categoryIcons[$product['category']] ?? 'fa-layer-group';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($product['name']) ?> | Sigma Buys</title>
<meta name="description" content="<?= htmlspecialchars($product['desc_short']) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/product.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">
<script>window.SB_COMPARE_SCOPE = <?= $canShop ? (int)current_user_id() : 0 ?>;</script>
<script src="<?= BASE_URL ?>/assets/js/compare.js"></script>
</head>

<body>

<!--================ HEADER ================-->
<header>

<div class="top-header">

    <div class="logo">
        <h2>SigmaBuys</h2>
    </div>

    <div class="search-bar">
        <input type="text" placeholder="Search DIY Products...">
        <button><i class="fa fa-search"></i></button>
    </div>

    <div class="header-icons">
        <?php if ($canShop): ?>
        <a href="<?= BASE_URL ?>/public/wishlist.php"><i class="fa-regular fa-heart"></i> Wishlist</a>
        <a href="<?= BASE_URL ?>/public/messages.php"><i class="fa-regular fa-comments"></i> Messages</a>
        <?php elseif (is_admin()): ?><a href="<?= BASE_URL ?>/admin/orders.php">Admin Panel</a>
        <?php else: ?><a href="<?= BASE_URL ?>/auth/login.php">Login</a><a href="<?= BASE_URL ?>/auth/register.php">Register</a><?php endif; ?>
        <?php if ($canShop): ?><a href="<?= BASE_URL ?>/public/cart.php" class="cart-link">
            <i class="fa-solid fa-cart-shopping"></i> Cart (<span id="cartCount"><?= $cartCount ?></span>)
        </a><?php endif; ?>
    </div>

    <button class="hamburger" id="hamburgerBtn" aria-label="Toggle menu">
        <span></span><span></span><span></span>
    </button>

</div>

<!-- Mobile Dropdown Menu -->
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-search">
        <input type="text" placeholder="Search DIY Products...">
        <button><i class="fa fa-search"></i></button>
    </div>
    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="shop.php">Shop</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>
    <div class="mobile-auth">
        <a href="<?= BASE_URL ?>/auth/login.php">Login</a>
        <a href="<?= BASE_URL ?>/auth/register.php">Register</a>
        <a href="<?= BASE_URL ?>/public/cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart (<?= $cartCount ?>)</a>
    </div>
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

<!-- ================= BREADCRUMB ================= -->

<section class="breadcrumb-bar">
    <div class="container">
        <ul class="breadcrumb">
            <li><a href="index.php">Home</a></li>
            <li><a href="shop.php">Shop</a></li>
            <li class="active"><?= htmlspecialchars($product['name']) ?></li>
        </ul>
    </div>
</section>

<!-- ================= PRODUCT DETAIL ================= -->

<section class="product-detail">
    <div class="container">

        <!-- Left: Image Gallery -->
        <div class="product-gallery">

            <div class="main-image">
                <?php if ($product['sale_badge']): ?>
                <span class="badge"><?= htmlspecialchars($product['sale_badge']) ?></span>
                <?php endif; ?>
                <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" id="mainImage">
                <button class="zoom-btn" id="zoomBtn" aria-label="Zoom image">
                    <i class="fa fa-search-plus"></i>
                </button>
            </div>

            <div class="thumbnail-row">
                <?php foreach($product['images'] as $index => $img): ?>
                <button class="thumb <?= $index === 0 ? 'active' : '' ?>" data-img="<?= htmlspecialchars($img) ?>">
                    <img src="<?= htmlspecialchars($img) ?>" alt="Thumbnail <?= $index + 1 ?>">
                </button>
                <?php endforeach; ?>
            </div>

        </div>

        <!-- Right: Product Info -->
        <div class="product-info">

            <span class="category-tag"><i class="fa-solid <?= htmlspecialchars($categoryIcon) ?>" aria-hidden="true"></i> <?= htmlspecialchars($product['category']) ?></span>

            <h1><?= htmlspecialchars($product['name']) ?></h1>

            <div class="rating-row">
                <div class="stars">
                    <?php 
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $product['rating']) {
                            echo '<i class="fa-solid fa-star"></i>';
                        } else {
                            echo '<i class="fa-regular fa-star"></i>';
                        }
                    }
                    ?>
                </div>
                <span class="review-count">(128 Reviews)</span>
                <span class="divider">|</span>
                <span class="stock-status in-stock">
                    <i class="fa fa-check-circle"></i> In Stock
                </span>
            </div>

            <div class="price-row">
                <span class="current-price">$<?= number_format($product['price'], 2) ?></span>
                <?php if ($product['original_price']): ?>
                <span class="original-price">$<?= number_format($product['original_price'], 2) ?></span>
                <?php endif; ?>
                <?php if ($product['discount_tag']): ?>
                <span class="discount-tag"><?= htmlspecialchars($product['discount_tag']) ?></span>
                <?php endif; ?>
            </div>

            <p class="product-description">
                <?= htmlspecialchars($product['desc_long']) ?>
            </p>

            <!-- Key Features -->
            <div class="key-features">
                <?php foreach($product['features'] as $feature): ?>
                <div class="feature">
                    <i class="fa <?= htmlspecialchars($feature['icon']) ?>"></i>
                    <span><?= htmlspecialchars($feature['text']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Seller credibility summary. These values are seeded prototype data, not live marketplace metrics. -->
            <section class="seller-trust-card" aria-labelledby="sellerTrustTitle">
                <div class="seller-trust-heading">
                    <div><span class="seller-trust-kicker">MARKETPLACE INFORMATION</span><h2 id="sellerTrustTitle">Seller details</h2></div>
                    <span class="prototype-data-label">Prototype data</span>
                </div>
                <div class="seller-trust-name">
                    <i class="fa-solid fa-store" aria-hidden="true"></i>
                    <strong><?= htmlspecialchars($product['seller_name'] ?? 'SigmaBuys seller') ?></strong>
                    <?php if (!empty($product['seller_verified'])): ?>
                        <span class="seller-verified"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified</span>
                    <?php else: ?>
                        <span class="seller-pending"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Not verified</span>
                    <?php endif; ?>
                </div>
                <div class="seller-trust-metrics">
                    <div><strong><?= number_format((int)($product['total_sales'] ?? 0)) ?></strong><span>Items sold</span></div>
                    <div><strong><?= (int)($product['review_count'] ?? 0) ?></strong><span>Review count</span></div>
                    <div><strong><?= (int)($product['spec_completeness'] ?? 0) ?>%</strong><span>Spec details</span></div>
                    <div><strong><?= (int)($product['delivery_days'] ?? 0) ?> days</strong><span>Estimated delivery</span></div>
                </div>
                <p class="seller-trust-note">Seller metrics shown here are sample values for the prototype and should be connected to verified marketplace data before launch.</p>
            </section>

            <!-- Quantity & Add to Cart -->
            <div class="purchase-row">
                <div class="quantity-selector">
                    <button class="qty-btn" id="qtyMinus">−</button>
                    <input type="number" value="1" min="1" max="99" id="qtyInput">
                    <button class="qty-btn" id="qtyPlus">+</button>
                </div>
                <?php if ($canShop): ?>
                <button class="add-to-cart-btn">
                    <i class="fa-solid fa-cart-plus"></i> Add to cart
                </button>
                <?php elseif ($isAdmin): ?>
                <p class="customer-only-note">Administrator accounts do not have shopping access.</p>
                <?php else: ?>
                <a class="add-to-cart-btn" href="<?= BASE_URL ?>/auth/login.php">Sign in as customer to shop</a>
                <?php endif; ?>
            </div>

            <?php if ($canShop): ?>
            <div class="product-extra-actions">
                <button class="wishlist-btn <?= $isWishlisted ? 'is-saved' : '' ?>" id="productWishlistBtn" data-id="<?= (int)$product_id ?>" aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>"><i class="<?= $isWishlisted ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i> <?= $isWishlisted ? 'Saved to Wishlist' : 'Add to Wishlist' ?></button>
                <button type="button" class="wishlist-btn" id="productCompareBtn" data-id="<?= (int)$product_id ?>"><i class="fa-solid fa-scale-balanced"></i> Add to Compare</button>
            </div>
            <?php elseif ($isAdmin): ?><p class="customer-only-note">Administrator accounts do not have wishlist, cart or comparison access.</p><?php else: ?><p class="customer-only-note">Sign in with a customer account to use wishlist, cart and comparison.</p><?php endif; ?>

            <!-- Product Meta -->
            <div class="product-meta">
                <p><strong>SKU:</strong> <?= htmlspecialchars($product['sku']) ?></p>
                <p><strong>Category:</strong> <a href="shop.php?category=<?= rawurlencode($product['category']) ?>"><?= htmlspecialchars($product['category']) ?></a></p>
            </div>

            <!-- Share -->
            <div class="share-row">
                <span>Share:</span>
                <a href="#" aria-label="Share on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="Share on Twitter"><i class="fa-brands fa-twitter"></i></a>
                <a href="#" aria-label="Share on Pinterest"><i class="fa-brands fa-pinterest-p"></i></a>
                <a href="#" aria-label="Copy link"><i class="fa fa-link"></i></a>
            </div>

        </div>

    </div>
</section>

<!-- ================= PRODUCT TABS ================= -->

<section class="product-tabs-section">
    <div class="container">

        <div class="tab-buttons">
            <button class="tab-btn active" data-tab="description">Description</button>
            <button class="tab-btn" data-tab="specifications">Specifications</button>
            <button class="tab-btn" data-tab="reviews">Reviews (128)</button>
        </div>

        <!-- Description Tab -->
        <div class="tab-content active" id="tab-description">
            <h3>Product Description</h3>
            <p>
                <?= htmlspecialchars($product['desc_long']) ?>
            </p>
            <h4>What's In The Box</h4>
            <ul>
                <li><i class="fa fa-check"></i> Premium quality materials</li>
                <li><i class="fa fa-check"></i> Step-by-step instruction booklet</li>
                <li><i class="fa fa-check"></i> Necessary tools and accessories</li>
            </ul>
        </div>

        <!-- Specifications Tab -->
        <div class="tab-content" id="tab-specifications">
            <h3>Product Specifications</h3>
            <table class="spec-table">
                <tr><td>Category</td><td><?= htmlspecialchars($product['category']) ?></td></tr>
                <tr><td>SKU</td><td><?= htmlspecialchars($product['sku']) ?></td></tr>
                <tr><td>Difficulty Level</td><td>Variable</td></tr>
                <tr><td>Age Recommendation</td><td>8+ (adult supervision recommended for under 12)</td></tr>
                <tr><td>Country of Origin</td><td>USA</td></tr>
            </table>
        </div>

        <!-- Reviews Tab -->
        <div class="tab-content" id="tab-reviews">
            <h3>Customer Reviews</h3>

            <!-- Review Summary -->
            <div class="review-summary">
                <div class="review-average">
                    <span class="big-rating"><?= number_format($product['rating'], 1) ?></span>
                    <div class="stars">
                    <?php 
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $product['rating']) {
                            echo '<i class="fa-solid fa-star"></i>';
                        } else {
                            echo '<i class="fa-regular fa-star"></i>';
                        }
                    }
                    ?>
                    </div>
                    <span>Based on 128 reviews</span>
                </div>
                <div class="review-bars">
                    <div class="bar-row">
                        <span>5 ★</span>
                        <div class="bar"><div class="bar-fill" style="width:88%"></div></div>
                        <span>113</span>
                    </div>
                    <div class="bar-row">
                        <span>4 ★</span>
                        <div class="bar"><div class="bar-fill" style="width:8%"></div></div>
                        <span>10</span>
                    </div>
                    <div class="bar-row">
                        <span>3 ★</span>
                        <div class="bar"><div class="bar-fill" style="width:3%"></div></div>
                        <span>3</span>
                    </div>
                    <div class="bar-row">
                        <span>2 ★</span>
                        <div class="bar"><div class="bar-fill" style="width:1%"></div></div>
                        <span>1</span>
                    </div>
                    <div class="bar-row">
                        <span>1 ★</span>
                        <div class="bar"><div class="bar-fill" style="width:1%"></div></div>
                        <span>1</span>
                    </div>
                </div>
            </div>

            <!-- Individual Reviews -->
            <div class="reviews-list">

                <div class="review-card">
                    <div class="review-header">
                        <div class="reviewer-avatar">S</div>
                        <div>
                            <strong>Sarah M.</strong>
                            <div class="stars small">
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                        <span class="review-date">July 10, 2026</span>
                    </div>
                    <p>Amazing kit! Great quality and exactly as described. The instructions were super clear and the final result looks fantastic.</p>
                    <div class="review-helpful">
                        <button><i class="fa fa-thumbs-up"></i> Helpful (24)</button>
                    </div>
                </div>
            </div>

        </div>

    </div>
</section>

<!-- ================= RELATED PRODUCTS ================= -->

<section class="related-products">
    <div class="container">

        <h2 class="section-title">You May Also Like</h2>

        <div class="product-grid">

            <?php
            $related_count = 0;
            foreach ($products as $id => $p) {
                if ($id === $product_id) continue;
                if ($related_count >= 4) break;
                $related_count++;
            ?>
            <div class="product-card">
                <?php if ($p['sale_badge']): ?>
                    <span class="sale"><?= htmlspecialchars($p['sale_badge']) ?></span>
                <?php endif; ?>
                <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                <h3><?= htmlspecialchars($p['name']) ?></h3>
                <p><?= htmlspecialchars($p['desc_short']) ?></p>
                <span class="price">$<?= number_format($p['price'], 2) ?></span>
                <div class="rating">
                    <?php 
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $p['rating'] ? '★' : '☆';
                    }
                    ?>
                </div>
                <?php if ($canShop): ?><button type="button" class="related-add-to-cart" data-id="<?= (int)$id ?>">Add to cart</button><?php elseif ($isAdmin): ?><p class="customer-only-note">Admin account — shopping disabled.</p><?php else: ?><a href="<?= BASE_URL ?>/auth/login.php" class="details-btn">Sign in as customer to shop</a><?php endif; ?>
                <br>
                <a href="product.php?id=<?= $id ?>" class="details-btn">View Details →</a>
            </div>
            <?php } ?>

        </div>

    </div>
</section>

<!-- ================= FOOTER ================= -->

<footer>
    <div class="footer-content">
        <div class="footer-brand">
            <h3>SigmaBuys</h3>
            <p>Your one-stop shop for quality DIY products and craft kits.</p>
        </div>
        <div class="footer-links">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>
        <div class="footer-links">
            <h4>Categories</h4>
            <ul>
                <li><a href="#">Woodworking</a></li>
                <li><a href="#">Electronics</a></li>
                <li><a href="#">Craft Kits</a></li>
                <li><a href="#">Gardening</a></li>
            </ul>
        </div>
        <div class="footer-links">
            <h4>Connect</h4>
            <div class="social-icons">
                <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#"><i class="fa-brands fa-twitter"></i></a>
                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                <a href="#"><i class="fa-brands fa-youtube"></i></a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2026 SigmaBuys | All Rights Reserved.</p>
    </div>
</footer>

<!-- ================= JAVASCRIPT ================= -->
<script>
// Hamburger Menu
const hamburgerBtn = document.getElementById('hamburgerBtn');
const mobileMenu = document.getElementById('mobileMenu');

hamburgerBtn.addEventListener('click', () => {
    hamburgerBtn.classList.toggle('active');
    mobileMenu.classList.toggle('active');
});

mobileMenu.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => {
        hamburgerBtn.classList.remove('active');
        mobileMenu.classList.remove('active');
    });
});

// Thumbnail Gallery
const mainImage = document.getElementById('mainImage');
const thumbs = document.querySelectorAll('.thumb');

thumbs.forEach(thumb => {
    thumb.addEventListener('click', () => {
        thumbs.forEach(t => t.classList.remove('active'));
        thumb.classList.add('active');
        mainImage.src = thumb.dataset.img;
        mainImage.style.opacity = 0;
        setTimeout(() => { mainImage.style.opacity = 1; }, 50);
    });
});

// Quantity Selector
const qtyInput = document.getElementById('qtyInput');
const qtyMinus = document.getElementById('qtyMinus');
const qtyPlus = document.getElementById('qtyPlus');

qtyMinus.addEventListener('click', () => {
    let val = parseInt(qtyInput.value);
    if (val > 1) qtyInput.value = val - 1;
});

qtyPlus.addEventListener('click', () => {
    let val = parseInt(qtyInput.value);
    if (val < 99) qtyInput.value = val + 1;
});

// Product Tabs
const tabBtns = document.querySelectorAll('.tab-btn');
const tabContents = document.querySelectorAll('.tab-content');

tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        tabBtns.forEach(b => b.classList.remove('active'));
        tabContents.forEach(c => c.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

// Zoom Button (simple toggle)
const zoomBtn = document.getElementById('zoomBtn');
let zoomed = false;

zoomBtn.addEventListener('click', () => {
    zoomed = !zoomed;
    if (zoomed) {
        mainImage.style.transform = 'scale(1.8)';
        mainImage.style.cursor = 'zoom-out';
    } else {
        mainImage.style.transform = 'scale(1)';
        mainImage.style.cursor = 'zoom-in';
    }
});

// Add to Cart
const addToCartBtn = document.querySelector('.add-to-cart-btn');
if (addToCartBtn && addToCartBtn.tagName === 'BUTTON') {
    addToCartBtn.addEventListener('click', () => {
        const qty = parseInt(document.getElementById('qtyInput').value) || 1;
        addToCartBtn.disabled = true;
        const originalText = addToCartBtn.innerHTML;

        fetch('cart_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'add', id: <?= $product_id ?>, qty: qty, csrf_token: '<?= csrf_token() ?>' })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { alert(data.error || 'Could not add item.'); return; }
            const badge = document.getElementById('cartCount');
            if (badge) badge.textContent = data.count;
            document.querySelectorAll('.mobile-auth a[href*="cart.php"]').forEach(a => {
                a.innerHTML = `<i class="fa-solid fa-cart-shopping"></i> Cart (${data.count})`;
            });
            addToCartBtn.innerHTML = '<i class="fa-solid fa-check"></i> Added!';
            setTimeout(() => {
                addToCartBtn.innerHTML = originalText;
                addToCartBtn.disabled = false;
            }, 1400);
        })
        .catch(() => { addToCartBtn.disabled = false; });
    });
}

<?php if ($canShop): ?>
const productWishlistBtn = document.getElementById('productWishlistBtn');
if (productWishlistBtn) productWishlistBtn.addEventListener('click', async () => {
    productWishlistBtn.disabled = true;
    try {
        const response = await fetch('wishlist_action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action:'toggle', product_id:productWishlistBtn.dataset.id, csrf_token:'<?= csrf_token() ?>'})
        });
        const data = await response.json();
        if (!data.success) { alert(data.error || 'Could not update wishlist.'); return; }
        productWishlistBtn.innerHTML = data.saved
            ? '<i class="fa-solid fa-heart"></i> Saved to Wishlist'
            : '<i class="fa-regular fa-heart"></i> Add to Wishlist';
        productWishlistBtn.classList.toggle('is-saved', data.saved);
        productWishlistBtn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
    } catch (error) { alert('Network error. Please try again.'); }
    finally { productWishlistBtn.disabled = false; }
});
document.querySelectorAll('.related-add-to-cart').forEach(button => button.addEventListener('click', async () => {
    button.disabled = true;
    try {
        const response = await fetch('cart_action.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({action:'add', id:button.dataset.id, qty:1, csrf_token:'<?= csrf_token() ?>'})});
        const data = await response.json();
        if (!data.success) { alert(data.error || 'Could not add item.'); return; }
        const count = document.getElementById('cartCount'); if (count) count.textContent = data.count;
        button.textContent = 'Added';
        setTimeout(() => { button.textContent = 'Add to cart'; button.disabled = false; }, 1400);
    } catch (error) { alert('Network error. Please try again.'); button.disabled = false; }
}));
const productCompareBtn = document.getElementById('productCompareBtn');
if (productCompareBtn) productCompareBtn.addEventListener('click', () => {
    const result = window.SBCompare.add(Number(productCompareBtn.dataset.id));
    if (!result.ok) { window.SBCompare.toast('You can compare up to 3 products. Remove one first.', 'error'); return; }
    const ids = window.SBCompare.ids();
    if (ids.length >= 2) {
        window.SBCompare.toast('Product added. Opening comparison…', 'success');
        window.location.href = window.SBCompare.url();
    } else {
        window.SBCompare.toast('Product added. Add one more product to compare.', 'success');
        productCompareBtn.innerHTML = '<i class="fa-solid fa-check"></i> Added to Compare';
    }
});
<?php endif; ?>
</script>

</body>
</html>