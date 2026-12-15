<?php
/**
 * CLI backup runner for ProManage.
 *
 * Usage:
 *   php backup.php
 *   php backup.php --keep-days=30
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/backup.php';

$options = getopt('', ['keep-days::']);
$retentionDays = isset($options['keep-days']) ? (int)$options['keep-days'] : 30;

$backupPath = createDatabaseBackup($retentionDays);
if ($backupPath !== null) {
    echo "Backup created successfully:\n";
    echo "  " . $backupPath . "\n";
    echo "Retention: keeping backups for {$retentionDays} days.\n";
    exit(0);
}

fwrite(STDERR, "Failed to create backup. Check folder permissions and database connection.\n");
exit(1);
