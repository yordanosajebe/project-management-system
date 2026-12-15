<?php
require_once __DIR__ . '/../config/database.php';

function getComments(string $type, int $id): array {
    $stmt = getDB()->prepare(
        "SELECT c.*, e.full_name, e.job_title, e.avatar, e.role
         FROM comment c
         JOIN employee e ON c.employee_id = e.employee_id
         WHERE c.entity_type = ? AND c.entity_id = ?
         ORDER BY c.created_at ASC"
    );
    $stmt->execute([$type, $id]);
    return $stmt->fetchAll();
}

function addComment(string $type, int $id, int $employeeId, string $text): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO comment (entity_type, entity_id, employee_id, comment) VALUES (?,?,?,?)"
    );
    $stmt->execute([$type, $id, $employeeId, trim($text)]);
    return (int)$pdo->lastInsertId();
}

function deleteComment(int $commentId, int $employeeId): bool {
    $pdo  = getDB();
    // Only owner or admin can delete
    $stmt = $pdo->prepare("SELECT employee_id FROM comment WHERE comment_id = ?");
    $stmt->execute([$commentId]);
    $row = $stmt->fetch();
    if (!$row) return false;
    if ($row['employee_id'] !== $employeeId && !in_array($_SESSION['role'] ?? '', ['admin','manager'])) return false;

    $stmt = $pdo->prepare("DELETE FROM comment WHERE comment_id = ?");
    return $stmt->execute([$commentId]);
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60) . 'm ago';
    if ($diff < 86400)  return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}
