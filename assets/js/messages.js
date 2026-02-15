// Messaging Center JavaScript

// Data container - initialized from API (Database)
let messages = [];

let currentMessageId = null;
let currentCategory = 'all';
let currentFilter = 'all';

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Initialize date/time
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    // Load data from MySQL via API
    loadMessagesFromApi();
    
    // Setup listeners
    setupEventListeners();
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

// Load messages from Database
async function loadMessagesFromApi() {
    try {
        // Fetching from your messages.php API
        const data = await Api.get('messages.php');
        
        // Populate local array
        messages = Array.isArray(data) ? data : (data.data || []);
        
        // Populate the UI
        renderMessageList();
        
        // Initial count update
        updateUnreadCount();
    } catch (e) {
        console.error("API Load Error:", e);
        showNotification('Failed to load messages from database', 'error');
    }
}

// Render the message list to the middle panel
function renderMessageList() {
    const listContainer = document.getElementById('messageList');
    if (!listContainer) return;

    listContainer.innerHTML = ''; // Clear current list

    if (messages.length === 0) {
        listContainer.innerHTML = '<div style="padding:20px; text-align:center; color:#64748b;">No messages found.</div>';
        return;
    }

    messages.forEach(msg => {
        const messageElement = createMessageElement(msg);
        listContainer.appendChild(messageElement);
    });
    
    filterMessages(); // Apply current filters immediately
}

// Setup event listeners
function setupEventListeners() {
    // Category selection (Inbox, Workers, Clients, System)
    document.querySelectorAll('.category-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.category-item').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            currentCategory = this.dataset.category;
            filterMessages();
        });
    });

    // Filter tabs (All, Unread, Read)
    document.querySelectorAll('.filter-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.dataset.filter;
            filterMessages();
        });
    });

    // Search input logic
    const searchInput = document.getElementById('messageSearch');
    if (searchInput) {
        searchInput.addEventListener('input', filterMessages);
    }

    // Compose functionality
    const composeBtn = document.getElementById('composeBtn');
    if (composeBtn) {
        composeBtn.addEventListener('click', openComposeModal);
    }

    const composeForm = document.getElementById('composeForm');
    if (composeForm) {
        composeForm.addEventListener('submit', handleComposeSubmit);
    }
}

// Select message and update DB status
async function selectMessage(id) {
    currentMessageId = id;
    const message = messages.find(m => parseInt(m.id) === parseInt(id));
    if (!message) return;

    // If unread, notify database to mark as read
    if (message.status === 'unread') {
        try {
            await Api.put(`messages.php?id=${id}`, { status: 'read' });
            message.status = 'read';
            
            // Update UI list item classes
            const item = document.querySelector(`.message-item[data-id="${id}"]`);
            if (item) {
                item.classList.remove('unread');
                item.classList.add('read');
                item.dataset.status = 'read';
                const dot = item.querySelector('.unread-dot');
                if (dot) dot.remove();
            }
            
            updateUnreadCount();
        } catch (e) {
            console.error("Database status update failed:", e);
        }
    }

    // Update active visual state in list
    document.querySelectorAll('.message-item').forEach(item => {
        item.classList.remove('active');
        if (parseInt(item.dataset.id) === parseInt(id)) {
            item.classList.add('active');
        }
    });

    displayChat(message);
}

// Display chat conversation in right panel
function displayChat(message) {
    const emptyState = document.querySelector('.chat-empty');
    const chatContent = document.getElementById('chatContent');
    
    if (emptyState) emptyState.style.display = 'none';
    if (chatContent) chatContent.style.display = 'flex';

    // Header updates
    const avatarEl = document.getElementById('chatAvatar');
    if (avatarEl) {
        const avatarUrl = message.avatar || 'assets/images/logo.png';
        avatarEl.style.backgroundImage = `url('${avatarUrl}')`;
        avatarEl.style.backgroundSize = 'cover';
    }
    
    document.getElementById('chatSender').textContent = message.sender || 'Unknown';
    document.getElementById('chatRole').textContent = message.sender_role || 'System User';

    // Conversation building
    const chatMessages = document.getElementById('chatMessages');
    chatMessages.innerHTML = `
        <div class="chat-message">
            <div class="chat-message-header">
                <div class="chat-message-avatar" style="background-image: url('${message.avatar || 'assets/images/logo.png'}'); background-size: cover;"></div>
                <span class="chat-message-sender">${message.sender}</span>
                <span class="chat-message-time">${formatDateTime(message.timestamp || message.created_at)}</span>
            </div>
            <div class="chat-message-body">
                <div class="message-subject-line"><strong>Subject: ${message.subject || '(No Subject)'}</strong></div>
                <div class="message-text-content" style="margin-top:10px;">${message.content || message.message_text}</div>
            </div>
        </div>
    `;
    
    // Auto-scroll to bottom
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Close Chat panel
function closeChat() {
    const emptyState = document.querySelector('.chat-empty');
    const chatContent = document.getElementById('chatContent');
    
    if (emptyState) emptyState.style.display = 'flex';
    if (chatContent) chatContent.style.display = 'none';
    
    currentMessageId = null;
    document.querySelectorAll('.message-item').forEach(item => {
        item.classList.remove('active');
    });
}

// Send reply logic
async function sendMessage() {
    const input = document.getElementById('messageInput');
    const text = input.value.trim();
    
    if (!text || !currentMessageId) return;

    try {
        await Api.post('messages.php', {
            parent_id: currentMessageId,
            content: text,
            sender: 'Admin',
            timestamp: new Date().toISOString()
        });

        const chatMessages = document.getElementById('chatMessages');
        const sentMsg = document.createElement('div');
        sentMsg.className = 'chat-message sent';
        sentMsg.style.alignSelf = 'flex-end';
        sentMsg.style.backgroundColor = 'rgba(59, 130, 246, 0.1)';
        sentMsg.style.padding = '10px';
        sentMsg.style.borderRadius = '8px';
        sentMsg.style.margin = '10px 0';

        sentMsg.innerHTML = `
            <div class="chat-message-header">
                <span class="chat-message-sender" style="color:#3b82f6;">You</span>
                <span class="chat-message-time" style="margin-left:10px; font-size:0.7rem;">Just now</span>
            </div>
            <div class="chat-message-body">${text}</div>
        `;
        
        chatMessages.appendChild(sentMsg);
        chatMessages.scrollTop = chatMessages.scrollHeight;
        input.value = '';
        showNotification('Reply sent successfully!', 'success');
    } catch (e) {
        showNotification('Failed to send reply to database', 'error');
    }
}

// Comprehensive Filtering Logic
function filterMessages() {
    const searchInput = document.getElementById('messageSearch');
    const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
    
    document.querySelectorAll('.message-item').forEach(item => {
        const id = parseInt(item.dataset.id);
        const m = messages.find(msg => parseInt(msg.id) === id);
        
        if (!m) return;

        // Normalizing data for case-insensitive comparison
        const mCategory = (m.category || 'all').toLowerCase();
        const mStatus = (m.status || 'unread').toLowerCase();
        const activeCat = currentCategory.toLowerCase();
        const activeFilt = currentFilter.toLowerCase();

        const matchesCategory = activeCat === 'all' || mCategory === activeCat;
        const matchesFilter = activeFilt === 'all' || mStatus === activeFilt;
        
        const contentMatch = (m.content || m.message_text || "").toLowerCase().includes(searchTerm);
        const matchesSearch = !searchTerm || 
            m.sender.toLowerCase().includes(searchTerm) ||
            (m.subject || "").toLowerCase().includes(searchTerm) ||
            contentMatch;

        if (matchesCategory && matchesFilter && matchesSearch) {
            item.style.setProperty('display', 'flex', 'important');
        } else {
            item.style.setProperty('display', 'none', 'important');
        }
    });
}

// Counter and Badge Synchronization
function updateUnreadCount() {
    const unreadCount = messages.filter(m => (m.status || 'unread').toLowerCase() === 'unread').length;
    
    // Update header/nav badges
    document.querySelectorAll('.badge-count').forEach(badge => {
        badge.textContent = unreadCount;
        badge.style.display = unreadCount === 0 ? 'none' : 'flex';
    });

    // Update individual category counts in sidebar
    const allCountEl = document.querySelector('[data-category="all"] .count');
    if (allCountEl) allCountEl.textContent = messages.length;

    const workersCountEl = document.querySelector('[data-category="workers"] .count');
    if (workersCountEl) workersCountEl.textContent = messages.filter(m => (m.category || '').toLowerCase() === 'workers').length;

    const clientsCountEl = document.querySelector('[data-category="clients"] .count');
    if (clientsCountEl) clientsCountEl.textContent = messages.filter(m => (m.category || '').toLowerCase() === 'clients').length;

    const systemCountEl = document.querySelector('[data-category="system"] .count');
    if (systemCountEl) systemCountEl.textContent = messages.filter(m => (m.category || '').toLowerCase() === 'system').length;
}

// Toggle Read/Unread manually
async function toggleMessageStatus() {
    if (!currentMessageId) return;

    const message = messages.find(m => parseInt(m.id) === parseInt(currentMessageId));
    if (!message) return;

    const newStatus = message.status === 'read' ? 'unread' : 'read';

    try {
        await Api.put(`messages.php?id=${currentMessageId}`, { status: newStatus });
        message.status = newStatus;
        
        // Update list item visuals
        const item = document.querySelector(`.message-item[data-id="${currentMessageId}"]`);
        if (item) {
            item.classList.remove('unread', 'read');
            item.classList.add(newStatus);
            item.dataset.status = newStatus;
            
            const avatarContainer = item.querySelector('.message-avatar');
            if (newStatus === 'unread' && !item.querySelector('.unread-dot')) {
                const dot = document.createElement('span');
                dot.className = 'unread-dot';
                avatarContainer.appendChild(dot);
            } else if (newStatus === 'read') {
                const dot = item.querySelector('.unread-dot');
                if (dot) dot.remove();
            }
        }
        
        updateUnreadCount();
        showNotification(`Marked as ${newStatus}`, 'success');
    } catch (e) {
        showNotification('Failed to update status in database', 'error');
    }
}

// Delete Message Logic
async function deleteCurrentMessage() {
    if (!currentMessageId) return;

    if (confirm('Permanently delete this conversation from the database?')) {
        try {
            await Api.del(`messages.php?id=${currentMessageId}`);
            
            // Remove from local array
            messages = messages.filter(m => parseInt(m.id) !== parseInt(currentMessageId));
            
            // Remove from DOM
            const item = document.querySelector(`.message-item[data-id="${currentMessageId}"]`);
            if (item) item.remove();
            
            closeChat();
            updateUnreadCount();
            showNotification('Conversation deleted!', 'success');
        } catch (e) {
            showNotification('Error deleting from database', 'error');
        }
    }
}

// Bulk Actions
async function markAllAsRead() {
    if (confirm('Mark all messages in the database as read?')) {
        try {
            await Api.put('messages.php?action=mark_all_read', {});
            messages.forEach(m => m.status = 'read');
            renderMessageList();
            updateUnreadCount();
            showNotification('All messages marked as read');
        } catch (e) {
            console.error(e);
        }
    }
}

async function deleteAllRead() {
    const readMessages = messages.filter(m => m.status === 'read');
    if (readMessages.length === 0) {
        showNotification('No read messages to delete', 'info');
        return;
    }

    if (confirm(`Delete ${readMessages.length} read messages from the database?`)) {
        try {
            await Api.del('messages.php?action=delete_read');
            messages = messages.filter(m => m.status !== 'read');
            renderMessageList();
            closeChat();
            updateUnreadCount();
            showNotification('Read messages cleared');
        } catch (e) {
            console.error(e);
        }
    }
}

// Modal Handlers
function openComposeModal() {
    const modal = document.getElementById('composeModal');
    if (modal) modal.style.display = 'flex'; 
}

function closeComposeModal() {
    const modal = document.getElementById('composeModal');
    if (modal) modal.style.display = 'none';
    const form = document.getElementById('composeForm');
    if (form) form.reset();
}

async function handleComposeSubmit(e) {
    e.preventDefault();

    const data = {
        category: document.getElementById('recipientType').value === 'worker' ? 'workers' : 'clients',
        receiver: document.getElementById('recipient').value,
        subject: document.getElementById('messageSubject').value,
        content: document.getElementById('messageBody').value,
        sender: 'Admin',
        status: 'read',
        timestamp: new Date().toISOString()
    };

    try {
        await Api.post('messages.php', data);
        await loadMessagesFromApi(); // Full refresh from DB
        closeComposeModal();
        showNotification('New message sent and recorded!', 'success');
    } catch (e) {
        showNotification('Failed to save message to database', 'error');
    }
}

// Helper: Create individual message list item
function createMessageElement(message) {
    const div = document.createElement('div');
    const status = (message.status || 'unread').toLowerCase();
    div.className = `message-item ${status}`;
    div.dataset.id = message.id;
    div.dataset.category = (message.category || 'all').toLowerCase();
    div.dataset.status = status;
    
    div.innerHTML = `
        <div class="message-avatar">
            <img src="${message.avatar || 'assets/images/logo.png'}" alt="${message.sender}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            ${status === 'unread' ? '<span class="unread-dot"></span>' : ''}
        </div>
        <div class="message-info">
            <div class="message-header">
                <span class="sender-name">${message.sender}</span>
                <span class="message-time">${formatDateTime(message.timestamp || message.created_at)}</span>
            </div>
            <div class="message-subject">${message.subject || '(No Subject)'}</div>
            <div class="message-preview">${(message.content || message.message_text || "").substring(0, 50) + '...'}</div>
            <div class="message-meta">
                <span class="category-badge badge-${(message.category || 'all').toLowerCase()}">
                    ${(message.category || 'all').charAt(0).toUpperCase() + (message.category || 'all').slice(1)}
                </span>
            </div>
        </div>
    `;

    div.addEventListener('click', () => selectMessage(message.id));
    
    return div;
}

// Helper: Format Dates
function formatDateTime(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));

    if (days === 0) {
        return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    } else if (days === 1) {
        return 'Yesterday';
    } else if (days < 7) {
        return `${days} days ago`;
    } else {
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }
}

// Helper: Visual Notifications
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    // Trigger animation
    setTimeout(() => notification.classList.add('show'), 100);
    
    // Auto-remove
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Feature Shells
function attachFile() { showNotification('File attachments coming soon!', 'info'); }
function linkJobOrder() { showNotification('Job Order linking coming soon!', 'info'); }

// Dynamic CSS for Notifications (Keeps styles portable)
if (!document.getElementById('msg-notification-styles')) {
    const style = document.createElement('style');
    style.id = 'msg-notification-styles';
    style.textContent = `
        .notification {
            position: fixed; top: 20px; right: 20px;
            background: #1e293b; color: white;
            padding: 1rem 1.5rem; border-radius: 10px;
            display: flex; align-items: center; gap: 0.8rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            transform: translateX(450px); transition: transform 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            z-index: 10001; border-left: 4px solid #3b82f6;
        }
        .notification.show { transform: translateX(0); }
        .notification-success { border-left-color: #22c55e; }
        .notification-error { border-left-color: #ef4444; }
        .notification i { font-size: 1.2rem; }
    `;
    document.head.appendChild(style);
}