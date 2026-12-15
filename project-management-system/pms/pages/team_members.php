<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin');

require_once __DIR__ . '/../controllers/teamController.php';
require_once __DIR__ . '/../config/pagination.php';

$error   = '';
$success = $_GET['success'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = trim($_POST['password']  ?? '');

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Full name, email, and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        try {
            addEmployee($_POST);
            header('Location: ' . BASE . '/pages/team_members.php?success=Member+added'); exit;
        } catch (Exception $e) {
            $error = 'Email already exists or an error occurred.';
        }
    }
}

$perPage    = 15;
$page       = max(1, (int)($_GET['page'] ?? 1));
$allEmployees = getAllEmployees();
$total        = count($allEmployees);
$pagination   = getPagination($total, $perPage, $page);
$employees    = array_slice($allEmployees, $pagination['offset'], $perPage);

$departments = getAllDepartments();
$managers    = getAllManagers();
$pageTitle   = 'Team Members';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>👥 Team Members</h1>
                    <p>Manage employees</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- ADD FORM -->
            <div class="card">
                <div class="card-title">➕ Add New Member</div>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" placeholder="Full name"
                                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" placeholder="email@example.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" placeholder="Phone number"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Job Title</label>
                            <input type="text" name="job_title" placeholder="e.g. Developer"
                                   value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Department</label>
                            <select name="dept_id">
                                <option value="">— None —</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['dept_id'] ?>"><?= htmlspecialchars($d['dept_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Manager</label>
                            <select name="manager_id">
                                <option value="">— None —</option>
                                <?php foreach ($managers as $m): ?>
                                    <option value="<?= $m['manager_id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role">
                                <option value="employee">Employee</option>
                                <option value="manager">Manager</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="password" placeholder="Min 6 characters" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">➕ Add Member</button>
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <div class="card">
                <div class="card-title">👥 All Team Members (<?= $total ?>)</div>
                <?php if (empty($employees)): ?>
                    <div class="empty-state">
                        <div class="icon">👤</div>
                        <p>No team members yet.</p>
                    </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th><th>Name</th><th>Email</th><th>Phone</th>
                                <th>Job Title</th><th>Department</th><th>Manager</th><th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $i = $pagination['start_item']; foreach ($employees as $e): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($e['email']) ?></td>
                                <td><?= htmlspecialchars($e['phone'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($e['job_title'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($e['dept_name'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($e['manager_name'] ?? '—') ?></td>
                                <td>
                                    <span class="role-badge role-<?= $e['role'] ?>">
                                        <?= ucfirst($e['role']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php renderPagination($pagination, BASE . '/pages/team_members.php'); ?>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
