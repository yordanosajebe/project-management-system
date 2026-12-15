<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Task Management - PMS</title>

<link rel="stylesheet" href="../css/style.css">

<style>

/* =========================
   PAGE HEADER
========================= */
.page-header {
    padding: 60px 0 20px;
    text-align: center;
}

.page-header h1 {
    font-size: 38px;
    color: #1e3d59;
    font-weight: 700;
}

.page-header p {
    color: #666;
    margin-top: 10px;
    font-size: 16px;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
}

/* =========================
   TASK SECTION WRAPPER
========================= */
.task-section {
    padding: 40px 0 80px;
}

/* =========================
   TASK CARD DESIGN
========================= */
.task-card {
    background: #ffffff;
    padding: 18px 20px;
    border-radius: 14px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.08);
    margin-bottom: 15px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.task-card:hover {
    transform: translateY(-4px);
    border-left-color: #1e3d59;
}

/* =========================
   TASK INFO
========================= */
.task-info h3 {
    margin-bottom: 5px;
    color: #1e3d59;
    font-size: 18px;
}

.task-info p {
    font-size: 14px;
    color: #666;
}

/* =========================
   STATUS BADGES
========================= */
.badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    color: white;
    white-space: nowrap;
}

/* STATUS COLORS */
.pending {
    background: #f59e0b;
}

.completed {
    background: #10b981;
}

.inprogress {
    background: #3b82f6;
}

/* =========================
   ACTION AREA
========================= */
.task-controls {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
}

.task-controls .search-box,
.task-controls .status-filter {
    flex: 1;
    min-width: 220px;
}

.task-controls input,
.task-controls select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dbe4ee;
    border-radius: 12px;
    font-size: 14px;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 14px;
    border-radius: 999px;
    background: #eef2ff;
    color: #1e3d59;
    font-weight: 600;
    min-width: 150px;
    text-align: center;
}

.task-actions {
    margin-top: 30px;
    text-align: right;
}

.task-actions button,
.task-actions a {
    background: #1e3d59;
    color: white;
    border: none;
    padding: 10px 14px;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
    text-decoration: none;
    display: inline-block;
}

.task-actions button:hover,
.task-actions a:hover {
    background: #16324a;
    transform: translateY(-2px);
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 768px) {
    .task-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .page-header h1 {
        font-size: 28px;
    }
}

</style>

</head>

<body>

<!-- HEADER -->
<div id="header"></div>

<!-- =========================
     PAGE HEADER
========================= -->
<section class="container page-header">
    <h1>Task Management</h1>
    <p>
        Organize, assign, and track your project tasks efficiently with real-time progress visibility.
    </p>
</section>

<!-- =========================
     TASK LIST
========================= -->
<section class="container task-section">
    <div class="task-controls">
        <div class="search-box">
            <input id="taskSearch" type="search" placeholder="Search tasks, projects, assignees...">
        </div>
        <div class="status-filter">
            <select id="taskStatus">
                <option value="">All statuses</option>
                <option value="todo">To Do</option>
                <option value="in_progress">In Progress</option>
                <option value="done">Done</option>
            </select>
        </div>
        <div class="status-pill" id="taskRefreshStatus">Live syncing</div>
    </div>

    <div id="taskList"></div>

    <div class="task-actions">
        <a href="/project-management-system/pms/pages/add_task.php">+ Add New Task</a>
        <a href="/project-management-system/pms/pages/tasks.php">Open Tasks in PMS</a>
    </div>
</section>

<!-- FOOTER -->
<div id="footer"></div>

<!-- =========================
     HEADER + FOOTER LOADER
========================= -->
<script>
fetch("../components/header.html")
.then(res => res.text())
.then(data => document.getElementById("header").innerHTML = data);

fetch("../components/footer.html")
.then(res => res.text())
.then(data => document.getElementById("footer").innerHTML = data);

const taskList = document.getElementById('taskList');
const taskSearch = document.getElementById('taskSearch');
const taskStatus = document.getElementById('taskStatus');
const taskRefreshStatus = document.getElementById('taskRefreshStatus');
let taskRefreshInterval;

function getBadgeClass(status) {
    return status === 'done' ? 'completed' : status === 'in_progress' ? 'inprogress' : 'pending';
}

function renderTasks(tasks) {
    if (!tasks.length) {
        taskList.innerHTML = '<div class="task-card" style="justify-content:center;"><div class="task-info"><h3>No tasks found</h3><p>Try a different keyword or status filter.</p></div></div>';
        return;
    }

    taskList.innerHTML = tasks.map(task => {
        const status = task.status || 'todo';
        const badgeClass = getBadgeClass(status);
        const assigned = task.assigned_name ? ` • Assigned to ${task.assigned_name}` : '';
        const project = task.project_name ? ` • ${task.project_name}` : '';
        const description = task.description || 'No description available.';

        return `
            <div class="task-card">
                <div class="task-info">
                    <h3>${task.task_name}</h3>
                    <p>${description}</p>
                    <p style="color:#64748b; font-size:13px; margin-top:8px;">Priority: ${task.priority || 'medium'}${project}${assigned}</p>
                </div>
                <span class="badge ${badgeClass}">${status.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}</span>
            </div>
        `;
    }).join('');
}

async function loadTasks() {
    const q = taskSearch.value.trim();
    const status = taskStatus.value;
    const query = new URLSearchParams();
    if (q) query.set('q', q);
    if (status) query.set('status', status);

    try {
        const res = await fetch(`/project-management-system/pms/api/tasks.php?${query.toString()}`);
        const data = await res.json();
        taskRefreshStatus.textContent = `Live updated ${new Date().toLocaleTimeString()}`;
        if (res.ok && Array.isArray(data.tasks)) {
            renderTasks(data.tasks);
        } else {
            taskList.innerHTML = '<div class="task-card" style="justify-content:center;"><div class="task-info"><h3>Error loading tasks</h3><p>Please open the PMS backend or check the database.</p></div></div>';
        }
    } catch (error) {
        taskList.innerHTML = '<div class="task-card" style="justify-content:center;"><div class="task-info"><h3>Unable to load tasks</h3><p>Check that the PMS database is running and accessible.</p></div></div>';
    }
}

taskSearch.addEventListener('input', debounce(loadTasks, 250));
taskStatus.addEventListener('change', loadTasks);

taskRefreshInterval = setInterval(loadTasks, 25000);

function debounce(fn, delay) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

loadTasks();
</script>

</body>
</html>