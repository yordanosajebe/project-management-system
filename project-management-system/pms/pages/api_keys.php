<?php
// ============================================
//  API Key Management — logged-in users only
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/auth/login.php'); exit;
}
require_once __DIR__ . '/../config/database.php';

$userId    = (int)$_SESSION['user_id'];
$userRole  = $_SESSION['role'] ?? 'employee';
$pageTitle = 'API Keys';
$msg       = '';
$msgType   = '';

// ── Generate new key ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate') {
    $label  = trim($_POST['label'] ?? 'My Key');
    $label  = htmlspecialchars(substr($label, 0, 100));
    $newKey = 'pms_' . bin2hex(random_bytes(24));   // 52-char key

    $stmt = getDB()->prepare(
        "INSERT INTO api_keys (user_id, api_key, label) VALUES (?, ?, ?)"
    );
    $stmt->execute([$userId, $newKey, $label]);
    $msg     = "Key generated: <code style='user-select:all'>{$newKey}</code> — copy it now, it won't be shown again.";
    $msgType = 'success';
}

// ── Revoke key ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'revoke') {
    $keyId = (int)($_POST['key_id'] ?? 0);
    $stmt  = getDB()->prepare(
        "UPDATE api_keys SET is_active = 0 WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$keyId, $userId]);
    $msg     = 'API key revoked.';
    $msgType = 'warning';
}

// ── Delete key ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $keyId = (int)($_POST['key_id'] ?? 0);
    $stmt  = getDB()->prepare(
        "DELETE FROM api_keys WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$keyId, $userId]);
    $msg     = 'API key deleted.';
    $msgType = 'error';
}

// ── Fetch user's keys ─────────────────────────
$stmt = getDB()->prepare(
    "SELECT id, label, api_key, is_active, last_used, created_at
     FROM api_keys WHERE user_id = ? ORDER BY created_at DESC"
);
$stmt->execute([$userId]);
$keys = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

<div class="page-header">
    <div>
        <h1>🔑 API Keys</h1>
        <p>Generate and manage API keys to access the ProManage REST API.</p>
    </div>
    <a href="<?= BASE ?>/pages/api_keys.php" class="btn btn-primary">+ Generate New Key</a>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>" style="margin-bottom:20px;">
        <?= $msg ?>
    </div>
<?php endif; ?>

<!-- ── Generate form ── -->
<div class="card" style="max-width:520px; margin-bottom:28px;">
    <div class="card-header">
        <div class="card-title">🔐 Generate API Key</div>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="generate">
        <div class="form-group">
            <label>Key Label</label>
            <input type="text" name="label" placeholder="e.g. My App, Postman, CI/CD" maxlength="100">
        </div>
        <button type="submit" class="btn btn-primary">Generate Key</button>
    </form>
</div>

<!-- ── Keys table ── -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 Your API Keys (<?= count($keys) ?>)</div>
    </div>

    <?php if (empty($keys)): ?>
        <div class="empty-state">
            <div class="icon">🔑</div>
            <p>No API keys yet. Generate one above.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>Key (masked)</th>
                        <th>Status</th>
                        <th>Last Used</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($keys as $k): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($k['label']) ?></strong></td>
                            <td>
                                <code style="font-size:12px; color:#1e3d59;">
                                    <?= htmlspecialchars(substr($k['api_key'], 0, 12)) ?>••••••••••••
                                </code>
                            </td>
                            <td>
                                <?php if ($k['is_active']): ?>
                                    <span class="badge badge-active">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-cancelled">Revoked</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $k['last_used'] ? date('M j, Y g:i a', strtotime($k['last_used'])) : '—' ?></td>
                            <td><?= date('M j, Y', strtotime($k['created_at'])) ?></td>
                            <td>
                                <div class="actions">
                                    <?php if ($k['is_active']): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action"  value="revoke">
                                            <input type="hidden" name="key_id" value="<?= (int)$k['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-warning"
                                                    onclick="return confirm('Revoke this key?')">Revoke</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action"  value="delete">
                                        <input type="hidden" name="key_id" value="<?= (int)$k['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Permanently delete this key?')">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ── Quick reference ── -->
<div class="card" style="margin-top:28px;">
    <div class="card-header">
        <div class="card-title">📡 Quick Reference</div>
    </div>
    <div style="padding:4px 0;">
        <p style="color:var(--gray); margin-bottom:16px; font-size:14px;">
            Use your API key in any of these ways:
        </p>

        <p style="font-weight:600; color:var(--text); margin-bottom:6px;">Authorization Header (recommended)</p>
        <div style="background:#0f172a; color:#38bdf8; padding:14px 18px; border-radius:10px; font-family:monospace; font-size:13px; margin-bottom:16px; overflow-x:auto;">
Authorization: Bearer YOUR_API_KEY</div>

        <p style="font-weight:600; color:var(--text); margin-bottom:6px;">X-API-Key Header</p>
        <div style="background:#0f172a; color:#38bdf8; padding:14px 18px; border-radius:10px; font-family:monospace; font-size:13px; margin-bottom:16px; overflow-x:auto;">
X-API-Key: YOUR_API_KEY</div>

        <p style="font-weight:600; color:var(--text); margin-bottom:6px;">Query Parameter</p>
        <div style="background:#0f172a; color:#38bdf8; padding:14px 18px; border-radius:10px; font-family:monospace; font-size:13px; margin-bottom:16px; overflow-x:auto;">
GET /pms/api/v1/projects.php?api_key=YOUR_API_KEY</div>

        <p style="font-weight:600; color:var(--text); margin-bottom:10px;">Available Endpoints</p>
        <div style="background:#0f172a; color:#38bdf8; padding:14px 18px; border-radius:10px; font-family:monospace; font-size:13px; line-height:1.9; overflow-x:auto;">
GET    /pms/api/v1/projects.php          → List projects<br>
GET    /pms/api/v1/projects.php?id=1     → Get project<br>
POST   /pms/api/v1/projects.php          → Create project<br>
PUT    /pms/api/v1/projects.php/1        → Update project<br>
DELETE /pms/api/v1/projects.php/1        → Delete project<br>
<br>
GET    /pms/api/v1/tasks.php             → List tasks<br>
GET    /pms/api/v1/tasks.php?id=1        → Get task<br>
POST   /pms/api/v1/tasks.php             → Create task<br>
PUT    /pms/api/v1/tasks.php/1           → Update task<br>
DELETE /pms/api/v1/tasks.php/1           → Delete task<br>
<br>
GET    /pms/api/v1/users.php             → List users<br>
GET    /pms/api/v1/users.php?id=1        → Get user<br>
POST   /pms/api/v1/users.php             → Create user (admin)<br>
PUT    /pms/api/v1/users.php/1           → Update user<br>
DELETE /pms/api/v1/users.php/1           → Delete user (admin)</div>
    </div>
</div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
