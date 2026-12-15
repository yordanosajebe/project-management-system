<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../config/pagination.php';
require_once __DIR__ . '/../controllers/activityController.php';

if (isset($_GET['delete'])) {
    if (!isManager()) {
        header('Location: ' . BASE . '/pages/projects.php?error=Permission+denied'); exit;
    }
    $projectId = (int)$_GET['delete'];
    $project = getProjectById($projectId);
    if ($project) {
        deleteProject($projectId);
        logActivity($_SESSION['user_id'], 'Deleted project: ' . $project['project_name'], 'project', $projectId);
    }
    header('Location: ' . BASE . '/pages/projects.php?success=Project+moved+to+trash'); exit;
}

$filterStatus = $_GET['status'] ?? '';
$search       = trim($_GET['search'] ?? '');
$success      = $_GET['success'] ?? '';
$error        = $_GET['error'] ?? '';
$perPage      = 10;
$page         = max(1, (int)($_GET['page'] ?? 1));

$allProjects = getAllProjects();
if ($filterStatus) $allProjects = array_filter($allProjects, fn($p) => $p['status'] === $filterStatus);
if ($search)       $allProjects = array_filter($allProjects, fn($p) =>
    stripos($p['project_name'], $search) !== false ||
    stripos($p['client_name'] ?? '', $search) !== false
);

$allProjects = array_values($allProjects);
$total       = count($allProjects);
$pagination  = getPagination($total, $perPage, $page);
$projects    = array_slice($allProjects, $pagination['offset'], $perPage);

$pageTitle = 'Projects';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>📁 Projects</h1>
                    <p><?= $total ?> project<?= $total != 1 ? 's' : '' ?> found</p>
                </div>
                <?php if (isManager()): ?>
                    <a href="<?= BASE ?>/pages/add_project.php" class="btn btn-primary">➕ Add Project</a>
                <?php endif; ?>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- FILTERS -->
            <div class="card" style="padding:16px 20px; margin-bottom:20px;">
                <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                    <div style="flex:1; min-width:200px;">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                               placeholder="🔍 Search projects or clients..."
                               style="width:100%; padding:8px 12px; border:1.5px solid var(--border); border-radius:9px; font-size:14px; font-family:inherit; outline:none;">
                    </div>
                    <select name="status" style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="">All Status</option>
                        <?php foreach (['planning','active','on_hold','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $s)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="<?= BASE ?>/pages/projects.php" class="btn btn-gray">Reset</a>
                </form>
            </div>

            <!-- TABLE -->
            <div class="card">
                <?php if (empty($projects)): ?>
                    <div class="empty-state">
                        <div class="icon">📂</div>
                        <p>No projects found. <a href="<?= BASE ?>/pages/add_project.php">Create one</a>.</p>
                    </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Project Name</th>
                                <th>Client</th>
                                <th>Budget</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Progress</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $i = $pagination['start_item']; foreach ($projects as $p):
                            $prog = getProjectProgress($p['project_id']);
                        ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><strong><?= htmlspecialchars($p['project_name']) ?></strong></td>
                                <td><?= htmlspecialchars($p['client_name'] ?? '—') ?></td>
                                <td>$<?= number_format($p['budget'], 2) ?></td>
                                <td><?= $p['start_date'] ?? '—' ?></td>
                                <td><?= $p['end_date']   ?? '—' ?></td>
                                <td style="min-width:120px;">
                                    <div class="progress-wrap">
                                        <div class="progress-bar" style="width:<?= $prog['percent'] ?>%"></div>
                                    </div>
                                    <span class="progress-label"><?= $prog['percent'] ?>%</span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $p['status'] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $p['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="<?= BASE ?>/pages/project_progress.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-primary" title="View">📈</a>
                                        <?php if (isManager()): ?>
                                            <a href="<?= BASE ?>/pages/edit_project.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-warning" title="Edit">✏️</a>
                                            <a href="?delete=<?= $p['project_id'] ?>" class="btn btn-sm btn-danger" title="Delete"
                                               onclick="return confirm('Move to trash?')">🗑️</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php
                $baseUrl = BASE . '/pages/projects.php?status=' . $filterStatus . '&search=' . urlencode($search);
                renderPagination($pagination, $baseUrl);
                ?>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
