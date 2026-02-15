<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_name'])) {
    header('Location: login.php');
    exit();
}

// 1. IMPORT REPOSITORIES (Connecting the engine)
require_once __DIR__ . '/../../bootstrap.php'; 

// 2. FETCH LIVE DATA FROM DATABASE
$adminName = $_SESSION['admin_name'] ?? 'Admin';

// Connect Summary Cards
$totalSalesToday   = $transactionsRepo->getTodayTotal(); 
$transactionsToday = $transactionsRepo->getTodayCount(); 
$lowStockItems     = count($inventoryRepo->getLowStockItems());
$predictedSales    = $totalSalesToday * 1.12; // Simple 12% growth forecast

// Connect Chart Data (Pulling from DB for the JS charts)
$dailySales      = $transactionsRepo->getSalesForLast7Days() ?? [];
$salesByCategory = $inventoryRepo->getSalesByCategory() ?? [];

// Connect Recent Activity (Pulling latest 5 jobs)
$recentJobs = array_slice($jobOrdersRepo->getAllJobs(), 0, 5);

$pageTitle = "Admin Dashboard - Machine System POS";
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
            <li class="menu-item active">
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
            <li class="menu-item">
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
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Dashboard</h1>
                <p class="date-time" id="dateTime"></p>
            </div>
            <div class="header-right">
                <div class="notifications">
                    <i class="fas fa-bell"></i>
                    <span class="badge" <?php echo $lowStockItems > 0 ? '' : 'style="display:none;"'; ?>><?php echo $lowStockItems; ?></span>
                </div>
                <div class="profile-dropdown">
                    <div class="profile-info">
                        <i class="fas fa-user-circle"></i>
                        <span><?php echo htmlspecialchars($adminName); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="dropdown-menu">
                        <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                        <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="summary-card sales">
                        <div class="card-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="card-content">
                            <h3>₱<?php echo number_format($totalSalesToday, 2); ?></h3>
                            <p>Total Sales Today</p>
                            <span class="trend" style="color:#22c55e;">Live</span>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="summary-card transactions">
                        <div class="card-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="card-content">
                            <h3><?php echo $transactionsToday; ?></h3>
                            <p>Transactions</p>
                            <span class="trend" style="color:#22c55e;">Today</span>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="summary-card inventory">
                        <div class="card-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="card-content">
                            <h3><?php echo $lowStockItems; ?></h3>
                            <p>Low Stock Items</p>
                            <span class="trend" <?php echo $lowStockItems > 0 ? 'style="color:#ef4444;"' : ''; ?>><?php echo $lowStockItems > 0 ? 'Alert' : 'OK'; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="summary-card forecast">
                        <div class="card-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="card-content">
                            <h3>₱<?php echo number_format($predictedSales, 2); ?></h3>
                            <p>Predicted Sales</p>
                            <span class="trend">Expected</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-xl-8 col-lg-7 mb-3">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h4>Daily Sales</h4>
                            <div class="chart-controls">
                                <select class="form-select form-select-sm">
                                    <option>Last 7 Days</option>
                                    <option>Last 30 Days</option>
                                    <option>Last 3 Months</option>
                                </select>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="dailySalesChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-5 mb-3">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h4>Sales by Category</h4>
                        </div>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="activity-card">
                        <div class="card-header">
                            <h4>Recent Activity</h4>
                            <a href="reports.php" class="btn btn-outline-primary btn-sm">View All</a>
                        </div>
                        <div class="activity-list" style="padding: 10px 0;">
                            <?php if (empty($recentJobs)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>No recent activity yet.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recentJobs as $job): ?>
                                    <div class="activity-item" style="display:flex; justify-content:space-between; align-items:center; padding: 12px 20px; border-bottom: 1px solid rgba(255,255,255,0.05);">
                                        <div>
                                            <span style="display:block; font-weight:600; font-size:0.9rem; color:#f1f5f9;"><?php echo htmlspecialchars($job['customer_name']); ?></span>
                                            <small style="color:#64748b;"><?php echo htmlspecialchars($job['services']); ?></small>
                                        </div>
                                        <span style="font-size:0.8rem; font-weight:700; color:<?php echo ($job['status'] === 'completed') ? '#22c55e' : '#f59e0b'; ?>;">
                                            <?php echo strtoupper($job['status']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
  window.DASHBOARD_DATA = {
    dailySales: <?php echo json_encode($dailySales, JSON_UNESCAPED_UNICODE); ?>,
    salesByCategory: <?php echo json_encode($salesByCategory, JSON_UNESCAPED_UNICODE); ?>
  };
</script>

<footer class="dashboard-footer">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12 text-center">
                <p>&copy; 2026 INNOVATIVE MACHINE POS SYSTEM v1.0.0 - All Rights Reserved</p>
            </div>
        </div>
    </div>
</footer>

<?php
$content = ob_get_clean();
include '../layouts/dashboard-layout.php';
?>