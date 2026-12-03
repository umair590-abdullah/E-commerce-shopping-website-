<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/carthelper.php';
require_once __DIR__ . '/products_data.php';

header('Content-Type: application/json');

block_admin_from_customer_ajax();
require_csrf_ajax();

$action = $_POST['action'] ?? '';
$id     = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$qty    = isset($_POST['qty']) ? (int) $_POST['qty'] : 1;

$existsInCatalog = isset($products[$id]);
$existsInCart    = isset($_SESSION['cart'][$id]);

// 'add' needs a real catalog product. 'remove' and 'update' just need the item to
// already be in the cart — that lets a stale line (product since removed from the
// catalog) still be cleared out or its quantity changed (e.g. down to 0 to remove
// it) instead of throwing an "Unknown product" error/notice.
$isStaleCartAction = in_array($action, ['remove', 'update'], true) && $existsInCart;
if (!$existsInCatalog && $action !== 'noop' && !$isStaleCartAction) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown product']);
    exit;
}

switch ($action) {
    case 'add':
        cart_add($id, $qty);
        break;
    case 'update':
        cart_update($id, $qty);
        break;
    case 'remove':
        cart_remove($id);
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
        exit;
}

$stillInCart = isset($_SESSION['cart'][$id]) && isset($products[$id]);

echo json_encode([
    'success'    => true,
    'count'      => cart_count(),
    'line_total' => $stillInCart ? round($products[$id]['price'] * $_SESSION['cart'][$id], 2) : 0,
    'qty'        => $_SESSION['cart'][$id] ?? 0,
    'subtotal'   => cart_subtotal($products),
]);