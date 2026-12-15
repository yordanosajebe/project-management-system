<?php
// ============================================
//  Integrations API
//  Handles connect / disconnect / get_status
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// ── Auth guard ────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// ── Allowed service names (whitelist) ─────────
const ALLOWED_SERVICES = [
    'email',
    'slack',
    'google_drive',
    'github',
    'google_calendar',
    'zoom',
    'trello',
    'jira',
    'dropbox',
    'notion',
];

// ── Route ─────────────────────────────────────
$action = $_POST['action'] ?? $_GET['action'] ?? '';

match ($action) {
    'connect'    => connectService($userId),
    'disconnect' => disconnectService($userId),
    'get_status' => getUserIntegrations($userId),
    default      => respond(false, 'Unknown action.')
};

// ══════════════════════════════════════════════
//  FUNCTIONS
// ══════════════════════════════════════════════

/**
 * Connect a service for the current user.
 */
function connectService(int $userId): void {
    $service = sanitizeService($_POST['service'] ?? '');
    if (!$service) { respond(false, 'Invalid service name.'); return; }

    // Simulate a short connection delay (real OAuth would go here)
    usleep(600000); // 0.6s simulated latency

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO integrations (user_id, service_name, is_connected, connected_at)
         VALUES (?, ?, 1, NOW())
         ON DUPLICATE KEY UPDATE is_connected = 1, connected_at = NOW()"
    );
    $stmt->execute([$userId, $service]);

    respond(true, ucwords(str_replace('_', ' ', $service)) . ' connected successfully.', [
        'service'      => $service,
        'is_connected' => true,
        'connected_at' => date('M j, Y g:i a'),
    ]);
}

/**
 * Disconnect a service for the current user.
 */
function disconnectService(int $userId): void {
    $service = sanitizeService($_POST['service'] ?? '');
    if (!$service) { respond(false, 'Invalid service name.'); return; }

    usleep(400000); // 0.4s simulated latency

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "UPDATE integrations
         SET is_connected = 0, connected_at = NULL
         WHERE user_id = ? AND service_name = ?"
    );
    $stmt->execute([$userId, $service]);

    respond(true, ucwords(str_replace('_', ' ', $service)) . ' disconnected.', [
        'service'      => $service,
        'is_connected' => false,
    ]);
}

/**
 * Get all integration statuses for the current user.
 */
function getUserIntegrations(int $userId): void {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT service_name, is_connected, connected_at
         FROM integrations
         WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    // Key by service name for easy lookup
    $map = [];
    foreach ($rows as $row) {
        $map[$row['service_name']] = [
            'is_connected' => (bool)$row['is_connected'],
            'connected_at' => $row['connected_at']
                ? date('M j, Y g:i a', strtotime($row['connected_at']))
                : null,
        ];
    }

    respond(true, 'OK', ['integrations' => $map]);
}

// ── Helpers ───────────────────────────────────
function sanitizeService(string $raw): string {
    $clean = strtolower(trim(preg_replace('/[^a-z0-9_]/', '', $raw)));
    return in_array($clean, ALLOWED_SERVICES, true) ? $clean : '';
}

function respond(bool $success, string $message, array $data = []): void {
    echo json_encode(array_merge(
        ['success' => $success, 'message' => $message],
        $data
    ));
    exit;
}
