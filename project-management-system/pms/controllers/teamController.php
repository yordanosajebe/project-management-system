<?php
// ============================================
//  Controller: Team / Employee
//  All database operations for employees
// ============================================
require_once __DIR__ . '/../config/database.php';

/** Get all employees with department and manager info */
function getAllEmployees(): array {
    $pdo = getDB();
    return $pdo->query(
        "SELECT e.*,
                d.dept_name,
                m.name AS manager_name
         FROM employee e
         LEFT JOIN department d ON e.dept_id    = d.dept_id
         LEFT JOIN manager    m ON e.manager_id = m.manager_id
         ORDER BY e.full_name ASC"
    )->fetchAll();
}

/** Get a single employee by ID */
function getEmployeeById(int $id): array|false {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT e.*, d.dept_name, m.name AS manager_name
         FROM employee e
         LEFT JOIN department d ON e.dept_id    = d.dept_id
         LEFT JOIN manager    m ON e.manager_id = m.manager_id
         WHERE e.employee_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/** Add a new employee */
function addEmployee(array $data): int {
    $pdo  = getDB();
    $hash = password_hash($data['password'], PASSWORD_BCRYPT);
    $stmt = $pdo->prepare(
        "INSERT INTO employee (full_name, email, phone, job_title, password, role, dept_id, manager_id)
         VALUES (:full_name, :email, :phone, :job_title, :password, :role, :dept_id, :manager_id)"
    );
    $stmt->execute([
        ':full_name'  => trim($data['full_name']),
        ':email'      => trim($data['email']),
        ':phone'      => trim($data['phone']      ?? ''),
        ':job_title'  => trim($data['job_title']  ?? ''),
        ':password'   => $hash,
        ':role'       => $data['role']       ?? 'employee',
        ':dept_id'    => $data['dept_id']    ?: null,
        ':manager_id' => $data['manager_id'] ?: null,
    ]);
    return (int)$pdo->lastInsertId();
}

/** Assign an employee to a project */
function assignToProject(int $project_id, int $employee_id): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO project_employee (project_id, employee_id) VALUES (?, ?)"
    );
    return $stmt->execute([$project_id, $employee_id]);
}

/** Remove an employee from a project */
function removeFromProject(int $project_id, int $employee_id): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "DELETE FROM project_employee WHERE project_id = ? AND employee_id = ?"
    );
    return $stmt->execute([$project_id, $employee_id]);
}

/** Get all employees assigned to a project */
function getProjectTeam(int $project_id): array {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT e.employee_id, e.full_name, e.email, e.job_title, d.dept_name
         FROM project_employee pe
         JOIN employee   e ON pe.employee_id = e.employee_id
         LEFT JOIN department d ON e.dept_id = d.dept_id
         WHERE pe.project_id = ?
         ORDER BY e.full_name ASC"
    );
    $stmt->execute([$project_id]);
    return $stmt->fetchAll();
}

/** Get all departments for dropdowns */
function getAllDepartments(): array {
    return getDB()->query("SELECT dept_id, dept_name FROM department ORDER BY dept_name")->fetchAll();
}

/** Get all managers for dropdowns */
function getAllManagers(): array {
    return getDB()->query("SELECT manager_id, name FROM manager ORDER BY name")->fetchAll();
}
