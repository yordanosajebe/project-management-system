<?php
require_once __DIR__ . '/../config/database.php';

function getInbox(int $employee_id): array {
    $stmt = getDB()->prepare(
        "SELECT m.*, e.full_name AS sender_name, p.project_name
         FROM message m
         JOIN employee e ON m.sender_id = e.employee_id
         LEFT JOIN project p ON m.project_id = p.project_id
         WHERE m.receiver_id = ?
         ORDER BY m.created_at DESC"
    );
    $stmt->execute([$employee_id]);
    return $stmt->fetchAll();
}

function getSent(int $employee_id): array {
    $stmt = getDB()->prepare(
        "SELECT m.*, e.full_name AS receiver_name, p.project_name
         FROM message m
         LEFT JOIN employee e ON m.receiver_id = e.employee_id
         LEFT JOIN project p ON m.project_id = p.project_id
         WHERE m.sender_id = ?
         ORDER BY m.created_at DESC"
    );
    $stmt->execute([$employee_id]);
    return $stmt->fetchAll();
}

function getMessage(int $id): array|false {
    $stmt = getDB()->prepare(
        "SELECT m.*, 
                s.full_name AS sender_name,
                r.full_name AS receiver_name,
                p.project_name
         FROM message m
         JOIN employee s ON m.sender_id = s.employee_id
         LEFT JOIN employee r ON m.receiver_id = r.employee_id
         LEFT JOIN project p ON m.project_id = p.project_id
         WHERE m.message_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function sendMessage(array $d): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO message (sender_id, receiver_id, project_id, subject, body)
         VALUES (:sender_id,:receiver_id,:project_id,:subject,:body)"
    );
    $stmt->execute([
        ':sender_id'   => (int)$d['sender_id'],
        ':receiver_id' => $d['receiver_id'] ?: null,
        ':project_id'  => $d['project_id']  ?: null,
        ':subject'     => trim($d['subject'] ?? '(No Subject)'),
        ':body'        => trim($d['body']),
    ]);
    return (int)$pdo->lastInsertId();
}

function markMessageRead(int $id): void {
    $stmt = getDB()->prepare("UPDATE message SET is_read = 1 WHERE message_id = ?");
    $stmt->execute([$id]);
}

function countUnreadMessages(int $employee_id): int {
    $stmt = getDB()->prepare(
        "SELECT COUNT(*) FROM message WHERE receiver_id = ? AND is_read = 0"
    );
    $stmt->execute([$employee_id]);
    return (int)$stmt->fetchColumn();
}

function deleteMessage(int $id): void {
    $stmt = getDB()->prepare("DELETE FROM message WHERE message_id = ?");
    $stmt->execute([$id]);
}
