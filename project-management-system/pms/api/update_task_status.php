<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }

$data   = json_decode(file_get_contents('php://input'), true);
$id     = (int)($data['task_id'] ?? 0);
$status = $data['status'] ?? '';

$allowed = ['todo','in_progress','done'];
if (!$id || !in_array($status, $allowed)) {
    echo json_encode(['success'=>false, 'message'=>'Invalid input']); exit;
}

$stmt = getDB()->prepare("UPDATE task SET status = ? WHERE task_id = ?");
$ok   = $stmt->execute([$status, $id]);
echo json_encode(['success' => $ok]);
