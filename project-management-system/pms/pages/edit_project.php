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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['project_name'] ?? ''))) {
        $error = 'Project name is required.';
    } else {
        updateProject($id, $_POST);
        logActivity($_SESSION['user_id'], 'Updated project: ' . $_POST['project_name'], 'project', $id);
        header('Location: ' . BASE . '/pages/projects.php?success=Project+updated'); exit;
    }
}

$data     = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $project;
$clients  = getAllClients();
$statuses = ['planning', 'active', 'on_hold', 'completed', 'cancelled'];
$pageTitle = 'Edit Project';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>✏️ Edit Project</h1>
                    <p>Update project details</p>
                </div>
                <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">← Back</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="form-card">
                <form method="POST">
                    <div class="form-group">
                        <label>Project Name *</label>
                        <input type="text" name="project_name"
                               value="<?= htmlspecialchars($data['project_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Client</label>
                            <select name="client_id">
                                <option value="">— No Client —</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= $c['client_id'] ?>"
                                        <?= ($data['client_id'] == $c['client_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['client_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s ?>" <?= ($data['status'] === $s) ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $s)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" value="<?= $data['start_date'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" value="<?= $data['end_date'] ?? '' ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Budget ($)</label>
                        <input type="number" name="budget" step="0.01" min="0"
                               value="<?= $data['budget'] ?? 0 ?>">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 Update Project</button>
                        <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">Cancel</a>
                    </div>
                </form>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
