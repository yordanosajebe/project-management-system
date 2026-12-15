<?php
/**
 * Email Configuration with PHPMailer
 * Gmail SMTP support for XAMPP Windows
 */

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';

// Email settings
define('MAIL_DRIVER', getenv('MAIL_DRIVER') ?: 'smtp');
define('MAIL_FROM_EMAIL', getenv('MAIL_FROM_EMAIL') ?: 'girmafentahun970@gmail.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'ProManage');
define('MAIL_REPLY_TO', getenv('MAIL_REPLY_TO') ?: MAIL_FROM_EMAIL);
define('MAIL_CHARSET', 'UTF-8');
define('MAIL_DEBUG', filter_var(getenv('MAIL_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));

// SMTP Configuration
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USERNAME', getenv('SMTP_USERNAME') ?: 'girmafentahun970@gmail.com');
define('SMTP_PASSWORD', getenv('SMTP_PASSWORD') ?: 'vppuxpkymwnghoyo');
define('SMTP_ENCRYPTION', getenv('SMTP_ENCRYPTION') ?: 'tls');
define('SMTP_AUTO_TLS', filter_var(getenv('SMTP_AUTO_TLS') ?: 'true', FILTER_VALIDATE_BOOLEAN));

// Verification settings
define('VERIFICATION_TOKEN_EXPIRY', 24); // hours
define('REQUIRE_EMAIL_VERIFICATION', false);

/**
 * Send email using PHPMailer
 *
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email body (HTML)
 * @return bool Success status
 */
function sendEmail($to, $subject, $message) {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('sendEmail failed: invalid recipient email - ' . $to);
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->CharSet = MAIL_CHARSET;
        $mail->isHTML(true);
        $mail->SMTPAutoTLS = SMTP_AUTO_TLS;
        $mail->SMTPDebug = MAIL_DEBUG ? 2 : 0;

        if (MAIL_DRIVER === 'smtp') {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
        } else {
            $mail->isMail();
        }

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to);

        if (MAIL_REPLY_TO && filter_var(MAIL_REPLY_TO, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo(MAIL_REPLY_TO, MAIL_FROM_NAME);
        }

        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message);

        return $mail->send();
    } catch (Exception $e) {
        error_log('PHPMailer Error: ' . $e->getMessage());
        error_log('PHPMailer Debug Info: ' . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Get email template
 * 
 * @param string $content Main content
 * @param string $title Email title
 * @return string HTML email template
 */
function getEmailTemplate($content, $title = 'ProManage') {
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }
        .email-container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .email-header {
            background: #1e3d59;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .email-body {
            padding: 40px 30px;
        }
        .email-body p {
            margin: 0 0 15px 0;
            font-size: 15px;
            line-height: 1.6;
        }
        .btn {
            display: inline-block;
            padding: 14px 32px;
            background: #1e3d59;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin: 20px 0;
            font-size: 16px;
        }
        .email-footer {
            background: #f4f6f9;
            padding: 20px 30px;
            text-align: center;
            font-size: 13px;
            color: #64748b;
        }
        .divider {
            border-top: 1px solid #e2e8f0;
            margin: 25px 0;
        }
        .code-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            font-family: 'Courier New', monospace;
            font-size: 18px;
            font-weight: 600;
            color: #1e3d59;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>🚀 ProManage</h1>
        </div>
        <div class="email-body">
            {$content}
        </div>
        <div class="email-footer">
            <p>© 2024 ProManage. All rights reserved.</p>
            <p>This is an automated email. Please do not reply.</p>
        </div>
    </div>
</body>
</html>
HTML;
}

/**
 * Send password reset email
 */
function sendPasswordResetEmail($email, $name, $resetLink) {
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>We received a request to reset your password for your ProManage account.</p>
        
        <p><strong>Click the button below to reset your password:</strong></p>
        <div style="text-align: center; margin: 30px 0;">
            <a href="{$resetLink}" class="btn" style="display: inline-block; padding: 14px 32px; background: #1e3d59; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px;">
                🔒 Reset Password
            </a>
        </div>
        
        <div class="divider"></div>
        
        <p><strong>Or copy and paste this link into your browser:</strong></p>
        <div class="code-box" style="font-size: 12px; word-break: break-all; text-align: left; background: #fff3cd; border: 2px solid #ffc107; padding: 15px; line-height: 1.6;">
            {$resetLink}
        </div>
        
        <p style="margin-top: 20px;"><strong>This link will expire in 1 hour.</strong></p>
        
        <div class="divider"></div>
        <p style="color: #64748b; font-size: 13px;">
            If you didn't request a password reset, please ignore this email or contact support if you're concerned about your account security.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Reset Your Password - ProManage');
    return sendEmail($email, 'Reset Your Password - ProManage', $emailBody);
}

/**
 * Send task assignment notification email
 */
function sendTaskAssignmentEmail($email, $name, $taskName, $projectName, $dueDate, $taskLink) {
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>You've been assigned a new task in ProManage!</p>
        <div style="background: #f0f9ff; border-left: 4px solid #0284c7; padding: 20px; margin: 20px 0; border-radius: 8px;">
            <h3 style="margin: 0 0 10px 0; color: #0c4a6e;">📋 {$taskName}</h3>
            <p style="margin: 5px 0; color: #0c4a6e;"><strong>Project:</strong> {$projectName}</p>
            <p style="margin: 5px 0; color: #0c4a6e;"><strong>Due Date:</strong> {$dueDate}</p>
        </div>
        <div style="text-align: center;">
            <a href="{$taskLink}" class="btn">View Task Details</a>
        </div>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'New Task Assignment - ProManage');
    return sendEmail($email, 'New Task Assignment - ProManage', $emailBody);
}

/**
 * Send general notification email
 */
function sendNotificationEmail($email, $name, $notificationTitle, $notificationMessage, $actionLink = '', $actionText = 'View Details') {
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <h3 style="color: #1e3d59; margin-bottom: 16px;">🔔 {$notificationTitle}</h3>
        <p>{$notificationMessage}</p>
HTML;
    
    if (!empty($actionLink)) {
        $emailContent .= <<<HTML
        <div style="text-align: center; margin: 24px 0;">
            <a href="{$actionLink}" class="btn">{$actionText}</a>
        </div>
HTML;
    }
    
    $emailContent .= <<<HTML
        <div class="divider"></div>
        <p style="color: #64748b; font-size: 13px;">
            This is an automated notification from ProManage.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, $notificationTitle . ' - ProManage');
    return sendEmail($email, $notificationTitle . ' - ProManage', $emailBody);
}

/**
 * Send project status update email
 */
function sendProjectStatusEmail($email, $name, $projectName, $oldStatus, $newStatus, $projectLink) {
    $statusEmoji = [
        'planning' => '📝',
        'active' => '🚀',
        'on_hold' => '⏸️',
        'completed' => '✅',
        'cancelled' => '❌'
    ];
    
    $emoji = $statusEmoji[$newStatus] ?? '📊';
    
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>The status of project <strong>{$projectName}</strong> has been updated.</p>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 20px; margin: 20px 0; border-radius: 8px; text-align: center;">
            <p style="margin: 0; color: #64748b; font-size: 14px;">Status Changed</p>
            <p style="margin: 10px 0; font-size: 18px; font-weight: 600;">
                <span style="color: #94a3b8;">{$oldStatus}</span>
                <span style="margin: 0 10px;">→</span>
                <span style="color: #1e3d59;">{$emoji} {$newStatus}</span>
            </p>
        </div>
        <div style="text-align: center;">
            <a href="{$projectLink}" class="btn">View Project</a>
        </div>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Project Status Updated - ProManage');
    return sendEmail($email, 'Project Status Updated - ProManage', $emailBody);
}

/**
 * Send comment notification email
 */
function sendCommentNotificationEmail($email, $name, $commenterName, $taskName, $comment, $taskLink) {
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p><strong>{$commenterName}</strong> commented on a task you're involved with:</p>
        <div style="background: #f8fafc; border-left: 4px solid #8b5cf6; padding: 20px; margin: 20px 0; border-radius: 8px;">
            <h3 style="margin: 0 0 10px 0; color: #1e3d59;">💬 {$taskName}</h3>
            <p style="margin: 10px 0; padding: 15px; background: white; border-radius: 6px; color: #334155;">
                "{$comment}"
            </p>
            <p style="margin: 5px 0; color: #64748b; font-size: 13px;">— {$commenterName}</p>
        </div>
        <div style="text-align: center;">
            <a href="{$taskLink}" class="btn">View Task & Reply</a>
        </div>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'New Comment - ProManage');
    return sendEmail($email, 'New Comment on Task - ProManage', $emailBody);
}

/**
 * Send deadline reminder email
 */
function sendDeadlineReminderEmail($email, $name, $taskName, $dueDate, $daysRemaining, $taskLink) {
    $urgencyColor = $daysRemaining <= 1 ? '#dc2626' : ($daysRemaining <= 3 ? '#f59e0b' : '#0284c7');
    $urgencyIcon = $daysRemaining <= 1 ? '🚨' : ($daysRemaining <= 3 ? '⚠️' : '⏰');
    
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>{$urgencyIcon} This is a reminder about an upcoming deadline:</p>
        <div style="background: #fef2f2; border: 2px solid {$urgencyColor}; padding: 20px; margin: 20px 0; border-radius: 8px; text-align: center;">
            <h3 style="margin: 0 0 10px 0; color: {$urgencyColor};">{$taskName}</h3>
            <p style="margin: 10px 0; font-size: 18px; font-weight: 600; color: {$urgencyColor};">
                Due: {$dueDate}
            </p>
            <p style="margin: 5px 0; color: {$urgencyColor}; font-weight: 600;">
                {$daysRemaining} day(s) remaining
            </p>
        </div>
        <div style="text-align: center;">
            <a href="{$taskLink}" class="btn">View Task</a>
        </div>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Deadline Reminder - ProManage');
    return sendEmail($email, 'Deadline Reminder: ' . $taskName . ' - ProManage', $emailBody);
}
