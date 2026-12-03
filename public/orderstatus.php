<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

header('Content-Type: application/json');

if (!is_logged_in() || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

require_csrf_ajax();

$allowedStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

$orderId = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
$status  = $_POST['status'] ?? '';

if ($orderId <= 0 || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid order or status']);
    exit;
}

try {
    $prevStmt = $conn->prepare('SELECT Status FROM Orders WHERE OrderID = :id');
    $prevStmt->execute([':id' => $orderId]);
    $previousStatus = $prevStmt->fetchColumn();

    $stmt = $conn->prepare('UPDATE Orders SET Status = :status, UpdatedAt = NOW(), UpdatedBy = :updated_by WHERE OrderID = :id');
    $stmt->execute([':status' => $status, ':updated_by' => current_user_id(), ':id' => $orderId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Order not found']);
        exit;
    }

    // FIX (M-16): audit trail for every admin order-status change.
    audit_log($conn, current_user_id(), 'order.status_change', 'Order', $orderId, ['status' => $previousStatus], ['status' => $status]);

    echo json_encode(['success' => true, 'order_id' => $orderId, 'status' => $status]);
} catch (PDOException $e) {
    // Log the precise error message for debugging
    error_log('orderstatus.php: failed to update OrderID ' . $orderId . ' to status ' . $status . ' — ' . $e->getMessage());

    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not update the order. Please try again.']);
}