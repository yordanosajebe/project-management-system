<?php
// ============================================
//  Forgot Password - Simple Version
//  Direct password reset without OTP
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/pages/dashboard.php'); exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../controllers/activityController.php';

$step    = 1;   // 1 = enter email, 2 = enter new password
$error   = '';
$success = '';

// ── STEP 1: verify email ─────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    verifyCSRFToken();
    
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT employee_id, full_name FROM employee WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'No account found with that email address.';
        } else {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $stmt = $pdo->prepare(
                "INSERT INTO password_reset_tokens (employee_id, token_hash, expires_at) 
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$user['employee_id'], $tokenHash, $expiresAt]);
            
            // Create reset link with full URL
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $resetLink = $protocol . '://' . $host . BASE . '/auth/reset_password.php?token=' . $token;
            
            // Send email
            if (sendPasswordResetEmail($email, $user['full_name'], $resetLink)) {
                $success = 'Password reset link sent! Check your email.';
            } else {
                $error = 'Failed to send email. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — ProManage</title>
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

        <h2>Forgot Password?</h2>
        <p class="subtitle">Enter your email to receive a reset link</p>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php csrfField(); ?>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter your email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-lg"
                    style="width:100%; justify-content:center; margin-top:8px;">
                Send Reset Link →
            </button>
        </form>

        <div class="auth-footer" style="margin-top:20px;">
            <a href="<?= BASE ?>/auth/login.php">← Back to Login</a>
        </div>
    </div>
</div>

<script>
const _base = '/project-management-system';
fetch(_base + '/components/header.html').then(r=>r.text()).then(h=>document.getElementById('pub-header').innerHTML=h);
</script>
<div id="pub-footer"></div>
</body>
</html>
