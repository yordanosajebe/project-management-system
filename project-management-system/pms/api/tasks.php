<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/taskController.php';
header('Content-Type: application/json');

try {
    $status = trim($_GET['status'] ?? '');
    $search = trim($_GET['q'] ?? '');
    $tasks = getAllTasks();

    if ($status) {
        $tasks = array_filter($tasks, fn($task) => $task['status'] === $status);
    }
    if ($search !== '') {
        $lower = mb_strtolower($search, 'UTF-8');
        $tasks = array_filter($tasks, fn($task) =>
            mb_stripos($task['task_name'], $lower, 0, 'UTF-8') !== false ||
            mb_stripos($task['description'], $lower, 0, 'UTF-8') !== false ||
            mb_stripos($task['project_name'], $lower, 0, 'UTF-8') !== false ||
            mb_stripos($task['assigned_name'], $lower, 0, 'UTF-8') !== false
        );
    }

    $projects = getDB()->query("SELECT project_id, project_name FROM project ORDER BY project_name")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['tasks' => array_values($tasks), 'projects' => $projects, 'base' => BASE]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load task data.', 'message' => $e->getMessage()]);
    exit;
}
