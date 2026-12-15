<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/teamController.php';
require_once __DIR__ . '/../controllers/activityController.php';

$editId = (int)($_GET['edit'] ?? 0);
$task   = $editId ? getTaskById($editId) : null;
$isEdit = $task !== null;
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['task_name'] ?? '')) || empty($_POST['project_id'])) {
        $error = 'Task name and project are required.';
    } else {
        if ($isEdit) {
            updateTask($editId, $_POST);
            logActivity($_SESSION['user_id'], 'Updated task: ' . $_POST['task_name'], 'task', $editId);
            header('Location: ' . BASE . '/pages/tasks.php?success=Task+updated'); exit;
        } else {
            $newId = createTask($_POST);
            logActivity($_SESSION['user_id'], 'Created task: ' . $_POST['task_name'], 'task', $newId);
            header('Location: ' . BASE . '/pages/tasks.php?success=Task+created'); exit;
        }
    }
}

$data       = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : ($task ?? []);
$projects   = getAllProjectsSimple();
$employees  = getAllEmployees();
$statuses   = ['todo', 'in_progress', 'done'];
$priorities = ['low', 'medium', 'high', 'critical'];
$pageTitle  = $isEdit ? 'Edit Task' : 'Add Task';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1><?= $isEdit ? '✏️ Edit Task' : '➕ Add Task' ?></h1>
                    <p><?= $isEdit ? 'Update task details' : 'Create a new task' ?></p>
                </div>
                <a href="<?= BASE ?>/pages/tasks.php" class="btn btn-gray">← Back</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="form-card">
                <form method="POST">
                    <div class="form-group">
                        <label>Task Name *</label>
                        <input type="text" name="task_name"
                               value="<?= htmlspecialchars($data['task_name'] ?? '') ?>"
                               placeholder="Enter task name" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" placeholder="Task details..."><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Project *</label>
                            <select name="project_id" required>
                                <option value="">— Select Project —</option>
                                <?php foreach ($projects as $p): ?>
                                    <option value="<?= $p['project_id'] ?>"
                                        <?= (($data['project_id'] ?? '') == $p['project_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['project_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Assign To</label>
                            <select name="assigned_to">
                                <option value="">— Unassigned —</option>
                                <?php foreach ($employees as $e): ?>
                                    <option value="<?= $e['employee_id'] ?>"
                                        <?= (($data['assigned_to'] ?? '') == $e['employee_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($e['full_name']) ?> (<?= htmlspecialchars($e['job_title'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Deadline</label>
                            <input type="date" name="deadline" value="<?= $data['deadline'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s ?>"
                                        <?= (($data['status'] ?? 'todo') === $s) ? 'selected' : '' ?>>
                                        <?= str_replace('_', ' ', ucfirst($s)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Priority</label>
                            <select name="priority">
                                <?php foreach ($priorities as $pr): ?>
                                    <option value="<?= $pr ?>"
                                        <?= (($data['priority'] ?? 'medium') === $pr) ? 'selected' : '' ?>>
                                        <?= ucfirst($pr) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" placeholder="Additional notes..."><?= htmlspecialchars($data['notes'] ?? '') ?></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?= $isEdit ? '💾 Update Task' : '💾 Save Task' ?>
                        </button>
                        <a href="<?= BASE ?>/pages/tasks.php" class="btn btn-gray">Cancel</a>
                    </div>
                </form>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
