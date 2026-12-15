<?php
// ============================================
//  ApiRouter — shared bootstrap for all REST endpoints
//  Handles: auth, method routing, JSON responses
// ============================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/base.php';

// ── CORS headers (adjust origin in production) ──
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-API-Key');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ══════════════════════════════════════════════
//  AUTHENTICATION
//  Accepts:
//    1. Header:  Authorization: Bearer <key>
//    2. Header:  X-API-Key: <key>
//    3. Query:   ?api_key=<key>
//    4. Session: active PMS session (browser use)
// ══════════════════════════════════════════════

function authenticateRequest(): array {
    // ── Try session first (browser / PMS internal) ──
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['user_id'])) {
        return [
            'user_id'  => (int)$_SESSION['user_id'],
            'role'     => $_SESSION['role'] ?? 'employee',
            'method'   => 'session',
        ];
    }

    // ── Extract API key from request ──
    $key = '';

    // Authorization: Bearer <key>
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
               ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
               ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $m)) {
        $key = $m[1];
    }

    // X-API-Key header
    if ($key === '' && !empty($_SERVER['HTTP_X_API_KEY'])) {
        $key = $_SERVER['HTTP_X_API_KEY'];
    }

    // ?api_key= query param
    if ($key === '' && !empty($_GET['api_key'])) {
        $key = $_GET['api_key'];
    }

    if ($key === '') {
        apiError(401, 'Authentication required. Provide a Bearer token, X-API-Key header, or api_key query param.');
    }

    // ── Validate key against DB ──
    try {
        $stmt = getDB()->prepare(
            "SELECT ak.user_id, e.role
             FROM api_keys ak
             JOIN employee e ON ak.user_id = e.employee_id
             WHERE ak.api_key = ? AND ak.is_active = 1"
        );
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if (!$row) {
            apiError(401, 'Invalid or inactive API key.');
        }

        // Update last_used timestamp
        getDB()->prepare("UPDATE api_keys SET last_used = NOW() WHERE api_key = ?")
               ->execute([$key]);

        return [
            'user_id' => (int)$row['user_id'],
            'role'    => $row['role'],
            'method'  => 'api_key',
        ];
    } catch (PDOException $e) {
        apiError(500, 'Authentication database error.');
    }
}

// ══════════════════════════════════════════════
//  RESPONSE HELPERS
// ══════════════════════════════════════════════

function apiSuccess(mixed $data, string $message = 'OK', int $code = 200): never {
    http_response_code($code);
    echo json_encode([
        'success' => true,
        'status'  => 'success',
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function apiError(int $code, string $message, mixed $data = null): never {
    http_response_code($code);
    $body = [
        'success' => false,
        'status'  => 'error',
        'message' => $message,
        'data'    => $data,
    ];
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Read JSON body (for POST/PUT) ──
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

// ── Merge JSON body + POST fields ──
function getBody(): array {
    $json = getJsonBody();
    return array_merge($_POST, $json);   // JSON takes precedence
}

// ── Extract {id} from URL path ──
// e.g. /pms/api/tasks.php/42  →  42
function getPathId(): ?int {
    $info = $_SERVER['PATH_INFO'] ?? '';
    if (preg_match('#^/(\d+)$#', $info, $m)) {
        return (int)$m[1];
    }
    // Also check ?id= as fallback
    if (!empty($_GET['id']) && ctype_digit((string)$_GET['id'])) {
        return (int)$_GET['id'];
    }
    return null;
}

// ── Require admin or manager role ──
function requireRole(array $auth, array $roles): void {
    if (!in_array($auth['role'], $roles, true)) {
        apiError(403, 'Insufficient permissions. Required role: ' . implode(' or ', $roles));
    }
}

// ── Validate required fields ──
function requireFields(array $body, array $fields): void {
    $missing = [];
    foreach ($fields as $f) {
        if (!isset($body[$f]) || trim((string)$body[$f]) === '') {
            $missing[] = $f;
        }
    }
    if ($missing) {
        apiError(422, 'Missing required fields: ' . implode(', ', $missing));
    }
}

// ── Whitelist validator ──
function validateEnum(string $value, array $allowed, string $field): void {
    if (!in_array($value, $allowed, true)) {
        apiError(422, "Invalid value for '{$field}'. Allowed: " . implode(', ', $allowed));
    }
}
