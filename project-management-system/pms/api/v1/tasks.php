<?php
// ============================================
//  REST API — Tasks
//
//  GET    /api/v1/tasks.php             → list all
//  GET    /api/v1/tasks.php?id=1        → get one
//  POST   /api/v1/tasks.php             → create
//  PUT    /api/v1/tasks.php/1           → update
//  DELETE /api/v1/tasks.php/1           → soft-delete
// ============================================

require_once __DIR__ . '/../core/ApiRouter.php';
require_once __DIR__ . '/../../controllers/taskController.php';

$auth   = authenticateRequest();
$method = $_SERVER['REQUEST_METHOD'];
$id     = getPathId();

const TASK_STATUSES    = ['todo', 'in_progress', 'done'];
const TASK_PRIORITIES  = ['low', 'medium', 'high', 'critical'];

switch ($method) {

    // ════════════════════════════════════════
    //  GET — list all  OR  get single
    // ════════════════════════════════════════
    case 'GET':
        if ($id !== null) {
            $task = getTaskById($id);
            if (!$task) {
                apiError(404, "Task #{$id} not found.");
            }
            apiSuccess($task, "Task #{$id} retrieved.");
        }

        // Filters
        $projectId = isset($_GET['project_id']) && ctype_digit($_GET['project_id'])
                     ? (int)$_GET['project_id'] : null;
        $status    = trim($_GET['status']   ?? '');
        $priority  = trim($_GET['priority'] ?? '');
        $search    = trim($_GET['q']        ?? '');
        $assignee  = isset($_GET['assigned_to']) && ctype_digit($_GET['assigned_to'])
                     ? (int)$_GET['assigned_to'] : null;

        $tasks = getAllTasks($projectId);

        if ($status !== '') {
            validateEnum($status, TASK_STATUSES, 'status');
            $tasks = array_values(array_filter($tasks, fn($t) => $t['status'] === $status));
        }
        if ($priority !== '') {
            validateEnum($priority, TASK_PRIORITIES, 'priority');
            $tasks = array_values(array_filter($tasks, fn($t) => $t['priority'] === $priority));
        }
        if ($assignee !== null) {
            $tasks = array_values(array_filter($tasks, fn($t) => (int)$t['assigned_to'] === $assignee));
        }
        if ($search !== '') {
            $q     = mb_strtolower($search);
            $tasks = array_values(array_filter($tasks, fn($t) =>
                str_contains(mb_strtolower($t['task_name']     ?? ''), $q) ||
                str_contains(mb_strtolower($t['description']   ?? ''), $q) ||
                str_contains(mb_strtolower($t['project_name']  ?? ''), $q) ||
                str_contains(mb_strtolower($t['assigned_name'] ?? ''), $q)
            ));
        }

        apiSuccess($tasks, count($tasks) . ' task(s) found.');

    // ════════════════════════════════════════
    //  POST — create task
    // ════════════════════════════════════════
    case 'POST':
        $body = getBody();
        requireFields($body, ['task_name', 'project_id']);

        $status   = $body['status']   ?? 'todo';
        $priority = $body['priority'] ?? 'medium';
        validateEnum($status,   TASK_STATUSES,   'status');
        validateEnum($priority, TASK_PRIORITIES, 'priority');

        if (!ctype_digit((string)$body['project_id'])) {
            apiError(422, 'project_id must be a positive integer.');
        }

        $newId = createTask([
            'task_name'   => trim($body['task_name']),
            'description' => trim($body['description'] ?? ''),
            'deadline'    => $body['deadline']    ?? null,
            'status'      => $status,
            'priority'    => $priority,
            'notes'       => trim($body['notes']  ?? ''),
            'project_id'  => (int)$body['project_id'],
            'assigned_to' => isset($body['assigned_to']) && $body['assigned_to'] ? (int)$body['assigned_to'] : null,
        ]);

        apiSuccess(getTaskById($newId), 'Task created successfully.', 201);

    // ════════════════════════════════════════
    //  PUT — update task
    // ════════════════════════════════════════
    case 'PUT':
        if ($id === null) {
            apiError(400, 'Task ID required. Use /tasks.php/1 or ?id=1');
        }

        $existing = getTaskById($id);
        if (!$existing) {
            apiError(404, "Task #{$id} not found.");
        }

        // Employees can only update tasks assigned to them
        if ($auth['role'] === 'employee' && (int)$existing['assigned_to'] !== $auth['user_id']) {
            apiError(403, 'You can only update tasks assigned to you.');
        }

        $body     = getBody();
        $status   = $body['status']   ?? $existing['status'];
        $priority = $body['priority'] ?? $existing['priority'];
        validateEnum($status,   TASK_STATUSES,   'status');
        validateEnum($priority, TASK_PRIORITIES, 'priority');

        updateTask($id, [
            'task_name'   => trim($body['task_name']   ?? $existing['task_name']),
            'description' => trim($body['description'] ?? $existing['description'] ?? ''),
            'deadline'    => $body['deadline']    ?? $existing['deadline'],
            'status'      => $status,
            'priority'    => $priority,
            'notes'       => trim($body['notes']  ?? $existing['notes'] ?? ''),
            'project_id'  => isset($body['project_id']) ? (int)$body['project_id'] : (int)$existing['project_id'],
            'assigned_to' => isset($body['assigned_to']) ? ($body['assigned_to'] ?: null) : $existing['assigned_to'],
        ]);

        apiSuccess(getTaskById($id), "Task #{$id} updated.");

    // ════════════════════════════════════════
    //  DELETE — soft-delete task
    // ════════════════════════════════════════
    case 'DELETE':
        if ($id === null) {
            apiError(400, 'Task ID required. Use /tasks.php/1 or ?id=1');
        }

        $existing = getTaskById($id);
        if (!$existing) {
            apiError(404, "Task #{$id} not found.");
        }

        // Only admin/manager can delete; employees cannot
        requireRole($auth, ['admin', 'manager']);

        deleteTask($id);
        apiSuccess(['id' => $id], "Task #{$id} deleted.");

    default:
        apiError(405, "Method {$method} not allowed.");
}
