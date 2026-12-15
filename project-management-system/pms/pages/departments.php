<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../controllers/departmentController.php';
require_once __DIR__ . '/../controllers/activityController.php';

$error   = '';
$success = $_GET['success'] ?? '';

if (isset($_GET['delete'])) {
    deleteDepartment((int)$_GET['delete']);
    logActivity($_SESSION['user_id'], 'Deleted a department', 'department', (int)$_GET['delete']);
    header('Location: ' . BASE . '/pages/departments.php?success=Department+deleted'); exit;
}

$editDept = null;
if (isset($_GET['edit'])) {
    $editDept = getDepartmentById((int)$_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['dept_name'] ?? ''))) {
        $error = 'Department name is required.';
    } else {
        if (!empty($_POST['dept_id'])) {
            updateDepartment((int)$_POST['dept_id'], $_POST);
            logActivity($_SESSION['user_id'], 'Updated department: ' . $_POST['dept_name'], 'department', (int)$_POST['dept_id']);
            header('Location: ' . BASE . '/pages/departments.php?success=Department+updated'); exit;
        } else {
            $id = createDepartment($_POST);
            logActivity($_SESSION['user_id'], 'Created department: ' . $_POST['dept_name'], 'department', $id);
            header('Location: ' . BASE . '/pages/departments.php?success=Department+created'); exit;
        }
    }
}

$departments = getAllDepartmentsFull();
$pageTitle   = 'Departments';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>🏢 Departments</h1>
                    <p>Manage company departments</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- FORM -->
            <div class="card" style="max-width:520px;">
                <div class="card-title"><?= $editDept ? '✏️ Edit Department' : '➕ Add Department' ?></div>
                <form method="POST">
                    <?php if ($editDept): ?>
                        <input type="hidden" name="dept_id" value="<?= $editDept['dept_id'] ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Department Name *</label>
                        <input type="text" name="dept_name" placeholder="e.g. Engineering" required
                               value="<?= htmlspecialchars($editDept['dept_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" placeholder="e.g. Floor 2"
                               value="<?= htmlspecialchars($editDept['location'] ?? '') ?>">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 <?= $editDept ? 'Update' : 'Save' ?></button>
                        <?php if ($editDept): ?>
                            <a href="<?= BASE ?>/pages/departments.php" class="btn btn-gray">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <div class="card">
                <div class="card-title">🏢 All Departments (<?= count($departments) ?>)</div>
                <?php if (empty($departments)): ?>
                    <div class="empty-state">
                        <div class="icon">🏢</div>
                        <p>No departments yet.</p>
                    </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Department</th>
                                <th>Location</th>
                                <th>Employees</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $i = 1; foreach ($departments as $d): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><strong><?= htmlspecialchars($d['dept_name']) ?></strong></td>
                                <td><?= htmlspecialchars($d['location'] ?? '—') ?></td>
                                <td>
                                    <span class="badge badge-active">
                                        <?= $d['total_employees'] ?> member<?= $d['total_employees'] != 1 ? 's' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="?edit=<?= $d['dept_id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                                        <a href="?delete=<?= $d['dept_id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Delete this department?')">🗑️</a>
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
