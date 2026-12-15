<?php
$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['role']      ?? 'employee';
$userId   = $_SESSION['user_id']   ?? 0;

require_once __DIR__ . '/../controllers/notificationController.php';
require_once __DIR__ . '/../controllers/messageController.php';
$unreadNotif = countUnread($userId);
$unreadMsg   = countUnreadMessages($userId);

// Get avatar
$avatarHtml = '';
$pdo2 = getDB();
$s2   = $pdo2->prepare("SELECT avatar, full_name FROM employee WHERE employee_id = ?");
$s2->execute([$userId]);
$u2 = $s2->fetch();
if (!empty($u2['avatar'])) {
    $avatarHtml = '<img src="' . BASE . '/uploads/avatars/' . htmlspecialchars($u2['avatar']) . '" alt="">';
} else {
    $avatarHtml = strtoupper(substr($userName, 0, 1));
}
?>
<style>
.badge-count {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #dc2626;
    color: white;
    font-size: 10px;
    font-weight: 600;
    padding: 2px 5px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
    line-height: 1.2;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.topbar-icon-btn {
    position: relative;
}

.search-group-header {
    padding: 8px 16px;
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: var(--light);
    border-top: 1px solid var(--border);
}

.search-group-header:first-child {
    border-top: none;
}

.search-result-item {
    padding: 12px 16px;
    cursor: pointer;
    transition: background 0.2s;
    border-bottom: 1px solid var(--border);
}

.search-result-item:hover {
    background: var(--light);
}

.search-result-item:last-child {
    border-bottom: none;
}

.result-title {
    font-size: 14px;
    color: var(--text);
    font-weight: 500;
}

.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid var(--border);
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    max-height: 400px;
    overflow-y: auto;
    margin-top: 8px;
    display: none;
    z-index: 1000;
}

.search-results.show {
    display: block;
}

.topbar-search {
    position: relative;
}

.search-footer {
    padding: 8px 16px;
    font-size: 11px;
    color: var(--text-muted);
    text-align: center;
    background: var(--light);
    border-top: 1px solid var(--border);
}
</style>
<div class="topbar" id="topbar">

    <!-- Mobile menu toggle -->
    <button class="btn btn-gray btn-icon" id="mobileMenuBtn" style="display:none;" onclick="toggleMobileSidebar()">☰</button>

    <!-- Logo (visible on mobile when sidebar is hidden) -->
    <a href="<?= BASE ?>/pages/dashboard.php" class="topbar-logo" style="display:none; align-items:center; gap:8px; text-decoration:none;">
        <img src="/project-management-system/assets/images.jpg"
             alt="Project Management Solutions Ltd."
             style="height:32px; width:auto; display:block;">
    </a>

    <!-- Page title -->
    <div class="topbar-page-title" id="topbarTitle">
        <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?>
    </div>
    <div class="topbar-search">
        <span class="topbar-search-icon">🔍</span>
        <input type="text" id="globalSearch" placeholder="Search projects, tasks, people..."
               autocomplete="off" onkeyup="globalSearchFn(this.value)" onfocus="globalSearchFn(this.value)">
        <div class="search-results" id="searchResults"></div>
    </div>

    <!-- Right side -->
    <div class="topbar-right">

        <!-- Live Chat -->
        <a href="<?= BASE ?>/pages/chat.php" class="topbar-icon-btn" title="Live Chat" id="chatNavBtn">
            💬
            <span class="badge-dot" id="chatBadgeDot" style="display:none;"></span>
        </a>

        <!-- Messages -->
        <a href="<?= BASE ?>/pages/messages.php" class="topbar-icon-btn" title="Messages">
            ✉️
            <?php if ($unreadMsg > 0): ?><span class="badge-dot"></span><?php endif; ?>
        </a>

        <!-- Notifications -->
        <a href="<?= BASE ?>/pages/notifications.php" class="topbar-icon-btn" title="Notifications" id="notificationBtn">
            🔔
            <span class="badge-dot" id="notificationBadge" style="<?= $unreadNotif > 0 ? '' : 'display:none;' ?>"></span>
            <span class="badge-count" id="notificationCount" style="<?= $unreadNotif > 0 ? '' : 'display:none;' ?>"><?= $unreadNotif ?></span>
        </a>

        <!-- User dropdown -->
        <div class="user-dropdown" id="userDropdown">
            <div class="user-btn" onclick="toggleDropdown()">
                <div class="user-avatar"><?= $avatarHtml ?></div>
                <div>
                    <div class="user-name"><?= htmlspecialchars($userName) ?></div>
                    <div class="user-role"><?= ucfirst($userRole) ?></div>
                </div>
                <span style="color:var(--gray); font-size:12px; margin-left:4px;">▾</span>
            </div>

            <div class="dropdown-menu" id="dropdownMenu">
                <div class="dropdown-header">
                    <div class="dh-name"><?= htmlspecialchars($userName) ?></div>
                    <div class="dh-email"><span class="role-badge role-<?= $userRole ?>"><?= ucfirst($userRole) ?></span></div>
                </div>
                <a href="<?= BASE ?>/pages/profile.php"       class="dropdown-item">👤 <span>My Profile</span></a>
                <a href="<?= BASE ?>/pages/notifications.php" class="dropdown-item">
                    🔔 <span>Notifications</span>
                    <?php if ($unreadNotif > 0): ?>
                        <span class="sidebar-badge" style="margin-left:auto;"><?= $unreadNotif ?></span>
                    <?php endif; ?>
                </a>
                <a href="/project-management-system/pages/task-management.php" class="dropdown-item">🧩 <span>Task Management</span></a>
                <a href="/project-management-system/pages/team-collaboration.php" class="dropdown-item">👥 <span>Team Collaboration</span></a>
                <a href="/project-management-system/pages/analytics.php" class="dropdown-item">📈 <span>Analytics</span></a>
                <a href="/project-management-system/pages/integrations.php" class="dropdown-item">🔗 <span>Integrations</span></a>
                <a href="/project-management-system/pages/support.php" class="dropdown-item">🛠️ <span>Support</span></a>
                <?php if ($userRole === 'admin'): ?>
                <a href="<?= BASE ?>/pages/settings.php" class="dropdown-item">⚙️ <span>Settings</span></a>
                <?php endif; ?>
                <div class="dropdown-divider"></div>
                <a href="<?= BASE ?>/auth/logout.php" class="dropdown-item danger">🚪 <span>Logout</span></a>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDropdown() {
    document.getElementById('dropdownMenu').classList.toggle('show');
}

document.addEventListener('click', e => {
    if (!e.target.closest('#userDropdown')) {
        document.getElementById('dropdownMenu').classList.remove('show');
    }
    if (!e.target.closest('.topbar-search')) {
        document.getElementById('searchResults').classList.remove('show');
    }
});

async function globalSearchFn(q) {
    const box = document.getElementById('searchResults');
    if (!box) {
        console.error('Search results box not found');
        return;
    }
    
    if (q.length < 2) { 
        box.classList.remove('show'); 
        return; 
    }
    
    // Show loading
    box.innerHTML = '<div class="search-result-item" style="cursor:default;"><div class="result-title" style="color:#94a3b8; text-align:center;">Searching...</div></div>';
    box.classList.add('show');
    
    try {
        const res  = await fetch('<?= BASE ?>/api/search.php?q=' + encodeURIComponent(q), { cache: 'no-cache' });
        if (!res.ok) {
            throw new Error('Server responded with HTTP ' + res.status);
        }

        const data = await res.json();
        console.log('Search results:', data);

        if (!data.success) {
            throw new Error(data.error || 'Search failed');
        }

        if (!data.results || data.results.length === 0) {
            box.innerHTML = '<div class="search-result-item" style="cursor:default;"><div class="result-title" style="color:#94a3b8; text-align:center;">No results found for "' + q + '"</div></div>';
        } else {
            // Group results by type
            const grouped = {};
            data.results.forEach(r => {
                if (!grouped[r.type]) grouped[r.type] = [];
                grouped[r.type].push(r);
            });
            
            // Build HTML with grouped results
            let html = '';
            Object.keys(grouped).forEach(type => {
                html += `<div class="search-group-header">${type}</div>`;
                grouped[type].forEach(r => {
                    html += `<div class="search-result-item" onclick="window.location='${r.url}'">
                        <div class="result-title">${r.title}</div>
                    </div>`;
                });
            });
            
            // Add footer with total count
            html += `<div class="search-footer">${data.total} result${data.total !== 1 ? 's' : ''} found</div>`;
            box.innerHTML = html;
        }
        box.classList.add('show');
    } catch(e) { 
        console.error('Search error:', e);
        box.innerHTML = '<div class="search-result-item" style="cursor:default;"><div class="result-title" style="color:#dc2626; text-align:center;">Search failed. Please try again.</div></div>';
        box.classList.add('show');
    }
}

// Keyboard navigation for search
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('globalSearch');
    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            const results = document.getElementById('searchResults');
            const items = results.querySelectorAll('.search-result-item[onclick]');
            
            if (e.key === 'Escape') {
                results.classList.remove('show');
                searchInput.blur();
            } else if (e.key === 'ArrowDown' && items.length > 0) {
                e.preventDefault();
                items[0].focus();
            }
        });
    }
});

function toggleMobileSidebar() {
    document.querySelector('.sidebar').classList.toggle('mobile-open');
}

// Show mobile menu button on small screens
if (window.innerWidth <= 1024) {
    document.getElementById('mobileMenuBtn').style.display = 'flex';
    const logo = document.querySelector('.topbar-logo');
    if (logo) logo.style.display = 'flex';
}
window.addEventListener('resize', () => {
    const btn  = document.getElementById('mobileMenuBtn');
    const logo = document.querySelector('.topbar-logo');
    const show = window.innerWidth <= 1024;
    if (btn)  btn.style.display  = show ? 'flex' : 'none';
    if (logo) logo.style.display = show ? 'flex' : 'none';
});

// Live chat unread badge polling
(function pollChatBadge() {
    const dot = document.getElementById('chatBadgeDot');
    if (!dot) return;
    async function check() {
        try {
            const res  = await fetch('<?= BASE ?>/api/chat.php?action=unread_count');
            const data = await res.json();
            dot.style.display = (data.count > 0) ? 'block' : 'none';
        } catch(e) {}
    }
    check();
    setInterval(check, 10000);
})();

// Real-time notification polling
(function pollNotifications() {
    const badge = document.getElementById('notificationBadge');
    const count = document.getElementById('notificationCount');
    if (!badge || !count) return;
    
    async function checkNotifications() {
        try {
            const res = await fetch('<?= BASE ?>/api/notifications.php?action=fetch&limit=5');
            const data = await res.json();
            
            if (data.success) {
                const unreadCount = data.unread_count;
                
                if (unreadCount > 0) {
                    badge.style.display = 'block';
                    count.style.display = 'block';
                    count.textContent = unreadCount > 99 ? '99+' : unreadCount;
                } else {
                    badge.style.display = 'none';
                    count.style.display = 'none';
                }
            }
        } catch(e) {
            console.error('Failed to fetch notifications:', e);
        }
    }
    
    // Check immediately and then every 10 seconds
    checkNotifications();
    setInterval(checkNotifications, 10000);
})();
</script>
