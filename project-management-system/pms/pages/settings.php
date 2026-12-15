<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin');

require_once __DIR__ . '/../config/database.php';

$pdo     = getDB();
$success = '';

$rows = $pdo->query("SELECT setting_key, setting_value FROM setting")->fetchAll();
$settings = [];
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['company_name','company_email','timezone','date_format'] as $key) {
        $val  = trim($_POST[$key] ?? '');
        $stmt = $pdo->prepare("INSERT INTO setting (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
        $stmt->execute([$key, $val, $val]);
        $settings[$key] = $val;
    }
    $success = 'Settings saved successfully.';
}

$pageTitle = 'Settings';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>⚙️ System Settings</h1>
                    <p>Configure your PMS</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="settings-section">
                    <h3>🏢 Company Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Company Name</label>
                            <input type="text" name="company_name"
                                   value="<?= htmlspecialchars($settings['company_name'] ?? '') ?>"
                                   placeholder="Your company name">
                        </div>
                        <div class="form-group">
                            <label>Company Email</label>
                            <input type="email" name="company_email"
                                   value="<?= htmlspecialchars($settings['company_email'] ?? '') ?>"
                                   placeholder="admin@company.com">
                        </div>
                    </div>
                </div>

                <div class="settings-section">
                    <h3>🕐 Date & Time</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Timezone</label>
                            <select name="timezone">
                                <?php foreach (['Asia/Riyadh','Asia/Dubai','Asia/Kuwait','UTC','Europe/London','America/New_York','America/Los_Angeles'] as $z): ?>
                                    <option value="<?= $z ?>" <?= ($settings['timezone'] ?? '') === $z ? 'selected' : '' ?>><?= $z ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date Format</label>
                            <select name="date_format">
                                <?php foreach (['Y-m-d'=>'2025-01-31','d/m/Y'=>'31/01/2025','m/d/Y'=>'01/31/2025','M j, Y'=>'Jan 31, 2025'] as $fmt=>$ex): ?>
                                    <option value="<?= $fmt ?>" <?= ($settings['date_format'] ?? '') === $fmt ? 'selected' : '' ?>><?= $ex ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="settings-section">
                    <h3>📊 System Info</h3>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; font-size:14px; color:var(--text-muted);">
                        <div><strong style="color:var(--text);">PHP Version:</strong> <?= phpversion() ?></div>
                        <div><strong style="color:var(--text);">Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Apache' ?></div>
                        <div><strong style="color:var(--text);">Database:</strong> MySQL (pms_db)</div>
                        <div><strong style="color:var(--text);">PMS Version:</strong> 2.0.0</div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Save Settings</button>
                </div>
            </form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
