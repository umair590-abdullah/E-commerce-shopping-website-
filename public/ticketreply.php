<?php
/**
 * Admin-only AJAX endpoint: saves a reply (and/or status change) on a
 * support ticket. Called from admin/tickets.php.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

header('Content-Type: application/json');

if (!is_logged_in() || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

require_csrf_ajax();

$allowedStatuses = ['open', 'answered', 'closed'];

$ticketId = isset($_POST['ticket_id']) ? (int) $_POST['ticket_id'] : 0;
$reply    = trim($_POST['reply'] ?? '');
$status   = $_POST['status'] ?? '';

if ($ticketId <= 0 || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid ticket or status']);
    exit;
}

// A reply is optional on a pure status change, but if the admin is moving
// a ticket to "answered" they should actually be sending something.
if ($status === 'answered' && $reply === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Write a reply before marking this ticket as answered.']);
    exit;
}

try {
    if ($reply !== '') {
        $stmt = $conn->prepare(
            'UPDATE SupportTickets SET AdminReply = :reply, Status = :status, UpdatedAt = NOW() WHERE TicketID = :id'
        );
        $stmt->execute([':reply' => $reply, ':status' => $status, ':id' => $ticketId]);
    } else {
        $stmt = $conn->prepare(
            'UPDATE SupportTickets SET Status = :status, UpdatedAt = NOW() WHERE TicketID = :id'
        );
        $stmt->execute([':status' => $status, ':id' => $ticketId]);
    }

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Ticket not found']);
        exit;
    }

    $fetchStmt = $conn->prepare('SELECT AdminReply, Status FROM SupportTickets WHERE TicketID = :id');
    $fetchStmt->execute([':id' => $ticketId]);
    $row = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    $statusLabels = ['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'];

    echo json_encode([
        'success'      => true,
        'ticket_id'    => $ticketId,
        'status'       => $row['Status'],
        'status_label' => $statusLabels[$row['Status']] ?? $row['Status'],
        'reply'        => $row['AdminReply'],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not save the reply. Please try again.']);
}