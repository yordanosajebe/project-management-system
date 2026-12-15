<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/taskController.php';
header('Content-Type: application/json');

try {
    $pdo = getDB();
    $stats = getDashboardStats();

    // Get recent tasks
    $recentTasks = array_slice(getAllTasks(), 0, 10);
    
    // Get recent projects
    $recentProjects = array_slice(getAllProjects(), 0, 10);

    // Format response for dashboard.js
    $response = [
        'success' => true,
        'message' => 'Dashboard stats retrieved successfully',
        'data' => [
            'totals' => [
                'projects' => $stats['total_projects'] ?? 0,
                'tasks' => $stats['total_tasks'] ?? 0,
                'employees' => $stats['total_employees'] ?? 0,
            ],
            'tasks_by_status' => [
                'todo' => $stats['todo_tasks'] ?? 0,
                'doing' => $stats['in_progress_tasks'] ?? 0,
                'done' => $stats['completed_tasks'] ?? 0,
            ],
            'recent_tasks' => $recentTasks,
            'recent_projects' => $recentProjects,
        ]
    ];

    echo json_encode($response);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load analytics data.',
        'error' => $e->getMessage()
    ]);
    exit;
}
