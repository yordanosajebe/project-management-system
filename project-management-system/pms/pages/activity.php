<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/pagination.php';
require_once __DIR__ . '/../controllers/activityController.php';

// Get activity stats
$stats = getActivityStats();

$pdo        = getDB();
$filterUser = (int)($_GET['user_id'] ?? 0);
$filterType = $_GET['type']    ?? '';
$search     = trim($_GET['search'] ?? '');
$perPage    = 20;
$page       = max(1, (int)($_GET['page'] ?? 1));

$where  = ['1=1'];
$params = [];
if ($filterUser) { $where[] = 'l.employee_id = ?'; $params[] = $filterUser; }
if ($filterType) { $where[] = 'l.entity_type = ?'; $params[] = $filterType; }
if ($search)     { $where[] = 'l.action LIKE ?';   $params[] = "%$search%"; }
$whereStr = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log l WHERE $whereStr");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$pagination = getPagination($total, $perPage, $page);

$fetchParams = array_merge($params, [$perPage, $pagination['offset']]);
$stmt = $pdo->prepare(
    "SELECT l.*, e.full_name FROM activity_log l
     LEFT JOIN employee e ON l.employee_id = e.employee_id
     WHERE $whereStr ORDER BY l.created_at DESC LIMIT ? OFFSET ?"
);
$stmt->execute($fetchParams);
$activities = $stmt->fetchAll();

$users     = $pdo->query("SELECT employee_id, full_name FROM employee WHERE deleted_at IS NULL ORDER BY full_name")->fetchAll();
$pageTitle = 'Activity Log';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>📋 Activity Log</h1>
                    <p><?= $total ?> activities recorded</p>
                </div>
            </div>

            <!-- STATS -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:20px;">
                <div class="card" style="padding:16px;">
                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">Today</div>
                    <div style="font-size:28px; font-weight:700; color:var(--primary);"><?= $stats['today_activities'] ?></div>
                </div>
                <div class="card" style="padding:16px;">
                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">This Week</div>
                    <div style="font-size:28px; font-weight:700; color:var(--success);"><?= $stats['week_activities'] ?></div>
                </div>
                <div class="card" style="padding:16px;">
                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">Total</div>
                    <div style="font-size:28px; font-weight:700; color:var(--info);"><?= $stats['total_activities'] ?></div>
                </div>
                <?php if ($stats['most_active_user']): ?>
                <div class="card" style="padding:16px;">
                    <div style="font-size:12px; color:var(--text-muted); margin-bottom:4px;">Most Active (30d)</div>
                    <div style="font-size:16px; font-weight:600; color:var(--text);"><?= htmlspecialchars($stats['most_active_user']['full_name']) ?></div>
                    <div style="font-size:12px; color:var(--text-muted);"><?= $stats['most_active_user']['count'] ?> actions</div>
                </div>
                <?php endif; ?>
            </div>

            <!-- FILTERS -->
            <div class="card" style="padding:16px 20px; margin-bottom:20px;">
                <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="🔍 Search actions..."
                           style="flex:1; min-width:180px; padding:8px 12px; border:1.5px solid var(--border); border-radius:9px; font-size:14px; font-family:inherit; outline:none;">
                    <select name="user_id" style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="0">All Users</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['employee_id'] ?>" <?= $filterUser == $u['employee_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="type" style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="">All Types</option>
                        <?php foreach (['project','task','department','client','system'] as $t): ?>
                            <option value="<?= $t ?>" <?= $filterType === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= BASE ?>/pages/activity.php" class="btn btn-gray">Reset</a>
                </form>
            </div>

            <div class="card">
                <?php if (empty($activities)): ?>
                    <div class="empty-state"><div class="icon">📋</div><p>No activity found.</p></div>
                <?php else: ?>
                <?php foreach ($activities as $a): ?>
                    <div class="activity-item">
                        <div class="activity-dot" style="background:<?= $a['entity_type']==='task' ? 'var(--info)' : ($a['entity_type']==='project' ? 'var(--success)' : 'var(--primary)') ?>"></div>
                        <div style="flex:1;">
                            <div class="activity-text">
                                <strong><?= htmlspecialchars($a['full_name'] ?? 'System') ?></strong>
                                — <?= htmlspecialchars($a['action']) ?>
                                <?php if ($a['entity_type']): ?>
                                    <span class="badge badge-planning" style="font-size:10px; margin-left:6px;"><?= $a['entity_type'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="activity-time"><?= date('M j, Y g:i a', strtotime($a['created_at'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- PAGINATION -->
                <?php
                $baseUrl = BASE . '/pages/activity.php?user_id=' . $filterUser . '&type=' . $filterType . '&search=' . urlencode($search);
                renderPagination($pagination, $baseUrl);
                ?>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
