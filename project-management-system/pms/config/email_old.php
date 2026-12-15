<?php
/**
 * Email Configuration
 * Simple email sending functions
 */

// Email settings
define('MAIL_FROM_EMAIL', 'noreply@promanage.com');
define('MAIL_FROM_NAME', 'ProManage');
define('MAIL_REPLY_TO', 'support@promanage.com');

// SMTP Configuration (for Gmail, Outlook, etc.)
define('USE_SMTP', false); // Set to true to use SMTP (requires PHPMailer or external SMTP tool)
define('SMTP_HOST', 'smtp.gmail.com'); // Gmail SMTP server
define('SMTP_PORT', 587); // TLS port (or 465 for SSL)
define('SMTP_USERNAME', 'girmafentahun970@gmail.com'); // Your Gmail address
define('SMTP_PASSWORD', 'vppuxpkymwnghoyo'); // Gmail App Password
define('SMTP_ENCRYPTION', 'tls'); // 'tls' or 'ssl'

// Verification settings
define('VERIFICATION_TOKEN_EXPIRY', 24); // hours
define('REQUIRE_EMAIL_VERIFICATION', false); // Set to true to enable email verification

/**
 * Send email using PHP mail function or SMTP
 * 
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email body (HTML)
 * @return bool Success status
 */
function sendEmail($to, $subject, $message) {
    if (USE_SMTP) {
        return sendEmailSMTP($to, $subject, $message);
    } else {
        return sendEmailPHP($to, $subject, $message);
    }
}

/**
 * Send email using PHP mail() function
 * NOTE: Requires mail server configuration on Windows/XAMPP
 */
function sendEmailPHP($to, $subject, $message) {
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_EMAIL . '>',
        'Reply-To: ' . MAIL_REPLY_TO,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    $headerString = implode("\r\n", $headers);
    return mail($to, $subject, $message, $headerString);
}

/**
 * Send email using SMTP (works with Gmail, Outlook, etc.)
 * Simplified and more reliable version
 */
function sendEmailSMTP($to, $subject, $message) {
    try {
        // For Gmail SMTP, we'll use a simpler approach
        // Create the email headers
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=utf-8\r\n";
        $headers .= "From: " . MAIL_FROM_NAME . " <" . SMTP_USERNAME . ">\r\n";
        $headers .= "Reply-To: " . MAIL_REPLY_TO . "\r\n";
        
        // Use ini_set to configure SMTP for this request
        ini_set('SMTP', SMTP_HOST);
        ini_set('smtp_port', SMTP_PORT);
        ini_set('sendmail_from', SMTP_USERNAME);
        
        // Try to send using mail() with SMTP settings
        $result = @mail($to, $subject, $message, $headers);
        
        if (!$result) {
            // If mail() fails, log the error
            error_log("Email send failed to: $to");
            return false;
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("SMTP Error: " . $e->getMessage());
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
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $resetLink Password reset link
 * @return bool Success status
 */
function sendPasswordResetEmail($email, $name, $resetLink) {
    $emailContent = <<<HTML
        <h2>Hi {$name},</h2>
        <p>We received a request to reset your password for your ProManage account.</p>
        <p>Click the button below to reset your password:</p>
        <div style="text-align: center;">
            <a href="{$resetLink}" class="btn">Reset Password</a>
        </div>
        <div class="divider"></div>
        <p>Or copy and paste this link into your browser:</p>
        <div class="code-box" style="font-size: 14px; word-break: break-all;">{$resetLink}</div>
        <p><strong>This link will expire in 1 hour.</strong></p>
        <p style="color: #64748b; font-size: 13px;">
            If you didn't request a password reset, please ignore this email or contact support if you're concerned about your account security.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Reset Your Password - ProManage');
    return sendEmail($email, 'Reset Your Password - ProManage', $emailBody);
}

/**
 * Send task assignment notification email
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $taskName Task name
 * @param string $projectName Project name
 * @param string $dueDate Due date
 * @param string $taskLink Link to task details
 * @return bool Success status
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
        <div class="divider"></div>
        <p style="color: #64748b; font-size: 13px;">
            You can view and manage this task in your ProManage dashboard.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'New Task Assignment - ProManage');
    return sendEmail($email, 'New Task Assignment - ProManage', $emailBody);
}

/**
 * Send general notification email
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $notificationTitle Notification title
 * @param string $notificationMessage Notification message
 * @param string $actionLink Optional action link
 * @param string $actionText Optional action button text
 * @return bool Success status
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
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $projectName Project name
 * @param string $oldStatus Old status
 * @param string $newStatus New status
 * @param string $projectLink Link to project
 * @return bool Success status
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
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $commenterName Name of person who commented
 * @param string $taskName Task name
 * @param string $comment Comment text
 * @param string $taskLink Link to task
 * @return bool Success status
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
 * 
 * @param string $email Recipient email
 * @param string $name Recipient name
 * @param string $taskName Task name
 * @param string $dueDate Due date
 * @param string $daysRemaining Days remaining
 * @param string $taskLink Link to task
 * @return bool Success status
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
        <div class="divider"></div>
        <p style="color: #64748b; font-size: 13px;">
            Make sure to complete this task before the deadline to keep your project on track.
        </p>
HTML;
    
    $emailBody = getEmailTemplate($emailContent, 'Deadline Reminder - ProManage');
    return sendEmail($email, 'Deadline Reminder: ' . $taskName . ' - ProManage', $emailBody);
}
