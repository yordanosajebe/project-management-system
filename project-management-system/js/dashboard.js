// =============================================
//  dashboard.js — Loads real stats from backend
// =============================================

async function loadDashboard() {
    try {
        const res  = await Dashboard.getStats();
        const data = res.data;

        // ── Stat cards ───────────────────────
        setCard('statProjects',   data.totals.projects);
        setCard('statTasks',      data.totals.tasks);
        setCard('statEmployees',  data.totals.employees);
        setCard('statCompleted',  data.tasks_by_status.done);

        // ── Chart ────────────────────────────
        const ctx = document.getElementById('taskChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['To Do', 'Doing', 'Done'],
                    datasets: [{
                        data: [
                            data.tasks_by_status.todo,
                            data.tasks_by_status.doing,
                            data.tasks_by_status.done,
                        ],
                        backgroundColor: ['#f59e0b', '#3b82f6', '#10b981'],
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }

        // ── Recent tasks list ─────────────────
        const taskList = document.getElementById('recentTaskList');
        if (taskList) {
            taskList.innerHTML = '';
            if (data.recent_tasks.length === 0) {
                taskList.innerHTML = '<p style="color:#888">No tasks yet.</p>';
            } else {
                data.recent_tasks.forEach(t => {
                    const statusClass = t.status === 'done' ? 'done' : 'pending';
                    taskList.innerHTML += `
                        <div class="task-item">
                            <span>${t.task_name} <small style="color:#999">— ${t.project_name || 'No project'}</small></span>
                            <span class="status ${statusClass}">${t.status}</span>
                        </div>`;
                });
            }
        }

        // ── Recent projects list ──────────────
        const projList = document.getElementById('recentProjectList');
        if (projList) {
            projList.innerHTML = '';
            data.recent_projects.forEach(p => {
                projList.innerHTML += `
                    <div class="task-item">
                        <span>${p.project_name} <small style="color:#999">— ${p.client_name || 'No client'}</small></span>
                        <span class="status ${p.status === 'completed' ? 'done' : 'pending'}">${p.status}</span>
                    </div>`;
            });
        }

    } catch (err) {
        console.error('Dashboard error:', err.message);
    }
}

function setCard(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value ?? 0;
}

loadDashboard();
