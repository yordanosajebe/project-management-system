// =============================================
//  projects.js — CRUD connected to backend API
// =============================================

async function loadProjects() {
    const list = document.getElementById('projectList');
    if (!list) return;

    list.innerHTML = '<p style="color:#888">Loading...</p>';

    try {
        const res = await Projects.getAll();
        list.innerHTML = '';

        if (res.data.length === 0) {
            list.innerHTML = '<p style="color:#888">No projects yet. Create one above.</p>';
            return;
        }

        res.data.forEach(p => {
            const progress = p.total_tasks > 0
                ? Math.round((p.done_tasks / p.total_tasks) * 100)
                : 0;

            list.innerHTML += `
                <div class="card task" id="proj-${p.project_id}">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <strong>${p.project_name}</strong>
                            <small style="color:#999; margin-left:8px">${p.client_name || 'No client'}</small>
                        </div>
                        <span class="status ${statusClass(p.status)}">${p.status}</span>
                    </div>

                    <div style="margin:8px 0; font-size:13px; color:#555;">
                        📅 ${p.start_date || '—'} → ${p.end_date || '—'}
                        &nbsp;|&nbsp; 💰 ${p.budget ? '$' + Number(p.budget).toLocaleString() : '—'}
                        &nbsp;|&nbsp; ✅ ${p.done_tasks}/${p.total_tasks} tasks
                    </div>

                    <div class="progress-bar-wrap" style="background:#e5e7eb; border-radius:6px; height:8px; margin-bottom:10px;">
                        <div style="width:${progress}%; background:#10b981; height:8px; border-radius:6px; transition:0.4s;"></div>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button class="btn" style="font-size:12px; padding:6px 10px;"
                            onclick="openEditModal(${p.project_id}, '${escHtml(p.project_name)}', '${p.status}', '${p.start_date || ''}', '${p.end_date || ''}', ${p.budget || 0}, ${p.client_id || 0})">
                            ✏️ Edit
                        </button>
                        <button class="btn" style="font-size:12px; padding:6px 10px; background:#3b82f6;"
                            onclick="window.location.href='/project-management-system/pms/pages/tasks.php?project_id=${p.project_id}'">
                            📋 Tasks
                        </button>
                        <button class="btn" style="font-size:12px; padding:6px 10px; background:#ef4444;"
                            onclick="deleteProject(${p.project_id})">
                            🗑️ Delete
                        </button>
                    </div>
                </div>`;
        });

    } catch (err) {
        list.innerHTML = `<p style="color:red">${err.message}</p>`;
    }
}

async function addProject() {
    const name      = document.getElementById('projectName')?.value.trim();
    const clientId  = document.getElementById('projectClient')?.value || null;
    const startDate = document.getElementById('projectStart')?.value  || null;
    const endDate   = document.getElementById('projectEnd')?.value    || null;
    const budget    = document.getElementById('projectBudget')?.value || null;
    const msgBox    = document.getElementById('projectMsg');

    if (!name) {
        showMsg(msgBox, 'Project name is required', 'red');
        return;
    }

    try {
        await Projects.create({
            project_name: name,
            client_id:    clientId,
            start_date:   startDate,
            end_date:     endDate,
            budget:       budget,
            status:       'planning'
        });

        showMsg(msgBox, 'Project created ✅', 'green');
        clearForm(['projectName', 'projectClient', 'projectStart', 'projectEnd', 'projectBudget']);
        loadProjects();

    } catch (err) {
        showMsg(msgBox, err.message, 'red');
    }
}

async function deleteProject(id) {
    if (!confirm('Delete this project? All its tasks will also be deleted.')) return;

    try {
        await Projects.remove(id);
        document.getElementById(`proj-${id}`)?.remove();
    } catch (err) {
        alert(err.message);
    }
}

// ── Edit modal helpers ───────────────────────
function openEditModal(id, name, status, start, end, budget, clientId) {
    document.getElementById('editProjectId').value     = id;
    document.getElementById('editProjectName').value   = name;
    document.getElementById('editProjectStatus').value = status;
    document.getElementById('editProjectStart').value  = start;
    document.getElementById('editProjectEnd').value    = end;
    document.getElementById('editProjectBudget').value = budget;
    document.getElementById('editProjectClient').value = clientId;
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

async function saveEdit() {
    const id     = document.getElementById('editProjectId').value;
    const msgBox = document.getElementById('editMsg');

    try {
        await Projects.update(id, {
            project_name: document.getElementById('editProjectName').value.trim(),
            status:       document.getElementById('editProjectStatus').value,
            start_date:   document.getElementById('editProjectStart').value  || null,
            end_date:     document.getElementById('editProjectEnd').value    || null,
            budget:       document.getElementById('editProjectBudget').value || null,
            client_id:    document.getElementById('editProjectClient').value || null,
        });

        showMsg(msgBox, 'Project updated ✅', 'green');
        setTimeout(() => { closeEditModal(); loadProjects(); }, 800);

    } catch (err) {
        showMsg(msgBox, err.message, 'red');
    }
}

// ── Utilities ────────────────────────────────
function statusClass(status) {
    const map = { planning: 'pending', active: 'done', on_hold: 'pending', completed: 'done', cancelled: 'pending' };
    return map[status] || 'pending';
}

function escHtml(str) {
    return String(str).replace(/'/g, "\\'");
}

function showMsg(el, text, color) {
    if (!el) return;
    el.style.color   = color;
    el.textContent   = text;
}

function clearForm(ids) {
    ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
}

// ── Populate client dropdown ─────────────────
async function loadClientOptions(selectId) {
    const sel = document.getElementById(selectId);
    if (!sel) return;
    try {
        const res = await Clients.getAll();
        sel.innerHTML = '<option value="">— No client —</option>';
        res.data.forEach(c => {
            sel.innerHTML += `<option value="${c.client_id}">${c.client_name}</option>`;
        });
    } catch (_) {}
}

// Init
loadProjects();
loadClientOptions('projectClient');
loadClientOptions('editProjectClient');
