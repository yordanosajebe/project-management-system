<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output
ini_set('log_errors', 1);

try {
    if (!isset($_SESSION['user_id'])) { 
        echo json_encode(['results'=>[], 'total' => 0, 'error' => 'Not logged in']); 
        exit; 
    }

    $q = trim($_GET['q'] ?? '');
    if (strlen($q) < 1) {
        echo json_encode(['results' => [], 'total' => 0, 'success' => true]);
        exit;
    }

    $pdo = getDB();
    $like = "%{$q}%";
    $results = [];

    // Projects
    try {
        $stmt = $pdo->prepare(
            "SELECT project_id, project_name, status, description 
             FROM project 
             WHERE project_name LIKE ? OR description LIKE ? 
             ORDER BY created_at DESC 
             LIMIT 8"
        );
        $stmt->execute([$like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $statusBadge = ucfirst(str_replace('_', ' ', $r['status']));
            $description = trim($r['description']) !== '' ? ' — ' . htmlspecialchars(mb_substr($r['description'], 0, 50)) : '';
            $results[] = [
                'title' => htmlspecialchars($r['project_name']) . ' <span style="font-size:11px; color:#94a3b8;">(' . $statusBadge . ')' . $description . '</span>',
                'type' => '📁 Projects',
                'url' => BASE . '/pages/project_progress.php?id=' . $r['project_id']
            ];
        }
    } catch (Exception $e) {
        // Skip if table doesn't exist or query fails
    }

    // Tasks
    try {
        $stmt = $pdo->prepare(
            "SELECT t.task_id, t.task_name, t.status, t.description, p.project_name, e.full_name AS assigned_name
             FROM task t
             LEFT JOIN project p ON t.project_id = p.project_id
             LEFT JOIN employee e ON t.assigned_to = e.employee_id
             WHERE t.task_name LIKE ? OR t.description LIKE ? OR p.project_name LIKE ? OR e.full_name LIKE ?
             ORDER BY t.created_at DESC 
             LIMIT 8"
        );
        $stmt->execute([$like, $like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $projectInfo = $r['project_name'] ? ' — ' . htmlspecialchars($r['project_name']) : '';
            $assignedInfo = $r['assigned_name'] ? ' — Assigned to ' . htmlspecialchars($r['assigned_name']) : '';
            $results[] = [
                'title' => htmlspecialchars($r['task_name']) . '<span style="font-size:11px; color:#94a3b8;">' . $projectInfo . $assignedInfo . '</span>',
                'type' => '✅ Tasks',
                'url' => BASE . '/pages/task_detail.php?id=' . $r['task_id']
            ];
        }
    } catch (Exception $e) {
        // Skip if table doesn't exist or query fails
    }

    // Employees
    try {
        $stmt = $pdo->prepare(
            "SELECT employee_id, full_name, job_title, email 
             FROM employee 
             WHERE full_name LIKE ? OR email LIKE ? OR job_title LIKE ? 
             ORDER BY full_name 
             LIMIT 6"
        );
        $stmt->execute([$like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $jobTitle = $r['job_title'] ? ' — ' . htmlspecialchars($r['job_title']) : '';
            $results[] = [
                'title' => htmlspecialchars($r['full_name']) . '<span style="font-size:11px; color:#94a3b8;">' . $jobTitle . '</span>',
                'type' => '👤 Team Members',
                'url' => BASE . '/pages/team_members.php?id=' . $r['employee_id']
            ];
        }
    } catch (Exception $e) {
        // Skip if table doesn't exist or query fails
    }

    // Clients
    try {
        $stmt = $pdo->prepare(
            "SELECT client_id, client_name, contact_person, email 
             FROM client 
             WHERE client_name LIKE ? OR contact_person LIKE ? OR email LIKE ? 
             ORDER BY client_name 
             LIMIT 6"
        );
        $stmt->execute([$like, $like, $like]);
        foreach ($stmt->fetchAll() as $r) {
            $contact = $r['contact_person'] ? ' — ' . htmlspecialchars($r['contact_person']) : '';
            $emailInfo = $r['email'] ? ' <span style="font-size:11px; color:#94a3b8;">(' . htmlspecialchars($r['email']) . ')</span>' : '';
            $results[] = [
                'title' => htmlspecialchars($r['client_name']) . '<span style="font-size:11px; color:#94a3b8;">' . $contact . '</span>' . $emailInfo,
                'type' => '🤝 Clients',
                'url' => BASE . '/pages/clients.php?id=' . $r['client_id']
            ];
        }
    } catch (Exception $e) {
        // Skip if table doesn't exist or query fails
    }

    echo json_encode([
        'results' => $results,
        'total' => count($results),
        'query' => $q,
        'success' => true
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    echo json_encode([
        'results' => [],
        'total' => 0,
        'error' => $e->getMessage(),
        'success' => false
    ]);
}
