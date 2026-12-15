<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE . '/auth/login.php'); exit; }

require_once __DIR__ . '/../controllers/taskController.php';
require_once __DIR__ . '/../controllers/projectController.php';

$filterProject = (int)($_GET['project_id'] ?? 0);
$projects      = getAllProjectsSimple();
$allTasks      = getAllTasks($filterProject ?: null);

$todo        = array_filter($allTasks, fn($t) => $t['status'] === 'todo');
$in_progress = array_filter($allTasks, fn($t) => $t['status'] === 'in_progress');
$done        = array_filter($allTasks, fn($t) => $t['status'] === 'done');

$pageTitle = 'Kanban Board';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <div class="page-header">
                <div>
                    <h1>🗂️ Kanban Board</h1>
                    <p>Drag and drop tasks between columns</p>
                </div>
                <div style="display:flex; gap:10px; align-items:center;">
                    <select onchange="window.location='?project_id='+this.value"
                            style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border); font-size:14px; font-family:inherit;">
                        <option value="0">All Projects</option>
                        <?php foreach ($projects as $p): ?>
                            <option value="<?= $p['project_id'] ?>" <?= ($filterProject == $p['project_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['project_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <a href="<?= BASE ?>/pages/add_task.php" class="btn btn-primary">➕ Add Task</a>
                </div>
            </div>

            <div class="kanban-board">

                <!-- TO DO -->
                <div class="kanban-col" id="col-todo" ondragover="allowDrop(event)" ondrop="dropTask(event,'todo')">
                    <div class="kanban-col-header">
                        📋 To Do <span class="count"><?= count($todo) ?></span>
                    </div>
                    <?php foreach ($todo as $t): ?>
                        <div class="kanban-card priority-<?= $t['priority'] ?? 'medium' ?>"
                             draggable="true" ondragstart="dragTask(event,<?= $t['task_id'] ?>)"
                             id="task-<?= $t['task_id'] ?>">
                            <div class="kanban-card-title"><?= htmlspecialchars($t['task_name']) ?></div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:4px;"><?= htmlspecialchars($t['project_name'] ?? '') ?></div>
                            <div class="kanban-card-meta">
                                <span>👤 <?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></span>
                                <?php if ($t['deadline']): ?><span>📅 <?= $t['deadline'] ?></span><?php endif; ?>
                                <span class="badge badge-<?= $t['priority'] ?? 'medium' ?>"><?= ucfirst($t['priority'] ?? 'medium') ?></span>
                            </div>
                            <div style="margin-top:8px;">
                                <a href="<?= BASE ?>/pages/add_task.php?edit=<?= $t['task_id'] ?>" class="btn btn-sm btn-warning" style="font-size:11px; padding:3px 8px;">✏️</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- IN PROGRESS -->
                <div class="kanban-col" id="col-in_progress" ondragover="allowDrop(event)" ondrop="dropTask(event,'in_progress')">
                    <div class="kanban-col-header" style="border-bottom-color:var(--info);">
                        ⚡ In Progress <span class="count" style="background:var(--info);"><?= count($in_progress) ?></span>
                    </div>
                    <?php foreach ($in_progress as $t): ?>
                        <div class="kanban-card priority-<?= $t['priority'] ?? 'medium' ?>"
                             draggable="true" ondragstart="dragTask(event,<?= $t['task_id'] ?>)"
                             id="task-<?= $t['task_id'] ?>">
                            <div class="kanban-card-title"><?= htmlspecialchars($t['task_name']) ?></div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:4px;"><?= htmlspecialchars($t['project_name'] ?? '') ?></div>
                            <div class="kanban-card-meta">
                                <span>👤 <?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></span>
                                <?php if ($t['deadline']): ?><span>📅 <?= $t['deadline'] ?></span><?php endif; ?>
                                <span class="badge badge-<?= $t['priority'] ?? 'medium' ?>"><?= ucfirst($t['priority'] ?? 'medium') ?></span>
                            </div>
                            <div style="margin-top:8px;">
                                <a href="<?= BASE ?>/pages/add_task.php?edit=<?= $t['task_id'] ?>" class="btn btn-sm btn-warning" style="font-size:11px; padding:3px 8px;">✏️</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- DONE -->
                <div class="kanban-col" id="col-done" ondragover="allowDrop(event)" ondrop="dropTask(event,'done')">
                    <div class="kanban-col-header" style="border-bottom-color:var(--success);">
                        ✅ Done <span class="count" style="background:var(--success);"><?= count($done) ?></span>
                    </div>
                    <?php foreach ($done as $t): ?>
                        <div class="kanban-card priority-<?= $t['priority'] ?? 'medium' ?>"
                             draggable="true" ondragstart="dragTask(event,<?= $t['task_id'] ?>)"
                             id="task-<?= $t['task_id'] ?>" style="opacity:0.75;">
                            <div class="kanban-card-title" style="text-decoration:line-through; color:var(--gray);"><?= htmlspecialchars($t['task_name']) ?></div>
                            <div style="font-size:12px; color:var(--gray); margin-top:4px;"><?= htmlspecialchars($t['project_name'] ?? '') ?></div>
                            <div class="kanban-card-meta">
                                <span>👤 <?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>

<script>
let draggedId = null;

function dragTask(e, id) {
    draggedId = id;
    e.dataTransfer.effectAllowed = 'move';
    document.getElementById('task-' + id)?.classList.add('dragging');
}

function allowDrop(e) {
    e.preventDefault();
    e.currentTarget.classList.add('drag-over');
}

function dropTask(e, newStatus) {
    e.preventDefault();
    document.querySelectorAll('.kanban-col').forEach(c => c.classList.remove('drag-over'));
    if (!draggedId) return;

    fetch('<?= BASE ?>/api/update_task_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ task_id: draggedId, status: newStatus })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const card = document.getElementById('task-' + draggedId);
            const col  = document.getElementById('col-' + newStatus);
            if (card && col) {
                card.classList.remove('dragging');
                card.style.opacity = newStatus === 'done' ? '0.75' : '1';
                const title = card.querySelector('.kanban-card-title');
                if (title) title.style.textDecoration = newStatus === 'done' ? 'line-through' : 'none';
                col.appendChild(card);
                ['todo','in_progress','done'].forEach(s => {
                    const c = document.getElementById('col-' + s);
                    if (c) c.querySelector('.count').textContent = c.querySelectorAll('.kanban-card').length;
                });
            }
        }
    })
    .catch(() => alert('Failed to update task status'));

    draggedId = null;
}

document.addEventListener('dragend', () => {
    document.querySelectorAll('.kanban-card').forEach(c => c.classList.remove('dragging'));
    document.querySelectorAll('.kanban-col').forEach(c => c.classList.remove('drag-over'));
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
