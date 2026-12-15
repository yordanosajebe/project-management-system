<?php
// ============================================
//  Support API
//  Actions: get_faq | submit_request
// ============================================

$_dbConfig = __DIR__ . '/../pms/config/database.php';
if (!file_exists($_dbConfig)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database config not found.']);
    exit;
}
require_once $_dbConfig;

header('Content-Type: application/json; charset=utf-8');

// ── Detect logged-in user (optional) ──────────
if (session_status() === PHP_SESSION_NONE) session_start();
$_loggedUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

switch ($action) {

    // ── Load FAQ items ────────────────────────
    case 'get_faq':
        $category = trim($_GET['category'] ?? '');
        $sql      = "SELECT id, question, answer, category
                     FROM faq WHERE is_active = 1";
        $params   = [];

        if ($category !== '') {
            $sql    .= " AND category = ?";
            $params[] = $category;
        }

        $sql .= " ORDER BY sort_order ASC, id ASC";

        try {
            $stmt = getDB()->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'faqs' => $stmt->fetchAll()]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Could not load FAQ.']);
        }
        break;

    // ── Submit support request ────────────────
    case 'submit_request':
        $name    = trim($_POST['name']    ?? '');
        $email   = trim($_POST['email']   ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // ── Honeypot spam check ──
        if (!empty($_POST['website'])) {
            echo json_encode(['success' => true, 'message' => 'Request submitted successfully.']);
            exit;
        }

        // ── Validation ──
        $errors = [];
        if ($name === '')                                     $errors[] = 'Name is required.';
        if (mb_strlen($name) > 100)                          $errors[] = 'Name is too long (max 100 chars).';
        if ($email === '')                                    $errors[] = 'Email is required.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if ($message === '')                                  $errors[] = 'Message is required.';
        if ($message !== '' && mb_strlen($message) < 10)     $errors[] = 'Message too short (min 10 characters).';
        if ($message !== '' && mb_strlen($message) > 3000)   $errors[] = 'Message too long (max 3000 characters).';

        if (!empty($errors)) {
            echo json_encode(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors]);
            exit;
        }

        try {
            $stmt = getDB()->prepare(
                "INSERT INTO support_requests (user_id, name, email, subject, message)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $_loggedUserId,
                $name,
                $email,
                mb_substr($subject, 0, 200),
                $message,
            ]);

            echo json_encode([
                'success' => true,
                'message' => "Thanks, {$name}! Your message has been received. We'll respond to {$email} within 24 hours.",
                'id'      => (int)getDB()->lastInsertId(),
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
