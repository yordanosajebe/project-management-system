// =============================================
//  tasks.js — CRUD connected to backend API
// =============================================

// Read project_id from URL if coming from projects page
const urlParams   = new URLSearchParams(window.location.search);
const filterProjId = urlParams.get('project_id') || null;

async function loadTasks(search = '') {
    const list = document.getElementById('taskList');
    if (!list) return;

    list.innerHTML = '<p style="color:#888">Loading...</p>';

    try {
        let res;
        if (filterProjId) {
            res = await Tasks.getByProject(filterProjId);
        } else {
            res = await Tasks.getAll();
        }

        list.innerHTML = '';

        const filtered = res.data.filter(t =>
            t.task_name.toLowerCase().includes(search.toLowerCase())
        );

        if (filtered.length === 0) {
            list.innerHTML = '<p style="color:#888">No tasks found.</p>';
            return;
        }

        filtered.forEach(t => {
            list.innerHTML += `
                <div class="task-item" id="task-${t.task_id}">
                    <div>
                        <b>${t.task_name}</b>
                        ${t.project_name ? `<small style="color:#999"> — ${t.project_name}</small>` : ''}
                        <br>
                        <small style="color:#aaa">
                            👤 ${t.assignees || 'Unassigned'}
                            &nbsp;|&nbsp; 📅 ${t.deadline || 'No deadline'}
                        </small>
                    </div>

                    <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                        <button onclick="changeStatus(${t.task_id}, 'todo')"
                            class="btn" style="font-size:11px; padding:4px 8px; background:${t.status==='todo'?'#1e3d59':'#94a3b8'}">
                            To Do
                        </button>
                        <button onclick="changeStatus(${t.task_id}, 'doing')"
                            class="btn" style="font-size:11px; padding:4px 8px; background:${t.status==='doing'?'#3b82f6':'#94a3b8'}">
                            Doing
                        </button>
                        <button onclick="changeStatus(${t.task_id}, 'done')"
                            class="btn" style="font-size:11px; padding:4px 8px; background:${t.status==='done'?'#10b981':'#94a3b8'}">
                            Done
                        </button>
                        <button onclick="deleteTask(${t.task_id})"
                            class="delete-btn">✕</button>
                    </div>
                </div>`;
        });

    } catch (err) {
        list.innerHTML = `<p style="color:red">${err.message}</p>`;
    }
}

async function addTask() {
    const input     = document.getElementById('taskInput');
    const projSel   = document.getElementById('taskProject');
    const deadline  = document.getElementById('taskDeadline');
    const msgBox    = document.getElementById('taskMsg');

    const task_name  = input?.value.trim();
    const project_id = projSel?.value || filterProjId;

    if (!task_name) {
        showTaskMsg('Task name is required', 'red');
        return;
    }
    if (!project_id) {
        showTaskMsg('Please select a project', 'red');
        return;
    }

    try {
        await Tasks.create({
            task_name,
            project_id: parseInt(project_id),
            deadline:   deadline?.value || null,
            status:     'todo',
        });

        if (input)    input.value    = '';
        if (deadline) deadline.value = '';
        showTaskMsg('Task added ✅', 'green');
        loadTasks();

    } catch (err) {
        showTaskMsg(err.message, 'red');
    }
}

async function changeStatus(id, status) {
    try {
        await Tasks.update(id, { status });
        loadTasks(document.getElementById('search')?.value || '');
    } catch (err) {
        alert(err.message);
    }
}

async function deleteTask(id) {
    if (!confirm('Delete this task?')) return;
    try {
        await Tasks.remove(id);
        document.getElementById(`task-${id}`)?.remove();
    } catch (err) {
        alert(err.message);
    }
}

function searchTasks() {
    const value = document.getElementById('search')?.value || '';
    loadTasks(value);
}

function showTaskMsg(text, color) {
    const el = document.getElementById('taskMsg');
    if (!el) return;
    el.style.color = color;
    el.textContent = text;
    setTimeout(() => el.textContent = '', 3000);
}

// Populate project dropdown
async function loadProjectOptions() {
    const sel = document.getElementById('taskProject');
    if (!sel) return;
    try {
        const res = await Projects.getAll();
        sel.innerHTML = '<option value="">— Select project —</option>';
        res.data.forEach(p => {
            const selected = filterProjId && p.project_id == filterProjId ? 'selected' : '';
            sel.innerHTML += `<option value="${p.project_id}" ${selected}>${p.project_name}</option>`;
        });
    } catch (_) {}
}

// Init
loadProjectOptions();
loadTasks();
