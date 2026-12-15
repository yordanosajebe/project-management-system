<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Log user activity
 * Non-blocking - uses INSERT IGNORE to prevent failures
 */
function logActivity(int $employee_id, string $action, string $entity_type = '', int $entity_id = 0): void {
    try {
        $stmt = getDB()->prepare(
            "INSERT INTO activity_log (employee_id, action, entity_type, entity_id)
             VALUES (?,?,?,?)"
        );
        $stmt->execute([$employee_id, $action, $entity_type, $entity_id ?: null]);
    } catch (Exception $e) {
        // Silent fail - don't break user experience if logging fails
        error_log("Activity log failed: " . $e->getMessage());
    }
}

/**
 * Get recent activity with pagination support
 */
function getRecentActivity(int $limit = 30): array {
    $stmt = getDB()->prepare(
        "SELECT l.*, e.full_name
         FROM activity_log l
         LEFT JOIN employee e ON l.employee_id = e.employee_id
         ORDER BY l.created_at DESC LIMIT ?"
    );
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Get activity by user
 */
function getActivityByUser(int $employee_id, int $limit = 50): array {
    $stmt = getDB()->prepare(
        "SELECT l.*, e.full_name
         FROM activity_log l
         LEFT JOIN employee e ON l.employee_id = e.employee_id
         WHERE l.employee_id = ?
         ORDER BY l.created_at DESC LIMIT ?"
    );
    $stmt->execute([$employee_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Get activity by entity type
 */
function getActivityByType(string $entity_type, int $limit = 50): array {
    $stmt = getDB()->prepare(
        "SELECT l.*, e.full_name
         FROM activity_log l
         LEFT JOIN employee e ON l.employee_id = e.employee_id
         WHERE l.entity_type = ?
         ORDER BY l.created_at DESC LIMIT ?"
    );
    $stmt->execute([$entity_type, $limit]);
    return $stmt->fetchAll();
}

/**
 * Get activity for specific entity
 */
function getActivityForEntity(string $entity_type, int $entity_id, int $limit = 20): array {
    $stmt = getDB()->prepare(
        "SELECT l.*, e.full_name
         FROM activity_log l
         LEFT JOIN employee e ON l.employee_id = e.employee_id
         WHERE l.entity_type = ? AND l.entity_id = ?
         ORDER BY l.created_at DESC LIMIT ?"
    );
    $stmt->execute([$entity_type, $entity_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Clean old activity logs (keep last 90 days)
 * Run this periodically via cron job
 */
function cleanOldActivityLogs(int $days = 90): int {
    $stmt = getDB()->prepare(
        "DELETE FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)"
    );
    $stmt->execute([$days]);
    return $stmt->rowCount();
}

/**
 * Get activity statistics
 */
function getActivityStats(): array {
    $pdo = getDB();
    return [
        'total_activities' => (int)$pdo->query("SELECT COUNT(*) FROM activity_log")->fetchColumn(),
        'today_activities' => (int)$pdo->query("SELECT COUNT(*) FROM activity_log WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
        'week_activities' => (int)$pdo->query("SELECT COUNT(*) FROM activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn(),
        'most_active_user' => $pdo->query(
            "SELECT e.full_name, COUNT(*) as count 
             FROM activity_log l 
             LEFT JOIN employee e ON l.employee_id = e.employee_id 
             WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY l.employee_id 
             ORDER BY count DESC LIMIT 1"
        )->fetch(),
    ];
}
