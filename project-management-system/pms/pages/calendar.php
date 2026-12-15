<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/taskController.php';

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

$firstDay    = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startDow    = (int)date('w', $firstDay);

$pdo = getDB();
$userId    = $_SESSION['user_id'];
$canSeeAll = isManager();

if ($canSeeAll) {
    $taskStmt = $pdo->prepare(
        "SELECT t.task_id, t.task_name, t.deadline, t.status, t.priority, p.project_name
         FROM task t LEFT JOIN project p ON t.project_id = p.project_id
         WHERE MONTH(t.deadline)=? AND YEAR(t.deadline)=? AND t.deleted_at IS NULL
         ORDER BY t.deadline"
    );
    $taskStmt->execute([$month, $year]);
} else {
    $taskStmt = $pdo->prepare(
        "SELECT t.task_id, t.task_name, t.deadline, t.status, t.priority, p.project_name
         FROM task t LEFT JOIN project p ON t.project_id = p.project_id
         WHERE MONTH(t.deadline)=? AND YEAR(t.deadline)=? AND t.deleted_at IS NULL AND t.assigned_to = ?
         ORDER BY t.deadline"
    );
    $taskStmt->execute([$month, $year, $userId]);
}
$tasksByDay = [];
foreach ($taskStmt->fetchAll() as $t) {
    $tasksByDay[(int)date('j', strtotime($t['deadline']))][] = $t;
}

if ($canSeeAll) {
    $projStmt = $pdo->prepare(
        "SELECT project_id, project_name, end_date, status
         FROM project WHERE MONTH(end_date)=? AND YEAR(end_date)=? AND deleted_at IS NULL"
    );
    $projStmt->execute([$month, $year]);
} else {
    $projStmt = $pdo->prepare(
        "SELECT p.project_id, p.project_name, p.end_date, p.status
         FROM project p
         JOIN project_employee pe ON p.project_id = pe.project_id
         WHERE MONTH(p.end_date)=? AND YEAR(p.end_date)=? AND p.deleted_at IS NULL AND pe.employee_id = ?"
    );
    $projStmt->execute([$month, $year, $userId]);
}
$projectsByDay = [];
foreach ($projStmt->fetchAll() as $p) {
    $projectsByDay[(int)date('j', strtotime($p['end_date']))][] = $p;
}

$totalDeadlines = array_sum(array_map('count', $tasksByDay));
$overdueCount   = 0;
foreach ($tasksByDay as $dayTasks) {
    foreach ($dayTasks as $task) {
        if ($task['status'] !== 'done' && strtotime($task['deadline']) < strtotime(date('Y-m-d'))) {
            $overdueCount++;
        }
    }
}
$projectCount   = array_sum(array_map('count', $projectsByDay));
$monthName      = date('F Y', $firstDay);
$prevM = $month - 1; $prevY = $year;
$nextM = $month + 1; $nextY = $year;
if ($prevM < 1)  { $prevM = 12; $prevY--; }
if ($nextM > 12) { $nextM = 1;  $nextY++; }
$todayM = (int)date('n');
$todayY = (int)date('Y');
$yearOptions = range($todayY - 1, $todayY + 1);
$monthNames = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];

$pageTitle = 'Calendar';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>📅 Calendar</h1>
                    <p>Task deadlines, project timelines, and monthly planning insights</p>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <a href="?month=<?= $prevM ?>&year=<?= $prevY ?>" class="btn btn-gray">← Prev</a>
                    <strong style="font-size:15px; color:var(--text); min-width:140px; text-align:center;"><?= $monthName ?></strong>
                    <a href="?month=<?= $nextM ?>&year=<?= $nextY ?>" class="btn btn-gray">Next →</a>
                    <a href="?month=<?= $todayM ?>&year=<?= $todayY ?>" class="btn btn-primary">Today</a>
                    <form method="GET" style="display:flex; gap:8px; align-items:center; margin:0;">
                        <select name="month" class="form-select" style="min-width:120px;">
                            <?php foreach ($monthNames as $num => $name): ?>
                                <option value="<?= $num ?>" <?= $num === $month ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="year" class="form-select" style="min-width:100px;">
                            <?php foreach ($yearOptions as $yearOption): ?>
                                <option value="<?= $yearOption ?>" <?= $yearOption === $year ? 'selected' : '' ?>><?= $yearOption ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">Go</button>
                    </form>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px; margin-bottom:16px;">
                <div class="card" style="padding:16px;">
                    <div style="font-size:13px; color:var(--text-muted); text-transform:uppercase; letter-spacing:.04em;">Deadlines</div>
                    <div style="font-size:28px; font-weight:700; margin-top:10px;"><?= $totalDeadlines ?></div>
                    <div style="margin-top:8px; color:var(--text-muted);">Tasks due this month</div>
                </div>
                <div class="card" style="padding:16px;">
                    <div style="font-size:13px; color:var(--text-muted); text-transform:uppercase; letter-spacing:.04em;">Overdue</div>
                    <div style="font-size:28px; font-weight:700; margin-top:10px; color:var(--danger);"><?= $overdueCount ?></div>
                    <div style="margin-top:8px; color:var(--text-muted);">Open tasks past deadline</div>
                </div>
                <div class="card" style="padding:16px;">
                    <div style="font-size:13px; color:var(--text-muted); text-transform:uppercase; letter-spacing:.04em;">Projects</div>
                    <div style="font-size:28px; font-weight:700; margin-top:10px; color:var(--success);"><?= $projectCount ?></div>
                    <div style="margin-top:8px; color:var(--text-muted);">Projects ending this month</div>
                </div>
            </div>

            <!-- LEGEND -->
            <div style="display:flex; gap:16px; margin-bottom:16px; font-size:13px; color:var(--text-muted);">
                <span><span style="display:inline-block;width:12px;height:12px;background:var(--info);border-radius:3px;margin-right:4px;vertical-align:middle;"></span>Task Deadline</span>
                <span><span style="display:inline-block;width:12px;height:12px;background:var(--success);border-radius:3px;margin-right:4px;vertical-align:middle;"></span>Project End</span>
                <span><span style="display:inline-block;width:12px;height:12px;background:var(--danger);border-radius:3px;margin-right:4px;vertical-align:middle;"></span>Overdue</span>
            </div>

            <div class="card" style="padding:20px;">
                <!-- Day headers -->
                <div class="calendar-grid" style="margin-bottom:4px;">
                    <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
                        <div class="cal-header"><?= $d ?></div>
                    <?php endforeach; ?>
                </div>

                <!-- Days -->
                <div class="calendar-grid">
                    <?php
                    $todayD = (int)date('j');
                    $todayM = (int)date('n');
                    $todayY = (int)date('Y');
                    for ($i = 0; $i < $startDow; $i++): ?>
                        <div class="cal-day other-month"></div>
                    <?php endfor;
                    for ($day = 1; $day <= $daysInMonth; $day++):
                        $isToday = ($day === $todayD && $month === $todayM && $year === $todayY);
                    ?>
                        <div class="cal-day <?= $isToday ? 'today' : '' ?>">
                            <div class="cal-day-num"><?= $day ?></div>
                            <?php foreach ($projectsByDay[$day] ?? [] as $p): ?>
                                <a class="cal-event project" title="<?= htmlspecialchars($p['project_name']) ?>"
                                   href="<?= BASE ?>/pages/project_progress.php?id=<?= $p['project_id'] ?>">
                                    📁 <?= htmlspecialchars(substr($p['project_name'], 0, 10)) ?>
                                </a>
                            <?php endforeach; ?>
                            <?php foreach ($tasksByDay[$day] ?? [] as $t):
                                $overdue = ($t['status'] !== 'done' && strtotime($t['deadline']) < strtotime(date('Y-m-d')));
                            ?>
                                <a class="cal-event <?= $overdue ? 'deadline' : 'task' ?>"
                                   title="<?= htmlspecialchars($t['task_name']) ?>"
                                   href="<?= BASE ?>/pages/task_detail.php?id=<?= $t['task_id'] ?>">
                                    ✅ <?= htmlspecialchars(substr($t['task_name'], 0, 10)) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endfor;
                    $remaining = (7 - (($startDow + $daysInMonth) % 7)) % 7;
                    for ($i = 0; $i < $remaining; $i++): ?>
                        <div class="cal-day other-month"></div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- UPCOMING DEADLINES -->
            <div class="card">
                <div class="card-title">⏰ Deadlines This Month</div>
                <?php
                $allThisMonth = [];
                foreach ($tasksByDay as $tasks) foreach ($tasks as $t) $allThisMonth[] = $t;
                usort($allThisMonth, fn($a,$b) => strcmp($a['deadline'], $b['deadline']));
                ?>
                <?php if (empty($allThisMonth)): ?>
                    <div class="empty-state"><div class="icon">📅</div><p>No deadlines this month.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Task</th><th>Project</th><th>Deadline</th><th>Priority</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($allThisMonth as $t): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($t['task_name']) ?></strong></td>
                                <td><?= htmlspecialchars($t['project_name'] ?? '—') ?></td>
                                <td><?= $t['deadline'] ?></td>
                                <td><span class="badge badge-<?= $t['priority'] ?? 'medium' ?>"><?= ucfirst($t['priority'] ?? 'medium') ?></span></td>
                                <td><span class="badge badge-<?= $t['status'] ?>"><?= str_replace('_',' ',ucfirst($t['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
