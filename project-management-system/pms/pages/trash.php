<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }
requireRole('admin', 'manager');

require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/projectController.php';

$success = '';
if (isset($_GET['restore_task']))    { restoreTask((int)$_GET['restore_task']);       $success = 'Task restored.'; }
if (isset($_GET['force_task']))      { forceDeleteTask((int)$_GET['force_task']);     $success = 'Task permanently deleted.'; }
if (isset($_GET['restore_project'])) { restoreProject((int)$_GET['restore_project']); $success = 'Project restored.'; }
if (isset($_GET['force_project']))   { forceDeleteProject((int)$_GET['force_project']); $success = 'Project permanently deleted.'; }

$trashedTasks    = getTrashedTasks();
$trashedProjects = getTrashedProjects();
$pageTitle       = 'Trash';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>🗑️ Trash</h1>
                    <p>Restore or permanently delete records</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <!-- TRASHED PROJECTS -->
            <div class="card">
                <div class="card-title">📁 Deleted Projects (<?= count($trashedProjects) ?>)</div>
                <?php if (empty($trashedProjects)): ?>
                    <div class="empty-state"><div class="icon">📂</div><p>No deleted projects.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Project</th><th>Client</th><th>Status</th><th>Deleted At</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($trashedProjects as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['project_name']) ?></strong></td>
                                <td><?= htmlspecialchars($p['client_name'] ?? '—') ?></td>
                                <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst(str_replace('_',' ',$p['status'])) ?></span></td>
                                <td style="color:var(--danger);"><?= date('M j, Y', strtotime($p['deleted_at'])) ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="?restore_project=<?= $p['project_id'] ?>" class="btn btn-sm btn-success">♻️ Restore</a>
                                        <a href="?force_project=<?= $p['project_id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Permanently delete? Cannot be undone.')">💀 Delete Forever</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- TRASHED TASKS -->
            <div class="card">
                <div class="card-title">✅ Deleted Tasks (<?= count($trashedTasks) ?>)</div>
                <?php if (empty($trashedTasks)): ?>
                    <div class="empty-state"><div class="icon">📋</div><p>No deleted tasks.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Task</th><th>Project</th><th>Status</th><th>Deleted At</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($trashedTasks as $t): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($t['task_name']) ?></strong></td>
                                <td><?= htmlspecialchars($t['project_name'] ?? '—') ?></td>
                                <td><span class="badge badge-<?= $t['status'] ?>"><?= str_replace('_',' ',ucfirst($t['status'])) ?></span></td>
                                <td style="color:var(--danger);"><?= date('M j, Y', strtotime($t['deleted_at'])) ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="?restore_task=<?= $t['task_id'] ?>" class="btn btn-sm btn-success">♻️ Restore</a>
                                        <a href="?force_task=<?= $t['task_id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Permanently delete? Cannot be undone.')">💀 Delete Forever</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
