<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }
requireRole('admin');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/backup.php';
require_once __DIR__ . '/../controllers/activityController.php';

$backupStatus   = '';
$latestBackup   = getLatestBackup();
$recentBackups  = getBackupFiles(8);
$retentionDays  = 30;

if (isset($_GET['run_backup'])) {
    $backupFile = createDatabaseBackup($retentionDays);
    if ($backupFile) {
        $backupStatus  = 'Automated backup saved: ' . basename($backupFile);
        $latestBackup  = getLatestBackup();
        $recentBackups = getBackupFiles(8);
    } else {
        $backupStatus = 'Failed to create automated backup. Check folder permissions and database connection.';
    }
}

if (isset($_GET['download'])) {
    $pdo    = getDB();
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $sql    = "-- PMS Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $sql .= "DROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n";
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $cols  = '`' . implode('`,`', array_keys($rows[0])) . '`';
            $vals  = [];
            foreach ($rows as $row) {
                $escaped = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote($v), $row);
                $vals[]  = '(' . implode(',', $escaped) . ')';
            }
            $sql .= "INSERT INTO `$table` ($cols) VALUES\n" . implode(",\n", $vals) . ";\n\n";
        }
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

    logActivity($_SESSION['user_id'], 'Downloaded database backup', 'system', 0);
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="pms_backup_' . date('Y-m-d_H-i-s') . '.sql"');
    echo $sql;
    exit;
}

$pageTitle = 'Database Backup';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>💾 Database Backup</h1>
                    <p>Admin only — export full database</p>
                </div>
            </div>

            <div class="card" style="max-width:560px;">
                <div class="card-title">💾 Create Backup</div>
                <p style="color:var(--text-muted); font-size:14px; line-height:1.7; margin-bottom:20px;">
                    Exports the entire <strong>pms_db</strong> database as a <code>.sql</code> file.
                    Use it to restore the database in phpMyAdmin at any time.
                </p>
                <?php if ($backupStatus): ?>
                    <div class="alert alert-success" style="margin-bottom:20px;">
                        ✅ <?= htmlspecialchars($backupStatus) ?>
                    </div>
                <?php endif; ?>
                <div class="alert alert-warning">
                    ⚠️ Keep your backup file safe. It contains all your data including passwords.
                </div>
                <div style="margin-top:20px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                    <a href="?download=1" class="btn btn-primary btn-lg">⬇️ Download SQL Backup</a>
                    <a href="?run_backup=1" class="btn btn-secondary btn-lg">🕒 Run Backup Now</a>
                </div>
            </div>

            <div class="card" style="max-width:560px;">
                <div class="card-title">📋 Automatic Backups</div>
                <p style="color:var(--text-muted); font-size:14px; line-height:1.7; margin-bottom:16px;">
                    Backups are saved automatically to <code>/pms/backups/</code> and kept for the last <?= $retentionDays ?> days.
                </p>
                <pre style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; font-size:13px; overflow:auto;">
php <?= str_replace('\\','/', __DIR__ . '/../scripts/backup.php') ?> --keep-days=<?= $retentionDays ?>
                </pre>
                <p style="color:var(--text-muted); font-size:14px; line-height:1.7; margin-top:12px;">
                    Schedule this PHP command in Windows Task Scheduler or a cron job to run daily.
                </p>
                <?php if ($latestBackup): ?>
                    <div class="alert alert-info" style="margin-top:16px;">
                        Latest backup: <strong><?= htmlspecialchars($latestBackup['filename']) ?></strong><br>
                        Size: <?= htmlspecialchars(formatBytes($latestBackup['size'])) ?><br>
                        Created: <?= htmlspecialchars($latestBackup['modified']) ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" style="margin-top:16px;">
                        No automatic backup files found yet.
                    </div>
                <?php endif; ?>
                <?php if (!empty($recentBackups)): ?>
                    <div style="margin-top:16px;">
                        <strong>Recent backups</strong>
                        <ul style="margin:8px 0 0 18px; color:var(--text-muted);">
                            <?php foreach ($recentBackups as $file): ?>
                                <li><?= htmlspecialchars($file['filename']) ?> — <?= htmlspecialchars(formatBytes($file['size'])) ?> — <?= htmlspecialchars($file['modified']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card" style="max-width:560px;">
                <div class="card-title">📋 How to Restore</div>
                <ol style="font-size:14px; color:var(--text-muted); line-height:2.2; padding-left:20px;">
                    <li>Open <strong>phpMyAdmin</strong></li>
                    <li>Click on <strong>pms_db</strong></li>
                    <li>Click the <strong>Import</strong> tab</li>
                    <li>Choose your <code>.sql</code> backup file</li>
                    <li>Click <strong>Go</strong></li>
                </ol>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
