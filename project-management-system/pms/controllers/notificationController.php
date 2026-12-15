<?php
require_once __DIR__ . '/../config/database.php';

function getNotifications(int $employee_id, int $limit = 20): array {
    $stmt = getDB()->prepare(
        "SELECT * FROM notification WHERE employee_id = ?
         ORDER BY created_at DESC LIMIT ?"
    );
    $stmt->execute([$employee_id, $limit]);
    return $stmt->fetchAll();
}

function countUnread(int $employee_id): int {
    $stmt = getDB()->prepare(
        "SELECT COUNT(*) FROM notification WHERE employee_id = ? AND is_read = 0"
    );
    $stmt->execute([$employee_id]);
    return (int)$stmt->fetchColumn();
}

function markAllRead(int $employee_id): void {
    $stmt = getDB()->prepare(
        "UPDATE notification SET is_read = 1 WHERE employee_id = ?"
    );
    $stmt->execute([$employee_id]);
}

function markOneRead(int $notif_id): void {
    $stmt = getDB()->prepare("UPDATE notification SET is_read = 1 WHERE notif_id = ?");
    $stmt->execute([$notif_id]);
}

function createNotification(int $employee_id, string $title, string $body, string $type = 'system', string $link = ''): void {
    $stmt = getDB()->prepare(
        "INSERT INTO notification (employee_id, title, body, type, link) VALUES (?,?,?,?,?)"
    );
    $stmt->execute([$employee_id, $title, $body, $type, $link]);
}

function deleteNotification(int $notif_id): void {
    $stmt = getDB()->prepare("DELETE FROM notification WHERE notif_id = ?");
    $stmt->execute([$notif_id]);
}

function getOverdueTasks(): array {
    return getDB()->query(
        "SELECT t.*, p.project_name, e.full_name AS assigned_name, e.employee_id
         FROM task t
         JOIN project p ON t.project_id = p.project_id
         LEFT JOIN employee e ON t.assigned_to = e.employee_id
         WHERE t.deadline < CURDATE() AND t.status != 'done'
         ORDER BY t.deadline ASC"
    )->fetchAll();
}
