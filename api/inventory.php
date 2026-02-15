<?php

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../app/bootstrap.php';

// Uses the global instance created in bootstrap
$repo = $inventoryRepo;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        // Updated call to match the new 1-argument find method
        $item = $repo->find($id);
        if (!$item) json_error('Not found', 404);
        json_ok($item);
    }
    json_ok($repo->seededAll());
}

if ($method === 'POST') {
    $data = json_body();
    
    // Define what goes into MySQL to prevent mismatches
    $cleanData = [
        'sku'           => $data['sku'] ?? '',
        'name'          => $data['name'] ?? '',
        'category'      => $data['category'] ?? 'Parts',
        'quantity'      => (int)($data['quantity'] ?? 0),
        'unit'          => $data['unit'] ?? 'pcs',
        'cost'          => (float)($data['cost'] ?? 0),
        'price'         => (float)($data['price'] ?? 0),
        'supplier'      => $data['supplier'] ?? 'N/A',
        'reorder_level' => (int)($data['reorder_level'] ?? 0),
        'status'        => $data['status'] ?? 'in_stock'
    ];
    
    // BaseRepository handles the DB insert
    $created = $repo->create($cleanData);
    
    if (!$created) {
        json_error('Database insert failed. Check if table columns match.');
    }
    
    json_ok($created);
}

if ($method === 'PUT') {
    if (!$id) json_error('Missing id');
    $data = json_body();
    $updated = $repo->update($id, $data);
    if (!$updated) json_error('Not found', 404);
    json_ok($updated);
}

if ($method === 'DELETE') {
    if (!$id) json_error('Missing id');
    $ok = $repo->delete($id);
    if (!$ok) json_error('Not found', 404);
    json_ok(true);
}

json_error('Method not allowed', 405);