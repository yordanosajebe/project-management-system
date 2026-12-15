<?php
/**
 * Notification Helper Functions
 * Create and manage notifications
 */

/**
 * Create a notification
 * 
 * @param int $userId User ID to notify
 * @param string $type Notification type (task, project, message, system)
 * @param string $title Notification title
 * @param string $body Notification body
 * @param string $link Optional link
 * @return bool Success status
 */
function createNotification($userId, $type, $title, $body, $link = '') {
    require_once __DIR__ . '/database.php';
    $pdo = getDB();
    
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO notifications (user_id, type, title, body, link, is_read, created_at) 
             VALUES (?, ?, ?, ?, ?, 0, NOW())"
        );
        $stmt->execute([$userId, $type, $title, $body, $link]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to create notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create task assignment notification
 * 
 * @param int $userId User ID to notify
 * @param string $taskName Task name
 * @param string $projectName Project name
 * @param int $taskId Task ID
 * @return bool Success status
 */
function notifyTaskAssignment($userId, $taskName, $projectName, $taskId) {
    require_once __DIR__ . '/base.php';
    $title = "New task assigned: {$taskName}";
    $body = "You've been assigned to work on '{$taskName}' in project '{$projectName}'";
    $link = BASE . "/pages/task_detail.php?id={$taskId}";
    return createNotification($userId, 'task', $title, $body, $link);
}

/**
 * Create project update notification
 * 
 * @param int $userId User ID to notify
 * @param string $projectName Project name
 * @param string $updateMessage Update message
 * @param int $projectId Project ID
 * @return bool Success status
 */
function notifyProjectUpdate($userId, $projectName, $updateMessage, $projectId) {
    require_once __DIR__ . '/base.php';
    $title = "Project update: {$projectName}";
    $body = $updateMessage;
    $link = BASE . "/pages/projects.php?id={$projectId}";
    return createNotification($userId, 'project', $title, $body, $link);
}

/**
 * Create comment notification
 * 
 * @param int $userId User ID to notify
 * @param string $commenterName Name of commenter
 * @param string $taskName Task name
 * @param int $taskId Task ID
 * @return bool Success status
 */
function notifyNewComment($userId, $commenterName, $taskName, $taskId) {
    require_once __DIR__ . '/base.php';
    $title = "{$commenterName} commented on {$taskName}";
    $body = "New comment on a task you're involved with";
    $link = BASE . "/pages/task_detail.php?id={$taskId}";
    return createNotification($userId, 'message', $title, $body, $link);
}

/**
 * Create deadline reminder notification
 * 
 * @param int $userId User ID to notify
 * @param string $taskName Task name
 * @param string $dueDate Due date
 * @param int $taskId Task ID
 * @return bool Success status
 */
function notifyDeadlineReminder($userId, $taskName, $dueDate, $taskId) {
    require_once __DIR__ . '/base.php';
    $title = "Deadline reminder: {$taskName}";
    $body = "Task is due on {$dueDate}";
    $link = BASE . "/pages/task_detail.php?id={$taskId}";
    return createNotification($userId, 'task', $title, $body, $link);
}

/**
 * Create system notification
 * 
 * @param int $userId User ID to notify
 * @param string $title Notification title
 * @param string $body Notification body
 * @param string $link Optional link
 * @return bool Success status
 */
function notifySystem($userId, $title, $body, $link = '') {
    return createNotification($userId, 'system', $title, $body, $link);
}
