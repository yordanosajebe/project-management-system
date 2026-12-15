<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/activityController.php';

$id      = (int)($_GET['id'] ?? 0);
$project = getProjectById($id);
if (!$project) { header('Location: ' . BASE . '/pages/projects.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projectName = $project['project_name'];
    deleteProject($id);
    logActivity($_SESSION['user_id'], 'Deleted project: ' . $projectName, 'project', $id);
    header('Location: ' . BASE . '/pages/projects.php?success=Project+deleted'); exit;
}

$pageTitle = 'Delete Project';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div><h1>🗑️ Delete Project</h1></div>
                <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">← Back</a>
            </div>

            <div class="form-card" style="max-width:500px;">
                <div class="alert alert-error">
                    ⚠️ Are you sure you want to delete
                    <strong><?= htmlspecialchars($project['project_name']) ?></strong>?
                    <br><br>
                    This will also delete <strong>all tasks</strong> in this project.
                    This action cannot be undone.
                </div>
                <form method="POST">
                    <div class="form-actions">
                        <button type="submit" class="btn btn-danger">🗑️ Yes, Delete</button>
                        <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">Cancel</a>
                    </div>
                </form>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
