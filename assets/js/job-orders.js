let jobOrders = [];
let editingJobId = null;

document.addEventListener('DOMContentLoaded', function() {
    updateDateTime();
    setInterval(updateDateTime, 1000);
    setupEventListeners();
    loadJobOrdersFromApi();
});

async function loadJobOrdersFromApi() {
    try {
        jobOrders = await Api.get('job_orders.php');
        renderJobsTable();
        updateSummaryCards();
    } catch (e) {
        console.error("API Load Error:", e);
    }
}

function updateDateTime() {
    const now = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
    const dt = document.getElementById('dateTime');
    if (dt) dt.textContent = now.toLocaleDateString('en-US', options);
}

function setupEventListeners() {
    document.getElementById('addJobBtn').addEventListener('click', openAddJobModal);
    document.getElementById('searchInput').addEventListener('input', filterJobs);
    document.getElementById('statusFilter').addEventListener('change', filterJobs);
    document.getElementById('jobForm').addEventListener('submit', handleFormSubmit);
}

function openAddJobModal() {
    editingJobId = null;
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle"></i> Add New Job Order';
    document.getElementById('jobForm').reset();
    document.getElementById('statusSection').style.display = 'none';
    
    // Clear checkboxes manually
    document.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
    
    document.getElementById('jobModal').classList.add('active');
}

function closeJobModal() {
    document.getElementById('jobModal').classList.remove('active');
}

// RESTORED: editJob function with Amount sync added
window.editJob = function(id) {
    const job = jobOrders.find(j => j.id == id);
    if (!job) return;

    editingJobId = id;
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Job Order: ' + (job.job_no || '');
    
    // Populate text inputs
    document.getElementById('customerName').value = job.customer_name || '';
    document.getElementById('customerContact').value = job.contact || '';
    document.getElementById('vehiclePlate').value = job.vehicle_plate || '';
    document.getElementById('vehicleModel').value = job.vehicle_model || '';
    document.getElementById('vehicleType').value = job.vehicle_type || 'Sedan';
    
    // SYNC: Added Amount field population
    document.getElementById('jobAmount').value = job.amount || '';
    
    // Set Status Dropdown
    document.getElementById('jobStatus').value = job.status || 'pending';
    document.getElementById('statusSection').style.display = 'block';

    // Handle Services Checkboxes
    const services = (job.services || "").split(', ');
    document.querySelectorAll('input[name="service"]').forEach(cb => {
        cb.checked = services.includes(cb.value);
    });

    // Handle Workers Checkboxes
    const workers = (job.workers || "").split(', ');
    document.querySelectorAll('input[name="worker"]').forEach(cb => {
        cb.checked = workers.includes(cb.value);
    });

    document.getElementById('jobModal').classList.add('active');
};

async function handleFormSubmit(e) {
    e.preventDefault();
    
    const selectedServices = Array.from(document.querySelectorAll('input[name="service"]:checked')).map(cb => cb.value).join(', ');
    const selectedWorkers = Array.from(document.querySelectorAll('input[name="worker"]:checked')).map(cb => cb.value).join(', ');
    
    const jobData = {
        customer_name: document.getElementById('customerName').value,
        contact: document.getElementById('customerContact').value,
        vehicle_plate: document.getElementById('vehiclePlate').value,
        vehicle_model: document.getElementById('vehicleModel').value,
        vehicle_type: document.getElementById('vehicleType').value,
        services: selectedServices || 'General Checkup',
        workers: selectedWorkers || 'Unassigned',
        // SYNC: Added amount to the data payload
        amount: document.getElementById('jobAmount').value || 0,
        status: document.getElementById('jobStatus').value || 'pending'
    };

    try {
        if (editingJobId) {
            await Api.put(`job_orders.php?id=${editingJobId}`, jobData);
            showNotification('Job Order updated successfully!', 'success');
        } else {
            // SEQUENTIAL ID LOGIC MAINTAINED
            let nextNo = 1;
            if (jobOrders && jobOrders.length > 0) {
                const nums = jobOrders.map(j => {
                    const m = (j.job_no || "").match(/\d+/);
                    return m ? parseInt(m[0]) : 0;
                });
                nextNo = Math.max(...nums) + 1;
            }
            jobData.job_no = `JO-${String(nextNo).padStart(4, '0')}`;
            
            await Api.post('job_orders.php', jobData);
            showNotification('Job Order created successfully!', 'success');
        }
        closeJobModal();
        await loadJobOrdersFromApi(); 
        
    } catch (e) {
        console.error("Submit Error:", e);
        showNotification(e.message || 'Error saving job order', 'error');
    }
}

function renderJobsTable() {
    const tbody = document.getElementById('jobOrdersTableBody');
    if (!tbody) return;
    
    if (!jobOrders || jobOrders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No job orders found</td></tr>';
        return;
    }

    tbody.innerHTML = jobOrders.map(job => `
        <tr data-id="${job.id}" data-status="${job.status}">
            <td><strong>${job.job_no || "-"}</strong></td>
            <td>${job.customer_name}</td>
            <td>${job.vehicle_plate} (${job.vehicle_model})</td>
            <td>${job.workers || "Unassigned"}</td>
            <td><span class="status-badge status-${job.status}">${(job.status || 'pending').toUpperCase()}</span></td>
            <td>${new Date(job.created_at || Date.now()).toLocaleDateString()}</td>
            <td>
                <div class="action-buttons">
                    <button onclick="editJob(${job.id})" class="btn-action"><i class="fas fa-edit"></i></button>
                    <button onclick="deleteJob(${job.id})" class="btn-action btn-delete"><i class="fas fa-trash"></i></button>
                </div>
            </td>
        </tr>
    `).join('');
}

function updateSummaryCards() {
    const total = document.getElementById('totalJobs');
    if (total) {
        total.textContent = jobOrders.length;
        document.getElementById('pendingJobs').textContent = jobOrders.filter(j => j.status === 'pending').length;
        document.getElementById('ongoingJobs').textContent = jobOrders.filter(j => j.status === 'ongoing').length;
        document.getElementById('completedJobs').textContent = jobOrders.filter(j => j.status === 'completed').length;
    }
}

function filterJobs() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;
    const rows = document.querySelectorAll('#jobOrdersTableBody tr');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const status = row.dataset.status;
        const matchesSearch = text.includes(searchTerm);
        const matchesStatus = statusFilter === 'all' || status === statusFilter;
        row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
    });
}

async function deleteJob(id) {
    if (!confirm('Are you sure you want to delete this job order?')) return;
    try {
        await Api.del(`job_orders.php?id=${id}`);
        showNotification('Job Order deleted', 'success');
        await loadJobOrdersFromApi();
    } catch (e) {
        showNotification('Delete failed', 'error');
    }
}

function showNotification(msg, type) {
    const n = document.createElement('div');
    n.style.cssText = `position:fixed;top:20px;right:20px;background:#1e293b;color:white;padding:15px;border-radius:8px;z-index:9999;border-left:5px solid ${type==='success'?'#22c55e':'#ef4444'}`;
    n.textContent = msg;
    document.body.appendChild(n);
    setTimeout(() => n.remove(), 3000);
}