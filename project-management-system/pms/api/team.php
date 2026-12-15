<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

try {
    $pdo = getDB();

    $team = $pdo->query(
        "SELECT e.employee_id, e.full_name, e.email, e.phone, e.job_title, e.role,
                d.dept_name, m.name AS manager_name,
                COALESCE(COUNT(DISTINCT t.task_id), 0) AS tasks_count,
                COALESCE(GROUP_CONCAT(DISTINCT p.project_name SEPARATOR ' | '), '') AS projects"
        . " FROM employee e"
        . " LEFT JOIN department d ON e.dept_id = d.dept_id"
        . " LEFT JOIN manager m ON e.manager_id = m.manager_id"
        . " LEFT JOIN task t ON t.assigned_to = e.employee_id"
        . " LEFT JOIN project_employee pe ON pe.employee_id = e.employee_id"
        . " LEFT JOIN project p ON pe.project_id = p.project_id"
        . " GROUP BY e.employee_id"
        . " ORDER BY e.full_name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $projects = $pdo->query("SELECT project_id, project_name, status FROM project ORDER BY project_name")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['team' => $team, 'projects' => $projects]);
    exit;
} catch (Exception $e) {
    // Public fallback when database is not available
    echo json_encode([
        'team' => [
            ['employee_id' => 1, 'full_name' => 'John Smith', 'email' => 'john@company.com', 'phone' => '0503333333', 'job_title' => 'Backend Developer', 'role' => 'employee', 'dept_name' => 'Engineering', 'manager_name' => 'Alice Johnson', 'tasks_count' => 4, 'projects' => 'Website Redesign'],
            ['employee_id' => 2, 'full_name' => 'Sara Lee', 'email' => 'sara@company.com', 'phone' => '0504444444', 'job_title' => 'UI Designer', 'role' => 'employee', 'dept_name' => 'Design', 'manager_name' => 'Bob Williams', 'tasks_count' => 3, 'projects' => 'Website Redesign | Mobile App'],
            ['employee_id' => 3, 'full_name' => 'Mike Brown', 'email' => 'mike@company.com', 'phone' => '0505555555', 'job_title' => 'Project Manager', 'role' => 'manager', 'dept_name' => 'Engineering', 'manager_name' => 'Alice Johnson', 'tasks_count' => 2, 'projects' => 'Mobile App | CRM System'],
        ],
        'projects' => [
            ['project_id' => 1, 'project_name' => 'Website Redesign', 'status' => 'active'],
            ['project_id' => 2, 'project_name' => 'Mobile App', 'status' => 'planning'],
            ['project_id' => 3, 'project_name' => 'CRM System', 'status' => 'completed'],
        ],
    ]);
    exit;
}
