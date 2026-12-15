<?php
// ============================================
//  Reset Password - Token-based
//  User clicks link from email
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../controllers/activityController.php';

$error = '';
$success = '';
$validToken = false;
$employeeId = null;
$employeeName = '';

// Verify token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $tokenHash = hash('sha256', $token);
    
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT prt.*, e.full_name 
         FROM password_reset_tokens prt
         JOIN employee e ON prt.employee_id = e.employee_id
         WHERE prt.token_hash = ? AND prt.used = 0 AND prt.expires_at > NOW()"
    );
    $stmt->execute([$tokenHash]);
    $resetToken = $stmt->fetch();
    
    if ($resetToken) {
        $validToken = true;
        $employeeId = $resetToken['employee_id'];
        $employeeName = $resetToken['full_name'];
    } else {
        $error = 'Invalid or expired reset link. Please request a new one.';
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    verifyCSRFToken();
    
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    
    if (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Update password
        $pdo = getDB();
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE employee SET password = ? WHERE employee_id = ?");
        $stmt->execute([$hash, $employeeId]);
        
        // Mark token as used
        $tokenHash = hash('sha256', $_GET['token']);
        $stmt = $pdo->prepare("UPDATE password_reset_tokens SET used = 1, used_at = NOW() WHERE token_hash = ?");
        $stmt->execute([$tokenHash]);
        
        // Log activity
        logActivity($employeeId, 'Password reset via email link', 'system', 0);
        
        $success = 'Password reset successfully! You can now log in.';
        $validToken = false; // Prevent form from showing again
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — ProManage</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div id="pub-header"></div>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <a href="/project-management-system/index.html" style="display:block; text-align:center; margin-bottom:4px;">
                <img src="/project-management-system/assets/images.jpg"
                     alt="Project Management Solutions Ltd."
                     style="height:52px; width:auto; display:inline-block;">
            </a>
        </div>

        <h2>Reset Password</h2>
        <?php if ($validToken): ?>
            <p class="subtitle">Setting new password for <strong><?= htmlspecialchars($employeeName) ?></strong></p>
        <?php else: ?>
            <p class="subtitle">Enter your new password</p>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <a href="<?= BASE ?>/auth/login.php" class="btn btn-primary btn-lg" style="width:100%; justify-content:center;">
                Go to Login →
            </a>
        <?php elseif ($validToken): ?>
            <form method="POST">
                <?php csrfField(); ?>
                <div class="form-group">
                    <label>New Password</label>
                    <div style="position:relative;">
                        <input type="password" name="new_password" id="newPwd"
                               placeholder="Min 6 characters" required autofocus
                               style="padding-right:44px;">
                        <button type="button" onclick="togglePwd('newPwd','eye1')"
                                id="eye1"
                                style="position:absolute; right:12px; top:50%; transform:translateY(-50%);
                                       background:none; border:none; cursor:pointer; color:var(--gray);
                                       font-size:18px; padding:0; line-height:1;">👁️</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <div style="position:relative;">
                        <input type="password" name="confirm_password" id="confirmPwd"
                               placeholder="Repeat new password" required
                               style="padding-right:44px;">
                        <button type="button" onclick="togglePwd('confirmPwd','eye2')"
                                id="eye2"
                                style="position:absolute; right:12px; top:50%; transform:translateY(-50%);
                                       background:none; border:none; cursor:pointer; color:var(--gray);
                                       font-size:18px; padding:0; line-height:1;">👁️</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg"
                        style="width:100%; justify-content:center; margin-top:8px;">
                    🔒 Reset Password
                </button>
            </form>
        <?php else: ?>
            <p style="text-align:center; color:var(--text-muted); margin:20px 0;">
                The reset link is invalid or has expired.<br>
                Please request a new password reset.
            </p>
            <a href="<?= BASE ?>/auth/forgot_password_simple.php" class="btn btn-primary btn-lg" style="width:100%; justify-content:center;">
                Request New Link →
            </a>
        <?php endif; ?>

        <div class="auth-footer" style="margin-top:20px;">
            <a href="<?= BASE ?>/auth/login.php">← Back to Login</a>
        </div>
    </div>
</div>

<script>
const _base = '/project-management-system';
fetch(_base + '/components/header.html').then(r=>r.text()).then(h=>document.getElementById('pub-header').innerHTML=h);

function togglePwd(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn   = document.getElementById(btnId);
    if (input.type === 'password') {
        input.type      = 'text';
        btn.textContent = '🙈';
    } else {
        input.type      = 'password';
        btn.textContent = '👁️';
    }
}
</script>
<div id="pub-footer"></div>
</body>
</html>
