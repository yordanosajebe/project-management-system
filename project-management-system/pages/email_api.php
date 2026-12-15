<?php
// ============================================
//  Email API — uses existing PMS message table
//  Actions: get_messages | get_message | send
//           mark_read | star | move_folder | delete
// ============================================

if (session_status() === PHP_SESSION_NONE) session_start();

$_dbConfig = __DIR__ . '/../pms/config/database.php';
if (!file_exists($_dbConfig)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database config not found.']);
    exit;
}
require_once $_dbConfig;

header('Content-Type: application/json; charset=utf-8');

// ── Auth guard ────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to use Email.', 'auth' => false]);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

// ── Valid folders ──────────────────────────────
const VALID_FOLDERS = ['inbox', 'sent', 'important', 'trash'];

switch ($action) {

    // ════════════════════════════════════════
    //  GET MESSAGES — list for a folder
    // ════════════════════════════════════════
    case 'get_messages':
        $folder = trim($_GET['folder'] ?? 'inbox');
        if (!in_array($folder, VALID_FOLDERS, true)) $folder = 'inbox';

        try {
            if ($folder === 'sent') {
                // Sent: messages I sent
                $stmt = getDB()->prepare(
                    "SELECT m.message_id AS id,
                            m.subject, m.body, m.is_read, m.starred,
                            m.folder, m.created_at,
                            e.full_name AS other_name,
                            e.email     AS other_email,
                            'sent'      AS direction
                     FROM message m
                     LEFT JOIN employee e ON m.receiver_id = e.employee_id
                     WHERE m.sender_id = ?
                       AND (m.folder = 'sent' OR m.folder = 'inbox')
                     ORDER BY m.created_at DESC
                     LIMIT 100"
                );
                $stmt->execute([$userId]);
            } elseif ($folder === 'important') {
                // Important: starred messages I received
                $stmt = getDB()->prepare(
                    "SELECT m.message_id AS id,
                            m.subject, m.body, m.is_read, m.starred,
                            m.folder, m.created_at,
                            e.full_name AS other_name,
                            e.email     AS other_email,
                            'inbox'     AS direction
                     FROM message m
                     LEFT JOIN employee e ON m.sender_id = e.employee_id
                     WHERE m.receiver_id = ? AND m.starred = 1 AND m.folder != 'trash'
                     ORDER BY m.created_at DESC
                     LIMIT 100"
                );
                $stmt->execute([$userId]);
            } elseif ($folder === 'trash') {
                // Trash: messages I moved to trash
                $stmt = getDB()->prepare(
                    "SELECT m.message_id AS id,
                            m.subject, m.body, m.is_read, m.starred,
                            m.folder, m.created_at,
                            CASE WHEN m.sender_id = ? THEN r.full_name ELSE s.full_name END AS other_name,
                            CASE WHEN m.sender_id = ? THEN r.email     ELSE s.email     END AS other_email,
                            CASE WHEN m.sender_id = ? THEN 'sent' ELSE 'inbox' END AS direction
                     FROM message m
                     LEFT JOIN employee s ON m.sender_id   = s.employee_id
                     LEFT JOIN employee r ON m.receiver_id = r.employee_id
                     WHERE (m.sender_id = ? OR m.receiver_id = ?) AND m.folder = 'trash'
                     ORDER BY m.created_at DESC
                     LIMIT 100"
                );
                $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
            } else {
                // Inbox: messages I received (not trashed)
                $stmt = getDB()->prepare(
                    "SELECT m.message_id AS id,
                            m.subject, m.body, m.is_read, m.starred,
                            m.folder, m.created_at,
                            e.full_name AS other_name,
                            e.email     AS other_email,
                            'inbox'     AS direction
                     FROM message m
                     LEFT JOIN employee e ON m.sender_id = e.employee_id
                     WHERE m.receiver_id = ? AND m.folder = 'inbox'
                     ORDER BY m.created_at DESC
                     LIMIT 100"
                );
                $stmt->execute([$userId]);
            }

            $messages = $stmt->fetchAll();

            // Counts for badges
            $counts = getMessageCounts($userId);

            echo json_encode([
                'success'  => true,
                'messages' => $messages,
                'counts'   => $counts,
                'folder'   => $folder,
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Could not load messages.']);
        }
        break;

    // ════════════════════════════════════════
    //  GET SINGLE MESSAGE
    // ════════════════════════════════════════
    case 'get_message':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Missing id.']); break; }

        try {
            $stmt = getDB()->prepare(
                "SELECT m.*,
                        s.full_name AS sender_name, s.email AS sender_email,
                        r.full_name AS receiver_name, r.email AS receiver_email
                 FROM message m
                 LEFT JOIN employee s ON m.sender_id   = s.employee_id
                 LEFT JOIN employee r ON m.receiver_id = r.employee_id
                 WHERE m.message_id = ?
                   AND (m.sender_id = ? OR m.receiver_id = ?)"
            );
            $stmt->execute([$id, $userId, $userId]);
            $msg = $stmt->fetch();

            if (!$msg) {
                echo json_encode(['success' => false, 'message' => 'Message not found.']);
                break;
            }

            // Auto mark as read if I'm the receiver
            if ((int)$msg['receiver_id'] === $userId && !$msg['is_read']) {
                getDB()->prepare("UPDATE message SET is_read = 1 WHERE message_id = ?")
                       ->execute([$id]);
                $msg['is_read'] = 1;
            }

            echo json_encode(['success' => true, 'message' => $msg]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Could not load message.']);
        }
        break;

    // ════════════════════════════════════════
    //  SEND MESSAGE
    // ════════════════════════════════════════
    case 'send':
        $to      = trim($_POST['to']      ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body    = trim($_POST['body']    ?? '');

        // Validate
        $errors = [];
        if ($to === '')                          $errors[] = 'Recipient is required.';
        if ($subject === '')                     $errors[] = 'Subject is required.';
        if ($body === '')                        $errors[] = 'Message body is required.';
        if ($body !== '' && mb_strlen($body) > 5000) $errors[] = 'Message too long.';

        if (!empty($errors)) {
            echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
            break;
        }

        try {
            $pdo = getDB();

            // Resolve receiver: accept employee_id or email
            $receiverId = null;
            if (ctype_digit($to)) {
                $receiverId = (int)$to;
            } else {
                $r = $pdo->prepare("SELECT employee_id FROM employee WHERE email = ?");
                $r->execute([$to]);
                $row = $r->fetch();
                if ($row) $receiverId = (int)$row['employee_id'];
            }

            $stmt = $pdo->prepare(
                "INSERT INTO message (sender_id, receiver_id, subject, body, folder, is_read)
                 VALUES (?, ?, ?, ?, 'inbox', 0)"
            );
            $stmt->execute([$userId, $receiverId, $subject, $body]);
            $newId = (int)$pdo->lastInsertId();

            echo json_encode([
                'success' => true,
                'message' => 'Message sent successfully.',
                'id'      => $newId,
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to send message.']);
        }
        break;

    // ════════════════════════════════════════
    //  MARK READ / UNREAD
    // ════════════════════════════════════════
    case 'mark_read':
        $id   = (int)($_POST['id']    ?? 0);
        $read = (int)($_POST['read']  ?? 1);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Missing id.']); break; }

        try {
            getDB()->prepare(
                "UPDATE message SET is_read = ?
                 WHERE message_id = ? AND receiver_id = ?"
            )->execute([$read ? 1 : 0, $id, $userId]);
            echo json_encode(['success' => true, 'id' => $id, 'is_read' => $read]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Update failed.']);
        }
        break;

    // ════════════════════════════════════════
    //  STAR / UNSTAR
    // ════════════════════════════════════════
    case 'star':
        $id      = (int)($_POST['id']     ?? 0);
        $starred = (int)($_POST['starred'] ?? 1);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Missing id.']); break; }

        try {
            getDB()->prepare(
                "UPDATE message SET starred = ?
                 WHERE message_id = ? AND (sender_id = ? OR receiver_id = ?)"
            )->execute([$starred ? 1 : 0, $id, $userId, $userId]);
            echo json_encode(['success' => true, 'id' => $id, 'starred' => $starred]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Update failed.']);
        }
        break;

    // ════════════════════════════════════════
    //  MOVE TO FOLDER (trash, important, inbox)
    // ════════════════════════════════════════
    case 'move_folder':
        $id     = (int)($_POST['id']     ?? 0);
        $folder = trim($_POST['folder']  ?? '');
        if (!$id || !in_array($folder, VALID_FOLDERS, true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            break;
        }

        try {
            getDB()->prepare(
                "UPDATE message SET folder = ?
                 WHERE message_id = ? AND (sender_id = ? OR receiver_id = ?)"
            )->execute([$folder, $id, $userId, $userId]);
            echo json_encode(['success' => true, 'id' => $id, 'folder' => $folder]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Update failed.']);
        }
        break;

    // ════════════════════════════════════════
    //  DELETE PERMANENTLY
    // ════════════════════════════════════════
    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'Missing id.']); break; }

        try {
            getDB()->prepare(
                "DELETE FROM message
                 WHERE message_id = ? AND (sender_id = ? OR receiver_id = ?)"
            )->execute([$id, $userId, $userId]);
            echo json_encode(['success' => true, 'id' => $id]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Delete failed.']);
        }
        break;

    // ════════════════════════════════════════
    //  GET CONTACTS (for compose autocomplete)
    // ════════════════════════════════════════
    case 'get_contacts':
        try {
            $stmt = getDB()->prepare(
                "SELECT employee_id AS id, full_name AS name, email
                 FROM employee
                 WHERE employee_id != ?
                 ORDER BY full_name ASC"
            );
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'contacts' => $stmt->fetchAll()]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'contacts' => []]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}

// ── Helper: folder counts ─────────────────────
function getMessageCounts(int $userId): array {
    $pdo = getDB();

    $q = fn(string $sql, array $p = []) => (function() use ($pdo, $sql, $p) {
        $s = $pdo->prepare($sql);
        $s->execute($p);
        return (int)$s->fetchColumn();
    })();

    return [
        'inbox'     => $q("SELECT COUNT(*) FROM message WHERE receiver_id = ? AND folder = 'inbox'",     [$userId]),
        'unread'    => $q("SELECT COUNT(*) FROM message WHERE receiver_id = ? AND is_read = 0 AND folder = 'inbox'", [$userId]),
        'sent'      => $q("SELECT COUNT(*) FROM message WHERE sender_id = ?",                             [$userId]),
        'important' => $q("SELECT COUNT(*) FROM message WHERE receiver_id = ? AND starred = 1 AND folder != 'trash'", [$userId]),
        'trash'     => $q("SELECT COUNT(*) FROM message WHERE (sender_id = ? OR receiver_id = ?) AND folder = 'trash'", [$userId, $userId]),
    ];
}
