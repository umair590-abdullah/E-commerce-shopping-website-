
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/carthelper.php';

$cartCount = cart_count();

// Load the logged-in customer's support tickets.
$myTickets = [];

if (is_logged_in() && !is_admin()) {
    try {
        $tStmt = $conn->prepare(
            'SELECT TicketID, Subject, Category, Status, AdminReply, CreatedAt
             FROM SupportTickets
             WHERE UserID = :uid
             ORDER BY CreatedAt DESC'
        );

        $tStmt->execute([':uid' => current_user_id()]);
        $myTickets = $tStmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $myTickets = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Customer Support | SigmaBuys</title>

<meta name="description"
      content="Get help with your SigmaBuys order. Browse FAQs or submit a support ticket.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/chat_widget.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/i18n.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">

<style>
/* ================= SUPPORT HERO ================= */

.support-hero {
    background: linear-gradient(135deg, #154d33 0%, #1f6f4a 50%, #2e9160 100%);
    padding: 70px 7% 80px;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.support-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}

.support-hero h1 {
    font-size: 46px;
    color: #fff;
    margin-bottom: 14px;
    position: relative;
}

.support-hero p {
    font-size: 18px;
    color: rgba(255,255,255,0.85);
    max-width: 600px;
    margin: 0 auto 32px;
    position: relative;
}

.support-hero-cards {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
    position: relative;
}

.support-hero-card {
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 14px;
    padding: 20px 28px;
    color: #fff;
    text-align: center;
    min-width: 160px;
    transition: background 0.2s;
}

.support-hero-card:hover {
    background: rgba(255,255,255,0.2);
}

.support-hero-card i {
    font-size: 28px;
    margin-bottom: 8px;
    display: block;
}

.support-hero-card span {
    font-size: 14px;
    font-weight: 500;
}

/* ================= MAIN LAYOUT ================= */

.support-layout {
    display: grid;
    grid-template-columns: 1fr 420px;
    gap: 40px;
    padding: 60px 7%;
    max-width: 1200px;
    margin: 0 auto;
    align-items: start;
}

/* ================= FAQ ================= */

.faq-section h2 {
    font-size: 26px;
    margin-bottom: 24px;
    color: var(--ink);
}

.faq-item {
    border: 1px solid var(--line);
    border-radius: 12px;
    margin-bottom: 12px;
    overflow: hidden;
    background: #fff;
    box-shadow: var(--shadow-sm);
    transition: box-shadow 0.2s;
}

.faq-item:hover {
    box-shadow: var(--shadow-md);
}

.faq-question {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 22px;
    cursor: pointer;
    font-weight: 600;
    font-size: 15px;
    color: var(--ink);
    gap: 12px;
}

.faq-question i {
    font-size: 13px;
    color: var(--forest);
    transition: transform 0.3s;
    flex-shrink: 0;
}

.faq-item.open .faq-question i {
    transform: rotate(180deg);
}

.faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.35s ease, padding 0.25s;
    font-size: 14.5px;
    color: var(--ink-soft);
    line-height: 1.7;
    padding: 0 22px;
}

.faq-item.open .faq-answer {
    max-height: 300px;
    padding: 0 22px 18px;
}

/* ================= CUSTOMER TICKETS ================= */

.my-tickets-section {
    margin-top: 40px;
}

.my-tickets-section h2 {
    font-size: 22px;
    margin-bottom: 16px;
    color: var(--ink);
}

.ticket-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 18px 20px;
    margin-bottom: 12px;
    box-shadow: var(--shadow-sm);
}

.ticket-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 8px;
}

.ticket-card h4 {
    font-size: 15px;
    color: var(--ink);
    font-weight: 600;
}

.ticket-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: .04em;
    flex-shrink: 0;
}

.ticket-badge.open {
    background: #e6f4ea;
    color: #1f6f4a;
}

.ticket-badge.answered {
    background: #e6f0ff;
    color: #1a56c4;
}

.ticket-badge.closed {
    background: #f1f1f1;
    color: #666;
}

.ticket-card .ticket-meta {
    font-size: 12px;
    color: var(--ink-soft);
    margin-bottom: 8px;
}

.ticket-reply {
    background: #f4faf6;
    border-left: 3px solid var(--forest);
    padding: 10px 14px;
    border-radius: 0 8px 8px 0;
    font-size: 13.5px;
    color: var(--ink);
    margin-top: 10px;
}

.ticket-reply strong {
    color: var(--forest);
}

/* ================= CONTACT FORM ================= */

.contact-form-card {
    background: #fff;
    border-radius: 18px;
    box-shadow: var(--shadow-md);
    padding: 36px 30px;
    position: sticky;
    top: 24px;
}

.contact-form-card h2 {
    font-size: 22px;
    margin-bottom: 22px;
    color: var(--ink);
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

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--line);
    border-radius: 9px;
    font-family: 'Poppins', sans-serif;
    font-size: 14px;
    background: var(--paper);
    color: var(--ink);
    transition: border-color 0.2s, background 0.2s;
    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--forest);
    background: #fff;
}

.form-submit-btn {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #1f6f4a, #2e9160);
    color: #fff;
    border: none;
    border-radius: 40px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.form-submit-btn:hover {
    opacity: 0.92;
    transform: translateY(-2px);
}

.form-submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.form-success {
    background: #e6f4ea;
    border: 1px solid #a8d5b4;
    color: #1f6f4a;
    padding: 14px 16px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 16px;
    display: none;
}

.form-error-msg {
    background: #fdecea;
    border: 1px solid #f5c2c0;
    color: #b42318;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 16px;
    display: none;
}

/* ================= CONTACT INFORMATION ================= */

.contact-info-strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    padding: 30px 7%;
    background: var(--ink);
    color: #fff;
    text-align: center;
}

.contact-info-item i {
    font-size: 26px;
    color: #2e9160;
    margin-bottom: 8px;
    display: block;
}

.contact-info-item h4 {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 4px;
}

.contact-info-item p {
    font-size: 13px;
    color: rgba(255,255,255,0.7);
}

/* ================= RESPONSIVE ================= */

@media (max-width: 900px) {
    .support-layout {
        grid-template-columns: 1fr;
        padding: 40px 5%;
    }

    .contact-form-card {
        position: static;
    }

    .support-hero h1 {
        font-size: 32px;
    }

    .contact-info-strip {
        grid-template-columns: 1fr;
        gap: 14px;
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

        <form class="search-bar"
              action="<?= BASE_URL ?>/public/shop.php"
              method="GET">

            <input type="text"
                   name="q"
                   data-i18n-placeholder="nav_search_placeholder"
                   placeholder="Search products...">

            <button type="submit">
                <i class="fa fa-search"></i>
            </button>

        </form>

        <div class="header-icons">

            <?php if (is_logged_in()): ?>

                <span style="font-size:14px;color:var(--ink-soft);">
                    <i class="fa-solid fa-circle-user"
                       style="color:var(--forest);margin-right:4px;">
                    </i>

                    <?= htmlspecialchars(current_user_name()) ?>
                </span>

                <a href="<?= BASE_URL ?>/auth/logout.php"
                   data-i18n="nav_logout">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?= BASE_URL ?>/auth/login.php"
                   data-i18n="nav_login">
                    Login
                </a>

                <a href="<?= BASE_URL ?>/auth/register.php"
                   data-i18n="nav_register">
                    Register
                </a>

            <?php endif; ?>

            <a href="<?= BASE_URL ?>/public/cart.php">
                <i class="fa-solid fa-cart-shopping"></i>
                <span data-i18n="nav_cart">Cart</span>
                (<?= $cartCount ?>)
            </a>

            <?php if (is_logged_in() && !is_admin()): ?>

                <a href="<?= BASE_URL ?>/public/messages.php">
                    <i class="fa-regular fa-comments"></i>
                    Messages
                </a>

            <?php endif; ?>

            <div id="lang-switcher"></div>

        </div>

        <button class="hamburger"
                id="hamburgerBtn"
                type="button"
                aria-label="Toggle menu"
                aria-expanded="false">

            <span></span>
            <span></span>
            <span></span>

        </button>

    </div>

    <div class="mobile-menu" id="mobileMenu">

        <ul>
            <li>
                <a href="<?= BASE_URL ?>/public/index.php"
                   data-i18n="nav_home">Home</a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/public/shop.php"
                   data-i18n="nav_shop">Shop</a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/public/about.php"
                   data-i18n="nav_about">About</a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/public/contact.php"
                   data-i18n="nav_contact">Contact</a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/public/support.php"
                   data-i18n="nav_support">Support</a>
            </li>
        </ul>

    </div>

    <nav>
        <div class="container">

            <ul>
                <li>
                    <a href="<?= BASE_URL ?>/public/index.php"
                       data-i18n="nav_home">Home</a>
                </li>

                <li>
                    <a href="<?= BASE_URL ?>/public/shop.php"
                       data-i18n="nav_shop">Shop</a>
                </li>

                <li>
                    <a href="<?= BASE_URL ?>/public/about.php"
                       data-i18n="nav_about">About</a>
                </li>

                <li>
                    <a href="<?= BASE_URL ?>/public/contact.php"
                       data-i18n="nav_contact">Contact</a>
                </li>

                <li>
                    <a href="<?= BASE_URL ?>/public/support.php"
                       style="color:var(--forest);font-weight:600;"
                       data-i18n="nav_support">Support</a>
                </li>
            </ul>

        </div>
    </nav>

</header>

<!-- ================= HERO ================= -->

<section class="support-hero">

    <h1 data-i18n="support_title">
        Customer Support
    </h1>

    <p data-i18n="support_subtitle">
        We're here to help! Browse our FAQs or send us a message.
    </p>

    <div class="support-hero-cards">

        <div class="support-hero-card">
            <i class="fa-solid fa-clock"></i>
            <span>24/7 Available</span>
        </div>

        <div class="support-hero-card">
            <i class="fa-solid fa-reply"></i>
            <span>Reply within 24h</span>
        </div>

        <div class="support-hero-card">
            <i class="fa-solid fa-shield-halved"></i>
            <span>Secure & Private</span>
        </div>

    </div>

</section>

<!-- ================= CONTACT INFORMATION ================= -->

<div class="contact-info-strip">

    <div class="contact-info-item">
        <i class="fa-solid fa-envelope"></i>
        <h4>Email Us</h4>
        <p>support@sigmabuys.com</p>
    </div>

    <div class="contact-info-item">
        <i class="fa-solid fa-phone"></i>
        <h4>Call Us</h4>
        <p>+1 (800) 123-4567</p>
    </div>

    <div class="contact-info-item">
        <i class="fa-solid fa-location-dot"></i>
        <h4>Office Hours</h4>
        <p>Mon–Fri, 9am–6pm EST</p>
    </div>

</div>

<!-- ================= MAIN SUPPORT LAYOUT ================= -->

<div class="support-layout">

    <!-- LEFT SIDE: FAQ AND CUSTOMER TICKETS -->

    <div>

        <section class="faq-section">

            <h2 data-i18n="support_faq">
                Frequently Asked Questions
            </h2>

            <?php

            $faqs = [

                [
                    'q' => 'How do I track my order?',
                    'a' => 'Once your order is shipped, you can track it in your Profile → My Orders page. You also receive an email confirmation with your order details.'
                ],

                [
                    'q' => 'What is your return policy?',
                    'a' => 'We offer a 30-day hassle-free return policy. Items must be unused and in original packaging. Contact us to initiate a return.'
                ],

                [
                    'q' => 'Do you ship internationally?',
                    'a' => 'Yes! We ship to over 50 countries. International shipping rates and delivery times vary by destination and are calculated at checkout.'
                ],

                [
                    'q' => 'How do I pay with a card online?',
                    'a' => 'We use Stripe for secure online payments. Select Pay Online (Card) at checkout and enter your card details.'
                ],

                [
                    'q' => 'Is my payment information secure?',
                    'a' => 'Your card information is processed by Stripe. SigmaBuys should not store raw card details.'
                ],

                [
                    'q' => 'What if an item is missing from my order?',
                    'a' => 'Please submit a support ticket with your order number and details so our support team can investigate.'
                ],

                [
                    'q' => 'Can I change or cancel my order?',
                    'a' => 'Contact support as soon as possible if you need to change or cancel an order. Whether it can be changed depends on its processing status.'
                ],

                [
                    'q' => 'How do I use a discount code?',
                    'a' => 'If a discount code is available, enter it in the promo code field during checkout.'
                ]

            ];

            foreach ($faqs as $i => $faq):
            ?>

                <div class="faq-item" id="faq-<?= $i ?>">

                    <div class="faq-question"
                         role="button"
                         tabindex="0"
                         aria-expanded="false"
                         onclick="toggleFAQ(<?= $i ?>)"
                         onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleFAQ(<?= $i ?>)}">

                        <span>
                            <?= htmlspecialchars($faq['q']) ?>
                        </span>

                        <i class="fa-solid fa-chevron-down"></i>

                    </div>

                    <div class="faq-answer">
                        <?= htmlspecialchars($faq['a']) ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </section>

        <!-- CUSTOMER'S OWN SUPPORT TICKETS -->

        <?php if (is_logged_in() && !is_admin()): ?>

            <section class="my-tickets-section">

                <p>
                    <a href="messages.php">
                        <i class="fa-regular fa-comments"></i>
                        Open private message inbox
                    </a>
                </p>

                <h2 data-i18n="support_my_tickets">
                    My Support Tickets
                </h2>

                <?php if (empty($myTickets)): ?>

                    <p style="color:var(--ink-soft);font-size:14px;">
                        You haven't submitted any support tickets yet.
                    </p>

                <?php else: ?>

                    <?php foreach ($myTickets as $t): ?>

                        <div class="ticket-card">

                            <div class="ticket-card-header">

                                <h4>
                                    <?= htmlspecialchars($t['Subject']) ?>
                                </h4>

                                <span class="ticket-badge <?= htmlspecialchars(strtolower($t['Status'])) ?>">
                                    <?= htmlspecialchars($t['Status']) ?>
                                </span>

                            </div>

                            <div class="ticket-meta">

                                <i class="fa-solid fa-tag"
                                   style="color:var(--forest);margin-right:4px;">
                                </i>

                                <?= htmlspecialchars($t['Category']) ?>

                                &nbsp;·&nbsp;

                                <i class="fa-regular fa-clock"
                                   style="margin-right:4px;">
                                </i>

                                <?= htmlspecialchars(substr($t['CreatedAt'], 0, 10)) ?>

                            </div>

                            <?php if (!empty($t['AdminReply'])): ?>

                                <div class="ticket-reply">

                                    <strong>SigmaBuys Support:</strong><br>

                                    <?= nl2br(htmlspecialchars($t['AdminReply'])) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </div>

    <!-- RIGHT SIDE: CONTACT FORM -->

    <aside>

        <div class="contact-form-card">

            <h2 data-i18n="support_contact_us">
                Send Us a Message
            </h2>

            <div class="form-success" id="ticketSuccess">

                <i class="fa-solid fa-circle-check"
                   style="margin-right:8px;">
                </i>

                <span data-i18n="support_success">
                    Message sent! We'll reply within 24 hours.
                </span>

            </div>

            <div class="form-error-msg"
                 id="ticketError"
                 role="alert">
            </div>

            <form id="ticketForm" novalidate>

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="form-group">

                    <label for="t_name" data-i18n="support_name">
                        Your Name
                    </label>

                    <input
                        type="text"
                        id="t_name"
                        name="name"
                        value="<?= htmlspecialchars(current_user_name() ?? '') ?>"
                        placeholder="Your name"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="t_email" data-i18n="support_email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="t_email"
                        name="email"
                        value="<?= htmlspecialchars(current_user_email() ?? '') ?>"
                        placeholder="you@example.com"
                        maxlength="190"
                        autocomplete="email"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="t_category" data-i18n="support_category">
                        Category
                    </label>

                    <select id="t_category" name="category">

                        <option value="General">General Question</option>
                        <option value="Order">Order Issue</option>
                        <option value="Payment">Payment Problem</option>
                        <option value="Returns">Returns & Refunds</option>
                        <option value="Shipping">Shipping & Delivery</option>
                        <option value="Technical">Technical Issue</option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="t_subject" data-i18n="support_subject">
                        Subject
                    </label>

                    <input
                        type="text"
                        id="t_subject"
                        name="subject"
                        placeholder="Brief description of your issue"
                        maxlength="200"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="t_message" data-i18n="support_message">
                        Message
                    </label>

                    <textarea
                        id="t_message"
                        name="message"
                        rows="5"
                        maxlength="5000"
                        placeholder="Describe your issue in detail..."
                        required
                    ></textarea>

                </div>

                <button type="submit"
                        class="form-submit-btn"
                        id="ticketSubmitBtn">

                    <i class="fa-solid fa-paper-plane"></i>

                    <span data-i18n="support_send">
                        Send Message
                    </span>

                </button>

            </form>

        </div>

    </aside>

</div>

<!-- ================= FOOTER ================= -->

<footer>

    <div class="footer-content"
         style="padding:40px 7%;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:30px;background:var(--ink);color:#fff;">

        <div>

            <h3 style="font-family:'Fraunces',serif;color:#fff;margin-bottom:12px;">
                SigmaBuys
            </h3>

            <p style="font-size:14px;color:rgba(255,255,255,0.65);">
                Premium DIY kits for makers of all levels.
            </p>

        </div>

        <div>

            <h4 style="margin-bottom:12px;color:rgba(255,255,255,0.85);"
                data-i18n="footer_quick_links">
                Quick Links
            </h4>

            <ul style="list-style:none;padding:0;">

                <li style="margin-bottom:8px;">
                    <a href="index.php"
                       style="color:rgba(255,255,255,0.65);font-size:14px;"
                       data-i18n="nav_home">Home</a>
                </li>

                <li style="margin-bottom:8px;">
                    <a href="shop.php"
                       style="color:rgba(255,255,255,0.65);font-size:14px;"
                       data-i18n="nav_shop">Shop</a>
                </li>

                <li style="margin-bottom:8px;">
                    <a href="about.php"
                       style="color:rgba(255,255,255,0.65);font-size:14px;"
                       data-i18n="nav_about">About</a>
                </li>

                <li style="margin-bottom:8px;">
                    <a href="support.php"
                       style="color:rgba(255,255,255,0.65);font-size:14px;"
                       data-i18n="nav_support">Support</a>
                </li>

            </ul>

        </div>

    </div>

    <div class="footer-bottom"
         style="background:#0f1a16;text-align:center;padding:14px;">

        <p style="color:rgba(255,255,255,0.5);font-size:13px;"
           data-i18n="footer_rights">
            © 2026 SigmaBuys | All Rights Reserved.
        </p>

    </div>

</footer>

<script>
/* ================= FAQ ACCORDION ================= */

function toggleFAQ(index) {

    const item = document.getElementById('faq-' + index);

    if (!item) {
        return;
    }

    const isOpen = item.classList.contains('open');

    document.querySelectorAll('.faq-item.open').forEach(element => {
        element.classList.remove('open');

        const question = element.querySelector('.faq-question');

        if (question) {
            question.setAttribute('aria-expanded', 'false');
        }
    });

    if (!isOpen) {

        item.classList.add('open');

        const question = item.querySelector('.faq-question');

        if (question) {
            question.setAttribute('aria-expanded', 'true');
        }
    }
}

/* ================= HAMBURGER MENU ================= */

const hBtn = document.getElementById('hamburgerBtn');
const mMenu = document.getElementById('mobileMenu');

if (hBtn && mMenu) {

    hBtn.addEventListener('click', () => {

        const expanded =
            hBtn.getAttribute('aria-expanded') === 'true';

        hBtn.setAttribute(
            'aria-expanded',
            String(!expanded)
        );

        hBtn.classList.toggle('active');
        mMenu.classList.toggle('active');

    });
}

/* ================= SUPPORT TICKET AJAX ================= */

const ticketForm = document.getElementById('ticketForm');

if (ticketForm) {

    ticketForm.addEventListener('submit', async (event) => {

        event.preventDefault();

        const btn = document.getElementById('ticketSubmitBtn');
        const success = document.getElementById('ticketSuccess');
        const error = document.getElementById('ticketError');

        const name = document.getElementById('t_name').value.trim();
        const email = document.getElementById('t_email').value.trim();
        const subject = document.getElementById('t_subject').value.trim();
        const message = document.getElementById('t_message').value.trim();

        success.style.display = 'none';
        error.style.display = 'none';

        if (!name || !email || !subject || !message) {

            error.textContent = 'Please complete all required fields.';
            error.style.display = 'block';

            return;
        }

        if (message.length < 10) {

            error.textContent = 'Please provide at least 10 characters in your message.';
            error.style.display = 'block';

            return;
        }

        btn.disabled = true;

        btn.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';

        try {

            const response = await fetch(
                'submit_ticket.php',
                {
                    method: 'POST',
                    body: new FormData(ticketForm),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {

                throw new Error(
                    data.error || 'Unable to submit your support ticket.'
                );
            }

            success.style.display = 'block';

            ticketForm.reset();

            success.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });

        } catch (err) {

            error.textContent =
                err.message || 'Network error. Please try again.';

            error.style.display = 'block';

        } finally {

            btn.disabled = false;

            btn.innerHTML =
                '<i class="fa-solid fa-paper-plane"></i> ' +
                '<span data-i18n="support_send">Send Message</span>';

        }

    });

}
</script>

<!-- ================= LANGUAGE SUPPORT ================= -->

<script src="<?= BASE_URL ?>/assets/js/i18n.js"></script>

<script src="<?= BASE_URL ?>/assets/js/translations/en.js"></script>
<script src="<?= BASE_URL ?>/assets/js/translations/fr.js"></script>
<script src="<?= BASE_URL ?>/assets/js/translations/es.js"></script>
<script src="<?= BASE_URL ?>/assets/js/translations/ar.js"></script>
<script src="<?= BASE_URL ?>/assets/js/translations/ur.js"></script>

<!-- ================= CHAT WIDGET ================= -->

<script src="<?= BASE_URL ?>/assets/js/chat_widget.js"></script>

</body>
</html>
