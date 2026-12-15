<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }
require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/taskController.php';

$pageTitle      = 'Dashboard';
$stats          = getDashboardStats();
$recentProjects = array_slice(getAllProjects(), 0, 5);
$recentTasks    = array_slice(getAllTasks(), 0, 5);

include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div>
                <h1>🏠 Dashboard</h1>
                <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>!</p>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="<?= BASE ?>/pages/add_project.php" class="btn btn-primary">➕ New Project</a>
                <a href="<?= BASE ?>/pages/add_task.php"    class="btn btn-success">➕ New Task</a>
            </div>
        </div>

        <!-- STATS GRID -->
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

        <!-- CHART + RECENT TASKS (two-column) -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">

            <!-- TASK STATUS CHART -->
            <div class="card">
                <div class="card-title">📊 Task Status Overview</div>
                <div style="display:flex; justify-content:center; align-items:center; min-height:220px;">
                    <canvas id="taskChart" style="max-width:260px; max-height:260px;"></canvas>
                </div>
                <div style="display:flex; justify-content:center; gap:20px; margin-top:12px; font-size:13px;">
                    <span style="color:#f59e0b;">● To Do (<?= $stats['todo_tasks'] ?? 0 ?>)</span>
                    <span style="color:#3b82f6;">● In Progress (<?= $stats['in_progress_tasks'] ?? 0 ?>)</span>
                    <span style="color:#10b981;">● Done (<?= $stats['completed_tasks'] ?>)</span>
                </div>
            </div>

            <!-- PROJECT STATUS CHART -->
            <div class="card">
                <div class="card-title">📁 Project Status Overview</div>
                <div style="display:flex; justify-content:center; align-items:center; min-height:220px;">
                    <canvas id="projectChart" style="max-width:260px; max-height:260px;"></canvas>
                </div>
                <div style="display:flex; justify-content:center; gap:16px; margin-top:12px; font-size:13px; flex-wrap:wrap;">
                    <span style="color:#94a3b8;">● Planning (<?= $stats['planning_projects'] ?? 0 ?>)</span>
                    <span style="color:#10b981;">● Active (<?= $stats['active_projects'] ?>)</span>
                    <span style="color:#f59e0b;">● On Hold (<?= $stats['on_hold_projects'] ?? 0 ?>)</span>
                    <span style="color:#3b82f6;">● Completed (<?= $stats['completed_projects'] ?? 0 ?>)</span>
                </div>
            </div>
        </div>

        <!-- ADVANCED ANALYTICS -->
        <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; margin-bottom:24px;">
            
            <!-- TASKS COMPLETED VS PENDING BAR CHART -->
            <div class="card">
                <div class="card-title">📈 Tasks: Completed vs Pending</div>
                <div style="padding:20px;">
                    <canvas id="taskComparisonChart" style="max-height:280px;"></canvas>
                </div>
            </div>

            <!-- SUMMARY STATS -->
            <div class="card">
                <div class="card-title">📊 Quick Summary</div>
                <div style="display:flex; flex-direction:column; gap:16px; padding:8px 0;">
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:var(--light); border-radius:8px;">
                        <div>
                            <div style="font-size:13px; color:var(--text-muted); margin-bottom:4px;">Total Projects</div>
                            <div style="font-size:24px; font-weight:700; color:var(--primary);"><?= $stats['total_projects'] ?></div>
                        </div>
                        <div style="font-size:32px;">📁</div>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:var(--light); border-radius:8px;">
                        <div>
                            <div style="font-size:13px; color:var(--text-muted); margin-bottom:4px;">Total Tasks</div>
                            <div style="font-size:24px; font-weight:700; color:#10b981;"><?= $stats['total_tasks'] ?></div>
                        </div>
                        <div style="font-size:32px;">✅</div>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:var(--light); border-radius:8px;">
                        <div>
                            <div style="font-size:13px; color:var(--text-muted); margin-bottom:4px;">Team Members</div>
                            <div style="font-size:24px; font-weight:700; color:#3b82f6;"><?= $stats['total_employees'] ?></div>
                        </div>
                        <div style="font-size:32px;">👥</div>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:#fef2f2; border-radius:8px; border:1px solid #fecaca;">
                        <div>
                            <div style="font-size:13px; color:#991b1b; margin-bottom:4px;">Overdue Tasks</div>
                            <div style="font-size:24px; font-weight:700; color:#dc2626;"><?= $stats['overdue_tasks'] ?? 0 ?></div>
                        </div>
                        <div style="font-size:32px;">⚠️</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT PROJECTS -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <div class="card-title" style="margin:0; border:none; padding:0;">📁 Recent Projects</div>
                <a href="<?= BASE ?>/pages/projects.php" class="btn btn-sm btn-primary">View All</a>
            </div>

            <?php if (empty($recentProjects)): ?>
                <div class="empty-state">
                    <div class="icon">📂</div>
                    <p>No projects yet. <a href="<?= BASE ?>/pages/add_project.php">Create one</a>.</p>
                </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Client</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentProjects as $p):
                        $prog = getProjectProgress($p['project_id']);
                    ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['project_name']) ?></strong></td>
                            <td><?= htmlspecialchars($p['client_name'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst(str_replace('_',' ',$p['status'])) ?></span></td>
                            <td style="min-width:140px;">
                                <div class="progress-wrap">
                                    <div class="progress-bar" style="width:<?= $prog['percent'] ?>%"></div>
                                </div>
                                <span class="progress-label"><?= $prog['percent'] ?>%</span>
                            </td>
                            <td>
                                <a href="<?= BASE ?>/pages/project_progress.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-primary">📈 View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- RECENT TASKS -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <div class="card-title" style="margin:0; border:none; padding:0;">✅ Recent Tasks</div>
                <a href="<?= BASE ?>/pages/tasks.php" class="btn btn-sm btn-primary">View All</a>
            </div>

            <?php if (empty($recentTasks)): ?>
                <div class="empty-state">
                    <div class="icon">📋</div>
                    <p>No tasks yet. <a href="<?= BASE ?>/pages/add_task.php">Add one</a>.</p>
                </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Project</th>
                            <th>Assigned To</th>
                            <th>Deadline</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentTasks as $t): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($t['task_name']) ?></strong></td>
                            <td><?= htmlspecialchars($t['project_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></td>
                            <td><?= $t['deadline'] ?? '—' ?></td>
                            <td><span class="badge badge-<?= $t['status'] ?>"><?= str_replace('_',' ', ucfirst($t['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Task Status Doughnut
new Chart(document.getElementById('taskChart'), {
    type: 'doughnut',
    data: {
        labels: ['To Do', 'In Progress', 'Done'],
        datasets: [{
            data: [
                <?= $stats['todo_tasks']        ?? 0 ?>,
                <?= $stats['in_progress_tasks'] ?? 0 ?>,
                <?= $stats['completed_tasks']   ?? 0 ?>
            ],
            backgroundColor: ['#f59e0b', '#3b82f6', '#10b981'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { 
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        },
        cutout: '65%'
    }
});

// Project Status Doughnut
new Chart(document.getElementById('projectChart'), {
    type: 'doughnut',
    data: {
        labels: ['Planning', 'Active', 'On Hold', 'Completed'],
        datasets: [{
            data: [
                <?= $stats['planning_projects']  ?? 0 ?>,
                <?= $stats['active_projects']    ?? 0 ?>,
                <?= $stats['on_hold_projects']   ?? 0 ?>,
                <?= $stats['completed_projects'] ?? 0 ?>
            ],
            backgroundColor: ['#94a3b8', '#10b981', '#f59e0b', '#3b82f6'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { 
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        },
        cutout: '65%'
    }
});

// Tasks Completed vs Pending Bar Chart
const completedTasks = <?= $stats['completed_tasks'] ?? 0 ?>;
const pendingTasks = <?= ($stats['todo_tasks'] ?? 0) + ($stats['in_progress_tasks'] ?? 0) ?>;
const overdueTasks = <?= $stats['overdue_tasks'] ?? 0 ?>;

new Chart(document.getElementById('taskComparisonChart'), {
    type: 'bar',
    data: {
        labels: ['Completed', 'Pending', 'Overdue'],
        datasets: [{
            label: 'Tasks',
            data: [completedTasks, pendingTasks, overdueTasks],
            backgroundColor: [
                'rgba(16, 185, 129, 0.8)',  // Green for completed
                'rgba(59, 130, 246, 0.8)',  // Blue for pending
                'rgba(220, 38, 38, 0.8)'    // Red for overdue
            ],
            borderColor: [
                'rgb(16, 185, 129)',
                'rgb(59, 130, 246)',
                'rgb(220, 38, 38)'
            ],
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed.y + ' tasks';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1,
                    callback: function(value) {
                        return Number.isInteger(value) ? value : '';
                    }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
