<?php

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../app/Repositories/TransactionsRepository.php';

$repo = new TransactionsRepository();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($method === 'GET') {
    // Check if the frontend is asking for today's summary
    if (isset($_GET['summary']) && $_GET['summary'] === 'today') {
        json_ok(['daily_total' => $repo->getTodayTotal()]);
    }

    if ($id) {
        $item = $repo->find($id);
        if (!$item) json_error('Transaction not found', 404);
        json_ok($item);
    }
    
    // Returns all sales records from MySQL
    json_ok($repo->all());
}

if ($method === 'POST') {
    $data = json_body();
    
    /**
     * SMART SYNC FIX: 
     * If 'total' is missing at the top level, look inside the 'payment' or 'receipt_data' 
     * objects sent by the JavaScript. This prevents the ₱0.00 error.
     */
    if (!isset($data['total']) || $data['total'] == 0) {
        if (isset($data['payment']['total'])) {
            $data['total'] = $data['payment']['total'];
        } elseif (isset($data['receipt_data']['payment']['total'])) {
            $data['total'] = $data['receipt_data']['payment']['total'];
        }
    }

    // Final safety check to ensure total is a valid number
    $data['total'] = (float)($data['total'] ?? 0);
    
    // Ensure payment method is captured correctly
    $data['payment_method'] = $data['payment_method'] ?? $data['payment']['method'] ?? 'Cash';
    
    // Use the specific creation method from TransactionsRepository
    $success = $repo->createTransaction($data);
    
    if ($success) {
        json_ok(['message' => 'Transaction recorded successfully']);
    } else {
        json_error('Failed to record transaction', 500);
    }
}

if ($method === 'DELETE') {
    // Usually, you don't delete transactions in a POS, but we'll keep it for admin cleanup
    if (!$id) json_error('Missing id');
    
    $ok = $repo->delete($id);
    if (!$ok) json_error('Transaction not found', 404);
    
    json_ok(['message' => 'Transaction record removed']);
}

json_error('Method not allowed', 405);