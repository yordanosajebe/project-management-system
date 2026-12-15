<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
requireRole('admin', 'manager');

require_once __DIR__ . '/../controllers/clientController.php';
require_once __DIR__ . '/../controllers/activityController.php';

$error   = '';
$success = $_GET['success'] ?? '';

// Delete
if (isset($_GET['delete'])) {
    deleteClient((int)$_GET['delete']);
    logActivity($_SESSION['user_id'], 'Deleted a client', 'client', (int)$_GET['delete']);
    header('Location: ' . BASE . '/pages/clients.php?success=Client+deleted'); exit;
}

// Edit load
$editClient = null;
if (isset($_GET['edit'])) {
    $editClient = getClientById((int)$_GET['edit']);
}

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['client_name'] ?? '')) || empty(trim($_POST['email'] ?? ''))) {
        $error = 'Client name and email are required.';
    } else {
        if (!empty($_POST['client_id'])) {
            updateClient((int)$_POST['client_id'], $_POST);
            logActivity($_SESSION['user_id'], 'Updated client: ' . $_POST['client_name'], 'client', (int)$_POST['client_id']);
            header('Location: ' . BASE . '/pages/clients.php?success=Client+updated'); exit;
        } else {
            $id = createClient($_POST);
            logActivity($_SESSION['user_id'], 'Added client: ' . $_POST['client_name'], 'client', $id);
            header('Location: ' . BASE . '/pages/clients.php?success=Client+added'); exit;
        }
    }
}

$clients = getAllClients();
$pageTitle = 'Clients';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>🤝 Clients</h1>
                    <p>Manage your clients</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- ADD / EDIT FORM -->
            <div class="card">
                <div class="card-title"><?= $editClient ? '✏️ Edit Client' : '➕ Add New Client' ?></div>
                <form method="POST">
                    <?php if ($editClient): ?>
                        <input type="hidden" name="client_id" value="<?= $editClient['client_id'] ?>">
                    <?php endif; ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Client Name *</label>
                            <input type="text" name="client_name" placeholder="Company name" required
                                   value="<?= htmlspecialchars($editClient['client_name'] ?? $_POST['client_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Contact Person</label>
                            <input type="text" name="contact_person" placeholder="Full name"
                                   value="<?= htmlspecialchars($editClient['contact_person'] ?? $_POST['contact_person'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" placeholder="client@email.com" required
                                   value="<?= htmlspecialchars($editClient['email'] ?? $_POST['email'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" placeholder="Phone number"
                                   value="<?= htmlspecialchars($editClient['phone'] ?? $_POST['phone'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" placeholder="Client address"><?= htmlspecialchars($editClient['address'] ?? $_POST['address'] ?? '') ?></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            💾 <?= $editClient ? 'Update' : 'Save' ?> Client
                        </button>
                        <?php if ($editClient): ?>
                            <a href="<?= BASE ?>/pages/clients.php" class="btn btn-gray">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- CLIENTS TABLE -->
            <div class="card">
                <div class="card-title">🤝 All Clients (<?= count($clients) ?>)</div>
                <?php if (empty($clients)): ?>
                    <div class="empty-state">
                        <div class="icon">🤝</div>
                        <p>No clients yet. Add one above.</p>
                    </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Projects</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $i = 1; foreach ($clients as $c): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><strong><?= htmlspecialchars($c['client_name']) ?></strong></td>
                                <td><?= htmlspecialchars($c['contact_person'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($c['email']) ?></td>
                                <td><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
                                <td>
                                    <span class="badge badge-active">
                                        <?= $c['total_projects'] ?> project<?= $c['total_projects'] != 1 ? 's' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="?edit=<?= $c['client_id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                                        <a href="?delete=<?= $c['client_id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Delete this client?')">🗑️</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
