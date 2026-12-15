<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../config/csrf.php';

$userId = $_SESSION['user_id'];
$pdo    = getDB();

$stmt = $pdo->prepare(
    "SELECT e.*, d.dept_name, m.name AS manager_name
     FROM employee e
     LEFT JOIN department d ON e.dept_id = d.dept_id
     LEFT JOIN manager m ON e.manager_id = m.manager_id
     WHERE e.employee_id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone']     ?? '');
        $job_title = trim($_POST['job_title'] ?? '');

        if (empty($full_name)) {
            $error = 'Name is required.';
        } else {
            $avatarPath = $user['avatar'] ?? null;
            if (!empty($_FILES['avatar']['name'])) {
                $uploadDir = __DIR__ . '/../uploads/avatars/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','gif'];
                if (!in_array($ext, $allowed)) {
                    $error = 'Only JPG, PNG, GIF allowed.';
                } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                    $error = 'Avatar must be under 2MB.';
                } else {
                    $newName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $newName)) {
                        if ($avatarPath && file_exists($uploadDir . $avatarPath)) unlink($uploadDir . $avatarPath);
                        $avatarPath = $newName;
                    }
                }
            }
            if (!$error) {
                $pdo->prepare("UPDATE employee SET full_name=?, phone=?, job_title=?, avatar=? WHERE employee_id=?")
                    ->execute([$full_name, $phone, $job_title, $avatarPath, $userId]);
                $_SESSION['user_name'] = $full_name;
                $success = 'Profile updated successfully.';
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
            }
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $pdo->prepare("UPDATE employee SET password=? WHERE employee_id=?")
                ->execute([password_hash($new, PASSWORD_BCRYPT), $userId]);
            $success = 'Password changed successfully.';
        }
    }
}

$myTasks      = getTasksByEmployee($userId);
$doneTasks    = array_filter($myTasks, fn($t) => $t['status'] === 'done');
$pendingTasks = array_filter($myTasks, fn($t) => $t['status'] !== 'done');
$overdueTasks = array_filter($myTasks, fn($t) => $t['deadline'] && $t['status'] !== 'done' && strtotime($t['deadline']) < time());

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>👤 My Profile</h1>
                    <p>Manage your account</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">

                <!-- PROFILE CARD -->
                <div class="card">
                    <div class="profile-header">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= BASE ?>/uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>"
                                 style="width:72px; height:72px; border-radius:16px; object-fit:cover; border:3px solid var(--primary);">
                        <?php else: ?>
                            <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <div>
                            <h2 style="font-size:20px; color:var(--text);"><?= htmlspecialchars($user['full_name']) ?></h2>
                            <p style="color:var(--text-muted); font-size:13px;"><?= htmlspecialchars($user['job_title'] ?? '') ?></p>
                            <span class="role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                        </div>
                    </div>
                    <div style="display:grid; gap:10px; font-size:14px; color:var(--text-muted);">
                        <div><strong style="color:var(--text);">📧 Email:</strong> <?= htmlspecialchars($user['email']) ?></div>
                        <div><strong style="color:var(--text);">📞 Phone:</strong> <?= htmlspecialchars($user['phone'] ?? '—') ?></div>
                        <div><strong style="color:var(--text);">🏢 Department:</strong> <?= htmlspecialchars($user['dept_name'] ?? '—') ?></div>
                        <div><strong style="color:var(--text);">👔 Manager:</strong> <?= htmlspecialchars($user['manager_name'] ?? '—') ?></div>
                        <div><strong style="color:var(--text);">📅 Joined:</strong> <?= date('M j, Y', strtotime($user['created_at'])) ?></div>
                    </div>
                </div>

                <!-- TASK STATS -->
                <div class="card">
                    <div class="card-title">📊 My Task Summary</div>
                    <div class="stats-grid" style="grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="stat-card">
                            <div class="stat-icon">📋</div>
                            <div class="stat-info"><h2><?= count($myTasks) ?></h2><p>Total</p></div>
                        </div>
                        <div class="stat-card green">
                            <div class="stat-icon">✅</div>
                            <div class="stat-info"><h2><?= count($doneTasks) ?></h2><p>Done</p></div>
                        </div>
                        <div class="stat-card orange">
                            <div class="stat-icon">⚡</div>
                            <div class="stat-info"><h2><?= count($pendingTasks) ?></h2><p>Pending</p></div>
                        </div>
                        <div class="stat-card red">
                            <div class="stat-icon">⚠️</div>
                            <div class="stat-info"><h2><?= count($overdueTasks) ?></h2><p>Overdue</p></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EDIT PROFILE -->
            <div class="card">
                <div class="card-title">✏️ Edit Profile</div>
                <form method="POST" enctype="multipart/form-data" style="max-width:560px;">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label>Profile Picture</label>
                        <input type="file" name="avatar" accept="image/*" style="padding:6px;">
                        <small style="color:var(--text-muted); font-size:12px;">JPG, PNG, GIF — max 2MB</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Job Title</label>
                        <input type="text" name="job_title" value="<?= htmlspecialchars($user['job_title'] ?? '') ?>">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 Update Profile</button>
                    </div>
                </form>
            </div>

            <!-- CHANGE PASSWORD -->
            <div class="card">
                <div class="card-title">🔒 Change Password</div>
                <form method="POST" style="max-width:560px;">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" placeholder="Min 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">🔒 Change Password</button>
                    </div>
                </form>
            </div>

            <!-- MY TASKS -->
            <div class="card">
                <div class="card-title">✅ My Assigned Tasks</div>
                <?php if (empty($myTasks)): ?>
                    <div class="empty-state"><div class="icon">📋</div><p>No tasks assigned to you.</p></div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Task</th><th>Project</th><th>Deadline</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($myTasks as $t): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($t['task_name']) ?></strong></td>
                                <td><?= htmlspecialchars($t['project_name'] ?? '—') ?></td>
                                <td><?= $t['deadline'] ?? '—' ?></td>
                                <td><span class="badge badge-<?= $t['status'] ?>"><?= str_replace('_',' ',ucfirst($t['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
