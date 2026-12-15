<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/timeController.php';

$pdo = getDB();

$reportStart = date('Y-m-d', strtotime('-30 days'));
$reportEnd   = date('Y-m-d');

$projectsByStatus = $pdo->query("SELECT status, COUNT(*) AS total FROM project WHERE deleted_at IS NULL GROUP BY status ORDER BY total DESC")->fetchAll();
$tasksByStatus    = $pdo->query("SELECT status, COUNT(*) AS total FROM task WHERE deleted_at IS NULL GROUP BY status ORDER BY total DESC")->fetchAll();
$workload         = $pdo->query(
    "SELECT e.full_name, e.job_title,
            COUNT(t.task_id) AS total_tasks,
            SUM(t.status='done') AS done,
            SUM(t.status='in_progress') AS in_progress,
            SUM(t.status='todo') AS todo
     FROM employee e
     LEFT JOIN task t ON t.assigned_to = e.employee_id AND t.deleted_at IS NULL
     WHERE e.deleted_at IS NULL
     GROUP BY e.employee_id ORDER BY total_tasks DESC"
)->fetchAll();
$timeSummary      = getTimeEntrySummary(null, null, $reportStart, $reportEnd);
$timeByEmployee   = getTimeEntryTotalsByEmployee($reportStart, $reportEnd);
$timeByProject    = getTimeEntryTotalsByProject($reportStart, $reportEnd);

$projects  = getAllProjects();
$stats     = getDashboardStats();
$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>📊 Reports</h1>
                    <p>System-wide summary and analytics</p>
                </div>
                <a href="<?= BASE ?>/pages/export.php" class="btn btn-primary">📤 Export</a>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📁</div>
                    <div class="stat-info"><h2><?= $stats['total_projects'] ?></h2><p>Total Projects</p></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">🚀</div>
                    <div class="stat-info"><h2><?= $stats['active_projects'] ?></h2><p>Active Projects</p></div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info"><h2><?= $stats['total_tasks'] ?></h2><p>Total Tasks</p></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-info"><h2><?= $stats['completed_tasks'] ?></h2><p>Completed Tasks</p></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info"><h2><?= $stats['total_employees'] ?></h2><p>Team Members</p></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-info"><h2><?= $stats['overdue_tasks'] ?? 0 ?></h2><p>Overdue Tasks</p></div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">
                <!-- PROJECTS BY STATUS -->
                <div class="card">
                    <div class="card-title">📁 Projects by Status</div>
                    <table>
                        <thead><tr><th>Status</th><th>Count</th></tr></thead>
                        <tbody>
                        <?php foreach ($projectsByStatus as $row): ?>
                            <tr>
                                <td><span class="badge badge-<?= $row['status'] ?>"><?= ucfirst(str_replace('_',' ',$row['status'])) ?></span></td>
                                <td><strong><?= $row['total'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($projectsByStatus)): ?>
                            <tr><td colspan="2" style="color:var(--gray); text-align:center;">No data</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- TASKS BY STATUS -->
                <div class="card">
                    <div class="card-title">✅ Tasks by Status</div>
                    <table>
                        <thead><tr><th>Status</th><th>Count</th></tr></thead>
                        <tbody>
                        <?php foreach ($tasksByStatus as $row): ?>
                            <tr>
                                <td><span class="badge badge-<?= $row['status'] ?>"><?= str_replace('_',' ',ucfirst($row['status'])) ?></span></td>
                                <td><strong><?= $row['total'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($tasksByStatus)): ?>
                            <tr><td colspan="2" style="color:var(--gray); text-align:center;">No data</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- WORKLOAD -->
            <div class="card">
                <div class="card-title">👥 Employee Workload</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Employee</th><th>Job Title</th><th>Total</th><th>To Do</th><th>In Progress</th><th>Done</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($workload as $w): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($w['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($w['job_title'] ?? '—') ?></td>
                                <td><strong><?= $w['total_tasks'] ?></strong></td>
                                <td><?= $w['todo'] ?></td>
                                <td><?= $w['in_progress'] ?></td>
                                <td><?= $w['done'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TIME TRACKING -->
            <div class="card">
                <div class="card-title">⏱️ Time Tracking (Last 30 Days)</div>
                <div class="stats-grid" style="margin-bottom:20px;">
                    <div class="stat-card blue">
                        <div class="stat-icon">⏰</div>
                        <div class="stat-info"><h2><?= number_format($timeSummary['total_hours'], 2) ?></h2><p>Total hours logged</p></div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-icon">📝</div>
                        <div class="stat-info"><h2><?= $timeSummary['entry_count'] ?></h2><p>Entries recorded</p></div>
                    </div>
                    <div class="stat-card orange">
                        <div class="stat-icon">📊</div>
                        <div class="stat-info"><h2><?= number_format($timeSummary['avg_duration'], 2) ?></h2><p>Avg hours per entry</p></div>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Employee</th><th>Total Hours</th><th>Entries</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($timeByEmployee)): ?>
                                    <tr><td colspan="3" style="color:var(--gray); text-align:center;">No tracked time in the last 30 days.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($timeByEmployee as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                                            <td><strong><?= number_format($row['total_hours'], 2) ?></strong></td>
                                            <td><?= $row['entry_count'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Project</th><th>Total Hours</th><th>Entries</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($timeByProject)): ?>
                                    <tr><td colspan="3" style="color:var(--gray); text-align:center;">No project time tracked in the last 30 days.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($timeByProject as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['project_name'] ?? 'Unassigned') ?></td>
                                            <td><strong><?= number_format($row['total_hours'], 2) ?></strong></td>
                                            <td><?= $row['entry_count'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PROJECT PROGRESS -->
            <div class="card">
                <div class="card-title">📈 Project Progress Overview</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Project</th><th>Client</th><th>Status</th><th>Progress</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($projects as $p):
                            $prog = getProjectProgress($p['project_id']);
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['project_name']) ?></strong></td>
                                <td><?= htmlspecialchars($p['client_name'] ?? '—') ?></td>
                                <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst(str_replace('_',' ',$p['status'])) ?></span></td>
                                <td style="min-width:160px;">
                                    <div class="progress-wrap">
                                        <div class="progress-bar" style="width:<?= $prog['percent'] ?>%"></div>
                                    </div>
                                    <span class="progress-label"><?= $prog['percent'] ?>% (<?= $prog['done'] ?>/<?= $prog['total'] ?> tasks)</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
