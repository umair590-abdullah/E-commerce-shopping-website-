<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

require_customer();

$cartCount = cart_count();
$loggedIn  = is_logged_in();
$userName  = $loggedIn ? current_user_name() : '';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* ---------- Which products? (?ids=1,9) ---------- */
$MAX = 3;
$ids = [];
foreach (explode(',', (string)($_GET['ids'] ?? '')) as $raw) {
    $i = (int) trim($raw);
    if ($i > 0 && !in_array($i, $ids, true)) { $ids[] = $i; }
}
$validIds  = array_values(array_filter($ids, function ($i) use ($products) { return isset($products[$i]); }));
$missing   = count($ids) - count($validIds);
$truncated = count($validIds) > $MAX;
$validIds  = array_slice($validIds, 0, $MAX);
$n         = count($validIds);
$state     = $n === 0 ? 'empty' : ($n === 1 ? 'few' : 'ok');

/* ---------- Field definitions (default = shown in the default template) ---------- */
$fields = [
    'price' => ['label' => 'Price', 'default' => true, 'best' => 'min', 'bestLabel' => 'Lowest price',
        'val' => function ($p) { return $p['price']; },
        'fmt' => function ($p) { return '$' . number_format($p['price'], 2); }],
    'rating' => ['label' => 'Rating', 'default' => true, 'best' => 'max', 'bestLabel' => 'Highest rating',
        'val' => function ($p) { return $p['rating']; },
        'fmt' => function ($p) { return (int)$p['rating'] . ' out of 5'; }],
    'total_sales' => ['label' => 'Total sales', 'default' => true, 'best' => 'max', 'bestLabel' => 'Most sold',
        'val' => function ($p) { return $p['total_sales']; },
        'fmt' => function ($p) { return number_format($p['total_sales']) . ' sold'; }],
    'seller_verified' => ['label' => 'Seller badge', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['seller_verified'] ? 1 : 0; },
        'fmt' => function ($p) {
            return $p['seller_verified']
                ? '<span class="seller-badge is-verified"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified seller</span>'
                : '<span class="seller-badge not-verified"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> Not verified</span>';
        }],
    'seller_name' => ['label' => 'Seller', 'default' => false, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['seller_name']; },
        'fmt' => function ($p) { return h($p['seller_name']); }],
    'review_count' => ['label' => 'Number of reviews', 'default' => false, 'best' => 'max', 'bestLabel' => 'Most reviews',
        'val' => function ($p) { return $p['review_count']; },
        'fmt' => function ($p) { return number_format($p['review_count']) . ' reviews'; }],
    'spec_completeness' => ['label' => 'Spec completeness', 'default' => false, 'best' => 'max', 'bestLabel' => 'Most complete',
        'val' => function ($p) { return $p['spec_completeness']; },
        'fmt' => function ($p) { return (int)$p['spec_completeness'] . '% of details listed'; }],
    'delivery_days' => ['label' => 'Delivery time', 'default' => false, 'best' => 'min', 'bestLabel' => 'Fastest',
        'val' => function ($p) { return $p['delivery_days']; },
        'fmt' => function ($p) { return (int)$p['delivery_days'] . ' days'; }],
    'processor' => ['label' => 'Processor', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['processor'] ?? 'Not specified'; },
        'fmt' => function ($p) { return h($p['processor'] ?? 'Not specified'); }],
    'ram' => ['label' => 'Memory (RAM)', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['ram'] ?? 'Not specified'; },
        'fmt' => function ($p) { return h($p['ram'] ?? 'Not specified'); }],
    'storage' => ['label' => 'Storage', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['storage'] ?? 'Not specified'; },
        'fmt' => function ($p) { return h($p['storage'] ?? 'Not specified'); }],
    'graphics' => ['label' => 'Graphics', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['graphics'] ?? 'Not specified'; },
        'fmt' => function ($p) { return h($p['graphics'] ?? 'Not specified'); }],
    'display' => ['label' => 'Display', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['display'] ?? 'Not specified'; },
        'fmt' => function ($p) { return h($p['display'] ?? 'Not specified'); }],
    'usage' => ['label' => 'Recommended use', 'default' => true, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['usage'] ?? 'General use'; },
        'fmt' => function ($p) { return h($p['usage'] ?? 'General use'); }],
    'difficulty' => ['label' => 'Difficulty', 'default' => false, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['difficulty']; },
        'fmt' => function ($p) { return h($p['difficulty']); }],
    'category' => ['label' => 'Category', 'default' => false, 'best' => null, 'bestLabel' => '',
        'val' => function ($p) { return $p['category']; },
        'fmt' => function ($p) { return h($p['category']); }],
];

/* ---------- "Highest / Lowest" markers (only when values actually differ) ---------- */
$best = [];
$summary = ['top_sales' => [], 'top_sales_n' => 0, 'verified' => [], 'unverified' => []];
if ($state === 'ok') {
    foreach ($fields as $key => $f) {
        if (!$f['best']) { continue; }
        $vals = [];
        foreach ($validIds as $id) { $vals[$id] = $f['val']($products[$id]); }
        $target = $f['best'] === 'max' ? max($vals) : min($vals);
        if ($target === ($f['best'] === 'max' ? min($vals) : max($vals))) { continue; }  // all equal: no marker
        foreach ($vals as $id => $v) { if ($v == $target) { $best[$key][$id] = true; } }
    }
    $top = 0;
    foreach ($validIds as $id) { $top = max($top, $products[$id]['total_sales']); }
    $summary['top_sales_n'] = $top;
    foreach ($validIds as $id) {
        $p = $products[$id];
        if ($p['total_sales'] === $top) { $summary['top_sales'][] = $p['name']; }
        if ($p['seller_verified']) { $summary['verified'][] = $p['name']; } else { $summary['unverified'][] = $p['name']; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Compare Products | Sigma Buys</title>
<meta name="description" content="Compare laptops side by side by price, processor, memory, storage, graphics, display and seller credibility.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/style.css">
<link rel="stylesheet" href="/umair/sigmabuys/assets/css/compare.css">
<style>
.header-user{display:inline-flex;align-items:center;gap:6px;color:var(--ink);font-weight:600;}
.header-user i{color:var(--forest);}
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">
</head>

<body>
<a class="skip-link" href="#main">Skip to main content</a>
<script>window.SB_COMPARE_SCOPE = <?= (int)current_user_id() ?>;</script>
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
            <a href="/umair/sigmabuys/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        <?php else: ?>
            <a href="/umair/sigmabuys/auth/login.php"><i class="fa-solid fa-user"></i> Login</a>
            <a href="/umair/sigmabuys/auth/register.php">Register</a>
        <?php endif; ?>
        <a href="/umair/sigmabuys/public/cart.php" class="cart-link">
            <i class="fa-solid fa-cart-shopping"></i> Cart (<span id="cartCount"><?= $cartCount ?></span>)
        </a>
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
            <a href="/umair/sigmabuys/auth/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        <?php else: ?>
            <a href="/umair/sigmabuys/auth/login.php">Login</a>
            <a href="/umair/sigmabuys/auth/register.php">Register</a>
        <?php endif; ?>
        <a href="/umair/sigmabuys/public/cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart (<?= $cartCount ?>)</a>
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

<main id="main" tabindex="-1" class="compare-page">
<?php if ($state === 'ok' || $state === 'few'): ?>
    <p><a href="shop.php" class="btn-ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to shop</a></p>
<?php endif; ?>

    <h1>Compare products</h1>
    <p class="compare-lead">Review shortlisted products side by side, without switching between tabs.</p>

<?php if ($missing > 0): ?>
    <p class="msg msg-warning" role="alert"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <?= (int)$missing ?> product<?= $missing > 1 ? 's' : '' ?> in this link could not be found and <?= $missing > 1 ? 'were' : 'was' ?> skipped.</p>
<?php endif; ?>
<?php if ($truncated): ?>
    <p class="msg msg-warning" role="alert"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        You can compare up to <?= $MAX ?> products at a time. Only the first <?= $MAX ?> are shown.</p>
<?php endif; ?>

<?php if ($state === 'empty'): ?>
    <!-- EMPTY STATE -->
    <div class="state-box">
        <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
        <h2>No products selected yet</h2>
        <p>Tick “Compare” on two or three products in the shop, then open the comparison.</p>
        <a href="shop.php" class="btn-compare">Go to the shop</a>
    </div>

<?php elseif ($state === 'few'): ?>
    <!-- ERROR STATE: only one product -->
    <div class="state-box is-error" role="alert">
        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
        <h2>Add one more product to compare</h2>
        <p>A comparison needs at least 2 products. You have only selected
           <strong><?= h($products[$validIds[0]]['name']) ?></strong>.</p>
        <a href="shop.php" class="btn-compare">Choose another product</a>
    </div>

<?php else: ?>
    <!-- Neutral summary (no recommendation: sales/ratings show popularity, not quality) -->
    <section class="compare-summary" aria-labelledby="sumTitle">
        <strong id="sumTitle">At a glance</strong>
        <ul>
            <li>Most units sold: <strong><?= h(implode(', ', $summary['top_sales'])) ?></strong> (<?= number_format($summary['top_sales_n']) ?>).</li>
            <li>Verified seller: <?= $summary['verified'] ? h(implode(', ', $summary['verified'])) : 'none of these products' ?>.</li>
            <?php if ($summary['unverified']): ?><li>Seller not verified: <?= h(implode(', ', $summary['unverified'])) ?>.</li><?php endif; ?>
        </ul>
        <p class="caveat">Sales and ratings show popularity, not guaranteed quality. Check the specs and seller details yourself before you pay.</p>
    </section>

    <fieldset class="field-chooser" id="fieldChooser">
        <legend>Fields to compare</legend>
        <div class="field-list">
        <?php foreach ($fields as $key => $f): ?>
            <label><input type="checkbox" data-field="<?= h($key) ?>" data-default="<?= $f['default'] ? '1' : '0' ?>" <?= $f['default'] ? 'checked' : '' ?>> <?= h($f['label']) ?></label>
        <?php endforeach; ?>
        </div>
        <div class="chooser-actions">
            <button type="button" class="btn-ghost" id="fieldReset">Reset to default</button>
            <button type="button" class="btn-ghost" id="fieldSave"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save as my default</button>
        </div>
        <p class="msg msg-error" id="fieldError" role="alert" hidden></p>
    </fieldset>

    <div class="table-scroll" role="region" aria-labelledby="cmpCaption" tabindex="0">
    <table class="compare-table">
        <caption id="cmpCaption">Side-by-side comparison of <?= h(implode(' and ', array_map(function ($i) use ($products) { return $products[$i]['name']; }, $validIds))) ?></caption>
        <thead>
            <tr>
                <th scope="col"><span class="sr-only">Field</span></th>
            <?php foreach ($validIds as $id): $p = $products[$id];
                $rest = array_values(array_diff($validIds, [$id])); ?>
                <th scope="col">
                    <img class="col-img" src="<?= h($p['image']) ?>" alt="">
                    <span class="col-name"><?= h($p['name']) ?></span>
                    <div class="col-actions">
                        <a class="btn-compare" href="product.php?id=<?= (int)$id ?>">Choose this one<span class="sr-only">: <?= h($p['name']) ?></span></a>
                        <a class="btn-ghost remove-link" data-id="<?= (int)$id ?>" href="compare.php?ids=<?= h(implode(',', $rest)) ?>" aria-label="Remove <?= h($p['name']) ?> from comparison">Remove</a>
                    </div>
                </th>
            <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($fields as $key => $f): ?>
            <tr data-field="<?= h($key) ?>" <?= $f['default'] ? '' : 'hidden' ?>>
                <th scope="row"><?= h($f['label']) ?></th>
            <?php foreach ($validIds as $id): $p = $products[$id]; $isBest = !empty($best[$key][$id]); ?>
                <td<?= $isBest ? ' class="is-best"' : '' ?>>
                    <?= $f['fmt']($p) ?>
                    <?php if ($isBest): ?><br><span class="best-tag"><?= h($f['bestLabel']) ?></span><?php endif; ?>
                </td>
            <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php if ($n < $MAX): ?>
        <p style="margin-top:16px"><a href="shop.php" class="btn-ghost"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add another product</a></p>
    <?php endif; ?>
<?php endif; ?>
</main>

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

<script>
// Mobile menu
const hb = document.getElementById('hamburgerBtn'), mm = document.getElementById('mobileMenu');
if (hb && mm) hb.addEventListener('click', () => {
    hb.classList.toggle('active'); mm.classList.toggle('active');
    hb.setAttribute('aria-expanded', mm.classList.contains('active'));
});

<?php if ($state !== 'empty'): ?>
// Keep the shop page's selection in sync with this page's URL
SBCompare.set(<?= json_encode($validIds) ?>);
document.querySelectorAll('.remove-link').forEach(a => a.addEventListener('click', () => SBCompare.remove(a.dataset.id)));
<?php endif; ?>

<?php if ($state === 'ok'): ?>
// ---------- Field chooser (default template) ----------
const boxes = Array.from(document.querySelectorAll('#fieldChooser input[data-field]'));
const fieldError = document.getElementById('fieldError');
function setRow(key, on) {
    const row = document.querySelector('tr[data-field="' + key + '"]');
    if (row) row.hidden = !on;
}
function applyFields(keys) {
    boxes.forEach(b => { b.checked = keys.indexOf(b.dataset.field) !== -1; setRow(b.dataset.field, b.checked); });
}
function defaults() { return boxes.filter(b => b.dataset.default === '1').map(b => b.dataset.field); }
function labelOf(b) { return b.parentElement.textContent.trim(); }

const saved = SBCompare.getFields();           // user's saved default template, if any
if (saved && saved.some(k => boxes.some(b => b.dataset.field === k))) applyFields(saved);

boxes.forEach(b => b.addEventListener('change', () => {
    fieldError.hidden = true;
    if (!boxes.some(x => x.checked)) {         // ERROR STATE: nothing left to compare
        b.checked = true;
        fieldError.textContent = 'Keep at least one field visible, otherwise there is nothing to compare.';
        fieldError.hidden = false;
        return;
    }
    setRow(b.dataset.field, b.checked);
    SBCompare.toast(labelOf(b) + (b.checked ? ' row shown.' : ' row hidden.'));
}));
document.getElementById('fieldReset').addEventListener('click', () => {
    fieldError.hidden = true;
    SBCompare.clearFields(); applyFields(defaults());
    SBCompare.toast('Fields reset to the default template.', 'success');
});
document.getElementById('fieldSave').addEventListener('click', () => {
    fieldError.hidden = true;
    const ok = SBCompare.saveFields(boxes.filter(b => b.checked).map(b => b.dataset.field));
    if (ok) SBCompare.toast('Saved. These fields will be your default next time.', 'success');
    else { fieldError.textContent = 'Could not save in this browser (storage is blocked). Your choices still apply for this visit.'; fieldError.hidden = false; }
});
<?php endif; ?>
</script>
</body>
</html>