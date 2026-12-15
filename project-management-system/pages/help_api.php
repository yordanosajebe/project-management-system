<?php
// ============================================
//  Help Center API
//  Actions: search | faq | submit_request
// ============================================

$_dbConfig = __DIR__ . '/../pms/config/database.php';
if (!file_exists($_dbConfig)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database config not found.']);
    exit;
}
require_once $_dbConfig;

header('Content-Type: application/json; charset=utf-8');

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

switch ($action) {

    // ── Live search across help articles ──────
    case 'search':
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            // Return all active articles when query is empty
            $stmt = getDB()->query(
                "SELECT id, title, content, category, icon
                 FROM help_articles
                 WHERE is_active = 1
                 ORDER BY sort_order ASC, id ASC"
            );
            $articles = $stmt->fetchAll();
            echo json_encode(['success' => true, 'articles' => $articles, 'query' => '']);
            exit;
        }

        if (mb_strlen($q) > 100) {
            echo json_encode(['success' => false, 'message' => 'Query too long.']);
            exit;
        }

        $like  = '%' . $q . '%';
        $stmt  = getDB()->prepare(
            "SELECT id, title, content, category, icon
             FROM help_articles
             WHERE is_active = 1
               AND (title LIKE ? OR content LIKE ? OR category LIKE ?)
             ORDER BY
               CASE WHEN title LIKE ? THEN 0 ELSE 1 END,
               sort_order ASC
             LIMIT 20"
        );
        $stmt->execute([$like, $like, $like, $like]);
        $articles = $stmt->fetchAll();

        echo json_encode([
            'success'  => true,
            'articles' => $articles,
            'query'    => htmlspecialchars($q),
            'count'    => count($articles),
        ]);
        break;

    // ── Load all FAQ items ────────────────────
    case 'faq':
        $category = trim($_GET['category'] ?? '');
        $sql      = "SELECT id, question, answer, category
                     FROM faq WHERE is_active = 1";
        $params   = [];

        if ($category !== '') {
            $sql    .= " AND category = ?";
            $params[] = $category;
        }

        $sql .= " ORDER BY sort_order ASC, id ASC";
        $stmt = getDB()->prepare($sql);
        $stmt->execute($params);
        $faqs = $stmt->fetchAll();

        echo json_encode(['success' => true, 'faqs' => $faqs]);
        break;

    // ── Submit support request ────────────────
    case 'submit_request':
        $name    = trim($_POST['name']    ?? '');
        $email   = trim($_POST['email']   ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Validate
        $errors = [];
        if ($name === '')                                    $errors[] = 'Name is required.';
        if ($name !== '' && mb_strlen($name) > 100)         $errors[] = 'Name is too long.';
        if ($email === '')                                   $errors[] = 'Email is required.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if ($message === '')                                 $errors[] = 'Message is required.';
        if ($message !== '' && mb_strlen($message) < 10)    $errors[] = 'Message is too short (min 10 characters).';
        if ($message !== '' && mb_strlen($message) > 2000)  $errors[] = 'Message is too long (max 2000 characters).';

        if (!empty($errors)) {
            echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
            exit;
        }

        // Simple spam check — honeypot field
        if (!empty($_POST['website'])) {
            // Silently succeed (bot trap)
            echo json_encode(['success' => true, 'message' => 'Request submitted successfully.']);
            exit;
        }

        $stmt = getDB()->prepare(
            "INSERT INTO support_requests (name, email, subject, message)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $name,
            $email,
            mb_substr($subject, 0, 200),
            $message,
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Your request has been submitted. We\'ll get back to you shortly!',
            'id'      => (int)getDB()->lastInsertId(),
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
