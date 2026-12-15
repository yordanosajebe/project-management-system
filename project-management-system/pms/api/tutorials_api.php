<?php
// ============================================
//  Tutorials API
//  Public endpoint — no auth required
//  Actions: list | get | categories
// ============================================
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

$action   = $_GET['action']   ?? 'list';
$category = trim($_GET['category'] ?? '');
$id       = (int)($_GET['id'] ?? 0);

switch ($action) {

    // ── All active tutorials (optionally filtered by category) ──
    case 'list':
        $sql    = "SELECT id, title, description, thumbnail, video_url, category
                   FROM tutorials
                   WHERE is_active = 1";
        $params = [];

        if ($category !== '' && $category !== 'All') {
            $sql    .= " AND category = ?";
            $params[] = $category;
        }

        $sql .= " ORDER BY sort_order ASC, id ASC";

        $stmt = getDB()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        echo json_encode([
            'success'   => true,
            'tutorials' => $rows,
            'count'     => count($rows),
        ]);
        break;

    // ── Single tutorial by id ──
    case 'get':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing id.']);
            break;
        }

        $stmt = getDB()->prepare(
            "SELECT id, title, description, thumbnail, video_url, category
             FROM tutorials
             WHERE id = ? AND is_active = 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Tutorial not found.']);
            break;
        }

        echo json_encode(['success' => true, 'tutorial' => $row]);
        break;

    // ── Distinct category list ──
    case 'categories':
        $stmt = getDB()->query(
            "SELECT DISTINCT category
             FROM tutorials
             WHERE is_active = 1
             ORDER BY category ASC"
        );
        $cats = $stmt->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode(['success' => true, 'categories' => $cats]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
