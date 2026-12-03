
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/../messaging_schema.php';

require_admin();
require_csrf_ajax();

header('Content-Type: application/json; charset=utf-8');

ensure_messaging_schema($conn);

$customerId = filter_input(
    INPUT_POST,
    'customer_id',
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? 'list';

try {

    if (!$customerId) {
        http_response_code(422);

        echo json_encode([
            'success'=>false,
            'error'=>'Choose a customer.'
        ]);
        exit;
    }

    $q = $conn->prepare(
        'SELECT ThreadID FROM MessageThreads WHERE UserID=?'
    );

    $q->execute([$customerId]);

    $threadId = (int)$q->fetchColumn();

    if (!$threadId) {
        http_response_code(404);

        echo json_encode([
            'success'=>false,
            'error'=>'No message thread exists for this customer.'
        ]);
        exit;
    }

    if ($action === 'send') {

        $msg = trim($_POST['message'] ?? '');

        if ($msg === '' || strlen($msg) > 2000) {
            http_response_code(422);

            echo json_encode([
                'success'=>false,
                'error'=>'Message must be between 1 and 2,000 characters.'
            ]);
            exit;
        }

        $q = $conn->prepare(
            "INSERT INTO DirectMessages
            (ThreadID,SenderID,SenderRole,MessageText)
            VALUES(?,?,'admin',?)"
        );

        $q->execute([
            $threadId,
            current_user_id(),
            $msg
        ]);

        $conn->prepare(
            "UPDATE MessageThreads
            SET UpdatedAt=NOW(),Status='answered'
            WHERE ThreadID=?"
        )->execute([$threadId]);
    }

    $q = $conn->prepare(
        'SELECT MessageID,SenderRole,MessageText,SentAt
         FROM DirectMessages
         WHERE ThreadID=?
         ORDER BY MessageID'
    );

    $q->execute([$threadId]);

    echo json_encode([
        'success'=>true,
        'messages'=>$q->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch(Throwable $e) {

    error_log('Admin messaging error: '.$e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'error'=>'Could not process message.'
    ]);
}
