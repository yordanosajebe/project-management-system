<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/timeController.php';
require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/teamController.php';

$userId      = $_SESSION['user_id'];
$isManager   = isManager();
$error       = '';
$success     = '';

$selectedEmployee = $isManager ? (int)($_GET['employee'] ?? $userId) : $userId;
$selectedTask     = (int)($_GET['task'] ?? 0);
$startDate        = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate          = $_GET['end_date']   ?? date('Y-m-d');

$logEmployee = $selectedEmployee;
$availableTasks = $selectedEmployee === 0 && $isManager
    ? getAllTasks()
    : getTasksByEmployee($selectedEmployee);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_time'])) {
    $taskId        = (int)($_POST['task_id'] ?? 0);
    $dateWorked    = trim($_POST['date_worked'] ?? '');
    $duration      = (float)($_POST['duration'] ?? 0);
    $description   = trim($_POST['description'] ?? '');
    $logEmployee   = $isManager ? (int)($_POST['employee_id'] ?? $selectedEmployee) : $userId;
    $availableTasks = $logEmployee === 0 && $isManager ? getAllTasks() : getTasksByEmployee($logEmployee);

    if ($taskId <= 0) {
        $error = 'Please select a task for this time entry.';
    } elseif (!$dateWorked || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateWorked)) {
        $error = 'Please select a valid date.';
    } elseif ($duration <= 0 || $duration > 24) {
        $error = 'Please enter a duration between 0.25 and 24 hours.';
    } elseif (!$isManager && $logEmployee !== $userId) {
        $error = 'You may only log time for your own account.';
    } else {
        $validTask = false;
        foreach ($availableTasks as $task) {
            if ($task['task_id'] === $taskId) {
                $validTask = true;
                break;
            }
        }
        if (!$validTask) {
            $error = 'Selected task does not belong to the current employee filter.';
        }
    }

    if (!$error) {
        logTimeEntry($taskId, $logEmployee, $dateWorked, $duration, $description);
        $success = 'Time entry recorded successfully.';
        header('Location: ' . BASE . '/pages/time_tracking.php?employee=' . $selectedEmployee . '&task=' . $selectedTask . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '&success=' . urlencode($success));
        exit;
    }
}

$success = $success ?: ($_GET['success'] ?? '');
$timeEntries = getTimeEntries($isManager && $selectedEmployee > 0 ? $selectedEmployee : ($isManager && $selectedEmployee === 0 ? null : $userId), $selectedTask ?: null, $startDate, $endDate);
$summary = getTimeEntrySummary($isManager && $selectedEmployee > 0 ? $selectedEmployee : ($isManager && $selectedEmployee === 0 ? null : $userId), $selectedTask ?: null, $startDate, $endDate);
$employees = $isManager ? getAllEmployees() : [];

$pageTitle = 'Time Tracking';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>⏱️ Time Tracking</h1>
                    <p>Log hours, monitor team effort, and keep task delivery on track.</p>
                </div>
                <a href="<?= BASE ?>/pages/calendar.php" class="btn btn-gray">📅 View Calendar</a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success" id="sa">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="stats-grid" style="margin-bottom:24px;">
                <div class="stat-card blue">
                    <div class="stat-icon">⏰</div>
                    <div class="stat-info"><h2><?= number_format($summary['total_hours'], 2) ?></h2><p>Total hours</p></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">📝</div>
                    <div class="stat-info"><h2><?= $summary['entry_count'] ?></h2><p>Entries logged</p></div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-icon">📆</div>
                    <div class="stat-info"><h2><?= number_format($summary['avg_duration'], 2) ?></h2><p>Avg hours per entry</p></div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1.5fr 1fr; gap:24px; margin-bottom:24px;">
                <div class="card">
                    <div class="card-title">🧾 Log Time</div>
                    <form method="POST">
                        <div class="timer-card" style="margin-bottom:20px; padding:18px; border:1px solid rgba(0,0,0,0.08); border-radius:12px; background:#fafbff;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap;">
                                <div>
                                    <strong>Automatic timer</strong>
                                    <p style="margin:8px 0 0; color:#5d6670;">Start work on a task and stop when complete. The system will calculate hours and prefill the log.</p>
                                </div>
                                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                    <span id="timerDisplay" style="font-family:monospace; font-size:1.2rem; padding:10px 16px; border-radius:10px; background:#fff; border:1px solid rgba(0,0,0,0.08);">00:00:00</span>
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <button type="button" id="timerStartBtn" class="btn btn-outline">Start</button>
                                        <button type="button" id="timerStopBtn" class="btn btn-success" disabled>Stop</button>
                                        <button type="button" id="timerClearBtn" class="btn btn-gray" disabled>Clear</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($isManager): ?>
                        <div class="form-group">
                            <label>Employee</label>
                            <select name="employee_id" id="employeeSelect" class="form-select" required>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?= $employee['employee_id'] ?>" <?= $employee['employee_id'] === $logEmployee ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($employee['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Task</label>
                            <select name="task_id" id="taskSelect" class="form-select" required>
                                <option value="">Select task</option>
                                <?php foreach ($availableTasks as $task): ?>
                                    <option value="<?= $task['task_id'] ?>" <?= $task['task_id'] === $selectedTask ? 'selected' : '' ?> data-project="<?= htmlspecialchars($task['project_name']) ?>">
                                        <?= htmlspecialchars($task['task_name']) ?>
                                        <?= $task['project_name'] ? ' — ' . htmlspecialchars($task['project_name']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                            <div>
                                <label>Date</label>
                                <input type="date" id="dateWorked" name="date_worked" value="<?= htmlspecialchars($_POST['date_worked'] ?? date('Y-m-d')) ?>" class="form-input" required>
                            </div>
                            <div>
                                <label>Duration (hours)</label>
                                <input type="number" id="durationInput" name="duration" step="0.25" min="0.25" max="24" value="<?= htmlspecialchars($_POST['duration'] ?? '0.25') ?>" class="form-input" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="description" id="descriptionInput" class="form-textarea" rows="3" placeholder="Add context for this entry..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" name="log_time" class="btn btn-primary">Save Time Entry</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-title">🔎 Filters</div>
                    <form method="GET" style="display:grid; gap:14px;">
                        <?php if ($isManager): ?>
                        <div class="form-group">
                            <label>Employee</label>
                            <select name="employee" class="form-select" onchange="this.form.submit()">
                                <option value="0" <?= $selectedEmployee === 0 ? 'selected' : '' ?>>All team</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?= $employee['employee_id'] ?>" <?= $employee['employee_id'] === $selectedEmployee ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($employee['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Task</label>
                            <select name="task" class="form-select">
                                <option value="0">All tasks</option>
                                <?php foreach ($availableTasks as $task): ?>
                                    <option value="<?= $task['task_id'] ?>" <?= $task['task_id'] === $selectedTask ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($task['task_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>From</label>
                            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="form-input">
                        </div>
                        <div class="form-group">
                            <label>To</label>
                            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="form-input">
                        </div>
                        <button type="submit" class="btn btn-primary">Apply</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-title">📋 Time Entries</div>
                <?php if (empty($timeEntries)): ?>
                    <div class="empty-state"><div class="icon">⏳</div><p>No time entries found for this range.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Task</th>
                                <?php if ($isManager): ?><th>Employee</th><?php endif; ?>
                                <th>Project</th>
                                <th>Duration</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($timeEntries as $entry): ?>
                                <tr>
                                    <td><?= htmlspecialchars($entry['date_worked']) ?></td>
                                    <td><a href="<?= BASE ?>/pages/task_detail.php?id=<?= $entry['task_id'] ?>"><?= htmlspecialchars($entry['task_name']) ?></a></td>
                                    <?php if ($isManager): ?><td><?= htmlspecialchars($entry['employee_name']) ?></td><?php endif; ?>
                                    <td><?= htmlspecialchars($entry['project_name'] ?? '—') ?></td>
                                    <td><?= formatDuration((float)$entry['duration']) ?></td>
                                    <td><?= htmlspecialchars($entry['description'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

<script>
const sa = document.getElementById('sa');
if (sa) setTimeout(() => { sa.style.opacity='0'; sa.style.transition='0.5s'; setTimeout(() => sa.remove(), 500); }, 3000);

(function() {
    const TIMER_STORAGE_KEY = 'pmsTimeTrackingTimer';
    const timerDisplay = document.getElementById('timerDisplay');
    const startBtn = document.getElementById('timerStartBtn');
    const stopBtn = document.getElementById('timerStopBtn');
    const clearBtn = document.getElementById('timerClearBtn');
    const taskSelect = document.getElementById('taskSelect');
    const durationInput = document.getElementById('durationInput');
    const dateWorked = document.getElementById('dateWorked');
    const descriptionInput = document.getElementById('descriptionInput');
    const employeeSelect = document.getElementById('employeeSelect');
    let timerState = null;
    let timerInterval = null;

    if (!timerDisplay || !startBtn || !stopBtn || !clearBtn || !taskSelect || !durationInput || !dateWorked) {
        return;
    }

    function loadTimerState() {
        try {
            const raw = localStorage.getItem(TIMER_STORAGE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (error) {
            return null;
        }
    }

    function saveTimerState(state) {
        localStorage.setItem(TIMER_STORAGE_KEY, JSON.stringify(state));
    }

    function clearTimerState() {
        localStorage.removeItem(TIMER_STORAGE_KEY);
        timerState = null;
        stopTimerInterval();
        updateTimerUi();
    }

    function roundToQuarterHours(hours) {
        return Math.max(0.25, Math.round(hours * 4) / 4);
    }

    function formatElapsed(seconds) {
        const hrs = String(Math.floor(seconds / 3600)).padStart(2, '0');
        const mins = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
        const secs = String(seconds % 60).padStart(2, '0');
        return `${hrs}:${mins}:${secs}`;
    }

    function updateTimerUi() {
        if (timerState && timerState.running) {
            startBtn.disabled = true;
            stopBtn.disabled = false;
            clearBtn.disabled = false;
            timerDisplay.textContent = formatElapsed(Math.max(0, Math.floor((Date.now() - new Date(timerState.startedAt)) / 1000)));
        } else {
            startBtn.disabled = false;
            stopBtn.disabled = true;
            clearBtn.disabled = !!timerState ? false : true;
            if (timerState && timerState.lastElapsed) {
                timerDisplay.textContent = formatElapsed(timerState.lastElapsed);
            } else {
                timerDisplay.textContent = '00:00:00';
            }
        }
    }

    function startTimer() {
        const taskId = taskSelect.value;
        if (!taskId) {
            showToast('Please select a task before starting the timer.', 'warning');
            taskSelect.focus();
            return;
        }

        const employeeId = employeeSelect ? employeeSelect.value : null;
        timerState = {
            running: true,
            startedAt: new Date().toISOString(),
            taskId: taskId,
            employeeId: employeeId,
            lastElapsed: 0
        };
        saveTimerState(timerState);
        updateTimerUi();
        startTimerInterval();
        showToast('Timer started. Work has begun on the selected task.', 'info');
    }

    function stopTimer() {
        if (!timerState || !timerState.running) return;
        const elapsedSeconds = Math.max(0, Math.floor((Date.now() - new Date(timerState.startedAt)) / 1000));
        const elapsedHours = roundToQuarterHours(elapsedSeconds / 3600);
        timerState.running = false;
        timerState.lastElapsed = elapsedSeconds;
        saveTimerState(timerState);
        stopTimerInterval();
        updateTimerUi();

        durationInput.value = elapsedHours.toFixed(2);
        if (!dateWorked.value) {
            dateWorked.value = new Date().toISOString().slice(0, 10);
        }

        const taskName = taskSelect.selectedOptions[0]?.textContent || 'selected task';
        const notePrefix = `Automatic timer: ${taskName} — ${formatElapsed(elapsedSeconds)}`;
        if (!descriptionInput.value.trim()) {
            descriptionInput.value = notePrefix;
        } else if (!descriptionInput.value.includes('Automatic timer:')) {
            descriptionInput.value = `${notePrefix}\n${descriptionInput.value}`;
        }

        showToast(`Timer stopped. Duration set to ${elapsedHours.toFixed(2)} hours. Review and save the entry.`, 'success');
    }

    function startTimerInterval() {
        stopTimerInterval();
        timerInterval = setInterval(() => {
            if (!timerState || !timerState.running) return;
            const elapsed = Math.max(0, Math.floor((Date.now() - new Date(timerState.startedAt)) / 1000));
            timerDisplay.textContent = formatElapsed(elapsed);
        }, 1000);
    }

    function stopTimerInterval() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
    }

    startBtn.addEventListener('click', startTimer);
    stopBtn.addEventListener('click', stopTimer);
    clearBtn.addEventListener('click', () => {
        clearTimerState();
        showToast('Timer cleared. You can start a new session.', 'info');
    });

    taskSelect.addEventListener('change', () => {
        if (timerState && timerState.running) {
            timerState.taskId = taskSelect.value;
            saveTimerState(timerState);
        }
    });

    if (employeeSelect) {
        employeeSelect.addEventListener('change', () => {
            if (timerState && timerState.running) {
                timerState.employeeId = employeeSelect.value;
                saveTimerState(timerState);
            }
        });
    }

    timerState = loadTimerState();
    if (timerState) {
        if (timerState.taskId) {
            taskSelect.value = timerState.taskId;
        }
        if (employeeSelect && timerState.employeeId) {
            employeeSelect.value = timerState.employeeId;
        }
    }
    if (timerState && timerState.running) {
        startTimerInterval();
    }
    updateTimerUi();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
