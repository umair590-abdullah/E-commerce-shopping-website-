
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/products_data.php';

require_customer_ajax();
require_csrf_ajax();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$id || !isset($products[$id]) ||
    !in_array($action, ['add','remove','toggle'], true)) {
    http_response_code(422);
    echo json_encode(['success'=>false,'error'=>'Invalid product or action']);
    exit;
}

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS Wishlists (
        WishlistID INT AUTO_INCREMENT PRIMARY KEY,
        UserID INT NOT NULL,
        ProductID INT NOT NULL,
        CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_wishlist_user_product (UserID, ProductID),
        INDEX idx_wishlist_user (UserID)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $userId = (int) current_user_id();

    $check = $conn->prepare(
        'SELECT WishlistID FROM Wishlists WHERE UserID=? AND ProductID=?'
    );
    $check->execute([$userId, $id]);

    $exists = (bool)$check->fetchColumn();

    if ($action === 'toggle') {
        $action = $exists ? 'remove' : 'add';
    }

    if ($action === 'add' && !$exists) {
        $stmt = $conn->prepare(
            'INSERT IGNORE INTO Wishlists (UserID, ProductID) VALUES (?, ?)'
        );
        $stmt->execute([$userId, $id]);

    } elseif ($action === 'remove' && $exists) {
        $stmt = $conn->prepare(
            'DELETE FROM Wishlists WHERE UserID=? AND ProductID=?'
        );
        $stmt->execute([$userId, $id]);
    }

    $count = $conn->prepare(
        'SELECT COUNT(*) FROM Wishlists WHERE UserID=?'
    );
    $count->execute([$userId]);

    echo json_encode([
        'success'=>true,
        'action'=>$action,
        'saved'=>$action==='add',
        'count'=>(int)$count->fetchColumn()
    ]);

} catch (Throwable $e) {
    error_log('Wishlist action failed: '.$e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success'=>false,
        'error'=>'Wishlist is temporarily unavailable. Please try again.'
    ]);
}
