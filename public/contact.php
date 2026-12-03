<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

// Fallback so this page still works even if config.php doesn't define BASE_URL yet.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/umair/sigmabuys');
}

$formSubmitted = false;
$errors = [];
$name = $email = $subject = $message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') $errors[] = 'Please enter your name.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($subject === '') $errors[] = 'Please enter a subject.';
    if ($message === '') $errors[] = 'Please enter a message.';

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO ContactMessages (Name, Email, Subject, Message) VALUES (:name, :email, :subject, :message)'
            );
            $stmt->execute([
                ':name' => $name, ':email' => $email, ':subject' => $subject, ':message' => $message,
            ]);
            $formSubmitted = true;
            $name = $email = $subject = $message = '';
        } catch (PDOException $e) {
            $errors[] = 'Something went wrong sending your message. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us | SigmaBuys</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">

<style>
/* ================= CONTACT PAGE SPECIFIC STYLES ================= */
.contact-hero {
    background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url("<?= BASE_URL ?>/assets/images/product3.jpg");
    background-size: cover;
    background-position: center;
    padding: 80px 8%;
    text-align: center;
}

.contact-hero h1 {
    font-size: 42px;
    color: #ffffff;
    margin-bottom: 15px;
    font-weight: 700;
}

.contact-hero p {
    color: rgba(255,255,255,.7);
    font-size: 18px;
    max-width: 600px;
    margin: 0 auto;
}

.contact-section {
    padding: 80px 0;
}

/* Info cards */
.contact-info-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    margin-bottom: 70px;
}

.contact-info-card {
    background: #fff;
    padding: 35px 25px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    transition: 0.3s;
}

.contact-info-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.12);
}

.contact-info-card i {
    width: 60px;
    height: 60px;
    line-height: 60px;
    background: #eefaf2;
    color: #27ae60;
    border-radius: 50%;
    font-size: 22px;
    margin: 0 auto 18px;
}

.contact-info-card h4 {
    font-size: 18px;
    color: #2c3e50;
    margin-bottom: 8px;
    font-weight: 600;
}

.contact-info-card p {
    color: #7f8c8d;
    font-size: 14px;
    line-height: 1.6;
}

.contact-info-card a {
    color: #27ae60;
    font-weight: 600;
}

/* Main grid: form + map/side info */
.contact-grid {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 40px;
    align-items: start;
}

/* Form card */
.contact-form-card {
    background: #fff;
    padding: 45px 40px;
    border-radius: 20px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.08);
    position: relative;
    overflow: hidden;
}

.contact-form-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, #27ae60, #2ecc71);
}

.contact-form-card h2 {
    font-size: 28px;
    color: #2c3e50;
    margin-bottom: 8px;
    font-weight: 700;
}

.contact-form-card > p {
    color: #7f8c8d;
    margin-bottom: 30px;
    font-size: 15px;
}

.contact-form .input-group {
    margin-bottom: 22px;
}

.contact-form .input-group.row {
    display: flex;
    gap: 15px;
}

.contact-form .input-group.row > div {
    flex: 1;
}

.contact-form label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #34495e;
    font-size: 14px;
}

.contact-form input,
.contact-form textarea {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid #ecf0f1;
    border-radius: 10px;
    font-size: 15px;
    color: #2c3e50;
    font-family: 'Poppins', sans-serif;
    transition: 0.3s;
    background: #fcfcfc;
}

.contact-form textarea {
    resize: vertical;
    min-height: 140px;
}

.contact-form input:focus,
.contact-form textarea:focus {
    border-color: #27ae60;
    background: #fff;
    outline: none;
    box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1);
}

.contact-submit-btn {
    width: 100%;
    padding: 16px;
    background: #27ae60;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
}

.contact-submit-btn:hover {
    background: #1f8d4b;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
}

/* Alerts */
.alert {
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    font-weight: 500;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.alert i { font-size: 18px; margin-top: 1px; }

.alert-error {
    background-color: #fdeaea;
    color: #e74c3c;
    border: 1px solid #fad2d2;
}

.alert-success {
    background-color: #e9f7ef;
    color: #27ae60;
    border: 1px solid #d4efdf;
}

.alert ul { margin: 0; padding-left: 18px; list-style: disc; }

/* Side panel */
.contact-side {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.contact-map {
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    height: 220px;
}

.contact-map iframe {
    width: 100%;
    height: 100%;
    border: 0;
    display: block;
}

.contact-hours-card {
    background: #1a1a2e;
    color: #fff;
    padding: 30px 28px;
    border-radius: 15px;
}

.contact-hours-card h4 {
    font-size: 18px;
    margin-bottom: 18px;
    font-weight: 600;
    color: #27ae60;
}

.contact-hours-card .hours-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    font-size: 14px;
    color: #ccc;
}

.contact-hours-card .hours-row:last-child { border-bottom: none; }
.contact-hours-card .hours-row span:last-child { color: #fff; font-weight: 500; }

.contact-social-card {
    background: #fff;
    padding: 28px;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    text-align: center;
}

.contact-social-card h4 {
    color: #2c3e50;
    font-size: 17px;
    margin-bottom: 15px;
    font-weight: 600;
}

.contact-social-card .social-icons {
    display: flex;
    justify-content: center;
    gap: 12px;
}

.contact-social-card .social-icons a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    background: #eefaf2;
    border-radius: 50%;
    color: #27ae60;
    font-size: 16px;
    transition: 0.3s;
}

.contact-social-card .social-icons a:hover {
    background: #27ae60;
    color: #fff;
    transform: translateY(-3px);
}

/* FAQ */
.faq-section {
    margin-top: 80px;
}

.faq-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
}

.faq-item {
    background: #fff;
    padding: 25px 28px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    border-left: 4px solid #27ae60;
}

.faq-item h4 {
    color: #2c3e50;
    font-size: 16px;
    margin-bottom: 8px;
    font-weight: 600;
}

.faq-item p {
    color: #7f8c8d;
    font-size: 14px;
    line-height: 1.6;
}

@media(max-width: 992px){
    .contact-info-row { grid-template-columns: 1fr 1fr; }
    .contact-grid { grid-template-columns: 1fr; }
}

@media(max-width: 768px){
    .contact-hero { padding: 45px 5%; }
    .contact-hero h1 { font-size: 30px; }
    .contact-hero p { font-size: 15px; }
    .contact-section { padding: 50px 0; }
    .contact-info-row { grid-template-columns: 1fr; gap: 20px; }
    .contact-form-card { padding: 35px 25px; }
    .contact-form .input-group.row { flex-direction: column; gap: 0; }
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

<!--================ CONTACT HERO ================-->
<section class="contact-hero">
    <div class="container">
        <h1>Get In Touch</h1>
        <p>Questions about an order, a kit, or a custom project? Our team is happy to help.</p>
    </div>
</section>

<!--================ CONTACT CONTENT ================-->
<section class="contact-section">
    <div class="container">

        <!-- Info Cards -->
        <div class="contact-info-row">
            <div class="contact-info-card">
                <i class="fa-solid fa-location-dot"></i>
                <h4>Visit Us</h4>
                <p>H-10 (near IIUI).<br>Islamabad ,PK</p>
            </div>
            <div class="contact-info-card">
                <i class="fa-solid fa-phone"></i>
                <h4>Call Us</h4>
                <p><a href="tel:+332 4154923">+92 332 4154923</a><br>Mon – Fri, 9am – 6pm</p>
            </div>
            <div class="contact-info-card">
                <i class="fa-solid fa-envelope"></i>
                <h4>Email Us</h4>
                <p><a href="mailto:support@sigmabuys.com"> info@sigmaevolution.org</a><br>We reply within 24 hours</p>
            </div>
        </div>

        <!-- Form + Side Panel -->
        <div class="contact-grid">

            <!-- Contact Form -->
            <div class="contact-form-card">
                <h2>Send Us a Message</h2>
                <p>Fill out the form below and our team will get back to you shortly.</p>

                <?php if ($formSubmitted): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Thanks for reaching out! Your message has been sent — we'll get back to you soon.</span>
                    </div>
                <?php elseif (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form class="contact-form" method="POST" action="contact.php">
                    <?= csrf_field() ?>
                    <div class="input-group row">
                        <div>
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" placeholder="John Doe" value="<?= htmlspecialchars($name) ?>" required>
                        </div>
                        <div>
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" placeholder="john@example.com" value="<?= htmlspecialchars($email) ?>" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" placeholder="How can we help?" value="<?= htmlspecialchars($subject) ?>" required>
                    </div>

                    <div class="input-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" placeholder="Tell us a bit more about your question..." required><?= htmlspecialchars($message) ?></textarea>
                    </div>

                    <button type="submit" class="contact-submit-btn">
                        <i class="fa-solid fa-paper-plane"></i> Send Message
                    </button>
                </form>
            </div>

            <!-- Side Panel -->
            <div class="contact-side">

                <div class="contact-map">
                    <iframe
                        src="https://www.google.com/maps?q=H-10%2C%20near%20IIUI%2C%20Islamabad%2C%20Pakistan&output=embed"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>

                <div class="contact-hours-card">
                    <h4><i class="fa-regular fa-clock"></i> Support Hours</h4>
                    <div class="hours-row"><span>Monday – Friday</span><span>9:00am – 6:00pm</span></div>
                    <div class="hours-row"><span>Saturday</span><span>10:00am – 4:00pm</span></div>
                    <div class="hours-row"><span>Sunday</span><span>Closed</span></div>
                </div>

                <div class="contact-social-card">
                    <h4>Follow Us</h4>
                    <div class="social-icons">
                        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#"><i class="fa-brands fa-youtube"></i></a>
                    </div>
                </div>

            </div>

        </div>

        <!-- FAQ -->
        <div class="faq-section">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-subtitle">Quick answers to the questions we get asked most.</p>

            <div class="faq-grid">
                <div class="faq-item">
                    <h4>How long does shipping take?</h4>
                    <p>Most orders ship within 1–2 business days and arrive within 5–7 business days depending on your location.</p>
                </div>
                <div class="faq-item">
                    <h4>Do you offer returns?</h4>
                    <p>Yes, unopened kits can be returned within 30 days of delivery for a full refund.</p>
                </div>
                <div class="faq-item">
                    <h4>Can I customize a kit?</h4>
                    <p>Absolutely — reach out through the form above and our team will help tailor a kit to your project.</p>
                </div>
                <div class="faq-item">
                    <h4>Do you ship internationally?</h4>
                    <p>We currently ship to the US and Canada, with more regions coming soon.</p>
                </div>
            </div>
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