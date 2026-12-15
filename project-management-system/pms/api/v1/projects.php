<?php
// ============================================
//  REST API — Projects
//
//  GET    /api/v1/projects.php          → list all
//  GET    /api/v1/projects.php?id=1     → get one
//  POST   /api/v1/projects.php          → create
//  PUT    /api/v1/projects.php/1        → update
//  DELETE /api/v1/projects.php/1        → soft-delete
// ============================================

require_once __DIR__ . '/../core/ApiRouter.php';
require_once __DIR__ . '/../../controllers/projectController.php';

$auth   = authenticateRequest();
$method = $_SERVER['REQUEST_METHOD'];
$id     = getPathId();

// ── Allowed project statuses ──
const PROJECT_STATUSES = ['planning', 'active', 'on_hold', 'completed', 'cancelled'];

switch ($method) {

    // ════════════════════════════════════════
    //  GET — list all  OR  get single
    // ════════════════════════════════════════
    case 'GET':
        if ($id !== null) {
            // GET /projects.php/1  →  single project
            $project = getProjectById($id);
            if (!$project) {
                apiError(404, "Project #{$id} not found.");
            }
            // Attach progress
            $project['progress'] = getProjectProgress($id);
            apiSuccess($project, "Project #{$id} retrieved.");
        }

        // GET /projects.php  →  all projects (with optional filters)
        $status = trim($_GET['status'] ?? '');
        $search = trim($_GET['q']      ?? '');

        $projects = getAllProjects();

        if ($status !== '') {
            validateEnum($status, PROJECT_STATUSES, 'status');
            $projects = array_values(array_filter($projects, fn($p) => $p['status'] === $status));
        }

        if ($search !== '') {
            $q        = mb_strtolower($search);
            $projects = array_values(array_filter($projects, fn($p) =>
                str_contains(mb_strtolower($p['project_name']), $q) ||
                str_contains(mb_strtolower($p['description'] ?? ''), $q)
            ));
        }

        apiSuccess($projects, count($projects) . ' project(s) found.');

    // ════════════════════════════════════════
    //  POST — create project
    // ════════════════════════════════════════
    case 'POST':
        requireRole($auth, ['admin', 'manager']);

        $body = getBody();
        requireFields($body, ['project_name']);

        $status = $body['status'] ?? 'planning';
        validateEnum($status, PROJECT_STATUSES, 'status');

        $newId = createProject([
            'project_name' => trim($body['project_name']),
            'description'  => trim($body['description']  ?? ''),
            'budget'       => is_numeric($body['budget'] ?? '') ? (float)$body['budget'] : 0,
            'start_date'   => $body['start_date'] ?? null,
            'end_date'     => $body['end_date']   ?? null,
            'status'       => $status,
            'client_id'    => isset($body['client_id']) && $body['client_id'] ? (int)$body['client_id'] : null,
        ]);

        $created = getProjectById($newId);
        apiSuccess($created, 'Project created successfully.', 201);

    // ════════════════════════════════════════
    //  PUT — update project
    // ════════════════════════════════════════
    case 'PUT':
        requireRole($auth, ['admin', 'manager']);

        if ($id === null) {
            apiError(400, 'Project ID required. Use /projects.php/1 or ?id=1');
        }

        $existing = getProjectById($id);
        if (!$existing) {
            apiError(404, "Project #{$id} not found.");
        }

        $body   = getBody();
        $status = $body['status'] ?? $existing['status'];
        validateEnum($status, PROJECT_STATUSES, 'status');

        updateProject($id, [
            'project_name' => trim($body['project_name'] ?? $existing['project_name']),
            'description'  => trim($body['description']  ?? $existing['description'] ?? ''),
            'budget'       => is_numeric($body['budget'] ?? '') ? (float)$body['budget'] : ($existing['budget'] ?? 0),
            'start_date'   => $body['start_date'] ?? $existing['start_date'],
            'end_date'     => $body['end_date']   ?? $existing['end_date'],
            'status'       => $status,
            'client_id'    => isset($body['client_id']) ? ($body['client_id'] ?: null) : $existing['client_id'],
        ]);

        apiSuccess(getProjectById($id), "Project #{$id} updated.");

    // ════════════════════════════════════════
    //  DELETE — soft-delete project
    // ════════════════════════════════════════
    case 'DELETE':
        requireRole($auth, ['admin']);

        if ($id === null) {
            apiError(400, 'Project ID required. Use /projects.php/1 or ?id=1');
        }

        if (!getProjectById($id)) {
            apiError(404, "Project #{$id} not found.");
        }

        deleteProject($id);
        apiSuccess(['id' => $id], "Project #{$id} deleted.");

    default:
        apiError(405, "Method {$method} not allowed.");
}
