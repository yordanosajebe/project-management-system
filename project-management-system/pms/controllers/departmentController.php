<?php
require_once __DIR__ . '/../config/database.php';

function getAllDepartmentsFull(): array {
    return getDB()->query(
        "SELECT d.*, COUNT(e.employee_id) AS total_employees
         FROM department d
         LEFT JOIN employee e ON e.dept_id = d.dept_id
         GROUP BY d.dept_id ORDER BY d.dept_name"
    )->fetchAll();
}

function getDepartmentById(int $id): array|false {
    $stmt = getDB()->prepare("SELECT * FROM department WHERE dept_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createDepartment(array $d): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare("INSERT INTO department (dept_name, location) VALUES (?,?)");
    $stmt->execute([trim($d['dept_name']), trim($d['location'] ?? '')]);
    return (int)$pdo->lastInsertId();
}

function updateDepartment(int $id, array $d): bool {
    $stmt = getDB()->prepare("UPDATE department SET dept_name=?, location=? WHERE dept_id=?");
    return $stmt->execute([trim($d['dept_name']), trim($d['location'] ?? ''), $id]);
}

function deleteDepartment(int $id): bool {
    $stmt = getDB()->prepare("DELETE FROM department WHERE dept_id=?");
    return $stmt->execute([$id]);
}
