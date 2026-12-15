<?php
// ============================================
//  Login Page
//  Supports: Admin (username) + Employee (email)
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';

// Already logged in → go to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/pages/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email.php';
require_once __DIR__ . '/../config/otp.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../controllers/activityController.php';

$error = '';
$needsVerification = false;
$userEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    $login    = trim($_POST['login']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = trim($_POST['role']     ?? 'employee');

    if (empty($login) || empty($password)) {
        $error = 'Please enter your credentials.';
    } else {
        $pdo = getDB();

        if ($role === 'admin') {
            // Admin logs in with username
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Skip 2FA for admin user
                $skipOTP = ($user['username'] === 'admin');
                
                // Check if 2FA is enabled for this admin
                if (!$skipOTP && is2FAEnabled($user['admin_id'], 'admin')) {
                    // Generate and send OTP
                    $otp = createOTP($user['admin_id'], 'admin');
                    
                    // Get admin email (assuming admin table has email column, or use a default)
                    $adminEmail = $user['email'] ?? 'admin@promanage.com';
                    
                    if (sendOTPEmail($adminEmail, $user['username'], $otp)) {
                        // Store user data in session for OTP verification
                        $_SESSION['otp_user_id'] = $user['admin_id'];
                        $_SESSION['otp_user_type'] = 'admin';
                        $_SESSION['otp_user_name'] = $user['username'];
                        $_SESSION['otp_role'] = 'admin';
                        $_SESSION['otp_email_verified'] = true;
                        $_SESSION['otp_email'] = $adminEmail;
                        
                        // Redirect to OTP verification page
                        header('Location: ' . BASE . '/auth/verify_otp.php');
                        exit;
                    } else {
                        $error = 'Failed to send OTP. Please try again.';
                    }
                } else {
                    // 2FA disabled - login directly
                    $_SESSION['user_id']   = $user['admin_id'];
                    $_SESSION['user_name'] = $user['username'];
                    $_SESSION['role']      = 'admin';
                    $_SESSION['email_verified'] = true;
                    logActivity($user['admin_id'], 'Logged in as admin', 'system', 0);
                    header('Location: ' . BASE . '/pages/dashboard.php');
                    exit;
                }
            } else {
                $error = 'Invalid admin username or password.';
            }
        } else {
            // Employee logs in with email
            $stmt = $pdo->prepare("SELECT * FROM employee WHERE email = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Skip 2FA for john@pms.com
                $skipOTP = ($user['email'] === 'john@pms.com');
                  $skipOTP = ($user['email'] === 'mike@pms.com');
                // Check if email verification is required
                if (REQUIRE_EMAIL_VERIFICATION && !$user['email_verified']) {
                    $needsVerification = true;
                    $userEmail = $user['email'];
                } elseif (!$skipOTP && is2FAEnabled($user['employee_id'], 'employee')) {
                    // Generate and send OTP
                    $otp = createOTP($user['employee_id'], 'employee');
                    
                    if (sendOTPEmail($user['email'], $user['full_name'], $otp)) {
                        // Store user data in session for OTP verification
                        $_SESSION['otp_user_id'] = $user['employee_id'];
                        $_SESSION['otp_user_type'] = 'employee';
                        $_SESSION['otp_user_name'] = $user['full_name'];
                        $_SESSION['otp_role'] = $user['role'];
                        $_SESSION['otp_email_verified'] = (bool)$user['email_verified'];
                        $_SESSION['otp_email'] = $user['email'];
                        
                        // Redirect to OTP verification page
                        header('Location: ' . BASE . '/auth/verify_otp.php');
                        exit;
                    } else {
                        $error = 'Failed to send OTP. Please try again.';
                    }
                } else {
                    // 2FA disabled - login directly
                    $_SESSION['user_id']   = $user['employee_id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['role']      = $user['role'];
                    $_SESSION['email_verified'] = (bool)$user['email_verified'];
                    logActivity($user['employee_id'], 'Logged in', 'system', 0);
                    header('Location: ' . BASE . '/pages/dashboard.php');
                    exit;
                }
            } else {
                $error = 'Invalid email or password.';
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
    <title>Login — ProManage</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .verification-alert {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #f59e0b;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
            text-align: center;
        }
        .verification-alert-icon {
            font-size: 48px;
            margin-bottom: 12px;
            line-height: 1;
        }
        .verification-alert-title {
            font-size: 18px;
            font-weight: 600;
            color: #92400e;
            margin: 0 0 8px 0;
        }
        .verification-alert-message {
            font-size: 14px;
            color: #78350f;
            margin: 0 0 20px 0;
            line-height: 1.6;
        }
        .verification-alert-email {
            font-weight: 600;
            color: #92400e;
        }
        .btn-resend {
            display: inline-block;
            background: #f59e0b;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .btn-resend:hover {
            background: #d97706;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
    </style>
</head>
<body>

<!-- PUBLIC HEADER -->
<div id="pub-header"></div>

<div class="auth-wrapper">
    <div class="auth-card">

        <!-- LOGO -->
        <div class="auth-logo">
            <a href="/project-management-system/index.html" style="display:block; text-align:center; margin-bottom:4px;">
                <img src="/project-management-system/assets/images.jpg"
                     alt="Project Management Solutions Ltd."
                     style="height:52px; width:auto; display:inline-block;">
            </a>
        </div>

        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to your account to continue</p>

        <?php if ($needsVerification): ?>
            <!-- Email Verification Required Alert -->
            <div class="verification-alert">
                <div class="verification-alert-icon">📧</div>
                <h3 class="verification-alert-title">Verify Your Email</h3>
                <p class="verification-alert-message">
                    We've sent a verification link to<br>
                    <span class="verification-alert-email"><?= htmlspecialchars($userEmail) ?></span>
                </p>
                <p class="verification-alert-message">
                    Please check your inbox and click the verification link before logging in.
                </p>
                <a href="<?= BASE ?>/auth/resend_verification.php" class="btn-resend">
                    📨 Resend Verification Email
                </a>
            </div>
        <?php elseif ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php csrfField(); ?>
            <div class="form-group">
                <label>Login as</label>
                <select name="role" id="roleSelect" onchange="toggleLoginLabel()">
                    <option value="employee">👤 Employee</option>
                    <option value="admin">🔑 Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label id="loginLabel">Email</label>
                <input type="text" name="login" id="loginInput"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="passwordInput"
                           placeholder="Enter your password" required
                           style="padding-right:44px;">
                    <button type="button" id="eyeBtn" onclick="togglePassword()"
                            style="position:absolute; right:12px; top:50%; transform:translateY(-50%);
                                   background:none; border:none; cursor:pointer; color:var(--gray);
                                   font-size:18px; padding:0; line-height:1; transition:.2s;"
                            title="Show/hide password">
                        👁️
                    </button>
                </div>
                <div style="text-align:right; margin-top:6px;">
                    <a href="<?= BASE ?>/auth/forgot_password.php"
                       style="font-size:12.5px; color:var(--primary); font-weight:500;">
                        Forgot password?
                    </a>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%; justify-content:center; margin-top:8px;">
                Sign In →
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="<?= BASE ?>/auth/register.php">Register here</a>
        </div>

        <div style="margin-top:16px; padding:12px; background:var(--light); border-radius:8px; font-size:12px; color:var(--text-muted); text-align:center;">
            <strong>Demo:</strong> Admin: <code>admin</code> / <code>password</code><br>
            Employee: <code>john@pms.com</code> / <code>password</code>
        </div>
    </div>
</div>

<script>
function toggleLoginLabel() {
    const role  = document.getElementById('roleSelect').value;
    const label = document.getElementById('loginLabel');
    const input = document.getElementById('loginInput');
    if (role === 'admin') {
        label.textContent = 'Username';
        input.placeholder = 'Enter your username';
        input.value = '';
    } else {
        label.textContent = 'Email';
        input.placeholder = 'Enter your email';
        input.value = '';
    }
}

function togglePassword() {
    const input = document.getElementById('passwordInput');
    const btn   = document.getElementById('eyeBtn');
    if (input.type === 'password') {
        input.type    = 'text';
        btn.textContent = '🙈';
        btn.title     = 'Hide password';
    } else {
        input.type    = 'password';
        btn.textContent = '👁️';
        btn.title     = 'Show password';
    }
}
</script>

<!-- PUBLIC FOOTER -->
<div id="pub-footer"></div>
<script>
const _base = '/project-management-system';
fetch(_base + '/components/header.html').then(r=>r.text()).then(h=>document.getElementById('pub-header').innerHTML=h);
fetch(_base + '/components/footer.html').then(r=>r.text()).then(f=>document.getElementById('pub-footer').innerHTML=f);
</script>
</body>
</html>
