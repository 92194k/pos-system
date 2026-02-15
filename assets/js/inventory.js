// Inventory Management JavaScript
let inventory = [];
let editingItemId = null;

document.addEventListener('DOMContentLoaded', function() {
    // Initialize date/time
    updateDateTime();
    setInterval(updateDateTime, 1000);

    // Load inventory from API (Now connected to MySQL)
    loadInventoryFromApi();

    // Initialize modal
    initModal();

    // Initialize search and filters
    initSearchAndFilters();

    // Initialize table actions
    initTableActions();

    // Initialize export
    initExport();

    // Initialize reports
    initReports();

    // Initialize Auto SKU initials logic
    initAutoSku(); 
});

// Update date and time
function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric', 
        hour: '2-digit', 
        minute: '2-digit', 
        second: '2-digit' 
    };
    const dateTimeString = now.toLocaleDateString('en-US', options);
    const dateTimeElement = document.getElementById('dateTime');
    if (dateTimeElement) {
        dateTimeElement.textContent = dateTimeString;
    }
}

// RESTORED: Your initials-based SKU logic
function initAutoSku() {
    const nameInput = document.getElementById('itemName');
    const skuInput = document.getElementById('itemSku');
    if (nameInput && skuInput) {
        nameInput.addEventListener('input', function() {
            if (!editingItemId) {
                const words = this.value.trim().split(' ');
                const initials = words.map(w => w.charAt(0)).join('').toUpperCase();
                const timestamp = new Date().getTime().toString().slice(-4);
                skuInput.value = initials ? `${initials}-${timestamp}` : '';
            }
        });
    }
}

// Load inventory from API
async function loadInventoryFromApi() {
    try {
        inventory = await Api.get('inventory.php');
        refreshTable();
    } catch (e) {
        console.error("API Load Error:", e);
        // Fallback keeps UI alive if API blips
        loadInventoryFromTableFallback();
    }
}

// Fallback: Load inventory from existing table (legacy mode)
function loadInventoryFromTableFallback() {
    const rows = document.querySelectorAll('#inventoryTable tbody tr');
    inventory = [];
    rows.forEach((row) => {
        const cells = row.querySelectorAll('td');
        
        // FIXED: Safety check to prevent "querySelector of undefined" if table is empty
        if (!cells || cells.length < 5) return; 

        inventory.push({
            id: parseInt(row.dataset.id || '0'),
            sku: cells[0]?.querySelector('.sku-badge')?.textContent || '',
            name: cells[1]?.textContent || '',
            category: cells[2]?.querySelector('.category-badge')?.textContent || '',
            quantity: (cells[3]?.textContent || '').trim() === '∞' ? 999 : parseInt(cells[3]?.textContent || '0'),
            unit: cells[4]?.textContent || '',
            cost: parseFloat((cells[5]?.textContent || '0').replace('₱', '').replace(',', '')),
            price: parseFloat((cells[6]?.textContent || '0').replace('₱', '').replace(',', '')),
            supplier: cells[7]?.textContent || '',
            reorder_level: 0,
            status: row.dataset.status || 'in_stock'
        });
    });
}

// Initialize modal
function initModal() {
    const modal = document.getElementById('itemModal');
    const addBtn = document.getElementById('addItemBtn');
    const closeBtn = document.getElementById('closeModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const form = document.getElementById('itemForm');

    // Open modal for new item
    if (addBtn) {
        addBtn.addEventListener('click', function() {
            editingItemId = null;
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus"></i> Add New Item';
            form.reset();
            modal.classList.add('active');
        });
    }

    // Close modal
    const closeModal = () => modal.classList.remove('active');
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    
    // Close on outside click
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }

    // Form submission
    if (form) {
        form.onsubmit = (e) => { 
            e.preventDefault(); 
            saveItem(); 
        };
    }
}

// Save item (add or edit)
async function saveItem() {
    const formData = {
        sku: document.getElementById('itemSku').value,
        name: document.getElementById('itemName').value,
        category: document.getElementById('itemCategory').value,
        quantity: parseInt(document.getElementById('itemQuantity').value) || 0,
        unit: document.getElementById('itemUnit').value,
        cost: parseFloat(document.getElementById('itemCost').value) || 0,
        price: parseFloat(document.getElementById('itemPrice').value) || 0,
        supplier: document.getElementById('itemSupplier').value,
        reorder_level: parseInt(document.getElementById('itemReorder').value) || 0
    };

    // Determine status logic (Exactly as original)
    if (formData.quantity === 0) {
        formData.status = 'out_of_stock';
    } else if (formData.quantity <= formData.reorder_level * 0.5) {
        formData.status = 'critical';
    } else if (formData.quantity <= formData.reorder_level) {
        formData.status = 'low_stock';
    } else {
        formData.status = 'in_stock';
    }

    try {
        if (editingItemId) {
            await Api.put(`inventory.php?id=${editingItemId}`, formData);
            showNotification('Item updated successfully!', 'success');
        } else {
            await Api.post('inventory.php', formData);
            showNotification('Item added successfully!', 'success');
        }
        document.getElementById('itemModal').classList.remove('active');
        await loadInventoryFromApi();
    } catch (e) {
        console.error(e);
        showNotification(e.message || 'Failed to save item', 'error');
    }
}

// Refresh table
function refreshTable() {
    const tbody = document.querySelector('#inventoryTable tbody');
    if (!tbody) return;

    if (inventory.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:20px;">No inventory items found.</td></tr>';
        updateStats();
        return;
    }

    tbody.innerHTML = inventory.map(item => `
        <tr data-id="${item.id}" data-category="${item.category}" data-status="${item.status}">
            <td><span class="sku-badge">${item.sku || 'N/A'}</span></td>
            <td class="item-name">${item.name || 'Unknown'}</td>
            <td><span class="category-badge">${item.category || 'General'}</span></td>
            <td class="quantity">${item.quantity === 999 ? '∞' : (item.quantity || 0)}</td>
            <td>${item.unit || 'pcs'}</td>
            <td>₱${parseFloat(item.cost || 0).toFixed(2)}</td>
            <td class="price">₱${parseFloat(item.price || 0).toFixed(2)}</td>
            <td>${item.supplier || 'N/A'}</td>
            <td>
                <span class="status-badge ${item.status || 'in_stock'}">
                    ${(item.status || 'in_stock').replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                </span>
            </td>
            <td class="actions">
                <button class="action-icon edit-btn" data-id="${item.id}" title="Edit"><i class="fas fa-edit"></i></button>
                <button class="action-icon adjust-btn" data-id="${item.id}" title="Adjust Stock"><i class="fas fa-exchange-alt"></i></button>
                <button class="action-icon delete-btn" data-id="${item.id}" title="Delete"><i class="fas fa-trash"></i></button>
            </td>
        </tr>
    `).join('');

    // Reattach event listeners
    attachTableEventListeners();
    updateStats();
}

// Attach table event listeners
function attachTableEventListeners() {
    // Edit buttons
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.onclick = () => editItem(parseInt(btn.dataset.id));
    });

    // Adjust stock buttons
    document.querySelectorAll('.adjust-btn').forEach(btn => {
        btn.onclick = () => adjustStock(parseInt(btn.dataset.id));
    });

    // Delete buttons
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.onclick = () => deleteItem(parseInt(btn.dataset.id));
    });
}

// Edit item
function editItem(id) {
    const item = inventory.find(i => i.id === id);
    if (!item) return;

    editingItemId = id;
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Item';
    
    document.getElementById('itemSku').value = item.sku;
    document.getElementById('itemName').value = item.name;
    document.getElementById('itemCategory').value = item.category;
    document.getElementById('itemQuantity').value = item.quantity;
    document.getElementById('itemUnit').value = item.unit;
    document.getElementById('itemCost').value = item.cost;
    document.getElementById('itemPrice').value = item.price;
    document.getElementById('itemSupplier').value = item.supplier;
    document.getElementById('itemReorder').value = item.reorder_level || 0;

    document.getElementById('itemModal').classList.add('active');
}

// Adjust stock
async function adjustStock(id) {
    const item = inventory.find(i => i.id === id);
    if (!item) return;

    const adjustment = prompt(`Current stock: ${item.quantity}\nEnter adjustment (+/- number):`);
    if (adjustment === null) return;

    const adjustmentValue = parseInt(adjustment);
    if (isNaN(adjustmentValue)) {
        alert('Invalid number!');
        return;
    }

    const newQty = parseInt(item.quantity) + adjustmentValue;
    const finalQty = newQty < 0 ? 0 : newQty;

    try {
        await Api.put(`inventory.php?id=${id}`, { 
            ...item,
            quantity: finalQty
        });
        showNotification(`Stock adjusted: ${adjustmentValue > 0 ? '+' : ''}${adjustmentValue}`, 'success');
        await loadInventoryFromApi();
    } catch (e) {
        console.error(e);
        showNotification(e.message || 'Failed to adjust stock', 'error');
    }
}

// Delete item
async function deleteItem(id) {
    const item = inventory.find(i => i.id === id);
    if (!item) return;

    if (!confirm(`Are you sure you want to delete "${item.name}"?`)) return;

    try {
        await Api.del(`inventory.php?id=${id}`);
        showNotification('Item deleted successfully!', 'success');
        await loadInventoryFromApi();
    } catch (e) {
        console.error(e);
        showNotification(e.message || 'Failed to delete item', 'error');
    }
}

// Initialize search and filters
function initSearchAndFilters() {
    const filter = () => {
        const searchTerm = document.getElementById('inventorySearch').value.toLowerCase();
        const category = document.getElementById('categoryFilter').value;
        const status = document.getElementById('statusFilter').value;

        const rows = document.querySelectorAll('#inventoryTable tbody tr');

        rows.forEach(row => {
            const nameEl = row.querySelector('.item-name');
            const skuEl = row.querySelector('.sku-badge');
            if (!nameEl || !skuEl) return;

            const name = nameEl.textContent.toLowerCase();
            const sku = skuEl.textContent.toLowerCase();
            const itemCategory = row.dataset.category;
            const itemStatus = row.dataset.status;

            const matchesSearch = name.includes(searchTerm) || sku.includes(searchTerm);
            const matchesCategory = category === 'all' || itemCategory === category;
            const matchesStatus = status === 'all' || itemStatus === status;

            row.style.display = (matchesSearch && matchesCategory && matchesStatus) ? '' : 'none';
        });
    };

    const searchInput = document.getElementById('inventorySearch');
    const catFilter = document.getElementById('categoryFilter');
    const statFilter = document.getElementById('statusFilter');

    if (searchInput) searchInput.addEventListener('input', filter);
    if (catFilter) catFilter.addEventListener('change', filter);
    if (statFilter) statFilter.addEventListener('change', filter);
}

// Update dashboard stats
function updateStats() {
    const totalItems = inventory.length;
    const inStock = inventory.filter(i => i.status === 'in_stock').length;
    const lowStock = inventory.filter(i => i.status === 'low_stock' || i.status === 'critical').length;
    const totalValue = inventory.reduce((sum, item) => sum + (parseFloat(item.quantity || 0) * parseFloat(item.cost || 0)), 0);

    const cards = document.querySelectorAll('.stat-card .stat-value');
    if(cards[0]) cards[0].textContent = totalItems;
    if(cards[1]) cards[1].textContent = inStock;
    if(cards[2]) cards[2].textContent = lowStock;
    if(cards[3]) cards[3].textContent = '₱' + totalValue.toLocaleString('en-PH', {minimumFractionDigits: 2});
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 2rem;
        right: 2rem;
        padding: 1rem 1.5rem;
        background: #1e293b;
        border: 1px solid ${type === 'success' ? 'rgba(34, 197, 94, 0.5)' : type === 'error' ? 'rgba(239, 68, 68, 0.5)' : 'rgba(59, 130, 246, 0.5)'};
        border-radius: 8px;
        color: ${type === 'success' ? '#22c55e' : type === 'error' ? '#ef4444' : '#3b82f6'};
        z-index: 10001;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        animation: slideIn 0.3s ease;
    `;
    notification.textContent = message;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);

// Original Shell Functions (Unchanged)
function initTableActions() {}
function initExport() {}
function initReports() {}