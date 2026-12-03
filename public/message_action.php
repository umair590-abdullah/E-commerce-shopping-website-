
<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/../messaging_schema.php';

require_customer_ajax();
require_csrf_ajax();

header('Content-Type: application/json; charset=utf-8');

ensure_messaging_schema($conn);

$userId = (int)current_user_id();
$action = $_POST['action'] ?? 'list';

try {

    $q = $conn->prepare(
        'SELECT ThreadID FROM MessageThreads WHERE UserID=?'
    );
    $q->execute([$userId]);

    $threadId = (int)$q->fetchColumn();

    if (!$threadId) {
        $q = $conn->prepare(
            'INSERT INTO MessageThreads(UserID) VALUES(?)'
        );
        $q->execute([$userId]);

        $threadId = (int)$conn->lastInsertId();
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
            VALUES(?,?,'customer',?)"
        );

        $q->execute([$threadId,$userId,$msg]);

        $conn->prepare(
            "UPDATE MessageThreads
            SET UpdatedAt=NOW(),Status='open'
            WHERE ThreadID=?"
        )->execute([$threadId]);
    }

    $q = $conn->prepare(
        'SELECT MessageID,SenderRole,MessageText,SentAt
         FROM DirectMessages
         WHERE ThreadID=?
         ORDER BY MessageID ASC'
    );

    $q->execute([$threadId]);

    echo json_encode([
        'success'=>true,
        'messages'=>$q->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch(Throwable $e) {

    error_log('Customer messaging error: '.$e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success'=>false,
        'error'=>'Messaging is temporarily unavailable.'
    ]);
}
