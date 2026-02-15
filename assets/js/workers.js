// Workers Management JavaScript
let workers = [];
let editingWorkerId = null;

document.addEventListener('DOMContentLoaded', function() {
    updateDateTime();
    setInterval(updateDateTime, 1000);
    loadWorkersFromApi();
    initModals();
    initSearchAndFilters();
    initTableActions();
    initExport();
});

function updateDateTime() {
    const now = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
    const dateTimeElement = document.getElementById('dateTime');
    if (dateTimeElement) dateTimeElement.textContent = now.toLocaleDateString('en-US', options);
}

async function loadWorkersFromApi() {
    try {
        const data = await Api.get('workers.php');
        workers = Array.isArray(data) ? data : [];
        refreshTable();
    } catch (e) {
        console.error("API Error:", e);
        workers = [];
        refreshTable();
    }
}

function initModals() {
    const workerModal = document.getElementById('workerModal');
    const form = document.getElementById('workerForm');
    const addBtn = document.getElementById('addWorkerBtn');

    if (addBtn) {
        addBtn.addEventListener('click', function() {
            editingWorkerId = null;
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add New Worker';
            form.reset();
            
            let nextNum = 1;
            if (workers.length > 0) {
                const nums = workers.map(w => {
                    const match = w.emp_id?.match(/\d+/);
                    return match ? parseInt(match[0]) : 0;
                });
                nextNum = Math.max(...nums, 0) + 1;
            }
            document.getElementById('empId').value = `EMP ${String(nextNum).padStart(3, '0')}`;
            workerModal.classList.add('active');
        });
    }

    document.getElementById('closeModal').onclick = () => workerModal.classList.remove('active');
    document.getElementById('cancelBtn').onclick = () => workerModal.classList.remove('active');
    form.onsubmit = (e) => { e.preventDefault(); saveWorker(); };
}

async function saveWorker() {
    const formData = {
        emp_id: document.getElementById('empId').value,
        name: document.getElementById('workerName').value,
        position: document.getElementById('workerPosition').value,
        department: document.getElementById('workerDepartment').value,
        email: document.getElementById('workerEmail').value,
        phone: document.getElementById('workerPhone').value,
        hire_date: document.getElementById('workerHireDate').value,
        salary: parseFloat(document.getElementById('workerSalary').value || 0),
        shift: document.getElementById('workerShift').value,
        status: document.getElementById('workerStatus').value
    };

    try {
        if (editingWorkerId) {
            await Api.put(`workers.php?id=${editingWorkerId}`, formData);
        } else {
            await Api.post('workers.php', formData);
        }
        showNotification('Success!', 'success');
        document.getElementById('workerModal').classList.remove('active');
        setTimeout(() => window.location.reload(), 500);
    } catch (e) {
        showNotification(e.message, 'error');
    }
}

function refreshTable() {
    const tbody = document.querySelector('#workersTable tbody');
    if (!tbody) return;
    
    if (workers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:20px;">No workers found.</td></tr>';
        return;
    }

    tbody.innerHTML = workers.map(w => `
        <tr data-id="${w.id}" data-department="${w.department}" data-status="${w.status}">
            <td><div class="worker-photo"><img src="${w.photo || 'assets/images/logo.png'}"></div></td>
            <td><span class="emp-id-badge">${w.emp_id}</span></td>
            <td class="worker-name">${w.name}</td>
            <td class="worker-position">${w.position}</td>
            <td><span class="dept-badge">${w.department}</span></td>
            <td>${w.phone}</td>
            <td>${w.hire_date}</td>
            <td>₱${parseFloat(w.salary).toFixed(2)}</td>
            <td>${w.shift}</td>
            <td><span class="status-badge ${w.status}">${w.status}</span></td>
            <td class="actions">
                <button onclick="editWorker(${w.id})" class="action-icon" title="Edit"><i class="fas fa-edit"></i></button>
                <button onclick="deleteWorker(${w.id})" class="action-icon" title="Delete"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`).join('');
    updateSummaryCards();
}

window.editWorker = function(id) {
    const worker = workers.find(w => w.id == id);
    if (!worker) return;
    editingWorkerId = id;
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Worker';
    document.getElementById('empId').value = worker.emp_id;
    document.getElementById('workerName').value = worker.name;
    document.getElementById('workerPosition').value = worker.position;
    document.getElementById('workerDepartment').value = worker.department;
    document.getElementById('workerEmail').value = worker.email;
    document.getElementById('workerPhone').value = worker.phone;
    document.getElementById('workerHireDate').value = worker.hire_date;
    document.getElementById('workerSalary').value = worker.salary;
    document.getElementById('workerShift').value = worker.shift;
    document.getElementById('workerStatus').value = worker.status;
    document.getElementById('workerModal').classList.add('active');
};

window.deleteWorker = async function(id) {
    if (!confirm('Are you sure you want to remove this worker?')) return;
    try {
        await Api.del(`workers.php?id=${id}`);
        showNotification('Worker removed', 'success');
        loadWorkersFromApi();
    } catch (e) {
        showNotification('Delete failed', 'error');
    }
};

// IMPROVED: Global Search and Department Filtering
function initSearchAndFilters() {
    const filterFunc = () => {
        // MATCHED IDS WITH workers.php
        const searchInput = document.getElementById('workerSearch');
        const deptSelect = document.getElementById('departmentFilter'); // FIXED: Matches HTML ID
        const statusSelect = document.getElementById('statusFilter');

        const term = searchInput?.value.toLowerCase().trim() || '';
        const dept = deptSelect?.value.toLowerCase() || 'all';
        const status = statusSelect?.value.toLowerCase() || 'all';

        const rows = document.querySelectorAll('#workersTable tbody tr');
        
        rows.forEach(row => {
            if (row.cells.length < 5) return;

            const name = row.querySelector('.worker-name')?.textContent.toLowerCase() || '';
            const empId = row.querySelector('.emp-id-badge')?.textContent.toLowerCase() || '';
            const position = row.querySelector('.worker-position')?.textContent.toLowerCase() || '';
            const deptBadge = row.querySelector('.dept-badge')?.textContent.toLowerCase() || '';
            
            const rowDeptAttr = (row.getAttribute('data-department') || '').toLowerCase();
            const rowStatusAttr = (row.getAttribute('data-status') || '').toLowerCase();

            // 1. Logic for Search
            const matchesSearch = name.includes(term) || empId.includes(term) || position.includes(term);
            
            // 2. Logic for Department Dropdown
            const matchesDept = (dept === 'all' || rowDeptAttr === dept || deptBadge === dept);

            // 3. Logic for Status Dropdown
            const matchesStatus = (status === 'all' || rowStatusAttr === status);

            row.style.display = (matchesSearch && matchesDept && matchesStatus) ? '' : 'none';
        });
    };

    // Attach listeners
    document.getElementById('workerSearch')?.addEventListener('input', filterFunc);
    document.getElementById('departmentFilter')?.addEventListener('change', filterFunc); // FIXED ID
    document.getElementById('statusFilter')?.addEventListener('change', filterFunc);
}

function initExport() {
    const exportBtn = document.getElementById('exportBtn');
    if (exportBtn) {
        exportBtn.onclick = () => {
            let csv = "Employee ID,Name,Position,Department,Phone,Hire Date,Salary,Shift,Status\n";
            workers.forEach(w => {
                csv += `"${w.emp_id}","${w.name}","${w.position}","${w.department}","${w.phone}","${w.hire_date}","${w.salary}","${w.shift}","${w.status}"\n`;
            });
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('href', url);
            a.setAttribute('download', `Workers_Report_${new Date().toLocaleDateString()}.csv`);
            a.click();
        };
    }
}

function updateSummaryCards() {
    const cards = document.querySelectorAll('.summary-card .card-value');
    if (cards.length >= 4) {
        cards[0].textContent = workers.length;
        cards[1].textContent = workers.filter(w => (w.status || '').toLowerCase() === 'active').length;
        cards[2].textContent = workers.filter(w => (w.status || '').toLowerCase() === 'busy').length;
        cards[3].textContent = workers.filter(w => (w.status || '').toLowerCase() === 'on_leave' || (w.status || '').toLowerCase() === 'on leave').length;
    }
}

function showNotification(m, t) {
    const n = document.createElement('div');
    n.style.cssText = `position:fixed;top:2rem;right:2rem;padding:1rem;background:#1e293b;color:white;border-radius:8px;z-index:9999;border-left:4px solid ${t==='success'?'#22c55e':'#ef4444'};box-shadow: 0 4px 12px rgba(0,0,0,0.1);`;
    n.textContent = m;
    document.body.appendChild(n);
    setTimeout(() => n.remove(), 3000);
}

function initTableActions() {}