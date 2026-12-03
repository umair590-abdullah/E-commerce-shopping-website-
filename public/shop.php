<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

// Product data is fetched client-side from products_api.php (see script below)
// rather than embedded inline here, so the catalog can grow without bloating
// this page's HTML payload.
$cartCount = cart_count();
$loggedIn  = is_logged_in();
$userName  = $loggedIn ? current_user_name() : '';
$canShop = $loggedIn && empty($_SESSION['is_admin']);
$isAdmin = is_admin();
$wishlistIds = [];
if ($canShop) {
    $conn->exec("CREATE TABLE IF NOT EXISTS Wishlists (
        WishlistID INT AUTO_INCREMENT PRIMARY KEY, UserID INT NOT NULL, ProductID INT NOT NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_wishlist_user_product (UserID, ProductID), INDEX idx_wishlist_user (UserID)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $wishStmt = $conn->prepare('SELECT ProductID FROM Wishlists WHERE UserID=?');
    $wishStmt->execute([current_user_id()]);
    $wishlistIds = array_map('intval', $wishStmt->fetchAll(PDO::FETCH_COLUMN));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop | Sigma Buys</title>
<meta name="description" content="Browse DIY products at SigmaBuys — woodworking, electronics kits, craft kits, gardening tools and more.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/shop.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/compare.css">
<style>
/* Active state for category filters */
.sidebar ul li a.active {
    background: #27AE60;
    color: white;
    padding-left: 20px;
}

.header-user {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--ink);
    font-weight: 600;
}
.header-user i { color: var(--forest); }

/* ================= SHOP / ORDERS TABS ================= */
.shop-tabs {
    display: flex;
    gap: 8px;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px 8% 0;
}

.shop-tab-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 40px;
    border: 1.5px solid #e2e6e3;
    background: #fff;
    color: var(--ink-soft);
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: 0.2s;
    font-family: inherit;
}

.shop-tab-btn:hover {
    border-color: var(--forest);
    color: var(--forest);
}

.shop-tab-btn.active {
    background: var(--forest);
    border-color: var(--forest);
    color: #fff;
}

/* ================= ORDERS PANEL ================= */
.orders-panel {
    display: none;
    max-width: 1000px;
    margin: 0 auto;
    padding: 30px 8% 80px;
}

.orders-panel.active { display: block; }
.shop.tab-orders .sidebar,
.shop.tab-orders .shop-content { display: none; }

.orders-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 24px;
}

.orders-panel-head h2 {
    font-size: 22px;
    color: var(--ink);
    font-weight: 700;
}

.orders-refresh-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    background: none;
    border: 1.5px solid #e2e6e3;
    border-radius: 40px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 600;
    color: var(--ink-soft);
    cursor: pointer;
    font-family: inherit;
    transition: 0.2s;
}

.orders-refresh-btn:hover { border-color: var(--forest); color: var(--forest); }

.orders-loading {
    text-align: center;
    padding: 60px 20px;
    color: var(--ink-soft);
}

.orders-loading i { font-size: 26px; margin-bottom: 12px; display: block; }

.order-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    padding: 25px;
    margin-bottom: 18px;
}

.order-card-top {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    border-bottom: 1px solid #eee;
    padding-bottom: 15px;
    margin-bottom: 15px;
}

.order-date { font-size: 13px; color: var(--ink-soft); }

.order-status {
    display: inline-block;
    align-self: flex-start;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    background: #eaf7ee;
    color: #1e7a37;
}
.order-status.status-pending { background: #fff4e0; color: #b06a00; }
.order-status.status-processing { background: #e6f0ff; color: #1a56c4; }
.order-status.status-shipped { background: #f0e7ff; color: #6b32c4; }
.order-status.status-delivered { background: #eaf7ee; color: #1e7a37; }
.order-status.status-cancelled { background: #fdecea; color: #b42318; }

.order-line {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 14px;
    color: var(--ink-soft);
    padding: 6px 0;
}

.order-line-footer {
    border-top: 1px solid #eee;
    margin-top: 8px;
    padding-top: 12px;
}

.orders-empty, .orders-login-prompt {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
}

.orders-empty i, .orders-login-prompt i {
    font-size: 38px;
    color: var(--ink-soft);
    margin-bottom: 14px;
}

.orders-login-prompt h3, .orders-empty h3 {
    font-size: 18px;
    color: var(--ink);
    margin-bottom: 8px;
}

.orders-login-prompt p, .orders-empty p {
    color: var(--ink-soft);
    font-size: 14px;
    margin-bottom: 20px;
}

.orders-login-actions {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
}

.orders-login-actions .btn-primary,
.orders-login-actions .btn-secondary {
    padding: 11px 26px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 14px;
}

.orders-login-actions .btn-primary {
    background: var(--forest);
    color: #fff;
}

.orders-login-actions .btn-primary:hover { background: var(--forest-deep); }

.orders-login-actions .btn-secondary {
    border: 1.5px solid #e2e6e3;
    color: var(--ink);
}

.orders-login-actions .btn-secondary:hover { border-color: var(--forest); color: var(--forest); }

/* -------- Responsive -------- */
@media (max-width: 768px) {
    .shop-tabs { padding: 16px 5% 0; }
    .shop-tab-btn { flex: 1; justify-content: center; padding: 10px 12px; font-size: 13px; }
    .orders-panel { padding: 22px 5% 60px; }
    .order-card { padding: 18px; }
    .order-card-top { flex-direction: column; }
}

@media (max-width: 480px) {
    .order-line { flex-direction: column; gap: 2px; }
    .orders-panel-head { flex-direction: column; align-items: flex-start; }
}

.product-action-row {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 16px;
    margin: 12px 0;
}

.wishlist-mini {
    width: 42px;
    height: 42px;
    min-width: 42px;
    border: 1px solid #dce5de;
    border-radius: 50%;
    background: #fff;
    color: #315d45;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-left: 0;
}

.wishlist-mini.is-saved {
    background: #fff0f0;
    color: #c43d50;
    border-color: #f3c5cb;
}
.wishlist-mini:focus-visible,.add-to-cart-mini:focus-visible,.compare-input:focus-visible{outline:3px solid #78b88e;outline-offset:3px}
.customer-only-note{font-size:12px;color:#68796e;background:#f4f7f4;padding:10px;border-radius:8px;margin:10px 0}
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">
</head>

<body>
<a class="skip-link" href="#main">Skip to main content</a>
<script>window.SB_COMPARE_SCOPE = <?= $canShop ? (int)current_user_id() : 0 ?>;</script>
<script src="/umair/sigmabuys/assets/js/compare.js"></script>
<div id="sbStatus" class="sb-toast" role="status" aria-live="polite" hidden></div>
<!--================ HEADER ================-->
<header>

<div class="top-header">
    <div class="logo">
        <h2>SigmaBuys</h2>
    </div>
    <form class="search-bar" action="shop.php" method="GET" id="searchForm">
        <input type="text" name="q" id="searchInput" placeholder="Search DIY Products..." value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
        <button type="submit" id="searchBtn"><i class="fa fa-search"></i></button>
    </form>
    <div class="header-icons">
        <?php if ($loggedIn): ?>
            <span class="header-user"><i class="fa-solid fa-circle-user"></i> Hi, <?= htmlspecialchars(explode(' ', $userName)[0]) ?></span>
            <?php if (!empty($_SESSION['is_admin'])): ?>
                <a href="/umair/sigmabuys/admin/orders.php"><i class="fa-solid fa-gauge"></i> Admin Panel</a>
            <?php endif; ?>
            <a href="/umair/sigmabuys/public/profile.php">My Account</a>
            <?php if ($canShop): ?>
            <a href="/umair/sigmabuys/public/wishlist.php"><i class="fa-regular fa-heart"></i> Wishlist</a>
            <a href="/umair/sigmabuys/public/messages.php"><i class="fa-regular fa-comments"></i> Messages</a>
            <?php endif; ?>
            <a href="/umair/sigmabuys/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        <?php else: ?>
            <a href="/umair/sigmabuys/auth/login.php"><i class="fa-solid fa-user"></i> Login</a>
            <a href="/umair/sigmabuys/auth/register.php">Register</a>
        <?php endif; ?>
        <?php if ($canShop): ?><a href="/umair/sigmabuys/public/cart.php" class="cart-link">
            <i class="fa-solid fa-cart-shopping"></i> Cart (<span id="cartCount"><?= $cartCount ?></span>)
        </a><?php endif; ?>
    </div>

    <!-- Hamburger Menu Button -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Toggle menu" aria-expanded="false" aria-controls="mobileMenu">
        <span></span><span></span><span></span>
    </button>
</div>

<!-- Mobile Dropdown Menu -->
<div class="mobile-menu" id="mobileMenu">
    <form class="mobile-search" action="shop.php" method="GET" id="mobileSearchForm">
        <input type="text" name="q" id="mobileSearchInput" placeholder="Search DIY Products..." value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
        <button type="submit" id="mobileSearchBtn"><i class="fa fa-search"></i></button>
    </form>
    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="shop.php">Shop</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>
    <div class="mobile-auth">
        <?php if ($loggedIn): ?>
            <span class="header-user"><i class="fa-solid fa-circle-user"></i> Hi, <?= htmlspecialchars(explode(' ', $userName)[0]) ?></span>
            <a href="/umair/sigmabuys/public/profile.php">My Account</a>
            <?php if ($canShop): ?>
            <a href="/umair/sigmabuys/public/wishlist.php"><i class="fa-regular fa-heart"></i> Wishlist</a>
            <a href="/umair/sigmabuys/public/messages.php"><i class="fa-regular fa-comments"></i> Messages</a>
            <?php endif; ?>
            <a href="/umair/sigmabuys/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        <?php else: ?>
            <a href="/umair/sigmabuys/auth/login.php">Login</a>
            <a href="/umair/sigmabuys/auth/register.php">Register</a>
        <?php endif; ?>
        <?php if ($canShop): ?><a href="/umair/sigmabuys/public/cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart (<?= $cartCount ?>)</a><?php endif; ?>
    </div>
</div>

<nav aria-label="Main">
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

<main id="main" tabindex="-1">
<!-- ================= PAGE TITLE ================= -->

<section class="page-title">
    <div class="container">
        <h1>DIY Products</h1>
        <p>Choose your favourite category and start building.</p>
    </div>
</section>

<!-- ================= SHOP / ORDERS TABS ================= -->
<div class="shop-tabs" role="tablist" aria-label="Shop sections">
    <button type="button" class="shop-tab-btn active" id="tabShop" data-tab="shop" role="tab" aria-selected="true" aria-controls="shopSection">
        <i class="fa-solid fa-store"></i> Shop
    </button>
    <button type="button" class="shop-tab-btn" id="tabOrders" data-tab="orders" role="tab" aria-selected="false" aria-controls="ordersPanel">
        <i class="fa-solid fa-receipt"></i> My Orders
    </button>
</div>

<!-- ================= MY ORDERS PANEL ================= -->
<div class="orders-panel" id="ordersPanel" role="tabpanel" aria-labelledby="tabOrders">
    <div class="orders-panel-head">
        <h2><i class="fa-solid fa-receipt"></i> My Orders</h2>
        <button type="button" class="orders-refresh-btn" id="ordersRefreshBtn">
            <i class="fa-solid fa-rotate"></i> Refresh
        </button>
    </div>
    <div id="ordersContent">
        <div class="orders-loading">
            <i class="fa-solid fa-spinner fa-spin"></i>
            Loading your orders…
        </div>
    </div>
</div>

<!--============================= SHOP =============================-->

<section class="shop" id="shopSection" role="tabpanel" aria-labelledby="tabShop">

    <!-- Mobile Filter Toggle -->
    <button type="button" class="filter-toggle" id="filterToggle" aria-expanded="false" aria-controls="sidebar">
        <i class="fa fa-sliders"></i> Filters
    </button>

    <!-- Sidebar Overlay (mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar" id="sidebar" aria-label="Product filters">

        <!-- Close button for mobile sidebar -->
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close filters">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>

        <span class="sidebar-eyebrow">Refine your build</span>
        <h2>Categories</h2>
        <ul id="categoryFilter">
            <li><button type="button" data-category="All" class="active" aria-pressed="true"><i class="fa-solid fa-layer-group"></i> All Categories</button></li>
            <li><button type="button" data-category="Woodworking" aria-pressed="false"><i class="fa-solid fa-hammer"></i> Woodworking</button></li>
            <li><button type="button" data-category="Electronics Kits" aria-pressed="false"><i class="fa-solid fa-microchip"></i> Electronics Kits</button></li>
            <li><button type="button" data-category="Craft Kits" aria-pressed="false"><i class="fa-solid fa-box-open"></i> Craft Kits</button></li>
            <li><button type="button" data-category="Home Decor" aria-pressed="false"><i class="fa-solid fa-lightbulb"></i> Home Decor</button></li>
            <li><button type="button" data-category="Gardening" aria-pressed="false"><i class="fa-solid fa-seedling"></i> Gardening</button></li>
            <li><button type="button" data-category="Painting" aria-pressed="false"><i class="fa-solid fa-palette"></i> Painting</button></li>
            <li>
           <button type="button" data-category="Fashion" aria-pressed="false">
          <i class="fa-solid fa-shirt"></i> Fashion
         </button>
          </li>
            <li><button type="button" data-category="Audio & Headphones" aria-pressed="false"><i class="fa-solid fa-headphones-simple"></i> Audio & Headphones</button></li>
            <li><button type="button" data-category="Laptops" aria-pressed="false"><i class="fa-solid fa-laptop"></i> Laptops</button></li>
        </ul>

        <hr>
        <h2 id="priceHeading">Max Price</h2>
        <input type="range" min="0" max="2500" id="priceRange" value="2500" aria-labelledby="priceHeading" aria-valuetext="Up to $2500">
        <div class="price-ticks"><span>$0</span><span>$500</span><span>$1,000</span><span>$2,500</span></div>
        <p id="priceLabel">Up to $2,500</p>

        <hr>
        <h2 id="usageHeading">Intended use</h2>
        <label for="usageFilter">What do you plan to use it for?</label>
        <select id="usageFilter" aria-labelledby="usageHeading" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;">
            <option value="All">Any purpose</option>
            <option value="Gaming">Gaming</option>
            <option value="Study and office">Study and office</option>
            <option value="Business">Business</option>
            <option value="Content creation">Content creation</option>
            <option value="Multitasking">Multitasking</option>
            <option value="Travel and study">Travel and study</option>
        </select>

        <hr>
        <h2 id="diffHeading">Difficulty</h2>
        <div id="difficultyFilter" role="group" aria-labelledby="diffHeading">
            <label class="diff-beginner"><input type="checkbox" value="Beginner"><span>Beginner</span></label>
            <label class="diff-intermediate"><input type="checkbox" value="Intermediate"><span>Intermediate</span></label>
            <label class="diff-advanced"><input type="checkbox" value="Advanced"><span>Advanced</span></label>
        </div>
        <button type="button" class="filter-reset-btn" id="resetFilters"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset all filters</button>

    </aside>

    <div class="shop-content">
        <!-- Toolbar -->
        <div class="shop-toolbar">
            <p id="resultsCount" role="status" aria-live="polite"><i class="fa-solid fa-box-open"></i> Showing all <?= count($products) ?> results</p>
            <div class="sort-wrap">
                <label for="sort">Sort By</label>
                <select id="sort">
                    <option value="default">Default Sorting</option>
                    <option value="low-high">Price: Low to High</option>
                    <option value="high-low">Price: High to Low</option>
                    <option value="latest">Latest</option>
                </select>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="product-grid" id="productGrid">
            <!-- Rendered via JS -->
        </div>

    </div>

</section>


</main>

<!-- ================= COMPARE BAR (D4 core task) ================= -->
<?php if ($canShop): ?>
<div class="compare-bar" id="compareBar" role="region" aria-labelledby="compareBarTitle" hidden>
    <div class="compare-bar-inner">
        <h2 id="compareBarTitle">Compare (<span id="compareCount">0</span>/3)</h2>
        <ul class="compare-chips" id="compareChips" aria-label="Products selected for comparison"></ul>
        <div class="compare-actions">
            <a href="compare.php" class="btn-compare" id="compareOpen" role="button" aria-disabled="true">
                <i class="fa-solid fa-table-columns" aria-hidden="true"></i> Open comparison
            </a>
            <button type="button" class="btn-ghost" id="compareClear">Clear all</button>
        </div>
        <p class="msg msg-error" id="compareError" role="alert" hidden></p>
    </div>
</div>
<?php endif; ?>
<div class="filter-undo-toast" id="filterUndoToast" role="status" aria-live="polite" hidden>
    <span><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Filters reset.</span>
    <button type="button" id="undoFilterReset">Undo</button>
</div>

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
// Mobile Menu Logic
const hamburgerBtn = document.getElementById('hamburgerBtn');
const mobileMenu = document.getElementById('mobileMenu');

if (hamburgerBtn && mobileMenu) {
    hamburgerBtn.addEventListener('click', () => {
        hamburgerBtn.classList.toggle('active');
        mobileMenu.classList.toggle('active');
        hamburgerBtn.setAttribute('aria-expanded', mobileMenu.classList.contains('active'));
    });
}

// Sidebar Mobile Drawer Logic
const filterToggle = document.getElementById('filterToggle');
const sidebar = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const sidebarClose = document.getElementById('sidebarClose');

function openSidebar() {
    filterToggle.setAttribute('aria-expanded','true');
    setTimeout(() => sidebarClose && sidebarClose.focus(), 50);
    sidebar.classList.add('active');
    sidebarOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeSidebar() {
    filterToggle.setAttribute('aria-expanded','false');
    sidebar.classList.remove('active');
    sidebarOverlay.classList.remove('active');
    document.body.style.overflow = '';
}

if (filterToggle) filterToggle.addEventListener('click', openSidebar);
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('active')) { closeSidebar(); filterToggle.focus(); }
});
if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);

// ==========================================
// SHOP / MY ORDERS TABS
// ==========================================
const tabShop = document.getElementById('tabShop');
const tabOrders = document.getElementById('tabOrders');
const shopSection = document.getElementById('shopSection');
const ordersPanel = document.getElementById('ordersPanel');
const ordersContent = document.getElementById('ordersContent');
const ordersRefreshBtn = document.getElementById('ordersRefreshBtn');
let ordersLoaded = false;

function loadOrders() {
    ordersContent.innerHTML = `
        <div class="orders-loading">
            <i class="fa-solid fa-spinner fa-spin"></i>
            Loading your orders…
        </div>`;

    fetch('orders.php', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.text())
        .then(html => {
            ordersContent.innerHTML = html;
            ordersLoaded = true;
        })
        .catch(() => {
            ordersContent.innerHTML = `
                <div class="orders-empty">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <h3>Couldn't load your orders</h3>
                    <p>Please check your connection and try again.</p>
                </div>`;
        });
}

function showShopTab() {
    tabShop.classList.add('active');
    tabOrders.classList.remove('active');
    tabShop.setAttribute('aria-selected','true');
    tabOrders.setAttribute('aria-selected','false');
    shopSection.style.display = '';
    ordersPanel.classList.remove('active');
}

function showOrdersTab() {
    tabOrders.classList.add('active');
    tabShop.classList.remove('active');
    tabOrders.setAttribute('aria-selected','true');
    tabShop.setAttribute('aria-selected','false');
    shopSection.style.display = 'none';
    ordersPanel.classList.add('active');
    if (!ordersLoaded) loadOrders();
}

if (tabShop) tabShop.addEventListener('click', showShopTab);
if (tabOrders) tabOrders.addEventListener('click', showOrdersTab);
if (ordersRefreshBtn) ordersRefreshBtn.addEventListener('click', loadOrders);

// ==========================================
// FILTERING & SORTING LOGIC
// ==========================================

let allProducts = [];
const WISHLIST_IDS = <?= json_encode($wishlistIds) ?>;

// DOM Elements
const productGrid = document.getElementById('productGrid');
const resultsCount = document.getElementById('resultsCount');
const categoryLinks = document.querySelectorAll('#categoryFilter button');
const priceRange = document.getElementById('priceRange');
const priceLabel = document.getElementById('priceLabel');
const difficultyCheckboxes = document.querySelectorAll('#difficultyFilter input[type="checkbox"]');
const sortSelect = document.getElementById('sort');
const usageFilter = document.getElementById('usageFilter');

// Current State
const urlParams = new URLSearchParams(window.location.search);
const validCategories = Array.from(categoryLinks).map(button => button.dataset.category);
let currentCategory = validCategories.includes(urlParams.get('category')) ? urlParams.get('category') : 'All';
let maxPrice = 2500;
let activeDifficulties = [];
let currentUsage = 'All';
let currentSort = 'default';
let currentSearchQuery = urlParams.get('q') || '';
let filterUndoTimer = null;
let previousFilterState = null;

// HTML-escape helper (all catalogue text goes through this before innerHTML)
function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

// Function to render products
function renderProducts(products) {
    productGrid.innerHTML = ''; // Clear current grid

    if(products.length === 0) {
        productGrid.innerHTML = `
            <div class="empty-state">
                <i class="fa-solid fa-toolbox"></i>
                <h3>No matches in the workshop</h3>
                <p>Try widening your price range or clearing a filter.</p>
                <button type="button" class="btn-ghost" id="clearFiltersBtn">Clear all filters</button>
            </div>`;
        resultsCount.innerHTML = `<i class="fa-solid fa-box-open"></i> Showing 0 results`;
        return;
    }

    products.forEach((p, index) => {
        // Generate Star Rating HTML
        const stars = '★'.repeat(p.rating) + '☆'.repeat(5 - p.rating);
        const saleHtml = p.sale_badge ? `<span class="sale">${esc(p.sale_badge)}</span>` : '';
        const priceFormatted = parseFloat(p.price).toFixed(2);
        const originalPriceHtml = p.original_price
            ? `<span class="original-price"><span class="sr-only">Original price </span>$${parseFloat(p.original_price).toFixed(2)}</span>`
            : '';
        const diffClass = 'diff-tag-' + (p.difficulty || 'beginner').toLowerCase();
        const sold = p.total_sales >= 1000 ? (p.total_sales / 1000).toFixed(1) + 'k' : p.total_sales;
        const badge = p.seller_verified
            ? '<span class="seller-badge is-verified"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified seller</span>'
            : '<span class="seller-badge not-verified"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> Not verified</span>';
        const checked = SBCompare.has(p.id) ? 'checked' : '';
        const saved = WISHLIST_IDS.includes(Number(p.id));
        const card = `
            <div class="product-card" role="group" tabindex="0" data-product-url="product.php?id=${p.id}" aria-label="${esc(p.name)} product card. Press Enter to view details." style="animation-delay: ${Math.min(index, 8) * 0.06}s">
                ${saleHtml}
                <span class="diff-tag ${diffClass}">${esc(p.difficulty)}</span>
                <a class="product-card-main-link" href="product.php?id=${p.id}" aria-label="View ${esc(p.name)} details"><img src="${esc(p.image)}" alt="${esc(p.name)}"></a>
                <div class="card-body">
                    <span class="category-eyebrow">${esc(p.category)}</span>
                    <h3><a class="product-title-link" href="product.php?id=${p.id}">${esc(p.name)}</a></h3>
                    <p>${esc(p.desc_short)}</p>
                    <div class="price-row">
                        <span class="price">$${priceFormatted}</span>
                        ${originalPriceHtml}
                    </div>
                    <div class="rating" role="img" aria-label="Rated ${p.rating} out of 5">${stars}<span class="rating-count" aria-hidden="true">(${p.review_count})</span></div>
                    <div class="cred-row">
                        ${badge}
                        <span>Sold by ${esc(p.seller_name)} · ${sold} sold</span>
                    </div>
                    <?php if ($canShop): ?>
                    <div class="product-action-row">
                        <label class="compare-check">
                            <input type="checkbox" class="compare-input" data-id="${p.id}" aria-label="Compare ${esc(p.name)}" ${checked}>
                            <span>Compare</span>
                        </label>
                        <button type="button" class="wishlist-mini ${saved ? 'is-saved' : ''}" data-wishlist-id="${p.id}" aria-pressed="${saved ? 'true' : 'false'}" aria-label="${saved ? 'Remove' : 'Save'} ${esc(p.name)} ${saved ? 'from' : 'to'} wishlist" title="${saved ? 'Remove from wishlist' : 'Save to wishlist'}"><i class="${saved ? 'fa-solid' : 'fa-regular'} fa-heart"></i></button>
                    </div>
                    <button type="button" class="add-to-cart-mini" data-id="${p.id}" data-name="${esc(p.name)}">Add to cart</button>
                    <?php else: ?>
                    <p class="customer-only-note"><?= $isAdmin ? 'Administrator accounts do not have shopping access.' : 'Sign in with a customer account to save, compare or add items to cart.' ?></p>
                    <?php endif; ?>
                    <br>
                    <a href="product.php?id=${p.id}" class="details-btn">View Details<span class="sr-only"> for ${esc(p.name)}</span> →</a>
                </div>
            </div>
        `;
        productGrid.insertAdjacentHTML('beforeend', card);
    });

    // Update Counter
    resultsCount.innerHTML = `<i class="fa-solid fa-box-open"></i> Showing ${products.length} result${products.length > 1 ? 's' : ''}`;
}

// Function to filter and sort products
function applyFiltersAndSort() {
    // 1. Filter
    let filtered = allProducts.filter(p => {
        // Category Check
        const matchCategory = currentCategory === 'All' || p.category === currentCategory;
        
        // Price Check
        const matchPrice = p.price <= maxPrice;
        
        // Difficulty Check
        const matchDifficulty = activeDifficulties.length === 0 || activeDifficulties.includes(p.difficulty);
        const matchUsage = currentUsage === 'All' || p.usage === currentUsage;

        // Search Query Check
        const matchSearch = currentSearchQuery === '' || 
                            p.name.toLowerCase().includes(currentSearchQuery.toLowerCase()) || 
                            p.desc_short.toLowerCase().includes(currentSearchQuery.toLowerCase());

        return matchCategory && matchPrice && matchDifficulty && matchUsage && matchSearch;
    });

    // 2. Sort
    if (currentSort === 'low-high') {
        filtered.sort((a, b) => a.price - b.price);
    } else if (currentSort === 'high-low') {
        filtered.sort((a, b) => b.price - a.price);
    } else if (currentSort === 'latest') {
        // Mock latest: highest ID first
        filtered.sort((a, b) => b.id - a.id);
    } else {
        // Default sort by ID (original array order)
        filtered.sort((a, b) => a.id - b.id);
    }

    // 3. Render
    renderProducts(filtered);
}

// Attach Event Listeners
categoryLinks.forEach(link => {
    link.addEventListener('click', (e) => {
        e.preventDefault();
        // Update active class
        const btn = e.currentTarget;
        categoryLinks.forEach(l => { l.classList.remove('active'); l.setAttribute('aria-pressed','false'); });
        btn.classList.add('active');
        btn.setAttribute('aria-pressed','true');
        
        // Update state and apply
        currentCategory = btn.getAttribute('data-category');
        const categoryUrl = new URL(window.location.href);
        if (currentCategory === 'All') categoryUrl.searchParams.delete('category');
        else categoryUrl.searchParams.set('category', currentCategory);
        window.history.replaceState({}, '', categoryUrl);
        applyFiltersAndSort();
        
        // Close sidebar on mobile after selecting category
        if(window.innerWidth <= 768) closeSidebar();
    });
});

let priceTimer;
priceRange.addEventListener('input', (e) => {
    maxPrice = e.target.value;
    priceLabel.textContent = `Up to $${maxPrice}`;
    priceRange.setAttribute('aria-valuetext', `Up to $${maxPrice}`);
    clearTimeout(priceTimer);
    priceTimer = setTimeout(applyFiltersAndSort, 120);
});

difficultyCheckboxes.forEach(cb => {
    cb.addEventListener('change', () => {
        activeDifficulties = Array.from(difficultyCheckboxes)
                                .filter(i => i.checked)
                                .map(i => i.value);
        applyFiltersAndSort();
    });
});

usageFilter.addEventListener('change', (e) => { currentUsage = e.target.value; applyFiltersAndSort(); });

sortSelect.addEventListener('change', (e) => {
    currentSort = e.target.value;
    applyFiltersAndSort();
});

const searchInput = document.getElementById('searchInput');
const mobileSearchInput = document.getElementById('mobileSearchInput');
const searchForms = document.querySelectorAll('#searchForm, #mobileSearchForm');

function handleSearchInput(e) {
    currentSearchQuery = e.target.value;
    applyFiltersAndSort();
    
    // Update the other input to keep them in sync
    if(e.target === searchInput && mobileSearchInput) mobileSearchInput.value = currentSearchQuery;
    if(e.target === mobileSearchInput && searchInput) searchInput.value = currentSearchQuery;
    
    // Update URL without reloading
    const newUrl = new URL(window.location);
    if(currentSearchQuery) {
        newUrl.searchParams.set('q', currentSearchQuery);
    } else {
        newUrl.searchParams.delete('q');
    }
    window.history.pushState({}, '', newUrl);
}

if (searchInput) searchInput.addEventListener('input', handleSearchInput);
if (mobileSearchInput) mobileSearchInput.addEventListener('input', handleSearchInput);

searchForms.forEach(form => {
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        applyFiltersAndSort();
    });
});

// Initial Render — load the catalog from products_api.php, then render
function loadProducts() {
    productGrid.innerHTML = `
        <div class="empty-state">
            <i class="fa-solid fa-spinner fa-spin"></i>
            <h3>Loading products…</h3>
        </div>`;

    fetch('products_api.php')
        .then(r => r.json())
        .then(data => {
            allProducts = data;
            applyFiltersAndSort();
        })
        .catch(() => {
            productGrid.innerHTML = `
                <div class="empty-state">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <h3>Couldn't load products</h3>
                    <p>Please refresh the page and try again.</p>
                </div>`;
        });
}

loadProducts();

// ==========================================
// ADD TO CART (event delegation — grid re-renders on every filter)
// ==========================================

productGrid.addEventListener('click', (e) => {
    const card = e.target.closest('.product-card[data-product-url]');
    if (!card || e.target.closest('a,button,input,label,select,textarea')) return;
    window.location.href = card.dataset.productUrl;
});
productGrid.addEventListener('keydown', (e) => {
    const card = e.target.closest('.product-card[data-product-url]');
    if (!card || e.target !== card || (e.key !== 'Enter' && e.key !== ' ')) return;
    e.preventDefault();
    window.location.href = card.dataset.productUrl;
});

function updateCartCount(count) {
    document.querySelectorAll('#cartCount').forEach(el => el.textContent = count);
    document.querySelectorAll('.mobile-auth a[href*="cart.php"]').forEach(a => {
        a.innerHTML = `<i class="fa-solid fa-cart-shopping"></i> Cart (${count})`;
    });
}

productGrid.addEventListener('click', async (e) => {
    const wish = e.target.closest('.wishlist-mini');
    if (!wish) return;
    wish.disabled = true;
    try {
        const response = await fetch('wishlist_action.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action:'toggle', product_id:wish.dataset.wishlistId, csrf_token:'<?= csrf_token() ?>'})
        });
        const data = await response.json();
        if (!data.success) { SBCompare.toast(data.error || 'Could not update wishlist.', 'error'); return; }
        wish.classList.toggle('is-saved', data.saved);
        wish.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
        wish.setAttribute('aria-label', data.saved ? 'Remove from wishlist' : 'Save to wishlist');
        wish.title = data.saved ? 'Remove from wishlist' : 'Save to wishlist';
        wish.innerHTML = `<i class="${data.saved ? 'fa-solid' : 'fa-regular'} fa-heart"></i>`;
        const id = Number(wish.dataset.wishlistId);
        if (data.saved && !WISHLIST_IDS.includes(id)) WISHLIST_IDS.push(id);
        if (!data.saved) { const i=WISHLIST_IDS.indexOf(id); if(i>=0) WISHLIST_IDS.splice(i,1); }
        SBCompare.toast(data.saved ? 'Saved to your wishlist.' : 'Removed from your wishlist.', 'success');
    } catch (error) { SBCompare.toast('Network error. Please try again.', 'error'); }
    finally { wish.disabled = false; }
});

productGrid.addEventListener('click', (e) => {
    const btn = e.target.closest('.add-to-cart-mini');
    if (!btn) return;

    btn.disabled = true;
    const originalText = btn.textContent;

    fetch('cart_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'add', id: btn.dataset.id, qty: 1, csrf_token: '<?= csrf_token() ?>' })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            btn.disabled = false;
            SBCompare.toast(data.error || 'Could not add to cart. Please try again.', 'error');
            return;
        }
        updateCartCount(data.count);
        SBCompare.toast((btn.dataset.name || 'Item') + ' added to cart.', 'success');
        btn.classList.add('is-added');
        btn.textContent = 'Added!';
        setTimeout(() => {
            btn.classList.remove('is-added');
            btn.textContent = originalText;
            btn.disabled = false;
        }, 1400);
    })
    .catch(() => {
        btn.disabled = false;
        SBCompare.toast('Network problem: could not add to cart. Check your connection and try again.', 'error');
    });
});

</script>

<?php if ($canShop): ?>
<script>
// ==========================================
// COMPARE (D4 core task): select 2-3 products -> open grid
// ==========================================
const compareBar   = document.getElementById('compareBar');
const compareChips = document.getElementById('compareChips');
const compareCount = document.getElementById('compareCount');
const compareOpen  = document.getElementById('compareOpen');
const compareError = document.getElementById('compareError');

function productName(id) {
    const p = allProducts.find(x => x.id === Number(id));
    return p ? p.name : 'Product #' + id;
}
function showCompareError(msg) { compareError.textContent = msg; compareError.hidden = false; }
function hideCompareError() { compareError.hidden = true; compareError.textContent = ''; }

function renderCompareBar() {
    const ids = SBCompare.ids();
    compareBar.hidden = ids.length === 0;
    document.body.classList.toggle('has-compare-bar', ids.length > 0);
    compareCount.textContent = ids.length;
    compareChips.innerHTML = ids.map(id =>
        `<li>${esc(productName(id))}<button type="button" class="chip-remove" data-id="${id}" aria-label="Remove ${esc(productName(id))} from comparison"><span aria-hidden="true">&times;</span></button></li>`
    ).join('');
    const ready = ids.length >= SBCompare.MIN;
    compareOpen.setAttribute('aria-disabled', ready ? 'false' : 'true');
    compareOpen.href = ready ? SBCompare.url() : '#';
    if (ready) hideCompareError();
    document.querySelectorAll('.compare-input').forEach(cb => { cb.checked = ids.indexOf(Number(cb.dataset.id)) !== -1; });
}
SBCompare.onChange(renderCompareBar);

productGrid.addEventListener('change', (e) => {
    const cb = e.target.closest('.compare-input');
    if (!cb) return;
    const id = Number(cb.dataset.id);
    if (cb.checked) {
        const res = SBCompare.add(id);
        if (!res.ok) {                       // ERROR STATE: limit reached
            cb.checked = false;
            showCompareError('You can compare up to ' + SBCompare.MAX + ' products. Remove one from the bar below, then add this one.');
            return;
        }
        hideCompareError();
        SBCompare.toast(productName(id) + ' added to comparison (' + SBCompare.ids().length + ' of ' + SBCompare.MAX + ').', 'success');
    } else {
        SBCompare.remove(id);
        SBCompare.toast(productName(id) + ' removed from comparison.');
    }
});
compareChips.addEventListener('click', (e) => {
    const b = e.target.closest('.chip-remove');
    if (!b) return;
    const name = productName(b.dataset.id);
    SBCompare.remove(b.dataset.id);
    SBCompare.toast(name + ' removed from comparison.');
    const next = compareChips.querySelector('.chip-remove') || document.querySelector('.compare-input');
    if (next) next.focus();
});
document.getElementById('compareClear').addEventListener('click', () => {
    SBCompare.clear();
    SBCompare.toast('Comparison cleared.');
    const first = document.querySelector('.compare-input');
    if (first) first.focus();
});
compareOpen.addEventListener('click', (e) => {
    if (compareOpen.getAttribute('aria-disabled') === 'true') {   // ERROR STATE: too few products
        e.preventDefault();
        const n = SBCompare.ids().length;
        showCompareError(n === 0
            ? 'Select at least 2 products using the “Compare” checkboxes.'
            : 'Select 1 more product to compare. A comparison needs at least 2.');
    }
});
function captureFilterState() {
    return { category: currentCategory, maxPrice: Number(maxPrice), difficulties: activeDifficulties.slice(), usage: currentUsage, sort: currentSort, query: currentSearchQuery };
}
function applyFilterState(state) {
    currentCategory = state.category;
    maxPrice = state.maxPrice;
    activeDifficulties = state.difficulties.slice();
    currentUsage = state.usage;
    currentSort = state.sort;
    currentSearchQuery = state.query;
    priceRange.value = String(maxPrice);
    priceLabel.textContent = `Up to $${Number(maxPrice).toLocaleString()}`;
    priceRange.setAttribute('aria-valuetext', `Up to $${maxPrice}`);
    usageFilter.value = currentUsage;
    sortSelect.value = currentSort;
    difficultyCheckboxes.forEach(c => { c.checked = activeDifficulties.includes(c.value); });
    categoryLinks.forEach(button => {
        const active = button.dataset.category === currentCategory;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (searchInput) searchInput.value = currentSearchQuery;
    if (mobileSearchInput) mobileSearchInput.value = currentSearchQuery;
    const url = new URL(window.location.href);
    if (currentCategory === 'All') url.searchParams.delete('category'); else url.searchParams.set('category', currentCategory);
    if (currentSearchQuery) url.searchParams.set('q', currentSearchQuery); else url.searchParams.delete('q');
    window.history.replaceState({}, '', url);
    applyFiltersAndSort();
}
function resetFiltersWithUndo() {
    previousFilterState = captureFilterState();
    applyFilterState({ category: 'All', maxPrice: 2500, difficulties: [], usage: 'All', sort: 'default', query: '' });
    const toast = document.getElementById('filterUndoToast');
    toast.hidden = false;
    clearTimeout(filterUndoTimer);
    filterUndoTimer = setTimeout(() => { toast.hidden = true; previousFilterState = null; }, 5000);
}
document.getElementById('resetFilters').addEventListener('click', resetFiltersWithUndo);
document.addEventListener('click', (e) => {
    if (e.target && e.target.closest('#clearFiltersBtn')) resetFiltersWithUndo();
});
document.getElementById('undoFilterReset').addEventListener('click', () => {
    if (!previousFilterState) return;
    clearTimeout(filterUndoTimer);
    const restore = previousFilterState;
    previousFilterState = null;
    document.getElementById('filterUndoToast').hidden = true;
    applyFilterState(restore);
    SBCompare.toast('Your previous filters have been restored.', 'success');
});
// Initialize category selection from the incoming category URL parameter.
categoryLinks.forEach(button => {
    const active = button.dataset.category === currentCategory;
    button.classList.toggle('active', active);
    button.setAttribute('aria-pressed', active ? 'true' : 'false');
});
// Re-render the bar after every grid render so chips show product names once the catalogue loads
const _apply = applyFiltersAndSort;
applyFiltersAndSort = function () { _apply(); renderCompareBar(); };
renderCompareBar();
</script>
<?php endif; ?>
</body>
</html>