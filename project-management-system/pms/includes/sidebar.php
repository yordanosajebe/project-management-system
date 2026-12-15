<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$role        = $_SESSION['role']    ?? 'employee';
$userId      = $_SESSION['user_id'] ?? 0;

require_once __DIR__ . '/../controllers/notificationController.php';
require_once __DIR__ . '/../controllers/messageController.php';
$unreadNotif = countUnread($userId);
$unreadMsg   = countUnreadMessages($userId);

function sideLink(string $href, string $icon, string $label, string $current, int $badge = 0): string {
    $active = ($current === basename($href)) ? 'active' : '';
    $b = $badge > 0 ? "<span class=\"sidebar-badge\">{$badge}</span>" : '';
    return "<a href=\"{$href}\" class=\"{$active}\">
                <span class=\"nav-icon\">{$icon}</span>
                <span>{$label}</span>
                {$b}
            </a>";
}
?>
<div class="sidebar" id="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <a href="<?= BASE ?>/pages/dashboard.php" style="display:flex; align-items:center; text-decoration:none; gap:8px;">
            <div style="width:8px; height:8px; border-radius:50%; background:#10b981; flex-shrink:0;"></div>
            <span style="color:white; font-size:13px; font-weight:600; opacity:.8;">PMS Dashboard</span>
        </a>
    </div>

    <!-- Collapse toggle -->
    <div class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()" title="Collapse sidebar">‹</div>

    <nav class="sidebar-nav">

        <div class="nav-section">Main</div>
        <?= sideLink(BASE . '/pages/dashboard.php', '🏠', 'Dashboard',    $currentPage) ?>
        <?= sideLink(BASE . '/pages/projects.php',  '📁', 'Projects',     $currentPage) ?>
        <?= sideLink(BASE . '/pages/tasks.php',     '✅', 'Tasks',        $currentPage) ?>
        <?= sideLink(BASE . '/pages/kanban.php',    '🗂️', 'Kanban Board', $currentPage) ?>
        <?= sideLink(BASE . '/pages/calendar.php',  '📅', 'Calendar',     $currentPage) ?>
        <?= sideLink(BASE . '/pages/gantt.php',    '📊', 'Gantt Chart',  $currentPage) ?>
        <?= sideLink(BASE . '/pages/time_tracking.php', '⏱️', 'Time Tracking', $currentPage) ?>

        <div class="nav-section">Team</div>
        <?php if ($role === 'admin' || $role === 'manager'): ?>
            <?= sideLink(BASE . '/pages/team_members.php', '👥', 'Team Members', $currentPage) ?>
            <?= sideLink(BASE . '/pages/departments.php',  '🏢', 'Departments',  $currentPage) ?>
            <?= sideLink(BASE . '/pages/clients.php',      '🤝', 'Clients',      $currentPage) ?>
        <?php endif; ?>

        <div class="nav-section">Communication</div>
        <?= sideLink(BASE . '/pages/chat.php',          '💬', 'Live Chat',      $currentPage) ?>
        <?= sideLink(BASE . '/pages/messages.php',      '✉️',  'Messages',      $currentPage, $unreadMsg) ?>
        <?= sideLink(BASE . '/pages/notifications.php', '🔔', 'Notifications', $currentPage, $unreadNotif) ?>

        <?php if ($role === 'admin' || $role === 'manager'): ?>
            <div class="nav-section">Reports</div>
            <?= sideLink(BASE . '/pages/reports.php',  '📊', 'Reports',      $currentPage) ?>
            <?= sideLink(BASE . '/pages/activity.php', '📋', 'Activity Log', $currentPage) ?>
        <?php endif; ?>
        <?php if ($role === 'admin' || $role === 'manager'): ?>
            <?= sideLink(BASE . '/pages/export.php',   '📤', 'Export',       $currentPage) ?>
        <?php endif; ?>

        <div class="nav-section">Product Pages</div>
        <?= sideLink('/project-management-system/pages/task-management.php',    '🧩', 'Task Management',    $currentPage) ?>
        <?= sideLink('/project-management-system/pages/team-collaboration.php', '👥', 'Team Collaboration', $currentPage) ?>
        <?= sideLink('/project-management-system/pages/analytics.php',         '📈', 'Analytics',         $currentPage) ?>
        <?= sideLink(BASE . '/pages/integrations.php',                          '🔗', 'Integrations',       $currentPage) ?>
        <?= sideLink('/project-management-system/pages/support.php',           '🛠️', 'Support',           $currentPage) ?>

        <?php if ($role === 'admin' || $role === 'manager'): ?>
            <div class="nav-section">Admin</div>
            <?= sideLink(BASE . '/pages/trash.php', '🗑️', 'Trash', $currentPage) ?>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <?= sideLink(BASE . '/pages/backup.php',   '💾', 'Backup',   $currentPage) ?>
            <?= sideLink(BASE . '/pages/settings.php', '⚙️',  'Settings', $currentPage) ?>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <?= sideLink(BASE . '/pages/profile.php', '👤', 'My Profile', $currentPage) ?>
        <a href="<?= BASE ?>/auth/logout.php">
            <span class="nav-icon">🚪</span>
            <span class="logout-link">Logout</span>
        </a>
    </div>
</div>

<script>
function toggleSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const topbar   = document.getElementById('topbar');
    const toggle   = document.getElementById('sidebarToggle');
    const footer   = document.getElementById('pubFooter');

    sidebar.classList.toggle('collapsed');
    topbar.classList.toggle('collapsed');

    const collapsed = sidebar.classList.contains('collapsed');
    toggle.textContent = collapsed ? '›' : '‹';
    localStorage.setItem('sidebarCollapsed', collapsed);

    // Sync public footer margin
    if (footer) footer.classList.toggle('sidebar-collapsed', collapsed);
}

// Restore collapsed state on page load
(function() {
    if (localStorage.getItem('sidebarCollapsed') !== 'true') return;
    const sidebar = document.getElementById('sidebar');
    const topbar  = document.getElementById('topbar');
    const toggle  = document.getElementById('sidebarToggle');
    const footer  = document.getElementById('pubFooter');
    if (!sidebar) return;
    sidebar.classList.add('collapsed');
    if (topbar) topbar.classList.add('collapsed');
    if (toggle) toggle.textContent = '›';
    if (footer) footer.classList.add('sidebar-collapsed');
})();
</script>
