<?php
// ============================================
//  Controller: Project
//  All database operations for projects
// ============================================
require_once __DIR__ . '/../config/database.php';

function hasProjectDeletedAtColumn(): bool {
    $stmt = getDB()->prepare("SHOW COLUMNS FROM project LIKE 'deleted_at'");
    $stmt->execute();
    return (bool)$stmt->fetch();
}

/** Get all projects with client name (excludes soft-deleted) */
function getAllProjects(): array {
    $pdo = getDB();
    $sql = "SELECT p.*, c.client_name
            FROM project p
            LEFT JOIN client c ON p.client_id = c.client_id
            WHERE " . (hasProjectDeletedAtColumn() ? "p.deleted_at IS NULL" : "1=1") . "
            ORDER BY p.created_at DESC";
    return $pdo->query($sql)->fetchAll();
}

/** Get tasks with timeline and project data for charts */
function getProjectTimelineTasks(?int $project_id = null): array {
    $pdo = getDB();
    $sql = "SELECT t.task_id, t.task_name, t.deadline, t.status, t.priority, t.assigned_to,
                   p.project_id, p.project_name, p.start_date, p.end_date,
                   e.full_name AS assigned_name
            FROM task t
            LEFT JOIN project p ON t.project_id = p.project_id
            LEFT JOIN employee e ON t.assigned_to = e.employee_id
            WHERE " . (function_exists('hasTaskDeletedAtColumn') && hasTaskDeletedAtColumn() ? "t.deleted_at IS NULL" : "1=1");
    if ($project_id !== null) {
        $stmt = $pdo->prepare($sql . " AND p.project_id = ? ORDER BY COALESCE(t.deadline, p.end_date, t.created_at) ASC");
        $stmt->execute([$project_id]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY COALESCE(t.deadline, p.end_date, t.created_at) ASC");
    }
    return $stmt->fetchAll();
}

/** Get a single project by ID */
function getProjectById(int $id): array|false {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT p.*, c.client_name
         FROM project p
         LEFT JOIN client c ON p.client_id = c.client_id
         WHERE p.project_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/** Create a new project. Returns new project_id. */
function createProject(array $data): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO project (project_name, description, budget, start_date, end_date, status, client_id)
         VALUES (:project_name, :description, :budget, :start_date, :end_date, :status, :client_id)"
    );
    $stmt->execute([
        ':project_name' => trim($data['project_name']),
        ':description'  => trim($data['description']  ?? ''),
        ':budget'       => $data['budget']     ?? 0,
        ':start_date'   => $data['start_date'] ?: null,
        ':end_date'     => $data['end_date']   ?: null,
        ':status'       => $data['status']     ?? 'planning',
        ':client_id'    => $data['client_id']  ?: null,
    ]);
    return (int)$pdo->lastInsertId();
}

/** Update an existing project */
function updateProject(int $id, array $data): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "UPDATE project
         SET project_name = :project_name,
             description  = :description,
             budget       = :budget,
             start_date   = :start_date,
             end_date     = :end_date,
             status       = :status,
             client_id    = :client_id
         WHERE project_id = :id"
    );
    return $stmt->execute([
        ':project_name' => trim($data['project_name']),
        ':description'  => trim($data['description']  ?? ''),
        ':budget'       => $data['budget']     ?? 0,
        ':start_date'   => $data['start_date'] ?: null,
        ':end_date'     => $data['end_date']   ?: null,
        ':status'       => $data['status']     ?? 'planning',
        ':client_id'    => $data['client_id']  ?: null,
        ':id'           => $id,
    ]);
}

/** Soft-delete a project */
function deleteProject(int $id): bool {
    $stmt = getDB()->prepare("UPDATE project SET deleted_at = NOW() WHERE project_id = ?");
    return $stmt->execute([$id]);
}

/** Restore a soft-deleted project */
function restoreProject(int $id): bool {
    $stmt = getDB()->prepare("UPDATE project SET deleted_at = NULL WHERE project_id = ?");
    return $stmt->execute([$id]);
}

/** Permanently delete a project */
function forceDeleteProject(int $id): bool {
    $stmt = getDB()->prepare("DELETE FROM project WHERE project_id = ?");
    return $stmt->execute([$id]);
}

/** Get all soft-deleted projects */
function getTrashedProjects(): array {
    if (!hasProjectDeletedAtColumn()) {
        return [];
    }
    return getDB()->query(
        "SELECT p.*, c.client_name FROM project p
         LEFT JOIN client c ON p.client_id = c.client_id
         WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC"
    )->fetchAll();
}

/**
 * Get progress for a project.
 * Returns ['total'=>N, 'done'=>N, 'percent'=>N]
 */
function getProjectProgress(int $id): array {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT
            COUNT(*)                          AS total,
            SUM(status = 'done')              AS done,
            SUM(status = 'in_progress')       AS in_progress,
            SUM(status = 'todo')              AS todo
         FROM task WHERE project_id = ?"
    );
    $stmt->execute([$id]);
    $row     = $stmt->fetch();
    $total   = (int)$row['total'];
    $done    = (int)$row['done'];
    $percent = $total > 0 ? round(($done / $total) * 100) : 0;
    return [
        'total'       => $total,
        'done'        => $done,
        'in_progress' => (int)$row['in_progress'],
        'todo'        => (int)$row['todo'],
        'percent'     => $percent,
    ];
}

/** Get all clients for dropdowns */
function getAllClients(): array {
    return getDB()->query("SELECT client_id, client_name FROM client ORDER BY client_name")->fetchAll();
}

/** Dashboard stats — full breakdown for charts */
function getDashboardStats(): array {
    $pdo = getDB();
    return [
        // Projects
        'total_projects'      => (int)$pdo->query("SELECT COUNT(*) FROM project")->fetchColumn(),
        'active_projects'     => (int)$pdo->query("SELECT COUNT(*) FROM project WHERE status='active'")->fetchColumn(),
        'planning_projects'   => (int)$pdo->query("SELECT COUNT(*) FROM project WHERE status='planning'")->fetchColumn(),
        'on_hold_projects'    => (int)$pdo->query("SELECT COUNT(*) FROM project WHERE status='on_hold'")->fetchColumn(),
        'completed_projects'  => (int)$pdo->query("SELECT COUNT(*) FROM project WHERE status='completed'")->fetchColumn(),
        'cancelled_projects'  => (int)$pdo->query("SELECT COUNT(*) FROM project WHERE status='cancelled'")->fetchColumn(),
        // Tasks
        'total_tasks'         => (int)$pdo->query("SELECT COUNT(*) FROM task")->fetchColumn(),
        'completed_tasks'     => (int)$pdo->query("SELECT COUNT(*) FROM task WHERE status='done'")->fetchColumn(),
        'in_progress_tasks'   => (int)$pdo->query("SELECT COUNT(*) FROM task WHERE status='in_progress'")->fetchColumn(),
        'todo_tasks'          => (int)$pdo->query("SELECT COUNT(*) FROM task WHERE status='todo'")->fetchColumn(),
        'overdue_tasks'       => (int)$pdo->query("SELECT COUNT(*) FROM task WHERE deadline < CURDATE() AND status != 'done'")->fetchColumn(),
        // People
        'total_employees'     => (int)$pdo->query("SELECT COUNT(*) FROM employee")->fetchColumn(),
        'total_clients'       => (int)$pdo->query("SELECT COUNT(*) FROM client")->fetchColumn(),
    ];
}
