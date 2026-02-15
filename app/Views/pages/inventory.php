<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_name'])) {
    header('Location: login.php');
    exit();
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';

// Load data from repository (Database-driven)
require_once __DIR__ . '/../../bootstrap.php';

/** * Use the global $inventoryRepo from bootstrap.php
 * FIXED: Calling seededAll() which now pulls from MySQL inside the Repository.
 */
$inventory = $inventoryRepo->seededAll();

/** * Fetch recent logs for the sidebar panel.
 * We pull the latest 5 transactions to act as "Stock Movements".
 */
$pdo = Database::getInstance();
$stmtMove = $pdo->query("SELECT * FROM transactions ORDER BY created_at DESC LIMIT 5");
$stockMovements = $stmtMove->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Inventory Management - Machine System POS";
ob_start();
?>

<div class="dashboard-container">
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-cogs"></i>
                <h3>MACHINE POS</h3>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li class="menu-item">
                <a href="dashboard.php" class="menu-link">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="pos.php" class="menu-link">
                    <i class="fas fa-cash-register"></i>
                    <span>POS</span>
                </a>
            </li>
            <li class="menu-item active">
                <a href="inventory.php" class="menu-link">
                    <i class="fas fa-boxes"></i>
                    <span>Inventory</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="workers.php" class="menu-link">
                    <i class="fas fa-users"></i>
                    <span>Workers</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="job-orders.php" class="menu-link">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Job Orders</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="reports.php" class="menu-link">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="messages.php" class="menu-link">
                    <i class="fas fa-comments"></i>
                    <span>Messages</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="settings.php" class="menu-link">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li class="menu-item logout">
                <a href="logout.php" class="menu-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>

    <main class="main-content">
        <header class="inventory-header">
            <div class="header-left">
                <div class="header-title">
                    <i class="fas fa-boxes"></i>
                    <div>
                        <h1>Inventory Management</h1>
                        <p class="date-time" id="dateTime"></p>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <button class="add-item-btn" id="addItemBtn">
                    <i class="fas fa-plus"></i> Add New Item
                </button>
                <div class="profile-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($adminName); ?></span>
                </div>
            </div>
        </header>

        <div class="inventory-content">
            <div class="alerts-section" id="lowStockAlerts" style="display:none;"></div>

            <div class="inventory-controls">
                <div class="search-filter-section">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="inventorySearch" placeholder="Search by name, SKU, or category..." autocomplete="off">
                    </div>
                    <div class="filter-group">
                        <select id="categoryFilter" class="filter-select">
                            <option value="all">All Categories</option>
                            <option value="Parts">Parts</option>
                            <option value="Service">Services</option>
                        </select>
                        <select id="statusFilter" class="filter-select">
                            <option value="all">All Status</option>
                            <option value="in_stock">In Stock</option>
                            <option value="low_stock">Low Stock</option>
                            <option value="critical">Critical</option>
                        </select>
                        <button class="filter-btn" id="exportBtn">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>

                <div class="quick-stats">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-box"></i></div>
                        <div class="stat-info">
                            <span class="stat-value"><?php echo count($inventory); ?></span>
                            <span class="stat-label">Total Items</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-info">
                            <span class="stat-value"><?php echo count(array_filter($inventory, fn($i) => ($i['quantity'] ?? 0) > ($i['reorder_level'] ?? 5))); ?></span>
                            <span class="stat-label">In Stock</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="stat-info">
                            <span class="stat-value"><?php echo count(array_filter($inventory, fn($i) => ($i['quantity'] ?? 0) <= ($i['reorder_level'] ?? 5))); ?></span>
                            <span class="stat-label">Low Stock</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon primary"><i class="fas fa-dollar-sign"></i></div>
                        <div class="stat-info">
                            <span class="stat-value">₱<?php echo number_format(array_sum(array_map(fn($i) => ($i['quantity'] ?? 0) * ($i['cost'] ?? 0), $inventory)), 2); ?></span>
                            <span class="stat-label">Total Value</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="inventory-grid">
                <div class="table-section">
                    <div class="table-header">
                        <h3><i class="fas fa-list"></i> Inventory Items</h3>
                        <div class="table-actions">
                            <button class="view-btn active" data-view="table"><i class="fas fa-table"></i></button>
                            <button class="view-btn" data-view="grid"><i class="fas fa-th"></i></button>
                        </div>
                    </div>
                    
                    <div class="table-container">
                        <table class="inventory-table" id="inventoryTable">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Quantity</th>
                                    <th>Unit</th>
                                    <th>Cost</th>
                                    <th>Price</th>
                                    <th>Supplier</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($inventory)): ?>
                                    <tr><td colspan="10" style="text-align:center; padding:20px;">No inventory items found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($inventory as $item): ?>
                                    <?php 
                                        $qty = $item['quantity'] ?? 0;
                                        $reorder = $item['reorder_level'] ?? 5;
                                        $statusClass = ($qty <= ($reorder * 0.5)) ? 'critical' : (($qty <= $reorder) ? 'low_stock' : 'in_stock');
                                        $statusLabel = ucfirst(str_replace('_', ' ', $statusClass));
                                    ?>
                                    <tr data-id="<?php echo $item['id']; ?>" data-category="<?php echo htmlspecialchars($item['category']); ?>" data-status="<?php echo $statusClass; ?>">
                                        <td><span class="sku-badge"><?php echo htmlspecialchars($item['sku'] ?? 'N/A'); ?></span></td>
                                        <td class="item-name"><?php echo htmlspecialchars($item['name'] ?? 'Unknown'); ?></td>
                                        <td><span class="category-badge"><?php echo htmlspecialchars($item['category'] ?? 'Parts'); ?></span></td>
                                        <td class="quantity"><?php echo $qty === 999 ? '∞' : $qty; ?></td>
                                        <td><?php echo htmlspecialchars($item['unit'] ?? 'pcs'); ?></td>
                                        <td>₱<?php echo number_format($item['cost'] ?? 0, 2); ?></td>
                                        <td class="price">₱<?php echo number_format($item['price'] ?? 0, 2); ?></td>
                                        <td><?php echo htmlspecialchars($item['supplier'] ?? 'N/A'); ?></td>
                                        <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                                        <td class="actions">
                                            <button class="action-icon edit-btn" data-id="<?php echo $item['id']; ?>" title="Edit"><i class="fas fa-edit"></i></button>
                                            <button class="action-icon adjust-btn" data-id="<?php echo $item['id']; ?>" title="Adjust Stock"><i class="fas fa-exchange-alt"></i></button>
                                            <button class="action-icon delete-btn" data-id="<?php echo $item['id']; ?>" title="Delete"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="sidebar-panels">
                    <div class="panel-card">
                        <div class="panel-header">
                            <h3><i class="fas fa-history"></i> Stock Movements</h3>
                            <button class="panel-action" id="viewAllMovements">View All</button>
                        </div>
                        <div class="movement-list">
                            <?php if (empty($stockMovements)): ?>
                                <p style="padding:10px; font-size:0.8rem; color:#888;">No recent movements.</p>
                            <?php else: ?>
                                <?php foreach ($stockMovements as $movement): ?>
                                <div class="movement-item">
                                    <div class="movement-icon sale">
                                        <i class="fas fa-arrow-down"></i>
                                    </div>
                                    <div class="movement-content">
                                        <h5>Transaction #<?php echo $movement['id']; ?></h5>
                                        <p>Amount: ₱<?php echo number_format($movement['total'] ?? 0, 2); ?></p>
                                        <span class="movement-meta"><?php echo date('M d, H:i', strtotime($movement['created_at'])); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="panel-card">
                        <div class="panel-header">
                            <h3><i class="fas fa-chart-pie"></i> Quick Reports</h3>
                        </div>
                        <div class="report-options">
                            <button class="report-btn"><i class="fas fa-file-pdf"></i><span>Inventory Report</span></button>
                            <button class="report-btn"><i class="fas fa-chart-line"></i><span>Stock Movement</span></button>
                            <button class="report-btn"><i class="fas fa-exclamation-triangle"></i><span>Low Stock Items</span></button>
                            <button class="report-btn"><i class="fas fa-dollar-sign"></i><span>Valuation Report</span></button>
                        </div>
                    </div>

                    <div class="panel-card ml-panel">
                        <div class="panel-header">
                            <h3><i class="fas fa-brain"></i> Smart Forecast</h3>
                        </div>
                        <div class="forecast-content">
                            <div class="forecast-item">
                                <div class="forecast-icon"><i class="fas fa-trending-up"></i></div>
                                <div class="forecast-info">
                                    <h5>System Monitoring</h5>
                                    <p>Analyzing database for demand patterns...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="modal" id="itemModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-plus"></i> Add New Item</h3>
            <button class="close-modal" id="closeModal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="itemForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label>SKU</label>
                        <input type="text" id="itemSku" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>Item Name</label>
                        <input type="text" id="itemName" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select id="itemCategory" class="form-input" required>
                            <option value="Parts">Parts</option>
                            <option value="Service">Service</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" id="itemQuantity" class="form-input" required min="0">
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <input type="text" id="itemUnit" class="form-input" placeholder="e.g., piece, set, liter" required>
                    </div>
                    <div class="form-group">
                        <label>Cost Price</label>
                        <input type="number" id="itemCost" class="form-input" required min="0" step="0.01">
                    </div>
                    <div class="form-group">
                        <label>Selling Price</label>
                        <input type="number" id="itemPrice" class="form-input" required min="0" step="0.01">
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <input type="text" id="itemSupplier" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label>Reorder Level</label>
                        <input type="number" id="itemReorder" class="form-input" required min="0">
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" id="cancelBtn">Cancel</button>
                    <button type="submit" class="btn-primary">Save Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include '../layouts/dashboard-layout.php';
?>