<?php
require_once __DIR__ . '/_helpers.php';
// Load bootstrap to get the existing $jobOrdersRepo instance
require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

$repo = $jobOrdersRepo; // Use the global instance from bootstrap
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        $item = $repo->find($id);
        if (!$item) json_error('Job Order not found', 404);
        json_ok($item);
    }
    json_ok($repo->getAllJobs());
}

if ($method === 'POST') {
    $data = json_body();
    
    // Validate required fields
    if (empty($data['customer_name']) || empty($data['job_no'])) {
        json_error('Missing required information (Customer or Job ID)');
    }

    // Ensure status and amount are set correctly
    $data['status'] = $data['status'] ?? 'pending';
    $data['amount'] = isset($data['amount']) ? (float)$data['amount'] : 0.00;
    
    // The createJob method in Repository expects these keys
    $success = $repo->createJob($data);
    
    if ($success) {
        json_ok(['message' => 'Job Order created successfully']);
    } else {
        json_error('Database Error: Failed to save Job Order', 500);
    }
}

if ($method === 'PUT') {
    if (!$id) json_error('Missing id');
    $data = json_body();
    
    // Ensure amount is handled if passed in the update
    if (isset($data['amount'])) {
        $data['amount'] = (float)$data['amount'];
    }

    if (count($data) === 1 && isset($data['status'])) {
        $updated = $repo->updateStatus($id, $data['status']);
    } else {
        $updated = $repo->update($id, $data);
    }

    if (!$updated) json_error('Update failed', 404);
    json_ok(['message' => 'Job Order updated successfully']);
}

if ($method === 'DELETE') {
    if (!$id) json_error('Missing id');
    if ($repo->delete($id)) {
        json_ok(['message' => 'Job Order deleted successfully']);
    } else {
        json_error('Delete failed', 404);
    }
}

json_error('Method not allowed', 405);