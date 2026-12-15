<?php
// ============================================================
//  PMS Unified Header — no sidebar, full-width navbar
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/base.php';

$pageTitle   = $pageTitle ?? 'Dashboard';
$_userName   = $_SESSION['user_name'] ?? 'User';
$_userRole   = $_SESSION['role']      ?? 'employee';
$_userId     = $_SESSION['user_id']   ?? 0;
$_pubBase    = '/project-management-system';
$_curPage    = basename($_SERVER['PHP_SELF']);

// Unread counts for badges
require_once __DIR__ . '/../controllers/notificationController.php';
require_once __DIR__ . '/../controllers/messageController.php';
$_unreadNotif = countUnread($_userId);
$_unreadMsg   = countUnreadMessages($_userId);

// Avatar
require_once __DIR__ . '/../config/database.php';
$_avatarHtml = '';
try {
    $_s = getDB()->prepare("SELECT avatar FROM employee WHERE employee_id = ?");
    $_s->execute([$_userId]);
    $_av = $_s->fetchColumn();
    $_avatarHtml = $_av
        ? '<img src="' . BASE . '/uploads/avatars/' . htmlspecialchars($_av) . '" alt="">'
        : htmlspecialchars(strtoupper(substr($_userName, 0, 1)));
} catch (Exception $_e) {
    $_avatarHtml = htmlspecialchars(strtoupper(substr($_userName, 0, 1)));
}

// Helper: is this link the active page?
function pmsNavActive(string $href, string $cur): string {
    return basename($href) === $cur ? ' pms-nav-active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — ProManage</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="pms-body">

<!-- ╔══════════════════════════════════════════════════════════╗
     ║  UNIFIED NAVBAR                                         ║
     ╚══════════════════════════════════════════════════════════╝ -->
<header class="pms-header" id="pmsHeader">
    <div class="pms-header-inner">

        <!-- ── Logo ── -->
        <a href="<?= $_pubBase ?>/index.html" class="pms-logo">
            <img src="<?= $_pubBase ?>/assets/images.jpg"
                 alt="ProManage"
                 style="height:42px; width:auto; border-radius:8px; background:white; padding:3px; display:block;">
        </a>

        <!-- ── Primary nav (app links) ── -->
        <nav class="pms-nav" id="pmsNav">

            <a href="<?= BASE ?>/pages/dashboard.php"
               class="pms-nav-link<?= pmsNavActive('dashboard.php', $_curPage) ?>">
                🏠 Dashboard
            </a>

            <a href="<?= BASE ?>/pages/projects.php"
               class="pms-nav-link<?= pmsNavActive('projects.php', $_curPage) ?>">
                📁 Projects
            </a>

            <a href="<?= BASE ?>/pages/tasks.php"
               class="pms-nav-link<?= pmsNavActive('tasks.php', $_curPage) ?>">
                ✅ Tasks
            </a>

            <a href="<?= BASE ?>/pages/workboard.php"
               class="pms-nav-link<?= pmsNavActive('workboard.php', $_curPage) ?>">
                📋 Work Board
            </a>

            <a href="<?= BASE ?>/pages/chat.php"
               class="pms-nav-link<?= pmsNavActive('chat.php', $_curPage) ?>">
                💬 Chat
                <?php if ($_unreadMsg > 0): ?>
                    <span class="pms-nav-badge"><?= $_unreadMsg ?></span>
                <?php endif; ?>
            </a>

            <?php if ($_userRole === 'admin' || $_userRole === 'manager'): ?>
                <a href="<?= BASE ?>/pages/team_members.php"
                   class="pms-nav-link<?= pmsNavActive('team_members.php', $_curPage) ?>">
                    👥 Team
                </a>
            <?php endif; ?>

            <a href="<?= BASE ?>/pages/integrations.php"
               class="pms-nav-link<?= pmsNavActive('integrations.php', $_curPage) ?>">
                🔗 Integrations
            </a>

            <!-- More dropdown -->
            <div class="pms-nav-dropdown">
                <button class="pms-nav-link pms-nav-more" onclick="togglePmsMore(event)">
                    More ▾
                </button>
                <div class="pms-dropdown-menu" id="pmsMoreMenu">
                    <a href="<?= BASE ?>/pages/calendar.php"     class="pms-dropdown-item<?= pmsNavActive('calendar.php',     $_curPage) ?>">📅 Calendar</a>
                    <a href="<?= BASE ?>/pages/time_tracking.php" class="pms-dropdown-item<?= pmsNavActive('time_tracking.php', $_curPage) ?>">⏱️ Time Tracking</a>
                    <a href="<?= BASE ?>/pages/messages.php"     class="pms-dropdown-item<?= pmsNavActive('messages.php',     $_curPage) ?>">
                        ✉️ Messages
                        <?php if ($_unreadMsg > 0): ?><span class="pms-nav-badge"><?= $_unreadMsg ?></span><?php endif; ?>
                    </a>
                    <a href="<?= BASE ?>/pages/notifications.php" class="pms-dropdown-item<?= pmsNavActive('notifications.php', $_curPage) ?>">
                        🔔 Notifications
                        <?php if ($_unreadNotif > 0): ?><span class="pms-nav-badge"><?= $_unreadNotif ?></span><?php endif; ?>
                    </a>
                    <?php if ($_userRole === 'admin' || $_userRole === 'manager'): ?>
                        <a href="<?= BASE ?>/pages/reports.php"      class="pms-dropdown-item<?= pmsNavActive('reports.php',      $_curPage) ?>">📊 Reports</a>
                    <?php endif; ?>
                    <?php if ($_userRole === 'admin' || $_userRole === 'manager'): ?>
                        <a href="<?= BASE ?>/pages/activity.php"     class="pms-dropdown-item<?= pmsNavActive('activity.php',     $_curPage) ?>">📋 Activity</a>
                        <a href="<?= BASE ?>/pages/clients.php"      class="pms-dropdown-item<?= pmsNavActive('clients.php',      $_curPage) ?>">🤝 Clients</a>
                        <a href="<?= BASE ?>/pages/departments.php"  class="pms-dropdown-item<?= pmsNavActive('departments.php',  $_curPage) ?>">🏢 Departments</a>
                        <a href="<?= BASE ?>/pages/export.php"       class="pms-dropdown-item<?= pmsNavActive('export.php',       $_curPage) ?>">📤 Export</a>
                        <a href="<?= BASE ?>/pages/trash.php"        class="pms-dropdown-item<?= pmsNavActive('trash.php',        $_curPage) ?>">🗑️ Trash</a>
                    <?php endif; ?>
                    <?php if ($_userRole === 'admin'): ?>
                    <a href="<?= BASE ?>/pages/backup.php"       class="pms-dropdown-item<?= pmsNavActive('backup.php',       $_curPage) ?>">💾 Backup</a>
                    <?php endif; ?>
                    <div class="pms-dropdown-divider"></div>
                    <a href="<?= $_pubBase ?>/pages/about.php"  class="pms-dropdown-item">ℹ️ About</a>
                    <a href="<?= $_pubBase ?>/pages/support.php" class="pms-dropdown-item">🛠️ Support</a>
                </div>
            </div>

        </nav>

        <!-- ── Search ── -->
        <div class="pms-search" id="pmsSearch">
            <span class="pms-search-icon">🔍</span>
            <input type="text" id="globalSearch"
                   placeholder="Search projects, tasks..."
                   autocomplete="off"
                   onkeyup="globalSearchFn(this.value)"
                   onfocus="globalSearchFn(this.value)">
            <div class="pms-search-results" id="searchResults"></div>
        </div>

        <!-- ── Right: notifications + user ── -->
        <div class="pms-header-right">

            <!-- Notifications bell -->
            <a href="<?= BASE ?>/pages/notifications.php" class="pms-icon-btn" title="Notifications">
                🔔
                <?php if ($_unreadNotif > 0): ?>
                    <span class="pms-icon-badge"><?= $_unreadNotif ?></span>
                <?php endif; ?>
            </a>

            <!-- User dropdown -->
            <div class="pms-user-menu" id="pmsUserMenu">
                <button class="pms-user-btn" onclick="togglePmsUser(event)" aria-label="User menu">
                    <div class="pms-avatar"><?= $_avatarHtml ?></div>
                    <span class="pms-user-name"><?= htmlspecialchars($_userName) ?></span>
                    <span class="pms-chevron">▾</span>
                </button>
                <div class="pms-user-dropdown" id="pmsUserDropdown">
                    <div class="pms-user-header">
                        <strong><?= htmlspecialchars($_userName) ?></strong>
                        <span class="pms-role-badge pms-role-<?= $_userRole ?>"><?= ucfirst($_userRole) ?></span>
                    </div>
                    <a href="<?= BASE ?>/pages/profile.php"  class="pms-dropdown-item">👤 My Profile</a>
                    <?php if ($_userRole === 'admin'): ?>
                        <a href="<?= BASE ?>/pages/settings.php" class="pms-dropdown-item">⚙️ Settings</a>
                    <?php endif; ?>
                    <div class="pms-dropdown-divider"></div>
                    <a href="<?= BASE ?>/auth/logout.php"    class="pms-dropdown-item pms-danger">🚪 Logout</a>
                </div>
            </div>

        </div>

        <!-- ── Mobile hamburger ── -->
        <button class="pms-hamburger" id="pmsHamburger"
                onclick="document.getElementById('pmsNav').classList.toggle('pms-nav-open')"
                aria-label="Toggle menu">
            <span></span><span></span><span></span>
        </button>

    </div><!-- /.pms-header-inner -->
</header>

<!-- ── Sub-navbar: page title + breadcrumb ── -->
<div class="pms-subbar">
    <div class="pms-subbar-inner">
        <h1 class="pms-page-title"><?= htmlspecialchars($pageTitle) ?></h1>
        <div class="pms-subbar-right" id="pmsSubbarRight">
            <!-- Pages inject action buttons here via JS or inline -->
        </div>
    </div>
</div>

<!-- ── Page content wrapper ── -->
<div class="pms-content">

<script>
// ── Dropdown toggles ──────────────────────────────────────
function togglePmsMore(e) {
    e.stopPropagation();
    document.getElementById('pmsMoreMenu').classList.toggle('open');
    document.getElementById('pmsUserDropdown').classList.remove('open');
}
function togglePmsUser(e) {
    e.stopPropagation();
    document.getElementById('pmsUserDropdown').classList.toggle('open');
    document.getElementById('pmsMoreMenu').classList.remove('open');
}
document.addEventListener('click', () => {
    document.getElementById('pmsMoreMenu')?.classList.remove('open');
    document.getElementById('pmsUserDropdown')?.classList.remove('open');
});

// ── Global search ─────────────────────────────────────────
async function globalSearchFn(q) {
    const box = document.getElementById('searchResults');
    if (!box) {
        console.error('Search results box not found');
        return;
    }
    
    if (q.length < 2) { 
        box.classList.remove('open'); 
        return; 
    }
    
    // Show loading
    box.innerHTML = '<div class="pms-search-item" style="color:#94a3b8; text-align:center;">Searching...</div>';
    box.classList.add('open');
    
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
            box.innerHTML = '<div class="pms-search-item" style="color:#94a3b8; text-align:center;">No results found for "' + q + '"</div>';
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
                html += `<div style="padding:8px 14px; font-size:11px; font-weight:600; color:#94a3b8; text-transform:uppercase; background:#f8fafc; border-bottom:1px solid #e2e8f0;">${type}</div>`;
                grouped[type].forEach(r => {
                    html += `<div class="pms-search-item" onclick="location.href='${r.url}'">
                        <div class="pms-search-title">${r.title}</div>
                    </div>`;
                });
            });
            
            // Add footer
            html += `<div style="padding:8px 14px; font-size:11px; color:#94a3b8; text-align:center; background:#f8fafc; border-top:1px solid #e2e8f0;">${data.total} result${data.total !== 1 ? 's' : ''} found</div>`;
            box.innerHTML = html;
        }
        box.classList.add('open');
    } catch(e) { 
        console.error('Search error:', e);
        box.innerHTML = '<div class="pms-search-item" style="color:#dc2626; text-align:center;">Search failed. Please try again.</div>';
        box.classList.add('open');
    }
}
document.addEventListener('click', e => {
    if (!e.target.closest('#pmsSearch'))
        document.getElementById('searchResults')?.classList.remove('open');
});
</script>
