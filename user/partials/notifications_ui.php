<style>
/* Global Notifications UI */
.notif-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    width: 320px;
    background: var(--bg2, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    margin-top: 10px;
    display: none;
    z-index: 9999;
    overflow: hidden;
}
.notif-dropdown.show { display: block; animation: slideDown 0.2s ease-out; }
@keyframes slideDown { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }
.notif-header {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border, #e2e8f0);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--bg, #f8fafc);
}
.notif-header h4 { font-size: 0.95rem; font-weight: 700; color: var(--text, #1e293b); margin:0; }
.notif-header h4 a { color: inherit; text-decoration: none; }
.notif-header h4 a:hover { text-decoration: underline; }
.mark-read-btn { font-size: 0.75rem; color: #3b82f6; cursor: pointer; font-weight: 600; }
.mark-read-btn:hover { text-decoration: underline; }
.notif-body { max-height: 350px; overflow-y: auto; }
.notif-item {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border, #e2e8f0);
    display: flex;
    gap: 12px;
    transition: 0.2s;
    text-decoration: none;
}
.notif-item:hover { background: rgba(0,0,0,0.02); }
.notif-item.unread { background: rgba(59,130,246,0.05); border-left: 3px solid #3b82f6; }
.notif-icon {
    width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink:0; font-size: 1rem;
}
.notif-icon.info { background: rgba(59,130,246,0.1); color: #3b82f6; }
.notif-icon.success { background: rgba(34,197,94,0.1); color: #22c55e; }
.notif-icon.warning { background: rgba(245,158,11,0.1); color: #f59e0b; }
.notif-icon.error { background: rgba(239,68,68,0.1); color: #ef4444; }
.notif-content h5 { font-size: 0.85rem; font-weight: 700; color: var(--text, #1e293b); margin: 0 0 4px 0; }
.notif-content p { font-size: 0.78rem; color: var(--muted, #64748b); margin: 0 0 6px 0; line-height: 1.4; }
.notif-time { font-size: 0.7rem; color: var(--muted, #94a3b8); font-weight: 600; }
.notif-empty { padding: 30px; text-align: center; color: var(--muted, #64748b); font-size: 0.85rem; font-weight: 600; }
.notif-empty svg { width: 40px; height: 40px; stroke: currentColor; opacity: 0.5; margin-bottom: 10px; fill: none; stroke-width: 1.5; }
</style>

<div class="notif-dropdown" id="globalNotifDropdown">
    <div class="notif-header">
        <h4><a href="notifications.php">Notifications</a></h4>
        <span class="mark-read-btn" onclick="markAllRead(event)">Mark all read</span>
    </div>
    <div class="notif-body" id="notifBody">
        <div class="notif-empty">Loading...</div>
    </div>
</div>

<script>
let unreadCount = 0;

function toggleNotifications(event) {
    if(event) event.stopPropagation();
    const drop = document.getElementById('globalNotifDropdown');
    drop.classList.toggle('show');
    if(drop.classList.contains('show')) fetchNotifications();
}

document.addEventListener('click', function(e) {
    const drop = document.getElementById('globalNotifDropdown');
    const bell1 = document.getElementById('headerBellBtn');
    const bell2 = document.getElementById('tradeBellBtn');
    if(drop && drop.classList.contains('show')) {
        if(!drop.contains(e.target) && (!bell1 || !bell1.contains(e.target)) && (!bell2 || !bell2.contains(e.target))) {
            drop.classList.remove('show');
        }
    }
});

async function fetchNotifications() {
    try {
        const res = await fetch('/Infinitegrow/api/user/notifications.php');
        const data = await res.json();
        if(data.status === 'success') {
            renderNotifications(data.data.notifications);
            updateBadge(data.data.unread_count);
        }
    } catch(e) {}
}

function renderNotifications(notifs) {
    const body = document.getElementById('notifBody');
    if(!notifs || notifs.length === 0) {
        body.innerHTML = '<div class="notif-empty"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg><br>No new notifications</div>';
        return;
    }
    
    let html = '';
    const icons = { 'info':'ℹ️', 'success':'✓', 'warning':'⚠️', 'error':'✕' };
    
    notifs.forEach(n => {
        const type = n.type || 'info';
        const icon = icons[type] || 'ℹ️';
        const isUnread = parseInt(n.is_read) === 0;
        
        // Simple relative time
        const d = new Date(n.created_at);
        const now = new Date();
        const diffMins = Math.floor((now - d)/60000);
        let timeStr = 'Just now';
        if(diffMins > 0 && diffMins < 60) timeStr = diffMins + 'm ago';
        else if(diffMins >= 60 && diffMins < 1440) timeStr = Math.floor(diffMins/60) + 'h ago';
        else if(diffMins >= 1440) timeStr = Math.floor(diffMins/1440) + 'd ago';
        
        html += `
            <a href="notifications.php" class="notif-item ${isUnread ? 'unread' : ''}">
                <div class="notif-icon ${type}">${icon}</div>
                <div class="notif-content">
                    <h5>${n.title}</h5>
                    <p>${n.message}</p>
                    <div class="notif-time">${timeStr}</div>
                </div>
            </a>
        `;
    });
    body.innerHTML = html;
}

async function markAllRead(e) {
    if(e) e.stopPropagation();
    try {
        const fd = new FormData();
        fd.append('action', 'mark_read');
        await fetch('/Infinitegrow/api/user/notifications.php', { method: 'POST', body: fd });
        fetchNotifications();
    } catch(e) {}
}

function updateBadge(count) {
    const badges = document.querySelectorAll('.notif-badge');
    badges.forEach(b => {
        if(count > 0) {
            b.style.display = 'block';
            b.textContent = count > 9 ? '9+' : count;
        } else {
            b.style.display = 'none';
        }
    });
}

// Initial fetch to set badge
window.addEventListener('DOMContentLoaded', fetchNotifications);
// Poll every 30 seconds
setInterval(fetchNotifications, 30000);
</script>

