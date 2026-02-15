<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_name'])) {
    header('Location: login.php');
    exit();
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';

// FIX: Load database repositories from bootstrap without changing anything else
require_once __DIR__ . '/../../bootstrap.php';

// Data placeholders (NOW CONNECTED TO DB)
$salesData = $transactionsRepo->getAllTransactions();
$servicesData = $jobOrdersRepo->getAllJobs();


// Totals (computed from data; 0.00 when no records)
$salesTotal = 0.0;
foreach ($salesData as $sale) {
    // FIX: Fallback check for different possible column names (total, amount, or total_price)
    $val = $sale['total'] ?? $sale['amount'] ?? $sale['total_price'] ?? 0;
    $salesTotal += (float)$val;
}

$servicesTotal = 0.0;
foreach ($servicesData as $service) {
    // FIX: Fallback check for job order amounts
    $sVal = $service['amount'] ?? $service['total'] ?? $service['price'] ?? 0;
    $servicesTotal += (float)$sVal;
}

$pageTitle = "Reports & Analytics - Machine System POS";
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
            <li class="menu-item active">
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
        <header class="reports-header">
            <div class="header-left">
                <div class="header-title">
                    <i class="fas fa-chart-line"></i>
                    <div>
                        <h1>Reports & Analytics</h1>
                        <p class="date-time" id="dateTime"></p>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <div class="profile-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($adminName); ?></span>
                </div>
            </div>
        </header>

        <div class="reports-content">
            <div class="filters-section">
                <div class="date-range">
                    <label><i class="fas fa-calendar"></i> Date Range:</label>
                    <input type="date" id="startDate" class="date-input" value="<?php echo date('Y-m-d'); ?>">
                    <span>to</span>
                    <input type="date" id="endDate" class="date-input" value="<?php echo date('Y-m-d'); ?>">
                    <button class="apply-btn" id="applyFilter">
                        <i class="fas fa-check"></i> Apply
                    </button>
                </div>
                <div class="report-filters">
                    <select id="reportType" class="filter-select">
                        <option value="all">All Reports</option>
                        <option value="sales">Sales Only</option>
                        <option value="services">Services Only</option>
                    </select>
                    <select id="paymentMethod" class="filter-select">
                        <option value="all">All Payments</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Digital">Digital</option>
                    </select>
                </div>
            </div>

            <div class="summary-section">
                <div class="summary-card sales">
                    <div class="card-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="totalSales">₱<?php echo number_format($salesTotal, 2); ?></h3>
                        <p>Total Sales</p>
                        <span class="trend">—</span>
                    </div>
                </div>
                <div class="summary-card customers">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="totalCustomers"><?php echo count(array_unique(array_column($salesData, 'id'))); ?></h3>
                        <p>Total Customers</p>
                        <span class="trend">—</span>
                    </div>
                </div>
                <div class="summary-card services">
                    <div class="card-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="card-content">
                        <h3 id="totalServices"><?php echo count($servicesData); ?></h3>
                        <p>Services Rendered</p>
                        <span class="trend">—</span>
                    </div>
                </div>
                <div class="summary-card avg">
                    <div class="card-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="card-content">
                        <?php $avg = count($salesData) > 0 ? $salesTotal / count($salesData) : 0; ?>
                        <h3 id="avgTransaction">₱<?php echo number_format($avg, 2); ?></h3>
                        <p>Avg Transaction</p>
                        <span class="trend">—</span>
                    </div>
                </div>
            </div>

            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Sales Trend</h3>
                        <select class="chart-filter">
                            <option>Last 7 Days</option>
                            <option>Last 30 Days</option>
                            <option>Last 3 Months</option>
                        </select>
                    </div>
                    <div class="chart-container">
                        <canvas id="salesTrendChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-pie"></i> Payment Methods</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="paymentMethodChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="tables-section">
                <div class="report-table-card">
                    <div class="table-header">
                        <h3><i class="fas fa-receipt"></i> Sales Report</h3>
                        <div class="export-buttons">
                            <button class="export-btn pdf" id="exportSalesPDF">
                                <i class="fas fa-file-pdf"></i> PDF
                            </button>
                            <button class="export-btn excel" id="exportSalesExcel">
                                <i class="fas fa-file-excel"></i> Excel
                            </button>
                            <button class="export-btn print" id="printSales">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="report-table" id="salesTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Transaction ID</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Subtotal</th>
                                    <th>Tax</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($salesData)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No data yet</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($salesData as $sale): 
                                    $rowTotal = (float)($sale['total'] ?? $sale['amount'] ?? $sale['total_price'] ?? 0);
                                ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($sale['created_at'])); ?></td>
                                    <td><span class="txn-badge">#<?php echo $sale['id']; ?></span></td>
                                    <td><?php echo htmlspecialchars($sale['customer'] ?? 'Walk-in'); ?></td>
                                    <td><?php echo htmlspecialchars($sale['items'] ?? '1'); ?></td>
                                    <td>₱<?php echo number_format($rowTotal * 0.88, 2); ?></td>
                                    <td>₱<?php echo number_format($rowTotal * 0.12, 2); ?></td>
                                    <td class="total">₱<?php echo number_format($rowTotal, 2); ?></td>
                                    <td><span class="payment-badge"><?php echo htmlspecialchars($sale['payment_method'] ?? 'Cash'); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($salesData)): ?>
                            <tfoot>
                                <tr class="total-row">
                                    <td colspan="6"><strong>TOTAL</strong></td>
                                    <td class="total"><strong>₱<?php echo number_format($salesTotal, 2); ?></strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <div class="report-table-card">
                    <div class="table-header">
                        <h3><i class="fas fa-tools"></i> Services Report</h3>
                        <div class="export-buttons">
                            <button class="export-btn pdf" id="exportServicesPDF">
                                <i class="fas fa-file-pdf"></i> PDF
                            </button>
                            <button class="export-btn excel" id="exportServicesExcel">
                                <i class="fas fa-file-excel"></i> Excel
                            </button>
                            <button class="export-btn print" id="printServices">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="report-table" id="servicesTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Service ID</th>
                                    <th>Service Name</th>
                                    <th>Technician</th>
                                    <th>Customer</th>
                                    <th>Duration</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($servicesData)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No data yet</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($servicesData as $service): 
                                    $rowSAmount = (float)($service['amount'] ?? $service['total'] ?? $service['price'] ?? 0);
                                ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($service['created_at'])); ?></td>
                                    <td><span class="srv-badge"><?php echo htmlspecialchars($service['job_no'] ?? $service['id']); ?></span></td>
                                    <td><?php echo htmlspecialchars($service['services'] ?? 'General Checkup'); ?></td>
                                    <td><?php echo htmlspecialchars($service['workers'] ?? 'Unassigned'); ?></td>
                                    <td><?php echo htmlspecialchars($service['customer_name'] ?? 'Guest'); ?></td>
                                    <td><?php echo htmlspecialchars($service['duration'] ?? '-'); ?></td>
                                    <td class="amount">₱<?php echo number_format($rowSAmount, 2); ?></td>
                                    <td><span class="status-badge completed"><?php echo htmlspecialchars($service['status'] ?? 'pending'); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($servicesData)): ?>
                            <tfoot>
                                <tr class="total-row">
                                    <td colspan="6"><strong>TOTAL</strong></td>
                                    <td class="amount"><strong>₱<?php echo number_format($servicesTotal, 2); ?></strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>

            <div class="insights-section">
                <div class="insights-card">
                    <div class="insights-header">
                        <h3><i class="fas fa-brain"></i> Predictive Insights & Recommendations</h3>
                        <span class="ai-badge">AI-Powered</span>
                    </div>
                    <div class="insights-content">
                        <div class="empty-state">
                            <i class="fas fa-lightbulb"></i>
                            <p>No insights yet.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
  window.REPORTS_DATA = {
    salesTrend: <?php 
        $trend = [];
        foreach($salesData as $s) {
            $val = $s['total'] ?? $s['amount'] ?? $s['total_price'] ?? 0;
            $trend[] = ['label' => date('M d', strtotime($s['created_at'])), 'value' => (float)$val];
        }
        echo json_encode($trend); 
    ?>,
    paymentMethods: <?php 
        $methods = [];
        foreach($salesData as $s) {
            $methods[] = ['label' => $s['payment_method'] ?? 'Cash', 'value' => 1];
        }
        echo json_encode($methods); 
    ?>
  };
</script>

<?php
$content = ob_get_clean();
include '../layouts/dashboard-layout.php';
?>