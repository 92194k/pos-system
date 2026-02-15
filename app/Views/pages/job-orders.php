<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_name'])) {
    header('Location: login.php');
    exit();
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';

// Load fixed bootstrap
require_once __DIR__ . '/../../bootstrap.php';

/** * FIX: We use the global $jobOrdersRepo from bootstrap.php.
 * No more $store variable passed here.
 */
$jobOrders = $jobOrdersRepo->getAllJobs();
// Fetch available workers for the checklist
$availableWorkers = $workersRepo->getAllWorkers();

$pageTitle = "Job Orders - Machine System POS";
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
            <li class="menu-item"><a href="dashboard.php" class="menu-link"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <li class="menu-item"><a href="pos.php" class="menu-link"><i class="fas fa-cash-register"></i><span>POS</span></a></li>
            <li class="menu-item"><a href="inventory.php" class="menu-link"><i class="fas fa-boxes"></i><span>Inventory</span></a></li>
            <li class="menu-item"><a href="workers.php" class="menu-link"><i class="fas fa-users"></i><span>Workers</span></a></li>
            <li class="menu-item active"><a href="job-orders.php" class="menu-link"><i class="fas fa-clipboard-list"></i><span>Job Orders</span></a></li>
            <li class="menu-item"><a href="reports.php" class="menu-link"><i class="fas fa-chart-bar"></i><span>Reports</span></a></li>
            <li class="menu-item"><a href="messages.php" class="menu-link"><i class="fas fa-comments"></i><span>Messages</span></a></li>
            <li class="menu-item"><a href="settings.php" class="menu-link"><i class="fas fa-cog"></i><span>Settings</span></a></li>
            <li class="menu-item logout"><a href="logout.php" class="menu-link"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
        </ul>
    </nav>

    <main class="main-content">
        <header class="job-orders-header">
            <div class="header-left">
                <div class="header-title">
                    <i class="fas fa-clipboard-list"></i>
                    <div>
                        <h1>Job Orders Management</h1>
                        <p class="date-time" id="dateTime"></p>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <button class="add-job-btn" id="addJobBtn">
                    <i class="fas fa-plus-circle"></i> Add New Job Order
                </button>
            </div>
        </header>

        <div class="summary-cards">
            <div class="summary-card">
                <div class="card-icon" style="background: #3b82f6;"><i class="fas fa-clipboard-list"></i></div>
                <div class="card-info"><h3 id="totalJobs">0</h3><p>Total Jobs</p></div>
            </div>
            <div class="summary-card">
                <div class="card-icon" style="background: #f59e0b;"><i class="fas fa-clock"></i></div>
                <div class="card-info"><h3 id="pendingJobs">0</h3><p>Pending</p></div>
            </div>
            <div class="summary-card">
                <div class="card-icon" style="background: #8b5cf6;"><i class="fas fa-spinner"></i></div>
                <div class="card-info"><h3 id="ongoingJobs">0</h3><p>Ongoing</p></div>
            </div>
            <div class="summary-card">
                <div class="card-icon" style="background: #22c55e;"><i class="fas fa-check-circle"></i></div>
                <div class="card-info"><h3 id="completedJobs">0</h3><p>Completed</p></div>
            </div>
        </div>

        <div class="controls-section">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search customer or vehicle...">
            </div>
            <div class="filters">
                <select id="statusFilter" class="filter-select">
                    <option value="all">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="ongoing">Ongoing</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
        </div>

        <div class="table-container">
            <table class="job-orders-table">
                <thead>
                    <tr>
                        <th>Job Order ID</th>
                        <th>Customer Name</th>
                        <th>Vehicle Info</th>
                        <th>Assigned Worker(s)</th>
                        <th>Status</th>
                        <th>Date Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="jobOrdersTableBody">
                </tbody>
            </table>
        </div>
    </main>
</div>

<div class="modal" id="jobModal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Job Order</h2>
            <button class="close-modal" onclick="closeJobModal()">&times;</button>
        </div>
        <form id="jobForm" class="modal-body">
            <input type="hidden" id="jobId">
            <div class="form-section">
                <h3><i class="fas fa-user"></i> Customer Details</h3>
                <div class="form-row">
                    <div class="form-group"><label>Customer Name *</label><input type="text" id="customerName" required></div>
                    <div class="form-group"><label>Contact Number *</label><input type="tel" id="customerContact" required></div>
                </div>
            </div>
            <div class="form-section">
                <h3><i class="fas fa-car"></i> Vehicle Details</h3>
                <div class="form-row">
                    <div class="form-group"><label>Plate Number *</label><input type="text" id="vehiclePlate" required></div>
                    <div class="form-group"><label>Vehicle Model *</label><input type="text" id="vehicleModel" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Vehicle Type *</label>
                        <select id="vehicleType" required>
                            <option value="Sedan">Sedan</option>
                            <option value="SUV">SUV</option>
                            <option value="Pickup">Pickup</option>
                            <option value="Van">Van</option>
                            <option value="MPV">MPV</option>
                            <option value="Motorcycle">Motorcycle</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-section">
                <h3><i class="fas fa-wrench"></i> Services & Pricing</h3>
                <div class="services-checklist">
                    <label class="checkbox-label"><input type="checkbox" name="service" value="Oil Change"> Oil Change</label>
                    <label class="checkbox-label"><input type="checkbox" name="service" value="Brake Inspection"> Brake Inspection</label>
                    <label class="checkbox-label"><input type="checkbox" name="service" value="Tire Replacement"> Tire Replacement</label>
                    <label class="checkbox-label"><input type="checkbox" name="service" value="General Checkup"> General Checkup</label>
                </div>
                <div class="form-row" style="margin-top: 1rem;">
                    <div class="form-group">
                        <label>Service Amount (₱) *</label>
                        <input type="number" id="jobAmount" step="0.01" placeholder="0.00" required>
                    </div>
                </div>
            </div>
            <div class="form-section">
                <h3><i class="fas fa-user-tie"></i> Assigned Worker(s)</h3>
                <div class="workers-checklist">
                    <?php foreach ($availableWorkers as $worker): ?>
                    <label class="checkbox-label">
                        <input type="checkbox" name="worker" value="<?php echo htmlspecialchars($worker['name']); ?>"> 
                        <?php echo htmlspecialchars($worker['name']); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-section" id="statusSection" style="display:none;">
                <h3><i class="fas fa-info-circle"></i> Status</h3>
                <select id="jobStatus">
                    <option value="pending">Pending</option>
                    <option value="ongoing">Ongoing</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeJobModal()">Cancel</button>
                <button type="submit" class="btn-primary">Save Job Order</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="viewJobModal">
    <div class="modal-content modal-large">
        <div class="modal-header"><h2>Job Order Details</h2><button class="close-modal" onclick="closeViewModal()">&times;</button></div>
        <div class="modal-body view-mode" id="jobDetailsContent"></div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once '../layouts/dashboard-layout.php';
?>