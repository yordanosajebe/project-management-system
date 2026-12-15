<?php
require_once __DIR__ . '/../config/database.php';

function ensureTimeEntryTable(): void {
    $pdo = getDB();
    $stmt = $pdo->query("SHOW TABLES LIKE 'time_entry'");
    if ($stmt->fetch()) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS time_entry (
            entry_id INT AUTO_INCREMENT PRIMARY KEY,
            task_id INT NOT NULL,
            employee_id INT NOT NULL,
            date_worked DATE NOT NULL,
            duration DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (task_id)     REFERENCES task(task_id)     ON DELETE CASCADE,
            FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function logTimeEntry(int $taskId, int $employeeId, string $dateWorked, float $duration, string $description): int {
    ensureTimeEntryTable();
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO time_entry (task_id, employee_id, date_worked, duration, description)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$taskId, $employeeId, $dateWorked, $duration, trim($description)]);
    return (int)$pdo->lastInsertId();
}

function getTimeEntries(?int $employeeId, ?int $taskId, string $fromDate, string $toDate): array {
    ensureTimeEntryTable();
    $pdo = getDB();

    $sql = "SELECT te.*, t.task_name, t.project_id, p.project_name, e.full_name AS employee_name
            FROM time_entry te
            JOIN task t ON te.task_id = t.task_id
            LEFT JOIN project p ON t.project_id = p.project_id
            JOIN employee e ON te.employee_id = e.employee_id
            WHERE te.date_worked BETWEEN ? AND ?";
    $params = [$fromDate, $toDate];

    if ($employeeId !== null) {
        $sql .= " AND te.employee_id = ?";
        $params[] = $employeeId;
    }
    if ($taskId !== null && $taskId > 0) {
        $sql .= " AND te.task_id = ?";
        $params[] = $taskId;
    }

    $sql .= " ORDER BY te.date_worked DESC, te.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function getTimeEntrySummary(?int $employeeId, ?int $taskId, string $fromDate, string $toDate): array {
    ensureTimeEntryTable();
    $pdo = getDB();

    $sql = "SELECT COUNT(*) AS entry_count,
                   COALESCE(SUM(duration), 0) AS total_hours,
                   COALESCE(AVG(duration), 0) AS avg_duration
            FROM time_entry
            WHERE date_worked BETWEEN ? AND ?";
    $params = [$fromDate, $toDate];

    if ($employeeId !== null) {
        $sql .= " AND employee_id = ?";
        $params[] = $employeeId;
    }
    if ($taskId !== null && $taskId > 0) {
        $sql .= " AND task_id = ?";
        $params[] = $taskId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

function getTimeEntryTotalsByEmployee(string $fromDate, string $toDate): array {
    ensureTimeEntryTable();
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT e.employee_id, e.full_name,
                COALESCE(SUM(te.duration), 0) AS total_hours,
                COUNT(te.entry_id) AS entry_count
         FROM time_entry te
         JOIN employee e ON te.employee_id = e.employee_id
         WHERE te.date_worked BETWEEN ? AND ?
         GROUP BY e.employee_id
         ORDER BY total_hours DESC"
    );
    $stmt->execute([$fromDate, $toDate]);
    return $stmt->fetchAll();
}

function getTimeEntryTotalsByProject(string $fromDate, string $toDate): array {
    ensureTimeEntryTable();
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT p.project_id, p.project_name,
                COALESCE(SUM(te.duration), 0) AS total_hours,
                COUNT(te.entry_id) AS entry_count
         FROM time_entry te
         JOIN task t ON te.task_id = t.task_id
         LEFT JOIN project p ON t.project_id = p.project_id
         WHERE te.date_worked BETWEEN ? AND ?
         GROUP BY p.project_id, p.project_name
         ORDER BY total_hours DESC"
    );
    $stmt->execute([$fromDate, $toDate]);
    return $stmt->fetchAll();
}

function formatDuration(float $duration): string {
    $hours = floor($duration);
    $minutes = (int)round(($duration - $hours) * 60);
    if ($minutes === 0) {
        return "{$hours}h";
    }
    return "{$hours}h {$minutes}m";
}
