<?php
// Minimal bootstrap. Keeps includes in one place.

// 1. Load Database Core
require_once __DIR__ . '/Core/Database.php';

// 2. Load Repositories
require_once __DIR__ . '/Repositories/BaseRepository.php';
require_once __DIR__ . '/Repositories/InventoryRepository.php';
require_once __DIR__ . '/Repositories/WorkersRepository.php';
require_once __DIR__ . '/Repositories/JobOrdersRepository.php';
require_once __DIR__ . '/Repositories/MessagesRepository.php';
require_once __DIR__ . '/Repositories/ProductsRepository.php';
require_once __DIR__ . '/Repositories/TransactionsRepository.php';

// 3. Global Repository Instances (No $store needed)
$productsRepo     = new ProductsRepository();
$inventoryRepo    = new InventoryRepository();
$workersRepo      = new WorkersRepository();
$jobOrdersRepo    = new JobOrdersRepository();
$transactionsRepo = new TransactionsRepository();
$messagesRepo     = new MessagesRepository();