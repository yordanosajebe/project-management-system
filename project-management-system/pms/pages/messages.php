<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/messageController.php';
require_once __DIR__ . '/../controllers/teamController.php';
require_once __DIR__ . '/../controllers/projectController.php';
require_once __DIR__ . '/../controllers/taskController.php';

$userId = $_SESSION['user_id'];
$tab    = $_GET['tab'] ?? 'inbox';
$viewId = (int)($_GET['view'] ?? 0);
$error  = '';

if (isset($_GET['delete'])) {
    deleteMessage((int)$_GET['delete']);
    header('Location: ' . BASE . '/pages/messages.php?tab=' . $tab . '&success=Message+deleted'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['body'] ?? ''))) {
        $error = 'Message body is required.';
    } else {
        sendMessage(array_merge($_POST, ['sender_id' => $userId]));
        header('Location: ' . BASE . '/pages/messages.php?tab=sent&success=Message+sent'); exit;
    }
}

$inbox    = getInbox($userId);
$sent     = getSent($userId);
$viewMsg  = $viewId ? getMessage($viewId) : null;
if ($viewMsg && $viewMsg['receiver_id'] == $userId) markMessageRead($viewId);

$employees = getAllEmployees();
$projects  = getAllProjectsSimple();
$success   = $_GET['success'] ?? '';
$pageTitle = 'Messages';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>✉️ Messages</h1>
                    <p>Internal team communication</p>
                </div>
                <button class="btn btn-primary"
                        onclick="document.getElementById('composeModal').style.display='flex'">
                    ✏️ Compose
                </button>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- TABS -->
            <div style="display:flex; gap:8px; margin-bottom:20px;">
                <a href="?tab=inbox" class="btn btn-sm <?= $tab === 'inbox' ? 'btn-primary' : 'btn-gray' ?>">
                    📥 Inbox (<?= count($inbox) ?>)
                </a>
                <a href="?tab=sent" class="btn btn-sm <?= $tab === 'sent' ? 'btn-primary' : 'btn-gray' ?>">
                    📤 Sent (<?= count($sent) ?>)
                </a>
            </div>

            <div class="message-layout">

                <!-- LIST -->
                <div class="message-list">
                    <?php $messages = ($tab === 'sent') ? $sent : $inbox; ?>
                    <?php if (empty($messages)): ?>
                        <div style="padding:32px; text-align:center; color:var(--gray);">No messages</div>
                    <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <div class="message-item
                             <?= ($m['message_id'] == $viewId) ? 'active' : '' ?>
                             <?= (!$m['is_read'] && $tab === 'inbox') ? 'unread' : '' ?>"
                             onclick="window.location='?tab=<?= $tab ?>&view=<?= $m['message_id'] ?>'">
                            <div class="msg-subject"><?= htmlspecialchars($m['subject']) ?></div>
                            <div class="msg-preview">
                                <?= $tab === 'sent'
                                    ? 'To: '   . htmlspecialchars($m['receiver_name'] ?? 'All')
                                    : 'From: ' . htmlspecialchars($m['sender_name']) ?>
                            </div>
                            <div class="msg-time"><?= date('M j, g:i a', strtotime($m['created_at'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- VIEW -->
                <div class="message-view">
                    <?php if ($viewMsg): ?>
                        <h3><?= htmlspecialchars($viewMsg['subject']) ?></h3>
                        <div class="message-meta">
                            <strong>From:</strong> <?= htmlspecialchars($viewMsg['sender_name']) ?> &nbsp;|&nbsp;
                            <strong>To:</strong> <?= htmlspecialchars($viewMsg['receiver_name'] ?? 'All') ?>
                            <?php if ($viewMsg['project_name']): ?>
                                &nbsp;|&nbsp; <strong>Project:</strong> <?= htmlspecialchars($viewMsg['project_name']) ?>
                            <?php endif; ?>
                            &nbsp;|&nbsp; <strong>Date:</strong> <?= date('M j, Y g:i a', strtotime($viewMsg['created_at'])) ?>
                        </div>
                        <div class="message-body"><?= nl2br(htmlspecialchars($viewMsg['body'])) ?></div>
                        <div style="margin-top:20px; display:flex; gap:10px;">
                            <button class="btn btn-primary" onclick="
                                document.getElementById('replyTo').value = '<?= $viewMsg['sender_id'] ?>';
                                document.getElementById('replySubject').value = 'Re: <?= addslashes(htmlspecialchars($viewMsg['subject'])) ?>';
                                document.getElementById('composeModal').style.display='flex';">
                                ↩️ Reply
                            </button>
                            <a href="?tab=<?= $tab ?>&delete=<?= $viewMsg['message_id'] ?>"
                               class="btn btn-danger"
                               onclick="return confirm('Delete this message?')">🗑️ Delete</a>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center; color:var(--gray); padding:60px 0;">
                            <div style="font-size:52px; margin-bottom:14px;">✉️</div>
                            <p>Select a message to read</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

<!-- COMPOSE MODAL -->
<div id="composeModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:999; justify-content:center; align-items:center;">
    <div style="background:white; border-radius:16px; padding:32px; width:90%; max-width:520px; box-shadow:var(--shadow-lg);">
        <h3 style="color:var(--text); margin-bottom:20px;">✏️ New Message</h3>
        <form method="POST">
            <div class="form-group">
                <label>To</label>
                <select name="receiver_id" id="replyTo">
                    <option value="">— Select recipient —</option>
                    <?php foreach ($employees as $e): ?>
                        <?php if ($e['employee_id'] != $userId): ?>
                            <option value="<?= $e['employee_id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Project (optional)</label>
                <select name="project_id">
                    <option value="">— No project —</option>
                    <?php foreach ($projects as $p): ?>
                        <option value="<?= $p['project_id'] ?>"><?= htmlspecialchars($p['project_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" id="replySubject" placeholder="Message subject">
            </div>
            <div class="form-group">
                <label>Message *</label>
                <textarea name="body" placeholder="Write your message..." style="min-height:120px;" required></textarea>
            </div>
            <div style="display:flex; gap:10px; margin-top:16px;">
                <button type="submit" class="btn btn-primary">📤 Send</button>
                <button type="button" class="btn btn-gray"
                        onclick="document.getElementById('composeModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
