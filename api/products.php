<?php

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../app/Repositories/ProductsRepository.php';

// Repository handles its own DB connection
$repo = new ProductsRepository();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    if ($id) {
        $item = $repo->find($id);
        if (!$item) json_error('Product not found', 404);
        json_ok($item);
    }
    // Fetches real-time data from MySQL
    json_ok($repo->getAll());
}

if ($method === 'POST') {
    $data = json_body();
    
    // Simple validation/casting
    $data['price'] = (float)($data['price'] ?? 0);
    
    // We use createProduct from our updated Repo or the parent create
    $success = $repo->create($data); 
    
    if ($success) {
        json_ok(['message' => 'Product created successfully']);
    } else {
        json_error('Failed to create product', 500);
    }
}

if ($method === 'PUT') {
    if (!$id) json_error('Missing id');
    $data = json_body();
    
    $updated = $repo->update($id, $data);
    if (!$updated) json_error('Product not found or update failed', 404);
    
    json_ok(['message' => 'Product updated successfully']);
}

if ($method === 'DELETE') {
    if (!$id) json_error('Missing id');
    
    $ok = $repo->delete($id);
    if (!$ok) json_error('Product not found', 404);
    
    json_ok(['message' => 'Product deleted successfully']);
}

json_error('Method not allowed', 405);