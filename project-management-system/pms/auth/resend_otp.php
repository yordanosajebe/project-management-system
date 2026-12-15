<?php
/**
 * Resend OTP Page
 * Allows user to request a new OTP code
 */
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/otp.php';

// Check if user is in OTP verification state
if (!isset($_SESSION['otp_user_id']) || !isset($_SESSION['otp_user_type'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}

$success = '';
$error = '';

// Generate and send new OTP
$newOTP = createOTP($_SESSION['otp_user_id'], $_SESSION['otp_user_type']);

// Send OTP email
$email = $_SESSION['otp_email'] ?? '';
$name = $_SESSION['otp_user_name'] ?? 'User';

if (sendOTPEmail($email, $name, $newOTP)) {
    $success = 'A new verification code has been sent to your email.';
} else {
    $error = 'Failed to send OTP. Please try again.';
}

// Redirect back to verify page with message
$_SESSION['otp_resend_message'] = $success ?: $error;
$_SESSION['otp_resend_type'] = $success ? 'success' : 'error';

header('Location: ' . BASE . '/auth/verify_otp.php');
exit;
?>
