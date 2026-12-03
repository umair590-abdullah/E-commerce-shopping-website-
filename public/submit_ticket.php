<?php
/**
 * submit_ticket.php
 * ------------------------------------------------------------------
 * AJAX endpoint — receives support ticket form data, saves to DB.
 * Returns JSON: { success: true } | { error: "..." }
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_csrf_ajax();

$name     = trim($_POST['name']     ?? '');
$email    = trim($_POST['email']    ?? '');
$subject  = trim($_POST['subject']  ?? '');
$category = trim($_POST['category'] ?? 'General');
$message  = trim($_POST['message']  ?? '');

$errors = [];
if ($name === '')    $errors[] = 'Name is required.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
if ($subject === '') $errors[] = 'Subject is required.';
if ($message === '') $errors[] = 'Message is required.';

$allowedCategories = ['General', 'Order', 'Payment', 'Returns', 'Shipping', 'Technical'];
if (!in_array($category, $allowedCategories, true)) {
    $category = 'General';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['error' => implode(' ', $errors)]);
    exit;
}

try {
    $stmt = $conn->prepare(
        'INSERT INTO SupportTickets (UserID, Name, Email, Subject, Category, Message)
         VALUES (:user_id, :name, :email, :subject, :category, :message)'
    );
    $stmt->execute([
        ':user_id'  => current_user_id(), // null if not logged in — that's OK
        ':name'     => $name,
        ':email'    => $email,
        ':subject'  => $subject,
        ':category' => $category,
        ':message'  => $message,
    ]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save your ticket. Please try again.']);
}
