<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/notificationController.php';
require_once __DIR__ . '/../config/pagination.php';

$userId = $_SESSION['user_id'];

if (isset($_GET['mark_all'])) { markAllRead($userId); header('Location: ' . BASE . '/pages/notifications.php'); exit; }
if (isset($_GET['delete']))   { deleteNotification((int)$_GET['delete']); header('Location: ' . BASE . '/pages/notifications.php'); exit; }
if (isset($_GET['read']))     { markOneRead((int)$_GET['read']); }

$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));

$allNotifications = getNotifications($userId, 1000); // Get all
$total            = count($allNotifications);
$pagination       = getPagination($total, $perPage, $page);
$notifications    = array_slice($allNotifications, $pagination['offset'], $perPage);

$unread        = countUnread($userId);
$icons         = ['task'=>'✅','project'=>'📁','message'=>'✉️','system'=>'⚙️'];
$pageTitle     = 'Notifications';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>🔔 Notifications</h1>
                    <p><?= $unread ?> unread notification<?= $unread != 1 ? 's' : '' ?></p>
                </div>
                <?php if ($unread > 0): ?>
                    <a href="?mark_all=1" class="btn btn-primary">✅ Mark All Read</a>
                <?php endif; ?>
            </div>

            <div class="card" style="padding:0; overflow:hidden;">
                <?php if (empty($notifications)): ?>
                    <div class="empty-state" style="padding:60px;">
                        <div class="icon">🔔</div>
                        <p>No notifications yet.</p>
                    </div>
                <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
                        <div class="notif-icon <?= $n['type'] ?>"><?= $icons[$n['type']] ?? '🔔' ?></div>
                        <div style="flex:1;">
                            <div class="notif-title"><?= htmlspecialchars($n['title']) ?></div>
                            <div class="notif-body"><?= htmlspecialchars($n['body'] ?? '') ?></div>
                            <div class="notif-time"><?= date('M j, Y g:i a', strtotime($n['created_at'])) ?></div>
                        </div>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <?php if (!$n['is_read']): ?>
                                <a href="?read=<?= $n['notif_id'] ?>" class="btn btn-sm btn-primary" style="font-size:11px;">Mark Read</a>
                            <?php endif; ?>
                            <a href="?delete=<?= $n['notif_id'] ?>" class="btn btn-sm btn-danger" style="font-size:11px;"
                               onclick="return confirm('Delete?')">🗑️</a>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- PAGINATION -->
                <?php renderPagination($pagination, BASE . '/pages/notifications.php'); ?>
                <?php endif; ?>
            </div>

            <!-- OVERDUE TASKS -->
            <?php $overdue = getOverdueTasks(); if (!empty($overdue)): ?>
            <div class="card" style="border-left:4px solid var(--danger);">
                <div class="card-title" style="color:var(--danger);">⚠️ Overdue Tasks (<?= count($overdue) ?>)</div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Task</th><th>Project</th><th>Assigned To</th><th>Deadline</th><th>Days Overdue</th></tr></thead>
                        <tbody>
                        <?php foreach ($overdue as $t): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($t['task_name']) ?></strong></td>
                                <td><?= htmlspecialchars($t['project_name']) ?></td>
                                <td><?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></td>
                                <td style="color:var(--danger); font-weight:600;"><?= $t['deadline'] ?></td>
                                <td>
                                    <?php $days = (int)((time() - strtotime($t['deadline'])) / 86400); ?>
                                    <span class="badge badge-critical"><?= $days ?> days</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

<script>
// Mark notification as read via AJAX
function markNotificationRead(notificationId) {
    fetch('<?= BASE ?>/api/notifications.php?action=mark_read', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'notification_id=' + notificationId
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Reload page to show updated state
            window.location.reload();
        }
    })
    .catch(err => console.error('Error marking notification as read:', err));
}

// Add click handlers to notification items
document.addEventListener('DOMContentLoaded', function() {
    const notifItems = document.querySelectorAll('.notif-item.unread');
    notifItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons
            if (e.target.closest('.btn') || e.target.closest('a')) {
                return;
            }
            
            // Find notification ID from the "Mark Read" button
            const markReadBtn = this.querySelector('a[href^="?read="]');
            if (markReadBtn) {
                const href = markReadBtn.getAttribute('href');
                const notifId = href.split('=')[1];
                markNotificationRead(notifId);
            }
        });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
