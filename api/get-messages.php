<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../includes/Database.php';
require_once '../includes/Auth.php';
require_once '../models/Message.php';

$auth = Auth::getInstance();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['user'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing user parameter']);
    exit();
}

try {
    $message = new Message();
    $messages = $message->getConversation(
        $_SESSION['user_id'],
        $_GET['user'],
        50,
        $_GET['before'] ?? null
    );

    // Mark messages as read
    $messageIds = array_map(
        function($m) { return $m['message_id']; },
        array_filter($messages, function($m) {
            return $m['receiver_id'] == $_SESSION['user_id'] && !$m['is_read'];
        })
    );
    if (!empty($messageIds)) {
        $message->markAsRead($messageIds, $_SESSION['user_id']);
    }

    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}