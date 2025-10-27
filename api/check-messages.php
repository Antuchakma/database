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

if (!isset($_GET['user']) || !isset($_GET['last'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}

try {
    $message = new Message();
    $messages = [];

    // Get messages after the last message ID
    $newMessages = $this->db->all(
        "SELECT m.*,
                sender.full_name as sender_name,
                receiver.full_name as receiver_name
         FROM messages m
         JOIN users sender ON m.sender_id = sender.user_id
         JOIN users receiver ON m.receiver_id = receiver.user_id
         WHERE ((m.sender_id = ? AND m.receiver_id = ?)
            OR (m.sender_id = ? AND m.receiver_id = ?))
            AND m.message_id > ?
         ORDER BY m.sent_at ASC",
        [$_SESSION['user_id'], $_GET['user'], $_GET['user'], $_SESSION['user_id'], $_GET['last']]
    );

    // Mark new messages as read if they are for the current user
    $messageIds = array_map(
        function($m) { return $m['message_id']; },
        array_filter($newMessages, function($m) {
            return $m['receiver_id'] == $_SESSION['user_id'] && !$m['is_read'];
        })
    );
    if (!empty($messageIds)) {
        $message->markAsRead($messageIds, $_SESSION['user_id']);
    }

    echo json_encode([
        'success' => true,
        'messages' => $newMessages
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}