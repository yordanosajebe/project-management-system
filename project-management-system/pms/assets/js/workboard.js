/**
 * workboard.js — Work Board AJAX + Drag & Drop logic
 */

const WorkBoard = (() => {

    let API_URL   = '';
    let draggedId = null;
    let draggedEl = null;

    // ── Init ──────────────────────────────────
    function init(apiUrl) {
        API_URL = apiUrl;
        loadTasks();
        bindModalEvents();
    }

    // ── Load all tasks from server ────────────
    async function loadTasks() {
        setLoading(true);
        try {
            const res  = await fetch(`${API_URL}?action=get_tasks`);
            const data = await res.json();
            if (!data.success) throw new Error(data.message);

            renderAll(data.tasks);
        } catch (e) {
            showToast('Failed to load tasks: ' + e.message, 'error');
        } finally {
            setLoading(false);
        }
    }

    // ── Render all columns ────────────────────
    function renderAll(grouped) {
        ['todo', 'doing', 'done'].forEach(status => {
            const col = document.getElementById(`col-${status}`);
            if (!col) return;
            // Clear existing cards (keep header)
            col.querySelectorAll('.wb-card').forEach(c => c.remove());
            col.querySelector('.wb-empty')?.remove();

            const tasks = grouped[status] || [];
            if (tasks.length === 0) {
                col.insertAdjacentHTML('beforeend', emptyState(status));
            } else {
                tasks.forEach(t => col.insertAdjacentHTML('beforeend', buildCard(t)));
            }
            updateCount(status, tasks.length);
        });
    }

    // ── Build a single card HTML ──────────────
    function buildCard(task) {
        const isDone = task.status === 'done';
        const desc   = task.description
            ? `<div class="wb-card-desc">${esc(task.description)}</div>`
            : '';
        return `
        <div class="wb-card wb-card-${task.priority} ${isDone ? 'wb-done' : ''}"
             id="wbcard-${task.id}"
             data-id="${task.id}"
             data-status="${task.status}"
             draggable="true">
            <div class="wb-card-header">
                <span class="wb-priority-dot wb-dot-${task.priority}" title="${task.priority} priority"></span>
                <div class="wb-card-title">${esc(task.title)}</div>
                <div class="wb-card-actions">
                    <button class="wb-action-btn" onclick="WorkBoard.openEdit(${task.id})" title="Edit">✏️</button>
                    <button class="wb-action-btn wb-delete-btn" onclick="WorkBoard.confirmDelete(${task.id})" title="Delete">🗑️</button>
                </div>
            </div>
            ${desc}
            <div class="wb-card-footer">
                <span class="wb-badge wb-badge-${task.priority}">${task.priority}</span>
                <span class="wb-card-date">${task.created_fmt}</span>
            </div>
        </div>`;
    }

    // ── Empty state ───────────────────────────
    function emptyState(status) {
        const msgs = {
            todo:  'No tasks yet — add one!',
            doing: 'Nothing in progress',
            done:  'No completed tasks yet',
        };
        return `<div class="wb-empty"><span>📭</span><p>${msgs[status]}</p></div>`;
    }

    // ── Update column count badge ─────────────
    function updateCount(status, n) {
        const el = document.getElementById(`count-${status}`);
        if (el) el.textContent = n;
    }

    // ── Recalculate counts from DOM ───────────
    function recountAll() {
        ['todo', 'doing', 'done'].forEach(status => {
            const col = document.getElementById(`col-${status}`);
            if (!col) return;
            const n = col.querySelectorAll('.wb-card').length;
            updateCount(status, n);
            // Show/hide empty state
            col.querySelector('.wb-empty')?.remove();
            if (n === 0) col.insertAdjacentHTML('beforeend', emptyState(status));
        });
    }

    // ══════════════════════════════════════════
    //  DRAG & DROP
    // ══════════════════════════════════════════

    // Called from HTML via event delegation
    function onDragStart(e) {
        const card = e.target.closest('.wb-card');
        if (!card) return;
        draggedId = parseInt(card.dataset.id);
        draggedEl = card;
        card.classList.add('wb-dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', draggedId);
    }

    function onDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        const col = e.currentTarget;
        col.classList.add('wb-drag-over');

        // Visual insertion point
        const afterEl = getDragAfterElement(col, e.clientY);
        if (afterEl) {
            col.insertBefore(draggedEl, afterEl);
        } else {
            col.appendChild(draggedEl);
        }
    }

    function onDragLeave(e) {
        e.currentTarget.classList.remove('wb-drag-over');
    }

    async function onDrop(e) {
        e.preventDefault();
        const col       = e.currentTarget;
        const newStatus = col.dataset.status;
        col.classList.remove('wb-drag-over');

        if (!draggedId || !newStatus) return;

        const oldStatus = draggedEl?.dataset.status;
        if (oldStatus === newStatus) {
            cleanup();
            return;
        }

        // Optimistic UI update
        if (draggedEl) {
            draggedEl.dataset.status = newStatus;
            draggedEl.classList.toggle('wb-done', newStatus === 'done');
            const title = draggedEl.querySelector('.wb-card-title');
            if (title) title.style.textDecoration = newStatus === 'done' ? 'line-through' : '';
        }
        recountAll();

        // Persist to server
        try {
            const fd = new FormData();
            fd.append('action', 'update_status');
            fd.append('id',     draggedId);
            fd.append('status', newStatus);

            const res  = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            showToast('Moved to ' + colLabel(newStatus), 'success');
        } catch (err) {
            showToast('Failed to save: ' + err.message, 'error');
            // Revert
            loadTasks();
        }

        cleanup();
    }

    function onDragEnd() {
        document.querySelectorAll('.wb-card').forEach(c => c.classList.remove('wb-dragging'));
        document.querySelectorAll('.wb-col').forEach(c => c.classList.remove('wb-drag-over'));
        draggedId = null;
        draggedEl = null;
    }

    // Find element to insert before based on Y position
    function getDragAfterElement(col, y) {
        const cards = [...col.querySelectorAll('.wb-card:not(.wb-dragging)')];
        return cards.reduce((closest, child) => {
            const box    = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset, element: child };
            }
            return closest;
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function cleanup() {
        draggedId = null;
        draggedEl = null;
    }

    // ══════════════════════════════════════════
    //  ADD TASK MODAL
    // ══════════════════════════════════════════

    function bindModalEvents() {
        // Close on backdrop click
        document.getElementById('wbModal')?.addEventListener('click', e => {
            if (e.target.id === 'wbModal') closeModal();
        });
        // Close on Escape
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeModal();
        });
    }

    function openAdd(defaultStatus = 'todo') {
        const modal = document.getElementById('wbModal');
        if (!modal) return;
        modal.dataset.mode = 'add';
        document.getElementById('wbModalTitle').textContent  = '➕ Add Task';
        document.getElementById('wbTaskId').value            = '';
        document.getElementById('wbTaskTitle').value         = '';
        document.getElementById('wbTaskDesc').value          = '';
        document.getElementById('wbTaskPriority').value      = 'medium';
        document.getElementById('wbTaskStatus').value        = defaultStatus;
        document.getElementById('wbTaskTitle').focus();
        modal.classList.add('open');
    }

    function openEdit(id) {
        const card = document.getElementById(`wbcard-${id}`);
        if (!card) return;
        const title    = card.querySelector('.wb-card-title')?.textContent || '';
        const desc     = card.querySelector('.wb-card-desc')?.textContent  || '';
        const priority = card.dataset.priority || 'medium';
        const status   = card.dataset.status   || 'todo';

        const modal = document.getElementById('wbModal');
        modal.dataset.mode = 'edit';
        document.getElementById('wbModalTitle').textContent  = '✏️ Edit Task';
        document.getElementById('wbTaskId').value            = id;
        document.getElementById('wbTaskTitle').value         = title;
        document.getElementById('wbTaskDesc').value          = desc;
        document.getElementById('wbTaskPriority').value      = priority;
        document.getElementById('wbTaskStatus').value        = status;
        document.getElementById('wbTaskTitle').focus();
        modal.classList.add('open');
    }

    function closeModal() {
        document.getElementById('wbModal')?.classList.remove('open');
    }

    async function saveTask() {
        const modal    = document.getElementById('wbModal');
        const mode     = modal.dataset.mode;
        const id       = document.getElementById('wbTaskId').value;
        const title    = document.getElementById('wbTaskTitle').value.trim();
        const desc     = document.getElementById('wbTaskDesc').value.trim();
        const priority = document.getElementById('wbTaskPriority').value;
        const status   = document.getElementById('wbTaskStatus').value;

        if (!title) {
            document.getElementById('wbTaskTitle').classList.add('wb-input-error');
            document.getElementById('wbTaskTitle').focus();
            return;
        }
        document.getElementById('wbTaskTitle').classList.remove('wb-input-error');

        const saveBtn = document.getElementById('wbSaveBtn');
        saveBtn.disabled    = true;
        saveBtn.textContent = 'Saving…';

        try {
            const fd = new FormData();
            fd.append('title',       title);
            fd.append('description', desc);
            fd.append('priority',    priority);
            fd.append('status',      status);

            if (mode === 'edit') {
                fd.append('action', 'update_task');
                fd.append('id',     id);
            } else {
                fd.append('action', 'add_task');
            }

            const res  = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);

            closeModal();

            if (mode === 'add') {
                // Inject new card into correct column
                const col = document.getElementById(`col-${status}`);
                if (col) {
                    col.querySelector('.wb-empty')?.remove();
                    col.insertAdjacentHTML('beforeend', buildCard(data.task));
                    bindCardDrag(document.getElementById(`wbcard-${data.task.id}`));
                    recountAll();
                    // Animate in
                    const newCard = document.getElementById(`wbcard-${data.task.id}`);
                    newCard?.classList.add('wb-card-new');
                    setTimeout(() => newCard?.classList.remove('wb-card-new'), 600);
                }
                showToast('Task added!', 'success');
            } else {
                // Update existing card in DOM
                const card = document.getElementById(`wbcard-${id}`);
                if (card) {
                    card.querySelector('.wb-card-title').textContent = title;
                    const descEl = card.querySelector('.wb-card-desc');
                    if (desc) {
                        if (descEl) descEl.textContent = desc;
                        else card.querySelector('.wb-card-header').insertAdjacentHTML(
                            'afterend', `<div class="wb-card-desc">${esc(desc)}</div>`
                        );
                    } else if (descEl) descEl.remove();
                    card.className = card.className.replace(/wb-card-(low|medium|high)/, `wb-card-${priority}`);
                    card.querySelector('.wb-priority-dot').className = `wb-priority-dot wb-dot-${priority}`;
                    card.querySelector('.wb-badge').className        = `wb-badge wb-badge-${priority}`;
                    card.querySelector('.wb-badge').textContent      = priority;
                    card.dataset.priority = priority;

                    // If status changed, move card
                    if (card.dataset.status !== status) {
                        card.dataset.status = status;
                        const newCol = document.getElementById(`col-${status}`);
                        if (newCol) {
                            newCol.querySelector('.wb-empty')?.remove();
                            newCol.appendChild(card);
                        }
                        recountAll();
                    }
                }
                showToast('Task updated!', 'success');
            }
        } catch (err) {
            showToast('Error: ' + err.message, 'error');
        } finally {
            saveBtn.disabled    = false;
            saveBtn.textContent = 'Save Task';
        }
    }

    // ══════════════════════════════════════════
    //  DELETE
    // ══════════════════════════════════════════

    function confirmDelete(id) {
        const card  = document.getElementById(`wbcard-${id}`);
        const title = card?.querySelector('.wb-card-title')?.textContent || 'this task';
        if (!confirm(`Delete "${title}"?`)) return;
        doDelete(id);
    }

    async function doDelete(id) {
        const card = document.getElementById(`wbcard-${id}`);
        if (card) {
            card.style.transition = 'opacity .3s, transform .3s';
            card.style.opacity    = '0';
            card.style.transform  = 'scale(0.9)';
        }

        try {
            const fd = new FormData();
            fd.append('action', 'delete_task');
            fd.append('id',     id);

            const res  = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);

            setTimeout(() => {
                card?.remove();
                recountAll();
            }, 300);
            showToast('Task deleted.', 'success');
        } catch (err) {
            if (card) { card.style.opacity = '1'; card.style.transform = ''; }
            showToast('Delete failed: ' + err.message, 'error');
        }
    }

    // ══════════════════════════════════════════
    //  DRAG BINDING (for dynamically added cards)
    // ══════════════════════════════════════════

    function bindCardDrag(card) {
        if (!card) return;
        card.addEventListener('dragstart', onDragStart);
        card.addEventListener('dragend',   onDragEnd);
    }

    // Bind drag events to all columns (called once on init)
    function bindColumns() {
        document.querySelectorAll('.wb-col').forEach(col => {
            col.addEventListener('dragover',  onDragOver);
            col.addEventListener('dragleave', onDragLeave);
            col.addEventListener('drop',      onDrop);
        });
        // Delegate dragstart/dragend to board container
        const board = document.getElementById('workBoard');
        if (board) {
            board.addEventListener('dragstart', onDragStart);
            board.addEventListener('dragend',   onDragEnd);
        }
    }

    // ══════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════

    function setLoading(on) {
        const el = document.getElementById('wbLoading');
        if (el) el.style.display = on ? 'flex' : 'none';
        const board = document.getElementById('workBoard');
        if (board) board.style.opacity = on ? '0.4' : '1';
    }

    function colLabel(status) {
        return { todo: 'To Do', doing: 'Doing', done: 'Done' }[status] || status;
    }

    function esc(str) {
        return String(str)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function showToast(msg, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = `toast ${type === 'error' ? 'error' : ''}`;
        toast.textContent = msg;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 3500);
    }

    // ── Public API ────────────────────────────
    return {
        init,
        bindColumns,
        openAdd,
        openEdit,
        closeModal,
        saveTask,
        confirmDelete,
    };

})();
