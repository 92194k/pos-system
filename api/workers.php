<?php
require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');
$repo = $workersRepo;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    // Always fetch fresh from DB
    json_ok($repo->getAllWorkers());
}

if ($method === 'POST') {
    $data = json_body();
    if (empty($data['name'])) json_error('Worker name is required');
    
    if ($repo->createWorker($data)) {
        json_ok(['message' => 'Worker added successfully!']);
    } else {
        json_error('Database Error: Failed to save worker.', 500);
    }
}

if ($method === 'PUT') {
    if (!$id) json_error('Missing ID');
    $data = json_body();
    if ($repo->update($id, $data)) {
        json_ok(['message' => 'Worker updated!']);
    } else {
        json_error('Update failed');
    }
}

if ($method === 'DELETE') {
    if (!$id) json_error('Missing ID');
    if ($repo->delete($id)) {
        json_ok(['message' => 'Worker deleted']);
    } else {
        json_error('Delete failed');
    }
}