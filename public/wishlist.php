
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/products_data.php';

require_customer();

$conn->exec("CREATE TABLE IF NOT EXISTS Wishlists (
 WishlistID INT AUTO_INCREMENT PRIMARY KEY,
 UserID INT NOT NULL,
 ProductID INT NOT NULL,
 CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wishlist_user_product (UserID, ProductID),
 INDEX idx_wishlist_user (UserID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$stmt = $conn->prepare('SELECT ProductID FROM Wishlists WHERE UserID=? ORDER BY CreatedAt DESC');
$stmt->execute([current_user_id()]);
$ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

$items = [];
foreach ($ids as $id) {
    if (isset($products[$id])) {
        $items[$id] = $products[$id];
    }
}

function wh($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Wishlist | SigmaBuys</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.wish-wrap{max-width:1120px;margin:44px auto;padding:0 22px}
.wish-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.wish-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-top:24px}
.wish-card{background:#fff;border:1px solid #e4e9e5;border-radius:16px;padding:16px;box-shadow:0 8px 24px #14251a0c}
.wish-card img{width:100%;height:175px;object-fit:contain;background:#f7f9f7;border-radius:12px}
.wish-card h3{font-size:16px}
.wish-actions{display:flex;gap:8px;flex-wrap:wrap}
.wish-actions button,.wish-actions a{border:0;border-radius:9px;padding:10px 13px;text-decoration:none;cursor:pointer;font-weight:600}
.wish-add{background:#173d2c;color:#fff}
.wish-remove{background:#f2f4f2;color:#34443a}
.wish-empty{text-align:center;padding:65px 20px;background:#f7f9f7;border-radius:18px;margin-top:25px}
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">
</head>
<body>
<main class="wish-wrap">
    <div class="wish-head">
        <div>
            <p style="color:#557061">YOUR SAVED ITEMS</p>
            <h1>My Wishlist</h1>
            <p>Keep products here and return when you're ready.</p>
        </div>
        <a href="shop.php">← Continue shopping</a>
    </div>

    <?php if (!$items): ?>
        <section class="wish-empty">
            <i class="fa-regular fa-heart" style="font-size:38px"></i>
            <h2>Your wishlist is empty</h2>
            <p>Save products using the heart button while browsing.</p>
            <a href="shop.php">Explore products</a>
        </section>
    <?php else: ?>
        <div class="wish-grid">
            <?php foreach ($items as $id => $p): ?>
                <article class="wish-card" data-id="<?= $id ?>">
                    <img src="<?= wh($p['image']) ?>" alt="<?= wh($p['name']) ?>">
                    <h3><?= wh($p['name']) ?></h3>
                    <p>$<?= number_format((float)$p['price'], 2) ?></p>
                    <div class="wish-actions">
                        <button class="wish-add" data-add="<?= $id ?>">Add to cart</button>
                        <button class="wish-remove" data-remove="<?= $id ?>">Remove</button>
                        <a href="product.php?id=<?= $id ?>">Details</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<div id="wishStatus" role="status" aria-live="polite"
     style="position:fixed;bottom:20px;right:20px;background:#173d2c;color:#fff;padding:12px 18px;border-radius:10px;display:none">
</div>

<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const statusBox = document.getElementById('wishStatus');

function say(t) {
    statusBox.textContent = t;
    statusBox.style.display = 'block';
    setTimeout(() => statusBox.style.display = 'none', 2600);
}

async function post(data) {
    const r = await fetch('cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({...data, csrf_token: csrf})
    });
    return r.json();
}

document.querySelectorAll('[data-add]').forEach(b => {
    b.addEventListener('click', async () => {
        b.disabled = true;
        try {
            let d = await post({
                action: 'add',
                id: b.dataset.add,
                qty: 1
            });
            say(d.success ? 'Added to cart' : (d.error || 'Could not add item'));
        } catch (e) {
            say('Network error');
        } finally {
            b.disabled = false;
        }
    });
});

document.querySelectorAll('[data-remove]').forEach(b => {
    b.addEventListener('click', async () => {
        b.disabled = true;
        try {
            const r = await fetch('wishlist_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    action: 'remove',
                    product_id: b.dataset.remove,
                    csrf_token: csrf
                })
            });
            const d = await r.json();

            if (d.success) {
                b.closest('.wish-card').remove();
            } else {
                say(d.error || 'Could not remove item');
            }
        } catch (e) {
            say('Network error');
        }
    });
});
</script>
</body>
</html>
