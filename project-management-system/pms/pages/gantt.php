<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}

require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/taskController.php';

$userId         = $_SESSION['user_id'];
$role           = $_SESSION['role'] ?? 'employee';
$pageTitle      = 'Gantt Chart';
$projectFilter  = (int)($_GET['project'] ?? 0);
$statusFilter   = $_GET['status'] ?? 'all';
$startDate      = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate        = $_GET['end_date']   ?? date('Y-m-d', strtotime('+90 days'));

$projects       = getAllProjects();
$timelineTasks  = getProjectTimelineTasks($projectFilter > 0 ? $projectFilter : null);

$filterStatus = function (array $task) use ($statusFilter) {
    if ($statusFilter === 'all') {
        return true;
    }
    return $task['status'] === $statusFilter;
};

$filterDateRange = function (array $task) use ($startDate, $endDate) {
    $taskStart = $task['start_date'] ?: ($task['deadline'] ? date('Y-m-d', strtotime($task['deadline'] . ' -7 days')) : $startDate);
    $taskEnd   = $task['deadline'] ?: $task['end_date'] ?: $endDate;
    return $taskEnd >= $startDate && $taskStart <= $endDate;
};

$filteredTasks = array_values(array_filter($timelineTasks, function ($task) use ($filterStatus, $filterDateRange) {
    return $filterStatus($task) && $filterDateRange($task);
}));

usort($filteredTasks, function ($a, $b) {
    $aDate = $a['start_date'] ?: ($a['deadline'] ?: $a['end_date'] ?: date('Y-m-d'));
    $bDate = $b['start_date'] ?: ($b['deadline'] ?: $b['end_date'] ?: date('Y-m-d'));
    return strtotime($aDate) <=> strtotime($bDate);
});

$projectCount = count(array_filter($projects, fn($project) => $project['start_date'] && $project['end_date']));
$overdueTasks = count(array_filter($filteredTasks, fn($task) => $task['deadline'] && $task['status'] !== 'done' && strtotime($task['deadline']) < strtotime(date('Y-m-d'))));
$noDeadline   = count(array_filter($filteredTasks, fn($task) => !$task['deadline']));
$taskCount    = count($filteredTasks);

function ganttStatusColor(string $status): string {
    return match ($status) {
        'done'        => '#10b981',
        'in_progress' => '#3b82f6',
        'todo'        => '#f59e0b',
        default       => '#6b7280',
    };
}

$chartItems = [];
foreach ($filteredTasks as $task) {
    $taskStart = $task['start_date'] ?: ($task['deadline'] ? date('Y-m-d', strtotime($task['deadline'] . ' -7 days')) : $startDate);
    $taskEnd   = $task['deadline'] ?: $task['end_date'] ?: $endDate;
    $chartItems[] = [
        'label' => trim($task['task_name'] . ' — ' . ($task['project_name'] ?? 'No Project')),
        'start' => $taskStart,
        'end'   => $taskEnd,
        'color' => ganttStatusColor($task['status']),
        'status' => $task['status'],
        'assigned' => $task['assigned_name'] ?: 'Unassigned',
        'project'  => $task['project_name'] ?? 'No Project',
        'deadline' => $task['deadline'] ?: 'TBD',
    ];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">
    <div class="page-header">
        <div>
            <h1>📊 Gantt Chart</h1>
            <p>Visualize project schedules, task dependencies, and delivery milestones with a clean timeline view.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">📁 Projects</a>
            <a href="<?= BASE ?>/pages/time_tracking.php" class="btn btn-primary">⏱️ Time Tracking</a>
        </div>
    </div>

    <div class="stats-grid" style="margin-bottom:24px;">
        <div class="stat-card blue">
            <div class="stat-icon">🗓️</div>
            <div class="stat-info"><h2><?= $taskCount ?></h2><p>Visible tasks</p></div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">📂</div>
            <div class="stat-info"><h2><?= $projectCount ?></h2><p>Projects with dates</p></div>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon">⚡</div>
            <div class="stat-info"><h2><?= $overdueTasks ?></h2><p>Overdue tasks</p></div>
        </div>
        <div class="stat-card gray">
            <div class="stat-icon">⏳</div>
            <div class="stat-info"><h2><?= $noDeadline ?></h2><p>Tasks without deadline</p></div>
        </div>
    </div>

    <div class="card" style="margin-bottom:24px;">
        <div class="card-title">🔎 Filter Timeline</div>
        <form method="GET" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; align-items:end;">
            <div class="form-group">
                <label>Project</label>
                <select name="project" class="form-select">
                    <option value="0">All projects</option>
                    <?php foreach ($projects as $project): ?>
                        <option value="<?= $project['project_id'] ?>" <?= $projectFilter === (int)$project['project_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($project['project_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-select">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All statuses</option>
                    <option value="todo" <?= $statusFilter === 'todo' ? 'selected' : '' ?>>To Do</option>
                    <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="done" <?= $statusFilter === 'done' ? 'selected' : '' ?>>Done</option>
                </select>
            </div>
            <div class="form-group">
                <label>From</label>
                <input type="date" name="start_date" class="form-input" value="<?= htmlspecialchars($startDate) ?>">
            </div>
            <div class="form-group">
                <label>To</label>
                <input type="date" name="end_date" class="form-input" value="<?= htmlspecialchars($endDate) ?>">
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <button type="submit" class="btn btn-primary">Apply filters</button>
                <a href="<?= BASE ?>/pages/gantt.php" class="btn btn-gray">Reset</a>
            </div>
        </form>
    </div>

    <div class="card" style="padding:24px;margin-bottom:24px;">
        <div class="card-title">📈 Project Timeline</div>
        <div style="margin-top:16px;">
            <canvas id="ganttChart" style="width:100%; height:520px;"></canvas>
        </div>
        <div style="display:flex; justify-content:flex-start; gap:18px; flex-wrap:wrap; margin-top:18px; color:var(--text-muted); font-size:13px;">
            <span><strong>●</strong> <span style="color:#10b981;">Done</span></span>
            <span><strong>●</strong> <span style="color:#3b82f6;">In Progress</span></span>
            <span><strong>●</strong> <span style="color:#f59e0b;">To Do</span></span>
            <span><strong>●</strong> <span style="color:#6b7280;">Unscheduled</span></span>
        </div>
    </div>

    <div class="card">
        <div class="card-title">📝 Timeline Details</div>
        <?php if (empty($chartItems)): ?>
            <div class="empty-state"><div class="icon">📅</div><p>No timeline items matched your filters.</p></div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Project</th>
                        <th>Assigned</th>
                        <th>Status</th>
                        <th>Start</th>
                        <th>Deadline</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chartItems as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['label']) ?></td>
                            <td><?= htmlspecialchars($item['project']) ?></td>
                            <td><?= htmlspecialchars($item['assigned']) ?></td>
                            <td><span class="badge badge-<?= $item['status'] ?>"><?= ucfirst(str_replace('_', ' ', $item['status'])) ?></span></td>
                            <td><?= htmlspecialchars($item['start']) ?></td>
                            <td><?= htmlspecialchars($item['deadline']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const timelineData = <?= json_encode($chartItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const ganttLabels = timelineData.map(item => item.label);
const ganttDataset = timelineData.map(item => ({
    x: [item.start, item.end],
    y: item.label,
    backgroundColor: item.color,
    borderRadius: 10,
    borderSkipped: false,
    borderColor: '#ffffff',
    borderWidth: 2
}));

const todayValue = new Date().toISOString().slice(0, 10);

const ganttChart = new Chart(document.getElementById('ganttChart'), {
    type: 'bar',
    data: {
        labels: ganttLabels,
        datasets: [{
            label: 'Timeline',
            data: ganttDataset,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: {
                type: 'time',
                time: {
                    unit: 'day',
                    tooltipFormat: 'MMM d, yyyy'
                },
                min: '<?= $startDate ?>',
                max: '<?= $endDate ?>',
                grid: { color: 'rgba(148, 163, 184, 0.15)' }
            },
            y: {
                ticks: {
                    autoSkip: false,
                    maxRotation: 0,
                    minRotation: 0,
                    font: { size: 12 }
                },
                grid: { display: false }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function (context) {
                        const item = timelineData[context.dataIndex];
                        return [`${item.label}`, `Project: ${item.project}`, `Assigned: ${item.assigned}`, `Start: ${item.start}`, `End: ${item.end}`];
                    }
                }
            }
        },
        animation: {
            duration: 600,
            easing: 'easeOutQuart'
        },
        layout: {
            padding: { top: 10, right: 10, left: 10, bottom: 10 }
        },
        elements: {
            bar: {
                borderRadius: 10,
                borderWidth: 2,
                borderSkipped: false
            }
        }
    },
    plugins: [{
        id: 'todayLine',
        beforeDraw: chart => {
            const xScale = chart.scales.x;
            const ctx = chart.ctx;
            const x = xScale.getPixelForValue(todayValue);
            if (x < xScale.left || x > xScale.right) return;
            ctx.save();
            ctx.strokeStyle = '#ef4444';
            ctx.setLineDash([4, 4]);
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(x, chart.chartArea.top);
            ctx.lineTo(x, chart.chartArea.bottom);
            ctx.stroke();
            ctx.restore();
        }
    }]
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
