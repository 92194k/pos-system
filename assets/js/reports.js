// Reports & Analytics JavaScript (Restored Original Logic + Data Fix)
document.addEventListener('DOMContentLoaded', function() {
    updateDateTime();
    setInterval(updateDateTime, 1000);
    initCharts();
    initFilters();
    initExportButtons();
});

function getReportsData() {
    const data = (window && window.REPORTS_DATA) ? window.REPORTS_DATA : {};
    return {
        salesTrend: Array.isArray(data.salesTrend) ? data.salesTrend : [],
        paymentMethods: Array.isArray(data.paymentMethods) ? data.paymentMethods : []
    };
}

function renderEmptyChart(canvasEl, message) {
    if (!canvasEl) return;
    const container = canvasEl.parentElement;
    if (!container) return;
    container.innerHTML = `<div class="chart-empty-state" style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; color:#64748b;">
        <div class="chart-empty-icon" style="font-size:2rem; margin-bottom:1rem;"><i class="fas fa-chart-line"></i></div>
        <p>${message}</p>
    </div>`;
}

function updateDateTime() {
    const now = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
    const dtElement = document.getElementById('dateTime');
    if (dtElement) dtElement.textContent = now.toLocaleDateString('en-US', options);
}

function initCharts() {
    const { salesTrend, paymentMethods } = getReportsData();

    // 1. Sales Trend Chart
    const salesCtx = document.getElementById('salesTrendChart');
    if (salesCtx) {
        if (salesTrend.length === 0) {
            renderEmptyChart(salesCtx, 'No transactions yet.');
        } else {
            // Group real DB sales by date label
            const grouped = {};
            salesTrend.forEach(d => {
                const label = d.label || 'Unknown';
                grouped[label] = (grouped[label] || 0) + Number(d.value || 0);
            });

            new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: Object.keys(grouped),
                    datasets: [{
                        label: 'Daily Sales (₱)',
                        data: Object.values(grouped),
                        borderWidth: 2,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: '#3b82f6'
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    }

    // 2. Payment Method Chart
    const paymentCtx = document.getElementById('paymentMethodChart');
    if (paymentCtx) {
        if (paymentMethods.length === 0) {
            renderEmptyChart(paymentCtx, 'No payment data yet.');
        } else {
            const counts = {};
            paymentMethods.forEach(p => {
                const label = p.label || 'Cash';
                // Aggregate counts for the doughnut segments
                counts[label] = (counts[label] || 0) + 1;
            });

            new Chart(paymentCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(counts),
                    datasets: [{
                        data: Object.values(counts),
                        backgroundColor: ['#22c55e', '#3b82f6', '#a855f7', '#f59e0b'],
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    },
                    cutout: '70%'
                }
            });
        }
    }
}

// RESTORED: All original filter and export logic preserved
function initFilters() {
    const applyBtn = document.getElementById('applyFilter');
    if (applyBtn) {
        applyBtn.addEventListener('click', function() {
            const start = document.getElementById('startDate').value;
            const end = document.getElementById('endDate').value;
            showNotification(`Filtering reports from ${start} to ${end}...`, 'info');
            // This is where you'd typically trigger a page reload with ?start=...&end=...
            setTimeout(() => showNotification('Reports updated!', 'success'), 1000);
        });
    }
}

function initExportButtons() {
    document.getElementById('exportSalesExcel')?.addEventListener('click', () => exportTableToExcel('salesTable', 'Sales_Report'));
    document.getElementById('exportServicesExcel')?.addEventListener('click', () => exportTableToExcel('servicesTable', 'Services_Report'));
    document.getElementById('printSales')?.addEventListener('click', () => printTable('salesTable', 'Sales Report'));
    document.getElementById('printServices')?.addEventListener('click', () => printTable('servicesTable', 'Services Report'));
}

function exportTableToExcel(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    let csv = [];
    const rows = table.querySelectorAll('tr');
    rows.forEach(r => {
        const row = [];
        r.querySelectorAll('td, th').forEach(c => {
            // Clean currency symbols and commas for CSV compatibility
            let text = c.innerText.replace(/[₱,]/g, '').trim();
            row.push('"' + text + '"');
        });
        csv.push(row.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `${filename}.csv`;
    link.click();
}

function printTable(tableId, title) {
    const table = document.getElementById(tableId);
    if (!table) return;
    const content = table.outerHTML;
    const win = window.open('', '', 'width=900,height=700');
    win.document.write(`
        <html>
            <head>
                <title>${title}</title>
                <style>
                    body { font-family: sans-serif; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    th, td { border: 1px solid #e2e8f0; padding: 12px; text-align: left; }
                    th { background: #f8fafc; font-weight: bold; }
                    h1 { color: #1e293b; margin-bottom: 5px; }
                    .total-row { font-weight: bold; background: #f1f5f9; }
                </style>
            </head>
            <body>
                <h1>${title}</h1>
                <p>Date Generated: ${new Date().toLocaleString()}</p>
                ${content}
            </body>
        </html>
    `);
    win.document.close();
    win.print();
}

function showNotification(message, type = 'info') {
    const n = document.createElement('div');
    n.style.cssText = `position:fixed;top:2rem;right:2rem;padding:1rem 1.5rem;background:#1e293b;border-left:4px solid ${type==='success'?'#22c55e':'#3b82f6'};border-radius:8px;color:white;z-index:10001;display:flex;align-items:center;gap:0.5rem;box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);`;
    n.innerHTML = `<span>${type==='success'?'✓':'ℹ'}</span> ${message}`;
    document.body.appendChild(n);
    setTimeout(() => n.remove(), 3000);
}