<?php
/**
 * Database backup helpers for ProManage.
 *
 * Use createDatabaseBackup() to save a full SQL dump into the backups folder.
 */

require_once __DIR__ . '/database.php';

/**
 * Return the backup folder path.
 *
 * @return string
 */
function getBackupFolder(): string {
    $folder = __DIR__ . '/../backups';
    if (!is_dir($folder)) {
        @mkdir($folder, 0755, true);
    }
    return rtrim($folder, '/\\');
}

/**
 * Create a full SQL database backup and save it to the backups folder.
 *
 * @param int $retentionDays Delete backups older than this many days after creation.
 * @return string|null Absolute path to the created backup file, or null on failure.
 */
function createDatabaseBackup(int $retentionDays = 30): ?string {
    $pdo = getDB();
    $folder = getBackupFolder();
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return null;
    }

    $fileName = 'pms_backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filePath = $folder . DIRECTORY_SEPARATOR . $fileName;

    $handle = @fopen($filePath, 'wb');
    if (!$handle) {
        return null;
    }

    $header = "-- PMS Database Backup\n";
    $header .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $header .= "-- Database: " . DB_NAME . "\n\n";
    $header .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
    fwrite($handle, $header);

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        if (!$create || !isset($create['Create Table'])) {
            continue;
        }

        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($handle, $create['Create Table'] . ";\n\n");

        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            continue;
        }

        $columns = '`' . implode('`,`', array_map('addslashes', array_keys($rows[0]))) . '`';
        fwrite($handle, "INSERT INTO `{$table}` ({$columns}) VALUES\n");

        $rowStrings = [];
        foreach ($rows as $row) {
            $escaped = array_map(function ($value) use ($pdo) {
                if ($value === null) {
                    return 'NULL';
                }
                return $pdo->quote($value);
            }, $row);
            $rowStrings[] = '(' . implode(',', $escaped) . ')';
        }

        fwrite($handle, implode(",\n", $rowStrings) . ";\n\n");
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);

    cleanupOldBackups($retentionDays);
    return $filePath;
}

/**
 * Delete backup files older than X days.
 *
 * @param int $days
 * @return int Number of deleted files.
 */
function cleanupOldBackups(int $days = 30): int {
    $folder = getBackupFolder();
    $deleted = 0;
    $threshold = time() - ($days * 86400);

    foreach (glob($folder . DIRECTORY_SEPARATOR . '*.sql') as $file) {
        if (!is_file($file)) {
            continue;
        }
        if (filemtime($file) < $threshold) {
            @unlink($file);
            $deleted++;
        }
    }

    return $deleted;
}

/**
 * Return backup files sorted newest first.
 *
 * @param int $limit
 * @return array<int, array{filename:string, path:string, size:int, modified:string}>
 */
function getBackupFiles(int $limit = 10): array {
    $folder = getBackupFolder();
    $files = [];

    foreach (glob($folder . DIRECTORY_SEPARATOR . '*.sql') as $path) {
        if (!is_file($path)) {
            continue;
        }
        $files[] = [
            'filename' => basename($path),
            'path'     => $path,
            'size'     => filesize($path) ?: 0,
            'modified' => date('Y-m-d H:i:s', filemtime($path) ?: time()),
        ];
    }

    usort($files, fn($a, $b) => $b['modified'] <=> $a['modified']);
    return array_slice($files, 0, $limit);
}

/**
 * Return the latest backup file or null if none exists.
 *
 * @return array<string, mixed>|null
 */
function getLatestBackup(): ?array {
    $files = getBackupFiles(1);
    return $files[0] ?? null;
}

/**
 * Format bytes into a readable string.
 *
 * @param int $bytes
 * @return string
 */
function formatBytes(int $bytes): string {
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB', 'TB'];
    $power = min(floor(log($bytes, 1024)), count($units) - 1);
    return round($bytes / (1024 ** $power), 2) . ' ' . $units[$power];
}
