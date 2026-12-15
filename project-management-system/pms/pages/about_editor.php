<?php
// ============================================
//  About Page Editor — Admin only
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';

$msg     = '';
$msgType = '';

// ── Handle save ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['section'])) {
    $section = trim($_POST['section'] ?? '');
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');
    $icon    = trim($_POST['icon']    ?? '📄');

    if ($section === '' || $title === '' || $content === '') {
        $msg     = 'All fields are required.';
        $msgType = 'error';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare(
            "INSERT INTO about_content (section, title, content, icon)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), icon = VALUES(icon)"
        );
        $stmt->execute([$section, $title, $content, $icon]);
        $msg     = 'Section "' . htmlspecialchars($section) . '" saved successfully.';
        $msgType = 'success';
    }
}

// ── Load all sections ─────────────────────────
$rows = getDB()->query(
    "SELECT section, title, content, icon, sort_order
     FROM about_content ORDER BY sort_order ASC"
)->fetchAll();

$pageTitle = 'About Page Editor';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

<div class="page-header">
    <div>
        <h1>✏️ About Page Editor</h1>
        <p>Edit the content displayed on the public About page.</p>
    </div>
    <a href="/project-management-system/pages/about.php" target="_blank" class="btn btn-gray">
        👁️ Preview Page
    </a>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>" style="margin-bottom:20px;">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<!-- ── Sections table ── -->
<div class="card" style="margin-bottom:28px;">
    <div class="card-header">
        <div class="card-title">📋 Current Sections (<?= count($rows) ?>)</div>
    </div>
    <?php if (empty($rows)): ?>
        <div class="empty-state">
            <div class="icon">📄</div>
            <p>No content yet. Run <code>pms/database/about.sql</code> to seed data, then edit below.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Section Key</th>
                        <th>Icon</th>
                        <th>Title</th>
                        <th>Content Preview</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($row['section']) ?></code></td>
                            <td style="font-size:20px; text-align:center;"><?= htmlspecialchars($row['icon']) ?></td>
                            <td><strong><?= htmlspecialchars($row['title']) ?></strong></td>
                            <td style="color:var(--gray); font-size:13px;">
                                <?= htmlspecialchars(mb_substr($row['content'], 0, 80)) ?>…
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary"
                                        onclick="loadEdit(<?= htmlspecialchars(json_encode($row)) ?>)">
                                    ✏️ Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ── Edit form ── -->
<div class="card" id="editCard">
    <div class="card-header">
        <div class="card-title" id="editCardTitle">✏️ Edit Section</div>
    </div>
    <form method="POST" style="max-width:640px;">
        <div class="form-group">
            <label>Section Key <span style="color:var(--gray); font-weight:400; font-size:12px;">(do not change)</span></label>
            <input type="text" name="section" id="editSection" readonly
                   style="background:var(--light); cursor:not-allowed;">
        </div>
        <div style="display:grid; grid-template-columns:1fr 80px; gap:14px;">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" id="editTitle" maxlength="255" required>
            </div>
            <div class="form-group">
                <label>Icon</label>
                <input type="text" name="icon" id="editIcon" maxlength="10"
                       style="text-align:center; font-size:20px;">
            </div>
        </div>
        <div class="form-group">
            <label>Content</label>
            <textarea name="content" id="editContent" rows="4" required></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">💾 Save Changes</button>
            <a href="<?= BASE ?>/pages/about_editor.php" class="btn btn-gray">Cancel</a>
        </div>
    </form>
</div>

</div>

<script>
function loadEdit(row) {
    document.getElementById('editSection').value = row.section;
    document.getElementById('editTitle').value   = row.title;
    document.getElementById('editContent').value = row.content;
    document.getElementById('editIcon').value    = row.icon || '📄';
    document.getElementById('editCardTitle').textContent = '✏️ Editing: ' + row.section;
    document.getElementById('editCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
