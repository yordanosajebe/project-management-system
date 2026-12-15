<?php
// ============================================
//  Work Board API
//  Actions: get_tasks | add_task | update_status | delete_task | update_task
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// ── Auth guard ────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Allowed statuses & priorities ─────────────
const VALID_STATUSES    = ['todo', 'doing', 'done'];
const VALID_PRIORITIES  = ['low', 'medium', 'high'];

// ── Route ─────────────────────────────────────
switch ($action) {
    case 'get_tasks':     getTasks($userId);     break;
    case 'add_task':      addTask($userId);       break;
    case 'update_status': updateStatus($userId);  break;
    case 'update_task':   updateTask($userId);    break;
    case 'delete_task':   deleteTask($userId);    break;
    default:              respond(false, 'Unknown action.');
}

// ══════════════════════════════════════════════
//  FUNCTIONS
// ══════════════════════════════════════════════

function getTasks(int $userId): void {
    $stmt = getDB()->prepare(
        "SELECT id, title, description, priority, status,
                DATE_FORMAT(created_at, '%b %d, %Y') AS created_fmt
         FROM workboard_tasks
         WHERE user_id = ?
         ORDER BY FIELD(status,'todo','doing','done'), created_at ASC"
    );
    $stmt->execute([$userId]);
    $tasks = $stmt->fetchAll();

    // Group by status
    $grouped = ['todo' => [], 'doing' => [], 'done' => []];
    foreach ($tasks as $t) {
        $grouped[$t['status']][] = $t;
    }

    respond(true, 'OK', ['tasks' => $grouped]);
}

function addTask(int $userId): void {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority    = $_POST['priority']         ?? 'medium';
    $status      = $_POST['status']           ?? 'todo';

    if ($title === '') {
        respond(false, 'Task title is required.');
        return;
    }
    if (strlen($title) > 255) {
        respond(false, 'Title too long (max 255 characters).');
        return;
    }
    if (!in_array($priority, VALID_PRIORITIES, true)) $priority = 'medium';
    if (!in_array($status,   VALID_STATUSES,   true)) $status   = 'todo';

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO workboard_tasks (user_id, title, description, priority, status)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $title, $description ?: null, $priority, $status]);
    $id = (int)$pdo->lastInsertId();

    respond(true, 'Task added.', [
        'task' => [
            'id'          => $id,
            'title'       => $title,
            'description' => $description,
            'priority'    => $priority,
            'status'      => $status,
            'created_fmt' => date('M d, Y'),
        ]
    ]);
}

function updateStatus(int $userId): void {
    $id     = (int)($_POST['id']     ?? 0);
    $status = trim($_POST['status']  ?? '');

    if (!$id || !in_array($status, VALID_STATUSES, true)) {
        respond(false, 'Invalid task or status.');
        return;
    }

    $stmt = getDB()->prepare(
        "UPDATE workboard_tasks SET status = ?
         WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$status, $id, $userId]);

    if ($stmt->rowCount() === 0) {
        respond(false, 'Task not found or not yours.');
        return;
    }

    respond(true, 'Status updated.', ['id' => $id, 'status' => $status]);
}

function updateTask(int $userId): void {
    $id          = (int)($_POST['id']          ?? 0);
    $title       = trim($_POST['title']        ?? '');
    $description = trim($_POST['description']  ?? '');
    $priority    = $_POST['priority']          ?? 'medium';

    if (!$id || $title === '') {
        respond(false, 'Invalid data.');
        return;
    }
    if (!in_array($priority, VALID_PRIORITIES, true)) $priority = 'medium';

    $stmt = getDB()->prepare(
        "UPDATE workboard_tasks SET title = ?, description = ?, priority = ?
         WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$title, $description ?: null, $priority, $id, $userId]);

    respond(true, 'Task updated.', [
        'id'          => $id,
        'title'       => $title,
        'description' => $description,
        'priority'    => $priority,
    ]);
}

function deleteTask(int $userId): void {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { respond(false, 'Invalid task.'); return; }

    $stmt = getDB()->prepare(
        "DELETE FROM workboard_tasks WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$id, $userId]);

    if ($stmt->rowCount() === 0) {
        respond(false, 'Task not found or not yours.');
        return;
    }

    respond(true, 'Task deleted.', ['id' => $id]);
}

// ── Helper ────────────────────────────────────
function respond(bool $success, string $message, array $data = []): void {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}
