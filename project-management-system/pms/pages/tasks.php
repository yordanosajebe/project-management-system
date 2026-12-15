<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../config/pagination.php';
require_once __DIR__ . '/../controllers/activityController.php';

if (isset($_GET['delete'])) {
    if (!isManager()) {
        header('Location: ' . BASE . '/pages/tasks.php?error=Permission+denied'); exit;
    }
    $taskId = (int)$_GET['delete'];
    $task = getTaskById($taskId);
    if ($task) {
        deleteTask($taskId);
        logActivity($_SESSION['user_id'], 'Deleted task: ' . $task['task_name'], 'task', $taskId);
    }
    header('Location: ' . BASE . '/pages/tasks.php?success=Task+moved+to+trash'); exit;
}

$filterProject  = (int)($_GET['project_id'] ?? 0);
$filterStatus   = $_GET['status']   ?? '';
$filterPriority = $_GET['priority'] ?? '';
$search         = trim($_GET['search'] ?? '');
$success        = $_GET['success'] ?? '';
$error          = $_GET['error'] ?? '';
$perPage        = 15;
$page           = max(1, (int)($_GET['page'] ?? 1));

$allTasks = getAllTasks($filterProject ?: null);
if ($filterStatus)   $allTasks = array_filter($allTasks, fn($t) => $t['status'] === $filterStatus);
if ($filterPriority) $allTasks = array_filter($allTasks, fn($t) => ($t['priority'] ?? 'medium') === $filterPriority);
if ($search)         $allTasks = array_filter($allTasks, fn($t) =>
    stripos($t['task_name'], $search) !== false ||
    stripos($t['project_name'] ?? '', $search) !== false ||
    stripos($t['assigned_name'] ?? '', $search) !== false
);

$allTasks   = array_values($allTasks);
$total      = count($allTasks);
$pagination = getPagination($total, $perPage, $page);
$tasks      = array_slice($allTasks, $pagination['offset'], $perPage);
$projects   = getAllProjectsSimple();

$priorityColors = [
    'low'      => '#10b981',
    'medium'   => '#f59e0b',
    'high'     => '#ef4444',
    'critical' => '#7f1d1d',
];

$pageTitle = 'Tasks';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>✅ Tasks</h1>
                    <p><?= $total ?> task<?= $total != 1 ? 's' : '' ?> found</p>
                </div>
                <?php if (isManager()): ?>
                    <a href="<?= BASE ?>/pages/add_task.php" class="btn btn-primary">➕ Add Task</a>
                <?php endif; ?>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- FILTERS -->
            <div class="card" style="padding:16px 20px; margin-bottom:20px;">
                <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                    <div style="flex:1; min-width:180px;">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                               placeholder="🔍 Search tasks..."
                               style="width:100%; padding:8px 12px; border:1.5px solid var(--border); border-radius:9px; font-size:14px; font-family:inherit; outline:none;">
                    </div>
                    <select name="project_id" style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="0">All Projects</option>
                        <?php foreach ($projects as $p): ?>
                            <option value="<?= $p['project_id'] ?>" <?= ($filterProject == $p['project_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['project_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="">All Status</option>
                        <option value="todo"        <?= $filterStatus === 'todo'        ? 'selected' : '' ?>>To Do</option>
                        <option value="in_progress" <?= $filterStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="done"        <?= $filterStatus === 'done'        ? 'selected' : '' ?>>Done</option>
                    </select>
                    <select name="priority" style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="">All Priority</option>
                        <option value="critical" <?= $filterPriority === 'critical' ? 'selected' : '' ?>>🔴 Critical</option>
                        <option value="high"     <?= $filterPriority === 'high'     ? 'selected' : '' ?>>🟠 High</option>
                        <option value="medium"   <?= $filterPriority === 'medium'   ? 'selected' : '' ?>>🟡 Medium</option>
                        <option value="low"      <?= $filterPriority === 'low'      ? 'selected' : '' ?>>🟢 Low</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= BASE ?>/pages/tasks.php" class="btn btn-gray">Reset</a>
                </form>
            </div>

            <!-- TABLE -->
            <div class="card">
                <?php if (empty($tasks)): ?>
                    <div class="empty-state">
                        <div class="icon">📋</div>
                        <p>No tasks found. <a href="<?= BASE ?>/pages/add_task.php">Add one</a>.</p>
                    </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:4px; padding:0;"></th>
                                <th>#</th>
                                <th>Task Name</th>
                                <th>Project</th>
                                <th>Assigned To</th>
                                <th>Deadline</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $i = $pagination['start_item']; foreach ($tasks as $t):
                            $priority  = $t['priority'] ?? 'medium';
                            $color     = $priorityColors[$priority];
                            $isOverdue = $t['deadline'] && $t['status'] !== 'done' && strtotime($t['deadline']) < time();
                        ?>
                            <tr class="<?= $isOverdue ? 'overdue-row' : '' ?>">
                                <td style="background:<?= $color ?>; width:4px; padding:0;"></td>
                                <td><?= $i++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($t['task_name']) ?></strong>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge badge-critical" style="font-size:10px; margin-left:4px;">OVERDUE</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['project_name'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></td>
                                <td style="<?= $isOverdue ? 'color:#ef4444; font-weight:600;' : '' ?>">
                                    <?= $t['deadline'] ?? '—' ?>
                                </td>
                                <td>
                                    <span class="badge" style="background:<?= $color ?>20; color:<?= $color ?>; border:1px solid <?= $color ?>40;">
                                        <?= ucfirst($priority) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $t['status'] ?>">
                                        <?= str_replace('_', ' ', ucfirst($t['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="<?= BASE ?>/pages/task_detail.php?id=<?= $t['task_id'] ?>" class="btn btn-sm btn-primary" title="View">👁️</a>
                                        <?php if (isManager()): ?>
                                            <a href="<?= BASE ?>/pages/add_task.php?edit=<?= $t['task_id'] ?>" class="btn btn-sm btn-warning" title="Edit">✏️</a>
                                            <a href="?delete=<?= $t['task_id'] ?>&project_id=<?= $filterProject ?>&status=<?= $filterStatus ?>&page=<?= $page ?>"
                                               class="btn btn-sm btn-danger" title="Delete"
                                               onclick="return confirm('Move to trash?')">🗑️</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php
                $baseUrl = BASE . '/pages/tasks.php?project_id=' . $filterProject . '&status=' . $filterStatus . '&priority=' . $filterPriority . '&search=' . urlencode($search);
                renderPagination($pagination, $baseUrl);
                ?>
                <?php endif; ?>
            </div>

<style>
.overdue-row { background: #fff8f8 !important; }
.overdue-row:hover { background: #fff1f2 !important; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
