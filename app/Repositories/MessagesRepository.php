<?php

require_once __DIR__ . '/BaseRepository.php';

class MessagesRepository extends BaseRepository
{
    /**
     * RESTORED: Added ($store = null) to prevent ArgumentCountError from bootstrap.php.
     */
    public function __construct($store = null)
    {
        // Tell the parent to use the 'messages' table in MySQL
        parent::__construct('messages');
    }

    /**
     * RESTORED: Re-added seededAll() to satisfy the UI view (messages.php).
     * It now pulls real data from the database via the parent all() method.
     */
    public function seededAll(): array
    {
        return $this->all();
    }

    /**
     * Get all messages for the UI.
     */
    public function getAllMessages(): array
    {
        return $this->all();
    }

    /**
     * Send a new message
     */
    public function sendMessage(array $data): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO messages (sender, receiver, content, status) 
             VALUES (:sender, :receiver, :content, :status)"
        );

        return $stmt->execute([
            ':sender'   => $data['sender'] ?? $data['from'] ?? 'System',
            ':receiver' => $data['receiver'] ?? 'Admin',
            ':content'  => $data['content'] ?? $data['message'] ?? '',
            ':status'   => $data['status'] ?? 'unread'
        ]);
    }

    /**
     * Mark a message as read
     */
    public function markAsRead(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE messages SET status = 'read' WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Count unread messages for the dashboard badge
     */
    public function getUnreadCount(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM messages WHERE status = 'unread'");
        return (int)$stmt->fetchColumn();
    }

    /**
     * NEW: Delete a message from the database
     * Added to support the deleteCurrentMessage() function in messages.js
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM messages WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * SYSTEM INTENT: Automated Low Stock Alerts
     * Monitors inventory and messages the Admin automatically.
     */
    public function checkLowStockAlerts(): void
    {
        // SQL query to find items low in stock (less than 5)
        // Adjust 'inventory' and 'quantity' to match your actual database names if needed
        $stmt = $this->pdo->query("SELECT name FROM inventory WHERE quantity < 5");
        $lowItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lowItems as $item) {
            $alertContent = "Low Stock Alert: " . $item['name'] . " has less than 5 units remaining.";

            // Prevent spam: Check if this alert was already sent today
            $check = $this->pdo->prepare("SELECT id FROM messages WHERE content = :content AND DATE(created_at) = CURDATE()");
            $check->execute([':content' => $alertContent]);

            if (!$check->fetch()) {
                $this->sendMessage([
                    'sender'   => 'System',
                    'receiver' => 'Admin',
                    'content'  => $alertContent,
                    'status'   => 'unread'
                ]);
            }
        }
    }
}