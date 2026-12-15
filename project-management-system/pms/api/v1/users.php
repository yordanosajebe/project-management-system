<?php
// ============================================
//  REST API — Users (Employees)
//
//  GET    /api/v1/users.php             → list all
//  GET    /api/v1/users.php?id=1        → get one
//  POST   /api/v1/users.php             → create (admin only)
//  PUT    /api/v1/users.php/1           → update (admin or self)
//  DELETE /api/v1/users.php/1           → soft-delete (admin only)
// ============================================

require_once __DIR__ . '/../core/ApiRouter.php';
require_once __DIR__ . '/../../controllers/teamController.php';

$auth   = authenticateRequest();
$method = $_SERVER['REQUEST_METHOD'];
$id     = getPathId();

const USER_ROLES = ['admin', 'manager', 'employee'];

switch ($method) {

    // ════════════════════════════════════════
    //  GET — list all  OR  get single
    // ════════════════════════════════════════
    case 'GET':
        if ($id !== null) {
            $user = getEmployeeById($id);
            if (!$user) {
                apiError(404, "User #{$id} not found.");
            }
            // Strip password hash from response
            unset($user['password']);
            apiSuccess($user, "User #{$id} retrieved.");
        }

        // Optional filters
        $role   = trim($_GET['role']     ?? '');
        $deptId = isset($_GET['dept_id']) && ctype_digit($_GET['dept_id'])
                  ? (int)$_GET['dept_id'] : null;
        $search = trim($_GET['q'] ?? '');

        $users = getAllEmployees();

        if ($role !== '') {
            validateEnum($role, USER_ROLES, 'role');
            $users = array_values(array_filter($users, fn($u) => $u['role'] === $role));
        }
        if ($deptId !== null) {
            $users = array_values(array_filter($users, fn($u) => (int)$u['dept_id'] === $deptId));
        }
        if ($search !== '') {
            $q     = mb_strtolower($search);
            $users = array_values(array_filter($users, fn($u) =>
                str_contains(mb_strtolower($u['full_name']  ?? ''), $q) ||
                str_contains(mb_strtolower($u['email']      ?? ''), $q) ||
                str_contains(mb_strtolower($u['job_title']  ?? ''), $q) ||
                str_contains(mb_strtolower($u['dept_name']  ?? ''), $q)
            ));
        }

        // Remove password hashes from all records
        $users = array_map(function ($u) {
            unset($u['password']);
            return $u;
        }, $users);

        apiSuccess($users, count($users) . ' user(s) found.');

    // ════════════════════════════════════════
    //  POST — create user (admin only)
    // ════════════════════════════════════════
    case 'POST':
        requireRole($auth, ['admin']);

        $body = getBody();
        requireFields($body, ['full_name', 'email', 'password']);

        // Validate email format
        if (!filter_var($body['email'], FILTER_VALIDATE_EMAIL)) {
            apiError(422, 'Invalid email address.');
        }

        // Check email uniqueness
        $check = getDB()->prepare("SELECT employee_id FROM employee WHERE email = ?");
        $check->execute([trim($body['email'])]);
        if ($check->fetch()) {
            apiError(409, 'Email address already registered.');
        }

        if (strlen($body['password']) < 6) {
            apiError(422, 'Password must be at least 6 characters.');
        }

        $role = $body['role'] ?? 'employee';
        validateEnum($role, USER_ROLES, 'role');

        $newId = addEmployee([
            'full_name'  => trim($body['full_name']),
            'email'      => trim($body['email']),
            'phone'      => trim($body['phone']      ?? ''),
            'job_title'  => trim($body['job_title']  ?? ''),
            'password'   => $body['password'],
            'role'       => $role,
            'dept_id'    => isset($body['dept_id'])    && $body['dept_id']    ? (int)$body['dept_id']    : null,
            'manager_id' => isset($body['manager_id']) && $body['manager_id'] ? (int)$body['manager_id'] : null,
        ]);

        $created = getEmployeeById($newId);
        unset($created['password']);
        apiSuccess($created, 'User created successfully.', 201);

    // ════════════════════════════════════════
    //  PUT — update user (admin or self)
    // ════════════════════════════════════════
    case 'PUT':
        if ($id === null) {
            apiError(400, 'User ID required. Use /users.php/1 or ?id=1');
        }

        // Only admin can edit others; employees can only edit themselves
        if ($auth['role'] !== 'admin' && $auth['user_id'] !== $id) {
            apiError(403, 'You can only update your own profile.');
        }

        $existing = getEmployeeById($id);
        if (!$existing) {
            apiError(404, "User #{$id} not found.");
        }

        $body = getBody();

        // Validate email if changing
        if (!empty($body['email'])) {
            if (!filter_var($body['email'], FILTER_VALIDATE_EMAIL)) {
                apiError(422, 'Invalid email address.');
            }
            // Check uniqueness (exclude self)
            $check = getDB()->prepare(
                "SELECT employee_id FROM employee WHERE email = ? AND employee_id != ?"
            );
            $check->execute([trim($body['email']), $id]);
            if ($check->fetch()) {
                apiError(409, 'Email address already in use.');
            }
        }

        // Build update fields
        $fields = [];
        $params = [];

        $updatable = ['full_name', 'email', 'phone', 'job_title'];
        foreach ($updatable as $f) {
            if (isset($body[$f])) {
                $fields[] = "{$f} = ?";
                $params[] = trim($body[$f]);
            }
        }

        // Only admin can change role / dept / manager
        if ($auth['role'] === 'admin') {
            if (isset($body['role'])) {
                validateEnum($body['role'], USER_ROLES, 'role');
                $fields[] = 'role = ?';
                $params[] = $body['role'];
            }
            if (array_key_exists('dept_id', $body)) {
                $fields[] = 'dept_id = ?';
                $params[] = $body['dept_id'] ?: null;
            }
            if (array_key_exists('manager_id', $body)) {
                $fields[] = 'manager_id = ?';
                $params[] = $body['manager_id'] ?: null;
            }
        }

        // Password change
        if (!empty($body['password'])) {
            if (strlen($body['password']) < 6) {
                apiError(422, 'Password must be at least 6 characters.');
            }
            $fields[] = 'password = ?';
            $params[] = password_hash($body['password'], PASSWORD_BCRYPT);
        }

        if (empty($fields)) {
            apiError(422, 'No fields provided to update.');
        }

        $params[] = $id;
        $sql = 'UPDATE employee SET ' . implode(', ', $fields) . ' WHERE employee_id = ?';
        getDB()->prepare($sql)->execute($params);

        $updated = getEmployeeById($id);
        unset($updated['password']);
        apiSuccess($updated, "User #{$id} updated.");

    // ════════════════════════════════════════
    //  DELETE — soft-delete user (admin only)
    // ════════════════════════════════════════
    case 'DELETE':
        requireRole($auth, ['admin']);

        if ($id === null) {
            apiError(400, 'User ID required. Use /users.php/1 or ?id=1');
        }

        // Prevent self-deletion
        if ($auth['user_id'] === $id) {
            apiError(400, 'You cannot delete your own account.');
        }

        $existing = getEmployeeById($id);
        if (!$existing) {
            apiError(404, "User #{$id} not found.");
        }

        // Soft-delete: set deleted_at if column exists, else hard delete
        try {
            $check = getDB()->prepare("SHOW COLUMNS FROM employee LIKE 'deleted_at'");
            $check->execute();
            if ($check->fetch()) {
                getDB()->prepare("UPDATE employee SET deleted_at = NOW() WHERE employee_id = ?")
                       ->execute([$id]);
            } else {
                getDB()->prepare("DELETE FROM employee WHERE employee_id = ?")
                       ->execute([$id]);
            }
        } catch (PDOException $e) {
            apiError(500, 'Failed to delete user.');
        }

        apiSuccess(['id' => $id], "User #{$id} deleted.");

    default:
        apiError(405, "Method {$method} not allowed.");
}
