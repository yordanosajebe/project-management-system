<?php
/**
 * OTP Verification Page
 * Two-Factor Authentication
 */
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/otp.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../controllers/activityController.php';

// Check if user is in OTP verification state
if (!isset($_SESSION['otp_user_id']) || !isset($_SESSION['otp_user_type'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    verifyCSRFToken();
    
    $otpCode = trim($_POST['otp_code'] ?? '');
    
    if (empty($otpCode)) {
        $error = 'Please enter the OTP code.';
    } elseif (strlen($otpCode) !== 6 || !ctype_digit($otpCode)) {
        $error = 'OTP code must be 6 digits.';
    } else {
        // Verify OTP
        if (verifyOTP($_SESSION['otp_user_id'], $_SESSION['otp_user_type'], $otpCode)) {
            // OTP is valid - complete login
            $_SESSION['user_id'] = $_SESSION['otp_user_id'];
            $_SESSION['user_name'] = $_SESSION['otp_user_name'];
            $_SESSION['role'] = $_SESSION['otp_role'];
            $_SESSION['email_verified'] = $_SESSION['otp_email_verified'] ?? true;
            
            // Log successful 2FA login
            $loginType = $_SESSION['otp_user_type'] === 'admin' ? 'Logged in as admin (2FA)' : 'Logged in (2FA)';
            logActivity($_SESSION['otp_user_id'], $loginType, 'system', 0);
            
            // Clear OTP session data
            unset($_SESSION['otp_user_id']);
            unset($_SESSION['otp_user_type']);
            unset($_SESSION['otp_user_name']);
            unset($_SESSION['otp_role']);
            unset($_SESSION['otp_email_verified']);
            unset($_SESSION['otp_email']);
            
            // Redirect to dashboard
            header('Location: ' . BASE . '/pages/dashboard.php');
            exit;
        } else {
            $error = 'Invalid or expired OTP code. Please try again.';
        }
    }
}

// Set page title
$page_title = 'Verify OTP';

// Set custom styles
$custom_styles = <<<'CSS'
.otp-icon {
    font-size: 64px;
    text-align: center;
    margin-bottom: 24px;
    line-height: 1;
}

.otp-input {
    text-align: center;
    font-size: 32px;
    letter-spacing: 12px;
    font-weight: 600;
    font-family: 'Courier New', monospace;
    padding: 20px;
}

.otp-info {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 24px;
    font-size: 14px;
    color: #0c4a6e;
    text-align: center;
}

.otp-email {
    font-weight: 600;
    color: #0369a1;
}

.resend-link {
    text-align: center;
    margin-top: 16px;
    font-size: 14px;
}

.resend-link a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
}

.resend-link a:hover {
    text-decoration: underline;
}
CSS;

// Include header
require_once __DIR__ . '/../includes/auth_header.php';
?>

        <div class="otp-icon">🔐</div>
        
        <h2>Enter Verification Code</h2>
        <p class="subtitle">Two-Factor Authentication</p>

        <div class="otp-info">
            📧 We've sent a 6-digit code to<br>
            <span class="otp-email"><?= htmlspecialchars($_SESSION['otp_email'] ?? 'your email') ?></span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php csrfField(); ?>
            <div class="form-group">
                <label for="otp_code">Enter 6-Digit Code</label>
                <input type="text" 
                       name="otp_code" 
                       id="otp_code"
                       class="otp-input"
                       placeholder="000000"
                       maxlength="6"
                       pattern="[0-9]{6}"
                       inputmode="numeric"
                       autocomplete="one-time-code"
                       required 
                       autofocus>
            </div>
            
            <button type="submit" class="btn btn-primary btn-lg btn-submit">
                Verify & Login →
            </button>
        </form>

        <div class="resend-link">
            Didn't receive the code? <a href="<?= BASE ?>/auth/resend_otp.php">Resend OTP</a>
        </div>

        <div class="auth-footer">
            <a href="<?= BASE ?>/auth/login.php">← Back to Login</a>
        </div>

<?php
// Set custom scripts
$custom_scripts = <<<'JS'
// Auto-format OTP input (digits only)
document.addEventListener('DOMContentLoaded', function() {
    const otpInput = document.getElementById('otp_code');
    
    otpInput.addEventListener('input', function(e) {
        // Remove non-digits
        this.value = this.value.replace(/[^0-9]/g, '');
        
        // Auto-submit when 6 digits entered
        if (this.value.length === 6) {
            // Optional: auto-submit form
            // this.form.submit();
        }
    });
    
    // Add loading state on form submit
    const form = document.querySelector('form');
    const submitBtn = document.querySelector('.btn-submit');
    const originalText = submitBtn.innerHTML;
    
    form.addEventListener('submit', function(e) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Verifying...';
        
        setTimeout(function() {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }, 5000);
    });
});
JS;

// Include footer
require_once __DIR__ . '/../includes/auth_footer.php';
?>
