<?php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'models/Message.php';

$auth = Auth::getInstance();
$auth->requireLogin();

$message = new Message();
$conversations = $message->getConversations($_SESSION['user_id']);

// Get user info if specific conversation is selected
$selectedUser = null;
if (isset($_GET['user'])) {
    $db = Database::getInstance();
    $selectedUser = $db->single(
        "SELECT * FROM users WHERE user_id = ?",
        [$_GET['user']]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Bhalo-Basha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid py-4">
        <div class="row">
            <!-- Conversations List -->
            <div class="col-md-4 col-lg-3">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">Messages</h5>
                    </div>
                    <div class="list-group list-group-flush conversations-list">
                        <?php foreach ($conversations as $conv): ?>
                            <a href="?user=<?php echo $conv['contact_id']; ?>" 
                               class="list-group-item list-group-item-action <?php echo isset($_GET['user']) && $_GET['user'] == $conv['contact_id'] ? 'active' : ''; ?>">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="avatar-circle-sm">
                                            <?php echo strtoupper(substr($conv['contact_name'], 0, 1)); ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($conv['contact_name']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo date('M j', strtotime($conv['sent_at'])); ?>
                                            </small>
                                        </div>
                                        <p class="mb-0 text-truncate small">
                                            <?php if ($conv['sender_id'] == $_SESSION['user_id']): ?>
                                                <span class="text-muted">You: </span>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($conv['message_text']); ?>
                                        </p>
                                        <?php if ($conv['unread_count'] > 0): ?>
                                            <span class="badge bg-primary rounded-pill">
                                                <?php echo $conv['unread_count']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>

                        <?php if (empty($conversations)): ?>
                            <div class="list-group-item text-center text-muted">
                                No conversations yet
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="col-md-8 col-lg-9">
                <?php if ($selectedUser): ?>
                    <div class="card shadow-sm">
                        <div class="card-header bg-white">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avatar-circle-sm">
                                        <?php echo strtoupper(substr($selectedUser['full_name'], 0, 1)); ?>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($selectedUser['full_name']); ?></h5>
                                </div>
                            </div>
                        </div>
                        <div class="card-body chat-area" id="chatArea">
                            <div id="messageList" class="d-flex flex-column-reverse mb-3">
                                <!-- Messages will be loaded here -->
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <form id="messageForm" class="message-form">
                                <input type="hidden" id="receiverId" value="<?php echo $selectedUser['user_id']; ?>">
                                <div class="input-group">
                                    <input type="text" id="messageText" class="form-control" 
                                           placeholder="Type your message..." required>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Send
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-chat-dots display-4 text-muted"></i>
                            <h4 class="mt-3">Select a conversation</h4>
                            <p class="text-muted">Choose a conversation from the list to start messaging</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($selectedUser): ?>
    <script>
        const messageList = document.getElementById('messageList');
        const messageForm = document.getElementById('messageForm');
        const messageText = document.getElementById('messageText');
        const receiverId = document.getElementById('receiverId').value;
        let lastMessageId = 0;

        // Load initial messages
        loadMessages();

        // Handle form submission
        messageForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (messageText.value.trim()) {
                sendMessage(messageText.value);
                messageText.value = '';
            }
        });

        // Load messages function
        function loadMessages() {
            fetch(`api/get-messages.php?user=${receiverId}&before=${lastMessageId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.messages.length > 0) {
                        const messages = data.messages.reverse();
                        messages.forEach(message => {
                            appendMessage(message);
                        });
                        if (lastMessageId === 0) {
                            messageList.scrollTop = messageList.scrollHeight;
                        }
                    }
                });
        }

        // Send message function
        function sendMessage(text) {
            fetch('api/send-message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    receiver_id: receiverId,
                    message: text
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    appendMessage(data.message);
                    messageList.scrollTop = messageList.scrollHeight;
                }
            });
        }

        // Append message to the list
        function appendMessage(message) {
            const isOwn = message.sender_id == <?php echo $_SESSION['user_id']; ?>;
            const messageHtml = `
                <div class="message ${isOwn ? 'message-sent' : 'message-received'}">
                    <div class="message-content">
                        <div class="message-text">${message.message_text}</div>
                        <small class="message-time">${formatTime(message.sent_at)}</small>
                    </div>
                </div>
            `;
            messageList.insertAdjacentHTML('beforeend', messageHtml);
            lastMessageId = Math.max(lastMessageId, message.message_id);
        }

        // Format time function
        function formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        // Poll for new messages
        setInterval(function() {
            fetch(`api/check-messages.php?user=${receiverId}&last=${lastMessageId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.messages.length > 0) {
                        data.messages.forEach(message => {
                            appendMessage(message);
                        });
                        messageList.scrollTop = messageList.scrollHeight;
                    }
                });
        }, 5000);
    </script>
    <?php endif; ?>
</body>
</html>