<?php
/**
 * OTP (One-Time Password) Configuration
 * Two-Factor Authentication functions
 */

// OTP settings
define('OTP_LENGTH', 6);
define('OTP_EXPIRY_MINUTES', 5);
define('OTP_ENABLED', false); // DISABLED - OTP verification has issues, needs fixing

/**
 * Generate a random 6-digit OTP code
 * 
 * @return string 6-digit OTP
 */
function generateOTP() {
    return str_pad(random_int(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
}

/**
 * Create and store OTP for user
 * 
 * @param int $userId User ID
 * @param string $userType 'admin' or 'employee'
 * @return string Generated OTP code
 */
function createOTP($userId, $userType) {
    require_once __DIR__ . '/database.php';
    $pdo = getDB();
    
    // Delete old unused OTPs for this user
    $stmt = $pdo->prepare("DELETE FROM otp_codes WHERE user_id = ? AND user_type = ? AND used = 0");
    $stmt->execute([$userId, $userType]);
    
    // Generate new OTP
    $otp = generateOTP();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
    
    // Store OTP
    $stmt = $pdo->prepare(
        "INSERT INTO otp_codes (user_id, user_type, otp_code, expires_at, used) 
         VALUES (?, ?, ?, ?, 0)"
    );
    $stmt->execute([$userId, $userType, $otp, $expiresAt]);
    
    return $otp;
}

/**
 * Verify OTP code
 * 
 * @param int $userId User ID
 * @param string $userType 'admin' or 'employee'
 * @param string $otpCode OTP code to verify
 * @return bool True if valid, false otherwise
 */
function verifyOTP($userId, $userType, $otpCode) {
    require_once __DIR__ . '/database.php';
    $pdo = getDB();
    
    // Find valid OTP
    $stmt = $pdo->prepare(
        "SELECT * FROM otp_codes 
         WHERE user_id = ? AND user_type = ? AND otp_code = ? 
         AND used = 0 AND expires_at > NOW()"
    );
    $stmt->execute([$userId, $userType, $otpCode]);
    $otp = $stmt->fetch();
    
    if (!$otp) {
        return false;
    }
    
    // Mark OTP as used
    $stmt = $pdo->prepare(
        "UPDATE otp_codes 
         SET used = 1, used_at = NOW(), ip_address = ?, user_agent = ? 
         WHERE id = ?"
    );
    $stmt->execute([
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        $otp['id']
    ]);
    
    return true;
}

/**
 * Send OTP via email
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $otp OTP code
 * @return bool Success status
 */
function sendOTPEmail($email, $name, $otp) {
    require_once __DIR__ . '/email.php';
    
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>You've requested to log in to your ProManage account.</p>
        <p>Your One-Time Password (OTP) is:</p>
        <div class="code-box" style="font-size: 32px; letter-spacing: 8px;">
            {$otp}
        </div>
        <p><strong>This code will expire in 5 minutes.</strong></p>
        <div class="divider"></div>
        <p style="color: #64748b; font-size: 13px;">
            If you didn't request this code, please ignore this email or contact support if you're concerned about your account security.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Your Login Code - ProManage');
    
    return sendEmail($email, 'Your Login Code - ProManage', $emailBody);
}

/**
 * Send password reset OTP via email
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $otp OTP code
 * @return bool Success status
 */
function sendPasswordResetOTP($email, $name, $otp) {
    require_once __DIR__ . '/email.php';
    
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>You've requested to reset your password for your ProManage account.</p>
        <p>Your verification code is:</p>
        <div class="code-box" style="font-size: 32px; letter-spacing: 8px;">
            {$otp}
        </div>
        <p><strong>This code will expire in 5 minutes.</strong></p>
        <p>Enter this code on the password reset page to continue.</p>
        <div class="divider"></div>
        <p style="color: #64748b; font-size: 13px;">
            If you didn't request a password reset, please ignore this email and your password will remain unchanged. 
            If you're concerned about your account security, please contact support immediately.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Password Reset Code - ProManage');
    
    return sendEmail($email, 'Password Reset Code - ProManage', $emailBody);
}

/**
 * Check if user has 2FA enabled
 * 
 * @param int $userId User ID
 * @param string $userType 'admin' or 'employee'
 * @return bool True if enabled
 */
function is2FAEnabled($userId, $userType) {
    if (!OTP_ENABLED) {
        return false;
    }
    
    require_once __DIR__ . '/database.php';
    $pdo = getDB();
    
    if ($userType === 'admin') {
        $stmt = $pdo->prepare("SELECT two_factor_enabled FROM admin WHERE admin_id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT two_factor_enabled FROM employee WHERE employee_id = ?");
    }
    
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    
    return $result ? (bool)$result['two_factor_enabled'] : true;
}
