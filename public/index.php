<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';
$cartCount = cart_count();

// Trending Now section: pull directly from the product catalog instead of
// hardcoding product details here, so it can never drift out of sync with
// products_data.php. Swap these IDs to change which items are featured.
$trendingIds = [1, 2, 4, 5];
$trendingProducts = [];
foreach ($trendingIds as $tid) {
    if (isset($products[$tid])) {
        $p = $products[$tid];
        $p['id'] = $tid;
        $trendingProducts[] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SigmaBuys | DIY & Craft Store</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">

<style>
/* ================= HOME SPECIFIC STYLES ================= */
.hero {
    height: 85vh;
    background: linear-gradient(to bottom, rgba(15, 25, 20, 0.30) 0%, rgba(15, 25, 20, 0.35) 65%, var(--paper) 100%), url("/umair/sigmabuys/assets/images/product3.jpg");
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
    position: relative;
}

.hero-content {
    max-width: 800px;
    padding: 0 20px;
    color: #fff;
    animation: fadeInDown 1s ease;
}

.hero-content h1 {
    font-size: 58px;
    line-height: 1.1;
    margin-bottom: 20px;
    font-weight: 700;
}

.hero-content p {
    font-size: 20px;
    margin-bottom: 35px;
    color: #f1f1f1;
}

.hero-content .btn {
    display: inline-block;
    background: var(--forest);
    color: #fff;
    padding: 16px 45px;
    border-radius: 50px;
    font-size: 18px;
    font-weight: 600;
    transition: 0.3s;
    box-shadow: 0 10px 20px rgba(39, 174, 96, 0.3);
}

.hero-content .btn:hover {
    background: var(--forest-deep);
    transform: translateY(-5px);
    box-shadow: 0 15px 25px rgba(39, 174, 96, 0.4);
}

/* Animations */
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-30px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Categories Section */
.home-section {
    padding: 80px 0;
}

.section-title {
    text-align: center;
    font-size: 32px;
    color: var(--ink);
    margin-bottom: 40px;
    font-weight: 700;
}

.categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
}

.category-card {
    position: relative;
    border-radius: 15px;
    overflow: hidden;
    height: 250px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    transition: 0.3s;
    cursor: pointer;
}

.category-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
}

.category-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: 0.5s;
}

.category-card:hover img {
    transform: scale(1.1);
}

.category-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    padding: 30px 20px 20px;
    background: linear-gradient(transparent, rgba(0,0,0,0.8));
    color: #fff;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.category-overlay h3 {
    font-size: 22px;
    font-weight: 600;
    margin: 0;
}

.category-overlay i {
    background: var(--forest);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    transition: 0.3s;
}

.category-card:hover .category-overlay i {
    transform: translateX(5px);
}

/* Featured Features */
.features-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 30px;
    margin-top: -40px;
    position: relative;
    z-index: 10;
    padding: 0 20px;
}

.feature-box {
    background: #fff;
    padding: 30px 20px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    transition: 0.3s;
}

.feature-box:hover {
    transform: translateY(-5px);
}

.feature-box i {
    font-size: 40px;
    color: var(--forest);
    margin-bottom: 15px;
}

.feature-box h4 {
    font-size: 18px;
    color: var(--ink);
    margin-bottom: 10px;
}

.feature-box p {
    font-size: 14px;
    color: var(--ink-soft);
}

@media(max-width: 768px) {
    .hero-content h1 { font-size: 40px; }
    .hero-content p { font-size: 16px; }
    .features-row { margin-top: 40px; }
}
</style>

</head>
<body>

<!--================ HEADER ================-->
<header>
<div class="top-header">
    <div class="logo">
        <h2>SigmaBuys</h2>
    </div>
    <form class="search-bar" action="/umair/sigmabuys/public/shop.php" method="GET">
        <input type="text" name="q" placeholder="Search DIY Products...">
        <button type="submit"><i class="fa fa-search"></i></button>
    </form>
    <div class="header-icons">
        <a href="/umair/sigmabuys/auth/login.php"><i class="fa-solid fa-user"></i> Login</a>
        <a href="/umair/sigmabuys/auth/register.php">Register</a>
        <a href="/umair/sigmabuys/public/cart.php" class="cart-link">
            <i class="fa-solid fa-cart-shopping"></i> Cart (<span id="cartCount"><?= $cartCount ?></span>)
        </a>
    </div>

    <!-- Hamburger Menu Button -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Toggle menu">
        <span></span><span></span><span></span>
    </button>
</div>

<!-- Mobile Dropdown Menu -->
<div class="mobile-menu" id="mobileMenu">
    <form class="mobile-search" action="/umair/sigmabuys/public/shop.php" method="GET">
        <input type="text" name="q" placeholder="Search DIY Products...">
        <button type="submit"><i class="fa fa-search"></i></button>
    </form>
    <ul>
        <li><a href="/umair/sigmabuys/public/index.php">Home</a></li>
        <li><a href="/umair/sigmabuys/public/shop.php">Shop</a></li>
        <li><a href="/umair/sigmabuys/public/about.php">About</a></li>
        <li><a href="/umair/sigmabuys/public/contact.php">Contact</a></li>
    </ul>
    <div class="mobile-auth">
        <a href="/umair/sigmabuys/auth/login.php">Login</a>
        <a href="/umair/sigmabuys/auth/register.php">Register</a>
        <a href="/umair/sigmabuys/public/cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart (<?= $cartCount ?>)</a>
    </div>
</div>

<nav>
    <div class="container">
        <ul>
            <li><a href="/umair/sigmabuys/public/index.php">Home</a></li>
            <li><a href="/umair/sigmabuys/public/shop.php">Shop</a></li>
            <li><a href="/umair/sigmabuys/public/about.php">About</a></li>
            <li><a href="/umair/sigmabuys/public/contact.php">Contact</a></li>
        </ul>
    </div>
</nav>
</header>

<!--================ HERO SECTION ================-->
<section class="hero">
    <div class="hero-content">
        <h1>Unleash Your Creativity with Premium DIY Kits</h1>
        <p>Explore our curated collection of woodworking, electronics, gardening, and craft sets built for makers of all levels.</p>
        <a href="shop.php" class="btn">Explore Products</a>
    </div>
</section>

<!--================ FEATURES ROW ================-->
<div class="container">
    <div class="features-row">
        <div class="feature-box">
            <i class="fa-solid fa-truck-fast"></i>
            <h4>Free Shipping</h4>
            <p>On all orders over $50 within the US and Canada.</p>
        </div>
        <div class="feature-box">
            <i class="fa-solid fa-medal"></i>
            <h4>Premium Quality</h4>
            <p>We source the finest materials for your projects.</p>
        </div>
        <div class="feature-box">
            <i class="fa-solid fa-headset"></i>
            <h4>24/7 Support</h4>
            <p>Our DIY experts are here to help you anytime.</p>
        </div>
        <div class="feature-box">
            <i class="fa-solid fa-shield-halved"></i>
            <h4>Secure Checkout</h4>
            <p>100% secure payment with advanced encryption.</p>
        </div>
    </div>
</div>

<!--================ CATEGORIES SECTION ================-->
<section class="home-section">
    <div class="container">
        <h2 class="section-title">Shop By Category</h2>
        <div class="categories-grid">
            
            <a href="shop.php?category=Woodworking" class="category-card" aria-label="Browse Woodworking products">
                <img src="/umair/sigmabuys/assets/images/product1.png" alt="Woodworking">
                <div class="category-overlay">
                    <h3>Woodworking</h3>
                    <i class="fa-solid fa-arrow-right"></i>
                </div>
            </a>

            <a href="shop.php?category=Electronics%20Kits" class="category-card" aria-label="Browse Electronics Kits products">
                <img src="/umair/sigmabuys/assets/images/product2.png" alt="Electronics">
                <div class="category-overlay">
                    <h3>Electronics</h3>
                    <i class="fa-solid fa-arrow-right"></i>
                </div>
            </a>

            <a href="shop.php?category=Gardening" class="category-card" aria-label="Browse Gardening products">
                <img src="/umair/sigmabuys/assets/images/product5.jpg" alt="Gardening">
                <div class="category-overlay">
                    <h3>Gardening</h3>
                    <i class="fa-solid fa-arrow-right"></i>
                </div>
            </a>

            <a href="shop.php?category=Craft%20Kits" class="category-card" aria-label="Browse Craft Kits products">
                <img src="/umair/sigmabuys/assets/images/product3.jpg" alt="Arts & Crafts">
                <div class="category-overlay">
                    <h3>Arts & Crafts</h3>
                    <i class="fa-solid fa-arrow-right"></i>
                </div>
            </a>

        </div>
    </div>
</section>

<!--================ POPULAR PRODUCTS (Using shop styles) ================-->
<section class="home-section" style="background: #f8f9fa;">
    <div class="container">
        <h2 class="section-title">Trending Now</h2>
        <div class="product-grid">

            <?php foreach ($trendingProducts as $p): ?>
            <div class="product-card home-feature-card" role="group" tabindex="0" data-product-url="product.php?id=<?= (int)$p['id'] ?>" aria-label="<?= htmlspecialchars($p['name']) ?> product card. Press Enter to view details.">
                <?php if (!empty($p['sale_badge'])): ?>
                    <span class="sale"><?= htmlspecialchars($p['sale_badge']) ?></span>
                <?php endif; ?>
                <a href="product.php?id=<?= (int)$p['id'] ?>" aria-label="View <?= htmlspecialchars($p['name']) ?> details"><img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>"></a>
                <h3><a href="product.php?id=<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?></a></h3>
                <p><?= htmlspecialchars($p['desc_short']) ?></p>
                <span class="price">$<?= number_format($p['price'], 2) ?></span>
                <div class="rating"><?= str_repeat('★', $p['rating']) . str_repeat('☆', 5 - $p['rating']) ?></div>
                <button class="add-to-cart-mini" data-id="<?= $p['id'] ?>">Add To Cart</button>
                <br>
                <a href="product.php?id=<?= $p['id'] ?>" class="details-btn">View Details →</a>
            </div>
            <?php endforeach; ?>

        </div>
    </div>
</section>

<!--================ FOOTER ================-->
<footer>
    <div class="footer-content">
        <div class="footer-brand">
            <h3>SigmaBuys</h3>
            <p>Your one-stop shop for quality DIY products and craft kits.</p>
        </div>
        <div class="footer-links">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="/umair/sigmabuys/public/index.php">Home</a></li>
                <li><a href="/umair/sigmabuys/public/shop.php">Shop</a></li>
                <li><a href="/umair/sigmabuys/public/about.php">About</a></li>
                <li><a href="/umair/sigmabuys/public/contact.php">Contact</a></li>
            </ul>
        </div>
        <div class="footer-links">
            <h4>Categories</h4>
            <ul>
                <li><a href="shop.php?category=Woodworking">Woodworking</a></li>
                <li><a href="shop.php?category=Electronics%20Kits">Electronics Kits</a></li>
                <li><a href="shop.php?category=Craft%20Kits">Craft Kits</a></li>
                <li><a href="shop.php?category=Gardening">Gardening</a></li>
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

<script>
// Hamburger Menu Logic
const hamburgerBtn = document.getElementById('hamburgerBtn');
const mobileMenu = document.getElementById('mobileMenu');
if(hamburgerBtn && mobileMenu) {
    hamburgerBtn.addEventListener('click', () => {
        hamburgerBtn.classList.toggle('active');
        mobileMenu.classList.toggle('active');
    });
}

// Make non-control areas of each featured product card open its detail page.
document.querySelectorAll('.home-feature-card[data-product-url]').forEach(card => {
    card.addEventListener('click', event => {
        if (event.target.closest('a,button,input,label')) return;
        window.location.href = card.dataset.productUrl;
    });
    card.addEventListener('keydown', event => {
        if ((event.key === 'Enter' || event.key === ' ') && event.target === card) {
            event.preventDefault();
            window.location.href = card.dataset.productUrl;
        }
    });
});

// Add To Cart (Trending Now section)
function updateCartCount(count) {
    document.querySelectorAll('#cartCount').forEach(el => el.textContent = count);
    document.querySelectorAll('.mobile-auth a[href*="cart.php"]').forEach(a => {
        a.innerHTML = `<i class="fa-solid fa-cart-shopping"></i> Cart (${count})`;
    });
}

document.querySelectorAll('.add-to-cart-mini').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.disabled = true;
        const originalText = btn.textContent;

        fetch('cart_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'add', id: btn.dataset.id, qty: 1, csrf_token: '<?= csrf_token() ?>' })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            updateCartCount(data.count);
            btn.classList.add('is-added');
            btn.textContent = 'Added!';
            setTimeout(() => {
                btn.classList.remove('is-added');
                btn.textContent = originalText;
                btn.disabled = false;
            }, 1400);
        })
        .catch(() => { btn.disabled = false; });
    });
});
</script>

</body>
</html>