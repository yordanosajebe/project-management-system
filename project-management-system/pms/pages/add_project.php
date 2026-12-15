<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../controllers/activityController.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();
    if (empty(trim($_POST['project_name'] ?? ''))) {
        $error = 'Project name is required.';
    } else {
        $projectId = createProject($_POST);
        logActivity($_SESSION['user_id'], 'Created project: ' . $_POST['project_name'], 'project', $projectId);
        header('Location: ' . BASE . '/pages/projects.php?success=Project+created'); exit;
    }
}

$clients  = getAllClients();
$statuses = ['planning', 'active', 'on_hold', 'completed', 'cancelled'];
$pageTitle = 'Add Project';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>➕ Add Project</h1>
                    <p>Create a new project</p>
                </div>
                <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">← Back</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="form-card">
                <form method="POST">
                    <?php csrfField(); ?>
                    <div class="form-group">
                        <label>Project Name *</label>
                        <input type="text" name="project_name" placeholder="Enter project name"
                               value="<?= htmlspecialchars($_POST['project_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" placeholder="Brief description"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Client</label>
                            <select name="client_id">
                                <option value="">— No Client —</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= $c['client_id'] ?>"
                                        <?= (($_POST['client_id'] ?? '') == $c['client_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['client_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s ?>" <?= (($_POST['status'] ?? 'planning') === $s) ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $s)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" value="<?= $_POST['start_date'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" value="<?= $_POST['end_date'] ?? '' ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Budget ($)</label>
                        <input type="number" name="budget" step="0.01" min="0"
                               placeholder="0.00" value="<?= $_POST['budget'] ?? '' ?>">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 Save Project</button>
                        <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">Cancel</a>
                    </div>
                </form>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
