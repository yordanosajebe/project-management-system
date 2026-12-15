<?php
require_once __DIR__ . '/../config/database.php';

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE . '/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_TYPES', ['pdf','doc','docx','xls','xlsx','png','jpg','jpeg','gif','txt','zip']);

function getAttachments(string $type, int $id): array {
    $stmt = getDB()->prepare(
        "SELECT a.*, e.full_name
         FROM attachment a
         JOIN employee e ON a.employee_id = e.employee_id
         WHERE a.entity_type = ? AND a.entity_id = ?
         ORDER BY a.created_at DESC"
    );
    $stmt->execute([$type, $id]);
    return $stmt->fetchAll();
}

function uploadAttachment(string $type, int $id, int $employeeId, array $file): array {
    // Create upload dir if needed
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed.'];
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large (max 10MB).'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_TYPES)) {
        return ['success' => false, 'message' => 'File type not allowed.'];
    }

    $safeName  = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $unique    = time() . '_' . $employeeId . '_' . $safeName;
    $destPath  = UPLOAD_DIR . $unique;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['success' => false, 'message' => 'Could not save file.'];
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO attachment (entity_type, entity_id, employee_id, file_name, file_path, file_size, file_type)
         VALUES (?,?,?,?,?,?,?)"
    );
    $stmt->execute([$type, $id, $employeeId, $file['name'], $unique, $file['size'], $file['type']]);

    return ['success' => true, 'attach_id' => (int)$pdo->lastInsertId()];
}

function deleteAttachment(int $id, int $employeeId): bool {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT * FROM attachment WHERE attach_id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) return false;

    // Only owner, manager or admin can delete
    if ($row['employee_id'] !== $employeeId && !in_array($_SESSION['role'] ?? '', ['admin','manager'])) return false;

    // Remove file
    $path = UPLOAD_DIR . $row['file_path'];
    if (file_exists($path)) unlink($path);

    $stmt = $pdo->prepare("DELETE FROM attachment WHERE attach_id = ?");
    return $stmt->execute([$id]);
}

function formatFileSize(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

function fileIcon(string $name): string {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return match(true) {
        in_array($ext, ['jpg','jpeg','png','gif']) => '🖼️',
        in_array($ext, ['pdf'])                    => '📄',
        in_array($ext, ['doc','docx'])             => '📝',
        in_array($ext, ['xls','xlsx'])             => '📊',
        in_array($ext, ['zip'])                    => '🗜️',
        default                                    => '📎',
    };
}
