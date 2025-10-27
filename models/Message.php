<?php
class Message {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function sendMessage($senderId, $receiverId, $messageText) {
        try {
            $messageId = $this->db->insert(
                "INSERT INTO messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)",
                [$senderId, $receiverId, $messageText]
            );

            // Return the sent message with details
            return $this->getMessageById($messageId);
        } catch (Exception $e) {
            throw new Exception("Failed to send message: " . $e->getMessage());
        }
    }

    public function getMessageById($messageId) {
        return $this->db->single(
            "SELECT m.*,
                    sender.full_name as sender_name,
                    receiver.full_name as receiver_name
             FROM messages m
             JOIN users sender ON m.sender_id = sender.user_id
             JOIN users receiver ON m.receiver_id = receiver.user_id
             WHERE m.message_id = ?",
            [$messageId]
        );
    }

    public function getConversation($userId1, $userId2, $limit = 50, $before = null) {
        $params = [$userId1, $userId1, $userId2, $userId2];
        $beforeClause = "";
        
        if ($before) {
            $beforeClause = "AND m.message_id < ?";
            $params[] = $before;
        }

        return $this->db->all(
            "SELECT m.*,
                    sender.full_name as sender_name,
                    receiver.full_name as receiver_name
             FROM messages m
             JOIN users sender ON m.sender_id = sender.user_id
             JOIN users receiver ON m.receiver_id = receiver.user_id
             WHERE (m.sender_id = ? AND m.receiver_id = ?)
                OR (m.sender_id = ? AND m.receiver_id = ?)
                $beforeClause
             ORDER BY m.sent_at DESC
             LIMIT ?",
            array_merge($params, [$limit])
        );
    }

    public function getConversations($userId) {
        return $this->db->all(
            "WITH LastMessages AS (
                SELECT 
                    CASE 
                        WHEN sender_id = ? THEN receiver_id
                        ELSE sender_id
                    END as contact_id,
                    MAX(message_id) as last_message_id
                FROM messages
                WHERE sender_id = ? OR receiver_id = ?
                GROUP BY contact_id
            )
            SELECT 
                m.*,
                sender.full_name as sender_name,
                receiver.full_name as receiver_name,
                contact.full_name as contact_name,
                contact.user_id as contact_id,
                (SELECT COUNT(*) 
                 FROM messages 
                 WHERE sender_id = contact.user_id 
                 AND receiver_id = ? 
                 AND is_read = 0) as unread_count
            FROM LastMessages lm
            JOIN messages m ON m.message_id = lm.last_message_id
            JOIN users sender ON m.sender_id = sender.user_id
            JOIN users receiver ON m.receiver_id = receiver.user_id
            JOIN users contact ON lm.contact_id = contact.user_id
            ORDER BY m.sent_at DESC",
            [$userId, $userId, $userId, $userId]
        );
    }

    public function markAsRead($messageIds, $userId) {
        if (empty($messageIds)) return true;

        $placeholders = str_repeat('?,', count($messageIds) - 1) . '?';
        $params = array_merge($messageIds, [$userId]);

        return $this->db->query(
            "UPDATE messages 
             SET is_read = 1 
             WHERE message_id IN ($placeholders) 
             AND receiver_id = ?",
            $params
        );
    }

    public function getUnreadCount($userId) {
        $result = $this->db->single(
            "SELECT COUNT(*) as count 
             FROM messages 
             WHERE receiver_id = ? 
             AND is_read = 0",
            [$userId]
        );
        return $result['count'];
    }

    public function deleteMessage($messageId, $userId) {
        return $this->db->query(
            "DELETE FROM messages 
             WHERE message_id = ? 
             AND (sender_id = ? OR receiver_id = ?)",
            [$messageId, $userId, $userId]
        );
    }

    public function searchMessages($userId, $query) {
        return $this->db->all(
            "SELECT m.*,
                    sender.full_name as sender_name,
                    receiver.full_name as receiver_name
             FROM messages m
             JOIN users sender ON m.sender_id = sender.user_id
             JOIN users receiver ON m.receiver_id = receiver.user_id
             WHERE (m.sender_id = ? OR m.receiver_id = ?)
             AND m.message_text LIKE ?
             ORDER BY m.sent_at DESC
             LIMIT 50",
            [$userId, $userId, "%$query%"]
        );
    }
}