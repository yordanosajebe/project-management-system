<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/teamController.php';

$id      = (int)($_GET['id'] ?? 0);
$project = getProjectById($id);
if (!$project) { header('Location: ' . BASE . '/pages/projects.php'); exit; }

$progress  = getProjectProgress($id);
$tasks     = getAllTasks($id);
$team      = getProjectTeam($id);
$pageTitle = $project['project_name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>📈 <?= htmlspecialchars($project['project_name']) ?></h1>
                    <p>Project progress and details</p>
                </div>
                <div style="display:flex; gap:8px;">
                    <?php if (isManager()): ?>
                        <a href="<?= BASE ?>/pages/edit_project.php?id=<?= $id ?>" class="btn btn-warning">✏️ Edit</a>
                    <?php endif; ?>
                    <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">← Back</a>
                </div>
            </div>

            <!-- PROJECT INFO -->
            <div class="card">
                <div class="card-title">📋 Project Details</div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:20px;">
                    <div>
                        <p style="font-size:12px; color:var(--text-muted); text-transform:uppercase; font-weight:600;">Client</p>
                        <p style="font-size:15px; margin-top:4px;"><?= htmlspecialchars($project['client_name'] ?? '—') ?></p>
                    </div>
                    <div>
                        <p style="font-size:12px; color:var(--text-muted); text-transform:uppercase; font-weight:600;">Status</p>
                        <p style="margin-top:4px;">
                            <span class="badge badge-<?= $project['status'] ?>">
                                <?= ucfirst(str_replace('_', ' ', $project['status'])) ?>
                            </span>
                        </p>
                    </div>
                    <div>
                        <p style="font-size:12px; color:var(--text-muted); text-transform:uppercase; font-weight:600;">Budget</p>
                        <p style="font-size:15px; margin-top:4px;">$<?= number_format($project['budget'], 2) ?></p>
                    </div>
                    <div>
                        <p style="font-size:12px; color:var(--text-muted); text-transform:uppercase; font-weight:600;">Timeline</p>
                        <p style="font-size:15px; margin-top:4px;"><?= $project['start_date'] ?? '—' ?> → <?= $project['end_date'] ?? '—' ?></p>
                    </div>
                </div>
                <?php if ($project['description']): ?>
                    <div style="margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
                        <p style="font-size:12px; color:var(--text-muted); text-transform:uppercase; font-weight:600; margin-bottom:6px;">Description</p>
                        <p style="color:var(--text); line-height:1.6;"><?= nl2br(htmlspecialchars($project['description'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PROGRESS -->
            <div class="card">
                <div class="card-title">📊 Task Progress</div>
                <div style="display:flex; gap:32px; margin-bottom:20px; flex-wrap:wrap;">
                    <div style="text-align:center;">
                        <div style="font-size:32px; font-weight:700; color:var(--text);"><?= $progress['total'] ?></div>
                        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">Total</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:32px; font-weight:700; color:var(--success);"><?= $progress['done'] ?></div>
                        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">Done</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:32px; font-weight:700; color:var(--warning);"><?= $progress['in_progress'] ?></div>
                        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">In Progress</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:32px; font-weight:700; color:var(--gray);"><?= $progress['todo'] ?></div>
                        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">To Do</div>
                    </div>
                </div>
                <div class="progress-wrap">
                    <div class="progress-bar" style="width:<?= $progress['percent'] ?>%"></div>
                </div>
                <p class="progress-label"><?= $progress['percent'] ?>% complete</p>
            </div>

            <!-- TASKS -->
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <div class="card-title" style="margin:0; border:none; padding:0;">✅ Tasks</div>
                    <?php if (isManager()): ?>
                        <a href="<?= BASE ?>/pages/add_task.php" class="btn btn-sm btn-primary">➕ Add Task</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($tasks)): ?>
                    <div class="empty-state"><div class="icon">📋</div><p>No tasks yet.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Assigned To</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <?php if (isManager()): ?><th>Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($tasks as $t): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($t['task_name']) ?></strong></td>
                                <td><?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></td>
                                <td><?= $t['deadline'] ?? '—' ?></td>
                                <td>
                                    <span class="badge badge-<?= $t['status'] ?>">
                                        <?= str_replace('_', ' ', ucfirst($t['status'])) ?>
                                    </span>
                                </td>
                                <?php if (isManager()): ?>
                                    <td>
                                        <a href="<?= BASE ?>/pages/add_task.php?edit=<?= $t['task_id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- TEAM -->
            <div class="card">
                <div class="card-title">👥 Project Team</div>
                <?php if (empty($team)): ?>
                    <div class="empty-state"><div class="icon">👤</div><p>No team members assigned.</p></div>
                <?php else: ?>
                <div style="display:flex; flex-wrap:wrap; gap:12px;">
                    <?php foreach ($team as $m): ?>
                        <div style="background:var(--light); border-radius:10px; padding:14px 18px; min-width:180px; border:1px solid var(--border);">
                            <div style="font-weight:600; color:var(--text);"><?= htmlspecialchars($m['full_name']) ?></div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:2px;"><?= htmlspecialchars($m['job_title'] ?? '') ?></div>
                            <div style="font-size:12px; color:var(--gray);"><?= htmlspecialchars($m['dept_name'] ?? '') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
