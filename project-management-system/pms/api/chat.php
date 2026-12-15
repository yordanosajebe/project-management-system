<?php
// ============================================
//  Live Chat API — handles all AJAX requests
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$me     = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$pdo    = getDB();

// ── Update last seen (heartbeat) ─────────────
function updateOnline(PDO $pdo, int $id): void {
    $pdo->prepare(
        "INSERT INTO chat_online (employee_id, last_seen)
         VALUES (?, NOW())
         ON DUPLICATE KEY UPDATE last_seen = NOW()"
    )->execute([$id]);
}

// ── SEND MESSAGE ─────────────────────────────
if ($action === 'send') {
    $to  = (int)($_POST['to'] ?? 0);
    $msg = trim($_POST['message'] ?? '');

    if (!$to || $msg === '') {
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO chat_message (sender_id, receiver_id, message)
         VALUES (?, ?, ?)"
    );
    $stmt->execute([$me, $to, $msg]);
    $chatId = (int)$pdo->lastInsertId();

    updateOnline($pdo, $me);

    echo json_encode(['ok' => true, 'chat_id' => $chatId]);
    exit;
}

// ── FETCH MESSAGES (with last_id for polling) ─
if ($action === 'messages') {
    $with   = (int)($_GET['with'] ?? 0);
    $lastId = (int)($_GET['last_id'] ?? 0);

    if (!$with) {
        echo json_encode(['error' => 'Missing contact']);
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT chat_id, sender_id, receiver_id, message,
                DATE_FORMAT(created_at, '%H:%i') AS time,
                created_at
         FROM chat_message
         WHERE chat_id > ?
           AND (
               (sender_id = ? AND receiver_id = ?)
            OR (sender_id = ? AND receiver_id = ?)
           )
         ORDER BY chat_id ASC
         LIMIT 100"
    );
    $stmt->execute([$lastId, $me, $with, $with, $me]);
    $rows = $stmt->fetchAll();

    // Mark messages from the other person as read
    $pdo->prepare(
        "UPDATE chat_message SET is_read = 1
         WHERE sender_id = ? AND receiver_id = ? AND is_read = 0"
    )->execute([$with, $me]);

    updateOnline($pdo, $me);

    echo json_encode(['messages' => $rows]);
    exit;
}

// ── CONTACTS LIST with unread counts ─────────
if ($action === 'contacts') {
    $stmt = $pdo->prepare(
        "SELECT e.employee_id, e.full_name, e.job_title,
                -- is online if last_seen within 60 seconds
                IF(co.last_seen >= NOW() - INTERVAL 60 SECOND, 1, 0) AS is_online,
                -- unread count from this person to me
                (SELECT COUNT(*) FROM chat_message
                 WHERE sender_id = e.employee_id
                   AND receiver_id = ?
                   AND is_read = 0) AS unread,
                -- last message snippet
                (SELECT message FROM chat_message
                 WHERE (sender_id = e.employee_id AND receiver_id = ?)
                    OR (sender_id = ? AND receiver_id = e.employee_id)
                 ORDER BY chat_id DESC LIMIT 1) AS last_msg,
                (SELECT created_at FROM chat_message
                 WHERE (sender_id = e.employee_id AND receiver_id = ?)
                    OR (sender_id = ? AND receiver_id = e.employee_id)
                 ORDER BY chat_id DESC LIMIT 1) AS last_time
         FROM employee e
         LEFT JOIN chat_online co ON co.employee_id = e.employee_id
         WHERE e.employee_id != ?
         ORDER BY last_time DESC, e.full_name ASC"
    );
    $stmt->execute([$me, $me, $me, $me, $me, $me]);
    $contacts = $stmt->fetchAll();

    updateOnline($pdo, $me);

    echo json_encode(['contacts' => $contacts]);
    exit;
}

// ── UNREAD BADGE COUNT (for navbar) ──────────
if ($action === 'unread_count') {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM chat_message
         WHERE receiver_id = ? AND is_read = 0"
    );
    $stmt->execute([$me]);
    updateOnline($pdo, $me);
    echo json_encode(['count' => (int)$stmt->fetchColumn()]);
    exit;
}

echo json_encode(['error' => 'Unknown action']);
