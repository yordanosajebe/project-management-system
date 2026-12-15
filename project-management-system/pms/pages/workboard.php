<?php
// ============================================
//  Work Board — personal task board per user
// ============================================
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}

$pageTitle = 'Work Board';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

<!-- ── Page header ── -->
<div class="page-header">
    <div>
        <h1>📋 Work Board</h1>
        <p>Your personal task board — drag cards between columns to update status.</p>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <button class="btn btn-gray" onclick="WorkBoard.openAdd('todo')" title="Add to To Do">
            ➕ Add Task
        </button>
        <button class="btn btn-primary" onclick="WorkBoard.openAdd('doing')" title="Add to Doing">
            ⚡ Start Task
        </button>
    </div>
</div>

<!-- ── Loading indicator ── -->
<div id="wbLoading" style="display:none; justify-content:center; align-items:center; gap:12px; padding:40px; color:var(--gray);">
    <div class="wb-spinner"></div>
    <span>Loading your board…</span>
</div>

<!-- ══════════════════════════════════════════
     WORK BOARD
══════════════════════════════════════════ -->
<div class="wb-board" id="workBoard">

    <!-- ── TO DO ── -->
    <div class="wb-col" id="col-todo" data-status="todo">
        <div class="wb-col-header wb-header-todo">
            <div class="wb-col-title">
                <span class="wb-col-dot wb-dot-todo"></span>
                📋 To Do
            </div>
            <span class="wb-count" id="count-todo">0</span>
            <button class="wb-add-col-btn" onclick="WorkBoard.openAdd('todo')" title="Add task to To Do">＋</button>
        </div>
        <div class="wb-col-body">
            <!-- Cards injected by JS -->
        </div>
    </div>

    <!-- ── DOING ── -->
    <div class="wb-col" id="col-doing" data-status="doing">
        <div class="wb-col-header wb-header-doing">
            <div class="wb-col-title">
                <span class="wb-col-dot wb-dot-doing"></span>
                ⚡ Doing
            </div>
            <span class="wb-count" id="count-doing">0</span>
            <button class="wb-add-col-btn" onclick="WorkBoard.openAdd('doing')" title="Add task to Doing">＋</button>
        </div>
        <div class="wb-col-body">
            <!-- Cards injected by JS -->
        </div>
    </div>

    <!-- ── DONE ── -->
    <div class="wb-col" id="col-done" data-status="done">
        <div class="wb-col-header wb-header-done">
            <div class="wb-col-title">
                <span class="wb-col-dot wb-dot-done"></span>
                ✅ Done
            </div>
            <span class="wb-count" id="count-done">0</span>
            <button class="wb-add-col-btn" onclick="WorkBoard.openAdd('done')" title="Add task to Done">＋</button>
        </div>
        <div class="wb-col-body">
            <!-- Cards injected by JS -->
        </div>
    </div>

</div><!-- /#workBoard -->

<!-- ══════════════════════════════════════════
     ADD / EDIT MODAL
══════════════════════════════════════════ -->
<div class="wb-modal-backdrop" id="wbModal">
    <div class="wb-modal" role="dialog" aria-modal="true" aria-labelledby="wbModalTitle">

        <div class="wb-modal-header">
            <h3 id="wbModalTitle">➕ Add Task</h3>
            <button class="wb-modal-close" onclick="WorkBoard.closeModal()" aria-label="Close">✕</button>
        </div>

        <div class="wb-modal-body">
            <input type="hidden" id="wbTaskId">

            <div class="form-group">
                <label for="wbTaskTitle">Title <span style="color:var(--danger)">*</span></label>
                <input type="text" id="wbTaskTitle" placeholder="What needs to be done?"
                       maxlength="255" autocomplete="off"
                       onkeydown="if(event.key==='Enter') WorkBoard.saveTask()">
            </div>

            <div class="form-group">
                <label for="wbTaskDesc">Description <span style="color:var(--gray); font-weight:400;">(optional)</span></label>
                <textarea id="wbTaskDesc" placeholder="Add more details…" rows="3"></textarea>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div class="form-group">
                    <label for="wbTaskPriority">Priority</label>
                    <select id="wbTaskPriority">
                        <option value="low">🟢 Low</option>
                        <option value="medium" selected>🟡 Medium</option>
                        <option value="high">🔴 High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="wbTaskStatus">Column</label>
                    <select id="wbTaskStatus">
                        <option value="todo">📋 To Do</option>
                        <option value="doing">⚡ Doing</option>
                        <option value="done">✅ Done</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="wb-modal-footer">
            <button class="btn btn-gray"    onclick="WorkBoard.closeModal()">Cancel</button>
            <button class="btn btn-primary" id="wbSaveBtn" onclick="WorkBoard.saveTask()">Save Task</button>
        </div>

    </div>
</div>

</div><!-- /.pms-content -->

<!-- ══════════════════════════════════════════
     STYLES
══════════════════════════════════════════ -->
<style>
/* ── Board layout ── */
.wb-board {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    align-items: start;
    transition: opacity .3s;
}

/* ── Column ── */
.wb-col {
    background: #f1f5f9;
    border-radius: 14px;
    border: 1.5px solid var(--border);
    min-height: 200px;
    display: flex;
    flex-direction: column;
    transition: border-color .2s, background .2s;
}

.wb-col.wb-drag-over {
    border-color: var(--primary);
    background: #eef2ff;
    box-shadow: 0 0 0 3px rgba(30,61,89,0.1);
}

/* Column header */
.wb-col-header {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 14px 16px 12px;
    border-bottom: 2px solid var(--border);
    border-radius: 12px 12px 0 0;
    background: white;
}

.wb-header-todo  { border-bottom-color: #94a3b8; }
.wb-header-doing { border-bottom-color: var(--info); }
.wb-header-done  { border-bottom-color: var(--success); }

.wb-col-title {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 14px;
    font-weight: 700;
    color: var(--text);
    flex: 1;
}

.wb-col-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.wb-dot-todo  { background: #94a3b8; }
.wb-dot-doing { background: var(--info); }
.wb-dot-done  { background: var(--success); }

.wb-count {
    background: var(--primary);
    color: white;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 10px;
    min-width: 22px;
    text-align: center;
}

.wb-add-col-btn {
    width: 26px; height: 26px;
    border: none; background: var(--light);
    border-radius: 7px; cursor: pointer;
    font-size: 18px; line-height: 1;
    color: var(--gray);
    display: flex; align-items: center; justify-content: center;
    transition: background .15s, color .15s;
    flex-shrink: 0;
}
.wb-add-col-btn:hover { background: var(--primary); color: white; }

/* Column body */
.wb-col-body {
    padding: 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-height: 80px;
}

/* ── Empty state ── */
.wb-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 28px 16px;
    color: var(--gray);
    text-align: center;
    gap: 6px;
}
.wb-empty span { font-size: 28px; opacity: .5; }
.wb-empty p    { font-size: 13px; margin: 0; }

/* ── Card ── */
.wb-card {
    background: white;
    border-radius: 10px;
    padding: 12px 14px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.07);
    border: 1.5px solid var(--border);
    border-left-width: 4px;
    cursor: grab;
    transition: box-shadow .2s, transform .2s, opacity .3s;
    user-select: none;
}

.wb-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    transform: translateY(-2px);
}

.wb-card.wb-dragging {
    opacity: .45;
    cursor: grabbing;
    transform: rotate(1.5deg) scale(1.02);
    box-shadow: 0 8px 24px rgba(0,0,0,0.18);
}

/* Priority border colors */
.wb-card-low    { border-left-color: var(--success); }
.wb-card-medium { border-left-color: var(--warning); }
.wb-card-high   { border-left-color: var(--danger); }

/* Done state */
.wb-card.wb-done { opacity: .7; }
.wb-card.wb-done .wb-card-title { text-decoration: line-through; color: var(--gray); }

/* New card animation */
@keyframes wbCardIn {
    from { opacity: 0; transform: translateY(-10px) scale(.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.wb-card-new { animation: wbCardIn .35s ease; }

/* Card header row */
.wb-card-header {
    display: flex;
    align-items: flex-start;
    gap: 8px;
}

.wb-priority-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 4px;
}
.wb-dot-low    { background: var(--success); }
.wb-dot-medium { background: var(--warning); }
.wb-dot-high   { background: var(--danger); }

.wb-card-title {
    flex: 1;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--text);
    line-height: 1.4;
    word-break: break-word;
}

.wb-card-actions {
    display: flex;
    gap: 4px;
    opacity: 0;
    transition: opacity .15s;
    flex-shrink: 0;
}
.wb-card:hover .wb-card-actions { opacity: 1; }

.wb-action-btn {
    width: 26px; height: 26px;
    border: none; background: var(--light);
    border-radius: 6px; cursor: pointer;
    font-size: 13px;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.wb-action-btn:hover       { background: #dbeafe; }
.wb-delete-btn:hover       { background: #fee2e2; }

/* Card description */
.wb-card-desc {
    font-size: 12.5px;
    color: var(--gray);
    margin-top: 6px;
    line-height: 1.5;
    word-break: break-word;
}

/* Card footer */
.wb-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 10px;
    gap: 8px;
}

.wb-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
}
.wb-badge-low    { background: #d1fae5; color: #065f46; }
.wb-badge-medium { background: #fef3c7; color: #92400e; }
.wb-badge-high   { background: #fee2e2; color: #991b1b; }

.wb-card-date {
    font-size: 11px;
    color: var(--gray);
}

/* ── Loading spinner ── */
.wb-spinner {
    width: 22px; height: 22px;
    border: 3px solid var(--border);
    border-top-color: var(--primary);
    border-radius: 50%;
    animation: wbSpin .7s linear infinite;
}
@keyframes wbSpin { to { transform: rotate(360deg); } }

/* ── Modal ── */
.wb-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 20px;
    backdrop-filter: blur(2px);
}
.wb-modal-backdrop.open { display: flex; }

.wb-modal {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 500px;
    box-shadow: 0 24px 64px rgba(0,0,0,0.25);
    animation: wbModalIn .22s ease;
    overflow: hidden;
}
@keyframes wbModalIn {
    from { opacity: 0; transform: translateY(-16px) scale(.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.wb-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px 16px;
    border-bottom: 1px solid var(--border);
}
.wb-modal-header h3 { font-size: 17px; font-weight: 700; color: var(--text); margin: 0; }

.wb-modal-close {
    width: 32px; height: 32px;
    border: none; background: var(--light);
    border-radius: 8px; cursor: pointer;
    font-size: 14px; color: var(--gray);
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.wb-modal-close:hover { background: #fee2e2; color: var(--danger); }

.wb-modal-body   { padding: 20px 24px; }
.wb-modal-footer { padding: 16px 24px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border); }

/* Input error state */
.wb-input-error {
    border-color: var(--danger) !important;
    box-shadow: 0 0 0 3px rgba(239,68,68,0.12) !important;
}

/* ── Responsive ── */
@media (max-width: 900px) {
    .wb-board { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
    .wb-modal { max-width: 100%; border-radius: 12px 12px 0 0; }
    .wb-modal-backdrop { align-items: flex-end; padding: 0; }
}
</style>

<!-- ══════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════ -->
<script src="<?= BASE ?>/assets/js/workboard.js"></script>
<script>
// ── Wire up drag events to columns ───────────
document.querySelectorAll('.wb-col').forEach(col => {
    col.addEventListener('dragover', e => {
        e.preventDefault();
        col.classList.add('wb-drag-over');
        // Move dragged card visually
        const board = document.getElementById('workBoard');
        const cards = [...col.querySelectorAll('.wb-card:not(.wb-dragging)')];
        const after = cards.reduce((closest, child) => {
            const box    = child.getBoundingClientRect();
            const offset = e.clientY - box.top - box.height / 2;
            return (offset < 0 && offset > closest.offset)
                ? { offset, element: child }
                : closest;
        }, { offset: Number.NEGATIVE_INFINITY }).element;

        const dragging = document.querySelector('.wb-dragging');
        if (dragging) {
            if (after) col.querySelector('.wb-col-body').insertBefore(dragging, after);
            else col.querySelector('.wb-col-body').appendChild(dragging);
        }
    });

    col.addEventListener('dragleave', e => {
        if (!col.contains(e.relatedTarget)) col.classList.remove('wb-drag-over');
    });

    col.addEventListener('drop', async e => {
        e.preventDefault();
        col.classList.remove('wb-drag-over');
        const id        = parseInt(e.dataTransfer.getData('text/plain'));
        const newStatus = col.dataset.status;
        const card      = document.getElementById(`wbcard-${id}`);
        if (!card || card.dataset.status === newStatus) return;

        const oldStatus = card.dataset.status;
        card.dataset.status = newStatus;
        card.classList.toggle('wb-done', newStatus === 'done');

        // Update count
        ['todo','doing','done'].forEach(s => {
            const c = document.getElementById(`col-${s}`);
            const n = c?.querySelectorAll('.wb-card').length || 0;
            const countEl = document.getElementById(`count-${s}`);
            if (countEl) countEl.textContent = n;
            // Empty state
            c?.querySelector('.wb-empty')?.remove();
            if (n === 0) c?.querySelector('.wb-col-body')?.insertAdjacentHTML('beforeend',
                `<div class="wb-empty"><span>📭</span><p>${{todo:'No tasks yet — add one!',doing:'Nothing in progress',done:'No completed tasks yet'}[s]}</p></div>`
            );
        });

        // Persist
        try {
            const fd = new FormData();
            fd.append('action', 'update_status');
            fd.append('id',     id);
            fd.append('status', newStatus);
            const res  = await fetch('<?= BASE ?>/api/workboard_api.php', { method:'POST', body:fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
        } catch(err) {
            alert('Failed to save: ' + err.message);
            card.dataset.status = oldStatus;
            WorkBoard.init('<?= BASE ?>/api/workboard_api.php');
        }
    });
});

// ── Drag start/end on board ───────────────────
document.getElementById('workBoard').addEventListener('dragstart', e => {
    const card = e.target.closest('.wb-card');
    if (!card) return;
    card.classList.add('wb-dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', card.dataset.id);
});

document.getElementById('workBoard').addEventListener('dragend', e => {
    document.querySelectorAll('.wb-card').forEach(c => c.classList.remove('wb-dragging'));
    document.querySelectorAll('.wb-col').forEach(c => c.classList.remove('wb-drag-over'));
});

// ── Init ─────────────────────────────────────
WorkBoard.init('<?= BASE ?>/api/workboard_api.php');
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
