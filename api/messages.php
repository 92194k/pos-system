<?php

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../app/Repositories/MessagesRepository.php';

$repo = new MessagesRepository();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    // Check for unread count if the dashboard asks for it
    if (isset($_GET['count_unread'])) {
        json_ok(['unread_count' => $repo->getUnreadCount()]);
    }

    if ($id) {
        $item = $repo->find($id);
        if (!$item) json_error('Message not found', 404);
        json_ok($item);
    }
    
    // Returns all internal messages from the DB
    json_ok($repo->all());
}

if ($method === 'POST') {
    $data = json_body();
    
    // Use the specific sendMessage method to handle column mapping (from/sender)
    $success = $repo->sendMessage($data);
    
    if ($success) {
        json_ok(['message' => 'Message sent successfully']);
    } else {
        json_error('Failed to send message', 500);
    }
}

if ($method === 'PUT') {
    if (!$id) json_error('Missing id');
    
    // Check if we are just marking as read
    if (isset($_GET['action']) && $_GET['action'] === 'read') {
        $updated = $repo->markAsRead($id);
    } else {
        $data = json_body();
        $updated = $repo->update($id, $data);
    }

    if (!$updated) json_error('Message update failed', 404);
    json_ok(['message' => 'Message updated']);
}

if ($method === 'DELETE') {
    if (!$id) json_error('Missing id');
    
    $ok = $repo->delete($id);
    if (!$ok) json_error('Message not found', 404);
    
    json_ok(['message' => 'Message deleted']);
}

json_error('Method not allowed', 405);