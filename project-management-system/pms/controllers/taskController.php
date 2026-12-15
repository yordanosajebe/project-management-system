<?php
// ============================================
//  Controller: Task
//  All database operations for tasks
// ============================================
require_once __DIR__ . '/../config/database.php';

function hasTaskDeletedAtColumn(): bool {
    $stmt = getDB()->prepare("SHOW COLUMNS FROM task LIKE 'deleted_at'");
    $stmt->execute();
    return (bool)$stmt->fetch();
}

/** Get all tasks, optionally filtered by project (excludes soft-deleted) */
function getAllTasks(?int $project_id = null): array {
    $pdo = getDB();
    $sql = "SELECT t.*,\n                   p.project_name,\n                   e.full_name AS assigned_name\n            FROM task t\n            LEFT JOIN project  p ON t.project_id  = p.project_id\n            LEFT JOIN employee e ON t.assigned_to  = e.employee_id\n            WHERE " . (hasTaskDeletedAtColumn() ? "t.deleted_at IS NULL" : "1=1");

    if ($project_id !== null) {
        $stmt = $pdo->prepare($sql . " AND t.project_id = ? ORDER BY FIELD(t.priority,'critical','high','medium','low'), t.deadline ASC");
        $stmt->execute([$project_id]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY FIELD(t.priority,'critical','high','medium','low'), t.deadline ASC");
    }
    return $stmt->fetchAll();
}

/** Get a single task by ID */
function getTaskById(int $id): array|false {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT t.*, p.project_name, e.full_name AS assigned_name
         FROM task t
         LEFT JOIN project  p ON t.project_id = p.project_id
         LEFT JOIN employee e ON t.assigned_to = e.employee_id
         WHERE t.task_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/** Create a new task */
function createTask(array $data): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO task (task_name, description, deadline, status, priority, notes, project_id, assigned_to)
         VALUES (:task_name, :description, :deadline, :status, :priority, :notes, :project_id, :assigned_to)"
    );
    $stmt->execute([
        ':task_name'   => trim($data['task_name']),
        ':description' => trim($data['description'] ?? ''),
        ':deadline'    => $data['deadline']    ?: null,
        ':status'      => $data['status']      ?? 'todo',
        ':priority'    => $data['priority']    ?? 'medium',
        ':notes'       => trim($data['notes']  ?? ''),
        ':project_id'  => (int)$data['project_id'],
        ':assigned_to' => $data['assigned_to'] ?: null,
    ]);
    return (int)$pdo->lastInsertId();
}

/** Update a task */
function updateTask(int $id, array $data): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "UPDATE task
         SET task_name   = :task_name,
             description = :description,
             deadline    = :deadline,
             status      = :status,
             priority    = :priority,
             notes       = :notes,
             project_id  = :project_id,
             assigned_to = :assigned_to
         WHERE task_id = :id"
    );
    return $stmt->execute([
        ':task_name'   => trim($data['task_name']),
        ':description' => trim($data['description'] ?? ''),
        ':deadline'    => $data['deadline']    ?: null,
        ':status'      => $data['status']      ?? 'todo',
        ':priority'    => $data['priority']    ?? 'medium',
        ':notes'       => trim($data['notes']  ?? ''),
        ':project_id'  => (int)$data['project_id'],
        ':assigned_to' => $data['assigned_to'] ?: null,
        ':id'          => $id,
    ]);
}

/** Soft-delete a task */
function deleteTask(int $id): bool {
    $stmt = getDB()->prepare("UPDATE task SET deleted_at = NOW() WHERE task_id = ?");
    return $stmt->execute([$id]);
}

/** Restore a soft-deleted task */
function restoreTask(int $id): bool {
    $stmt = getDB()->prepare("UPDATE task SET deleted_at = NULL WHERE task_id = ?");
    return $stmt->execute([$id]);
}

/** Permanently delete a task */
function forceDeleteTask(int $id): bool {
    $stmt = getDB()->prepare("DELETE FROM task WHERE task_id = ?");
    return $stmt->execute([$id]);
}

/** Get all soft-deleted tasks */
function getTrashedTasks(): array {
    if (!hasTaskDeletedAtColumn()) {
        return [];
    }

    return getDB()->query(
        "SELECT t.*, p.project_name FROM task t
         LEFT JOIN project p ON t.project_id = p.project_id
         WHERE t.deleted_at IS NOT NULL ORDER BY t.deleted_at DESC"
    )->fetchAll();
}

/** Get all tasks assigned to a specific employee */
function getTasksByEmployee(int $employee_id): array {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT t.*, p.project_name
         FROM task t
         LEFT JOIN project p ON t.project_id = p.project_id
         WHERE t.assigned_to = ?
         ORDER BY t.deadline ASC"
    );
    $stmt->execute([$employee_id]);
    return $stmt->fetchAll();
}

/** Get all projects for dropdowns */
function getAllProjectsSimple(): array {
    return getDB()->query("SELECT project_id, project_name FROM project ORDER BY project_name")->fetchAll();
}
