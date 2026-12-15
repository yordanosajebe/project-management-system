<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../config/permissions.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/commentController.php';
require_once __DIR__ . '/../controllers/attachmentController.php';
require_once __DIR__ . '/../controllers/activityController.php';

$id   = (int)($_GET['id'] ?? 0);
$task = getTaskById($id);
if (!$task) { header('Location: ' . BASE . '/pages/tasks.php'); exit; }

$userId  = $_SESSION['user_id'];
$error   = '';
$success = '';

$canManageTask   = isManager();
$canUpdateStatus = $canManageTask || ($task['assigned_to'] ?? 0) === $userId;
$canUploadFile   = $canUpdateStatus;

// Add comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $text = trim($_POST['comment'] ?? '');
    if ($text) {
        addComment('task', $id, $userId, $text);
        logActivity($userId, 'Commented on task: ' . $task['task_name'], 'task', $id);
        header('Location: ' . BASE . '/pages/task_detail.php?id=' . $id . '&success=Comment+added'); exit;
    }
}

// Delete comment
if (isset($_GET['del_comment'])) {
    if (!deleteComment((int)$_GET['del_comment'], $userId)) {
        $error = 'You do not have permission to delete that comment.';
    } else {
        header('Location: ' . BASE . '/pages/task_detail.php?id=' . $id); exit;
    }
}

// Upload attachment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    if (!$canUploadFile) {
        $error = 'You do not have permission to upload attachments for this task.';
    } elseif (!empty($_FILES['attachment']['name'])) {
        $result = uploadAttachment('task', $id, $userId, $_FILES['attachment']);
        if ($result['success']) {
            logActivity($userId, 'Uploaded file to task: ' . $task['task_name'], 'task', $id);
            header('Location: ' . BASE . '/pages/task_detail.php?id=' . $id . '&success=File+uploaded'); exit;
        } else {
            $error = $result['message'];
        }
    }
}

// Delete attachment
if (isset($_GET['del_attach'])) {
    if (!deleteAttachment((int)$_GET['del_attach'], $userId)) {
        $error = 'You do not have permission to delete that attachment.';
    } else {
        header('Location: ' . BASE . '/pages/task_detail.php?id=' . $id); exit;
    }
}

// Quick status change
if (isset($_GET['status'])) {
    $allowed = ['todo','in_progress','done'];
    if ($canUpdateStatus && in_array($_GET['status'], $allowed)) {
        getDB()->prepare("UPDATE task SET status=? WHERE task_id=?")->execute([$_GET['status'], $id]);
        logActivity($userId, 'Changed task status to ' . $_GET['status'] . ': ' . $task['task_name'], 'task', $id);
        $task['status'] = $_GET['status'];
        $success = 'Status updated.';
    } elseif (!in_array($_GET['status'], $allowed)) {
        $error = 'Invalid status value.';
    } else {
        $error = 'You do not have permission to change that status.';
    }
}

$comments    = getComments('task', $id);
$attachments = getAttachments('task', $id);
$success     = $success ?: ($_GET['success'] ?? '');

$priorityColors = ['low'=>'#10b981','medium'=>'#f59e0b','high'=>'#ef4444','critical'=>'#7f1d1d'];
$priority = $task['priority'] ?? 'medium';
$color    = $priorityColors[$priority];
$isOverdue = $task['deadline'] && $task['status'] !== 'done' && strtotime($task['deadline']) < time();

$pageTitle = $task['task_name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <?php if ($success): ?>
                <div class="alert alert-success" id="sa">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:6px; height:44px; background:<?= $color ?>; border-radius:3px; flex-shrink:0;"></div>
                    <div>
                        <h1><?= htmlspecialchars($task['task_name']) ?></h1>
                        <p><?= htmlspecialchars($task['project_name'] ?? '—') ?></p>
                    </div>
                </div>
                <div style="display:flex; gap:8px;">
                    <?php if ($canManageTask): ?>
                        <a href="<?= BASE ?>/pages/add_task.php?edit=<?= $id ?>" class="btn btn-warning">✏️ Edit</a>
                    <?php endif; ?>
                    <a href="<?= BASE ?>/pages/tasks.php" class="btn btn-gray">← Back</a>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px;">

                <!-- LEFT -->
                <div>
                    <!-- TASK INFO -->
                    <div class="card">
                        <div class="card-title">📋 Task Details</div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; font-size:14px; margin-bottom:16px;">
                            <div>
                                <strong style="color:var(--text-muted); font-size:12px; text-transform:uppercase;">Status</strong><br>
                                <span class="badge badge-<?= $task['status'] ?>" style="margin-top:6px; display:inline-block;">
                                    <?= str_replace('_',' ', ucfirst($task['status'])) ?>
                                </span>
                            </div>
                            <div>
                                <strong style="color:var(--text-muted); font-size:12px; text-transform:uppercase;">Priority</strong><br>
                                <span class="badge" style="margin-top:6px; display:inline-block; background:<?= $color ?>20; color:<?= $color ?>; border:1px solid <?= $color ?>40;">
                                    <?= ucfirst($priority) ?>
                                </span>
                            </div>
                            <div>
                                <strong style="color:var(--text-muted); font-size:12px; text-transform:uppercase;">Assigned To</strong><br>
                                <span style="margin-top:6px; display:block;"><?= htmlspecialchars($task['assigned_name'] ?? 'Unassigned') ?></span>
                            </div>
                            <div>
                                <strong style="color:var(--text-muted); font-size:12px; text-transform:uppercase;">Deadline</strong><br>
                                <span style="margin-top:6px; display:block; <?= $isOverdue ? 'color:var(--danger); font-weight:600;' : '' ?>">
                                    <?= $task['deadline'] ?? '—' ?>
                                    <?= $isOverdue ? ' ⚠️ OVERDUE' : '' ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($task['description']): ?>
                            <div style="margin-bottom:14px; padding-top:14px; border-top:1px solid var(--border);">
                                <strong style="font-size:12px; color:var(--text-muted); text-transform:uppercase;">Description</strong>
                                <p style="margin-top:8px; color:var(--text); line-height:1.6;"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if ($task['notes']): ?>
                            <div style="background:#fffbeb; border-radius:8px; padding:14px; border-left:3px solid var(--warning);">
                                <strong style="font-size:12px; color:#92400e; text-transform:uppercase;">📝 Notes</strong>
                                <p style="margin-top:6px; color:var(--text); font-size:14px;"><?= nl2br(htmlspecialchars($task['notes'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- QUICK STATUS -->
                        <?php if ($canUpdateStatus): ?>
                        <div style="margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
                            <strong style="font-size:12px; color:var(--text-muted); text-transform:uppercase;">Quick Status Change</strong>
                            <div style="display:flex; gap:8px; margin-top:10px;">
                                <a href="?id=<?= $id ?>&status=todo"
                                   class="btn btn-sm <?= $task['status']==='todo' ? 'btn-primary' : 'btn-gray' ?>">📋 To Do</a>
                                <a href="?id=<?= $id ?>&status=in_progress"
                                   class="btn btn-sm <?= $task['status']==='in_progress' ? 'btn-primary' : 'btn-gray' ?>">⚡ In Progress</a>
                                <a href="?id=<?= $id ?>&status=done"
                                   class="btn btn-sm <?= $task['status']==='done' ? 'btn-success' : 'btn-gray' ?>">✅ Done</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- COMMENTS -->
                    <div class="card">
                        <div class="card-title">💬 Comments (<?= count($comments) ?>)</div>

                        <form method="POST" style="margin-bottom:24px;">
                            <div class="comment-box">
                                <div class="comment-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
                                <div style="flex:1;">
                                    <textarea name="comment" placeholder="Write a comment..." required
                                              style="width:100%; padding:10px 14px; border:1.5px solid var(--border); border-radius:9px; font-size:14px; resize:none; height:70px; outline:none; font-family:inherit;"></textarea>
                                    <button type="submit" name="add_comment" class="btn btn-primary btn-sm" style="margin-top:6px;">
                                        💬 Post Comment
                                    </button>
                                </div>
                            </div>
                        </form>

                        <?php if (empty($comments)): ?>
                            <p style="color:var(--gray); text-align:center; padding:20px 0; font-size:14px;">No comments yet. Be the first!</p>
                        <?php else: ?>
                        <?php foreach ($comments as $c): ?>
                            <div class="comment-item">
                                <div class="comment-avatar"><?= strtoupper(substr($c['full_name'], 0, 1)) ?></div>
                                <div class="comment-content">
                                    <div>
                                        <span class="comment-author"><?= htmlspecialchars($c['full_name']) ?></span>
                                        <span style="font-size:11px; color:var(--text-muted); margin-left:6px;"><?= htmlspecialchars($c['job_title'] ?? '') ?></span>
                                        <span class="comment-time"><?= timeAgo($c['created_at']) ?></span>
                                        <?php if ($c['employee_id'] == $userId || isManager()): ?>
                                            <a href="?id=<?= $id ?>&del_comment=<?= $c['comment_id'] ?>"
                                               style="font-size:11px; color:var(--danger); margin-left:8px;"
                                               onclick="return confirm('Delete comment?')">✕</a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="comment-text"><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT -->
                <div>
                    <!-- ATTACHMENTS -->
                    <div class="card">
                        <div class="card-title">📎 Attachments (<?= count($attachments) ?>)</div>

                        <?php if ($canUploadFile): ?>
                        <?php
                        // Include enhanced file upload component
                        include __DIR__ . '/../includes/file_upload.php';
                        renderFileUpload('attachment', 'upload_file', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'gif', 'zip', 'rar', 'txt', 'csv'], 10);
                        ?>
                        <?php else: ?>
                            <p style="color:var(--gray); text-align:center; padding:12px 0; font-size:13px;">Only assigned users and managers may attach files to this task.</p>
                        <?php endif; ?>

                        <?php if (empty($attachments)): ?>
                            <p style="color:var(--gray); text-align:center; font-size:13px; padding:10px 0;">No files attached</p>
                        <?php else: ?>
                        <?php foreach ($attachments as $a): ?>
                            <div style="display:flex; align-items:center; gap:10px; padding:10px; background:var(--light); border-radius:8px; margin-bottom:8px; border:1px solid var(--border);">
                                <span style="font-size:22px;"><?= fileIcon($a['file_name']) ?></span>
                                <div style="flex:1; min-width:0;">
                                    <div style="font-size:13px; font-weight:600; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?= htmlspecialchars($a['file_name']) ?>
                                    </div>
                                    <div style="font-size:11px; color:var(--text-muted);">
                                        <?= formatFileSize($a['file_size']) ?> · <?= htmlspecialchars($a['full_name']) ?>
                                    </div>
                                </div>
                                <div style="display:flex; gap:4px; flex-shrink:0;">
                                    <a href="<?= BASE ?>/uploads/<?= urlencode($a['file_path']) ?>"
                                       download="<?= htmlspecialchars($a['file_name']) ?>"
                                       class="btn btn-sm btn-primary" style="font-size:11px; padding:4px 8px;">⬇️</a>
                                    <?php if ($a['employee_id'] == $userId || isManager()): ?>
                                        <a href="?id=<?= $id ?>&del_attach=<?= $a['attach_id'] ?>"
                                           class="btn btn-sm btn-danger" style="font-size:11px; padding:4px 8px;"
                                           onclick="return confirm('Delete file?')">✕</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- META -->
                    <div class="card">
                        <div class="card-title">ℹ️ Info</div>
                        <div style="font-size:13px; display:grid; gap:12px; color:var(--text-muted);">
                            <div>
                                <strong style="color:var(--text);">Created</strong><br>
                                <?= date('M j, Y g:i a', strtotime($task['created_at'])) ?>
                            </div>
                            <?php if (!empty($task['updated_at'])): ?>
                            <div>
                                <strong style="color:var(--text);">Last Updated</strong><br>
                                <?= date('M j, Y g:i a', strtotime($task['updated_at'])) ?>
                            </div>
                            <?php endif; ?>
                            <div><strong style="color:var(--text);">Task ID:</strong> #<?= $task['task_id'] ?></div>
                        </div>
                    </div>
                </div>

            </div>

<script>
const sa = document.getElementById('sa');
if (sa) setTimeout(() => { sa.style.opacity='0'; sa.style.transition='0.5s'; setTimeout(()=>sa.remove(),500); }, 3000);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
