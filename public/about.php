<?php
// Fallback so this page still works even if config.php doesn't define BASE_URL yet.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/umair/sigmabuys');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">

<style>
/* ================= ABOUT PAGE SPECIFIC STYLES ================= */
.about-hero {
    background: linear-gradient(rgba(15, 25, 20, 0.62), rgba(15, 25, 20, 0.7)), url("<?= BASE_URL ?>/assets/images/product3.jpg");
    background-size: cover;
    background-position: center;
    padding: 80px 8%;
    text-align: center;
}

.about-hero h1 {
    font-size: 42px;
    color: #ffffff;
    margin-bottom: 15px;
    font-weight: 700;
}

.about-hero p {
    color: rgba(255,255,255,.7);
    font-size: 18px;
    max-width: 600px;
    margin: 0 auto;
}

.about-section {
    padding: 80px 0;
}

.about-intro {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 50px;
    align-items: center;
    margin-bottom: 80px;
}

.about-intro img {
    border-radius: 15px;
    box-shadow: 0 15px 30px rgba(0,0,0,0.1);
}

.about-intro-text span.eyebrow {
    display: block;
    font-size: 13px;
    letter-spacing: 2px;
    text-transform: uppercase;
    font-weight: 700;
    color: var(--forest);
    margin-bottom: 12px;
}

.about-intro-text h2 {
    font-size: 32px;
    color: var(--ink);
    margin-bottom: 20px;
    font-weight: 700;
}

.about-intro-text p {
    color: #666;
    font-size: 16px;
    margin-bottom: 15px;
    line-height: 1.8;
}

/* Stats */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    text-align: center;
    background: #fff;
    border-radius: 15px;
    padding: 40px 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.06);
    margin-bottom: 80px;
}

.stat-box h3 {
    font-size: 36px;
    color: var(--forest);
    font-weight: 700;
    margin-bottom: 5px;
}

.stat-box p {
    color: var(--ink-soft);
    font-size: 15px;
    font-weight: 500;
}

/* Values */
.section-title {
    text-align: center;
    font-size: 32px;
    color: var(--ink);
    margin-bottom: 15px;
    font-weight: 700;
}

.section-subtitle {
    text-align: center;
    color: var(--ink-soft);
    font-size: 16px;
    max-width: 600px;
    margin: 0 auto 45px;
}

.values-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 30px;
    margin-bottom: 80px;
}

.value-card {
    background: #fff;
    padding: 35px 25px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    transition: 0.3s;
}

.value-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.12);
}

.value-card i {
    font-size: 36px;
    color: var(--forest);
    margin-bottom: 18px;
}

.value-card h4 {
    font-size: 18px;
    color: var(--ink);
    margin-bottom: 10px;
    font-weight: 600;
}

.value-card p {
    color: var(--ink-soft);
    font-size: 14px;
    line-height: 1.6;
}

/* Team */
.team-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 30px;
}

.team-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    text-align: center;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    transition: 0.3s;
}

.team-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.12);
}

.team-card img {
    height: 240px;
    object-fit: cover;
}

.team-card .team-info {
    padding: 20px 15px;
}

.team-card h4 {
    color: var(--ink);
    font-size: 18px;
    margin-bottom: 5px;
    font-weight: 600;
}

.team-card span {
    color: var(--forest);
    font-size: 14px;
    font-weight: 500;
}

/* CTA */
.about-cta {
    background: var(--ink);
    border-radius: 15px;
    text-align: center;
    padding: 60px 30px;
    margin-top: 80px;
    color: #fff;
}

.about-cta h2 {
    font-size: 28px;
    margin-bottom: 15px;
    font-weight: 700;
}

.about-cta p {
    color: #ccc;
    margin-bottom: 30px;
    font-size: 16px;
}

.about-cta a {
    display: inline-block;
    background: var(--forest);
    color: #fff;
    padding: 15px 40px;
    border-radius: 40px;
    font-weight: 600;
    font-size: 16px;
    transition: 0.3s;
}

.about-cta a:hover {
    background: var(--forest-deep);
    transform: translateY(-4px);
}

@media(max-width: 900px){
    .about-intro {
        grid-template-columns: 1fr;
    }
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
    }
}

@media(max-width: 768px){
    .about-hero { padding: 45px 5%; }
    .about-hero h1 { font-size: 30px; }
    .about-hero p { font-size: 15px; }
    .about-section { padding: 50px 0; }
    .section-title { font-size: 26px; }
    .stats-row { grid-template-columns: repeat(2, 1fr); padding: 25px 15px; }
    .stat-box h3 { font-size: 28px; }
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
    <div class="search-bar">
        <input type="text" placeholder="Search DIY Products...">
        <button><i class="fa fa-search"></i></button>
    </div>
    <div class="header-icons">
        <a href="<?= BASE_URL ?>/auth/login.php"><i class="fa-solid fa-user"></i> Login</a>
        <a href="<?= BASE_URL ?>/auth/register.php">Register</a>
        <a href="<?= BASE_URL ?>/public/cart.php">
            <i class="fa-solid fa-cart-shopping"></i> Cart (0)
        </a>
    </div>

    <!-- Hamburger Menu Button -->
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
        <li><a href="<?= BASE_URL ?>/public/index.php">Home</a></li>
        <li><a href="<?= BASE_URL ?>/public/shop.php">Shop</a></li>
        <li><a href="<?= BASE_URL ?>/public/about.php">About</a></li>
        <li><a href="<?= BASE_URL ?>/public/contact.php">Contact</a></li>
    </ul>
    <div class="mobile-auth">
        <a href="<?= BASE_URL ?>/auth/login.php">Login</a>
        <a href="<?= BASE_URL ?>/auth/register.php">Register</a>
        <a href="<?= BASE_URL ?>/public/cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart (0)</a>
    </div>
</div>

<nav>
    <div class="container">
        <ul>
            <li><a href="<?= BASE_URL ?>/public/index.php">Home</a></li>
            <li><a href="<?= BASE_URL ?>/public/shop.php">Shop</a></li>
            <li><a href="<?= BASE_URL ?>/public/about.php">About</a></li>
            <li><a href="<?= BASE_URL ?>/public/contact.php">Contact</a></li>
        </ul>
    </div>
</nav>
</header>

<!--================ ABOUT HERO ================-->
<section class="about-hero">
    <div class="container">
        <h1>About SigmaBuys</h1>
        <p>We help makers of every skill level turn ideas into hands-on projects, one kit at a time.</p>
    </div>
</section>

<!--================ ABOUT INTRO ================-->
<section class="about-section">
    <div class="container">

        <div class="about-intro">
            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="About SigmaBuys">
            <div class="about-intro-text">
                <span class="eyebrow">Our Story</span>
                <h2>Built By Makers, For Makers</h2>
                <p>SigmaBuys started with a simple idea: DIY should be accessible, enjoyable, and stress-free. What began as a small collection of woodworking kits has grown into a full catalog of curated craft, electronics, and home projects trusted by hobbyists everywhere.</p>
                <p>Every kit we sell is tested in-house, packed with clear instructions, and sourced from materials we'd be proud to use ourselves. Whether you're building your first birdhouse or your fiftieth Arduino project, we're here to make the process simple.</p>
            </div>
        </div>

        <!--================ STATS ================-->
        <div class="stats-row">
            <div class="stat-box">
                <h3>50K+</h3>
                <p>Kits Shipped</p>
            </div>
            <div class="stat-box">
                <h3>9</h3>
                <p>Product Categories</p>
            </div>
            <div class="stat-box">
                <h3>15K+</h3>
                <p>Happy Makers</p>
            </div>
            <div class="stat-box">
                <h3>4.8★</h3>
                <p>Average Rating</p>
            </div>
        </div>

        <!--================ VALUES ================-->
        <h2 class="section-title">What We Stand For</h2>
        <p class="section-subtitle">The principles that guide every kit we design and every order we ship.</p>

        <div class="values-grid">
            <div class="value-card">
                <i class="fa-solid fa-medal"></i>
                <h4>Premium Quality</h4>
                <p>We source durable, carefully tested materials so every project turns out the way it should.</p>
            </div>
            <div class="value-card">
                <i class="fa-solid fa-truck-fast"></i>
                <h4>Fast Shipping</h4>
                <p>Orders are packed quickly and shipped free on all purchases over $50.</p>
            </div>
            <div class="value-card">
                <i class="fa-solid fa-headset"></i>
                <h4>Real Support</h4>
                <p>Our team of DIY experts is available around the clock to help with any project questions.</p>
            </div>
            <div class="value-card">
                <i class="fa-solid fa-leaf"></i>
                <h4>Sustainable Sourcing</h4>
                <p>We prioritize eco-friendly materials and responsible suppliers wherever possible.</p>
            </div>
        </div>

        <!--================ TEAM ================-->
        <h2 class="section-title">Meet The Team</h2>
        <p class="section-subtitle">The people behind the products, passionate about making DIY approachable for everyone.</p>

        <div class="team-grid">
            <div class="team-card">
                <img src="<?= BASE_URL ?>/assets/images/product2.png" alt="Team Member">
                <div class="team-info">
                    <h4>Alex Morgan</h4>
                    <span>Founder & CEO</span>
                </div>
            </div>
            <div class="team-card">
                <img src="<?= BASE_URL ?>/assets/images/product5.jpg" alt="Team Member">
                <div class="team-info">
                    <h4>Jordan Lee</h4>
                    <span>Head of Product</span>
                </div>
            </div>
            <div class="team-card">
                <img src="<?= BASE_URL ?>/assets/images/product4.jpg" alt="Team Member">
                <div class="team-info">
                    <h4>Sam Rivera</h4>
                    <span>Customer Experience</span>
                </div>
            </div>
            <div class="team-card">
                <img src="<?= BASE_URL ?>/assets/images/product7.png" alt="Team Member">
                <div class="team-info">
                    <h4>Casey Kim</h4>
                    <span>Operations Lead</span>
                </div>
            </div>
        </div>

        <!--================ CTA ================-->
        <div class="about-cta">
            <h2>Ready to Start Your Next Project?</h2>
            <p>Browse our full range of DIY kits and find your next weekend build.</p>
            <a href="<?= BASE_URL ?>/public/shop.php">Shop Now</a>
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
                <li><a href="<?= BASE_URL ?>/public/index.php">Home</a></li>
                <li><a href="<?= BASE_URL ?>/public/shop.php">Shop</a></li>
                <li><a href="<?= BASE_URL ?>/public/about.php">About</a></li>
                <li><a href="<?= BASE_URL ?>/public/contact.php">Contact</a></li>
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
</script>

</body>
</html>