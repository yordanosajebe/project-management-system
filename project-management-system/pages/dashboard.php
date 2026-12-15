<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Project Management</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-header { padding: 60px 0 20px; }
        .dashboard-header h1 { margin: 0 0 10px; color: #1e3d59; font-size: 36px; }
        .dashboard-header p { color: #556078; max-width: 760px; margin: 0; }
        .overview-grid { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 20px; margin-top: 28px; }
        .overview-card { background: #ffffff; border-radius: 20px; padding: 24px; box-shadow: 0 10px 28px rgba(20,34,62,0.08); }
        .overview-card h2 { font-size: 34px; margin: 0 0 10px; color: #0f172a; }
        .overview-card p { margin: 0; color: #475569; font-size: 14px; }
        .section-grid { display: grid; grid-template-columns: 1.4fr 0.85fr; gap: 24px; margin-top: 32px; }
        .section-card { background:#ffffff; border-radius:20px; padding:24px; box-shadow:0 10px 28px rgba(20,34,62,0.08); }
        .section-card h3 { margin-top:0; color:#1e3d59; }
        .project-row, .task-row { display:grid; grid-template-columns:1fr auto; gap:12px; align-items:center; padding:14px 0; border-bottom:1px solid #e2e8f0; }
        .project-row:last-child, .task-row:last-child { border-bottom:none; }
        .row-title { font-weight:700; color:#102a43; }
        .badge { display:inline-flex; align-items:center; justify-content:center; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:700; text-transform:capitalize; }
        .badge.active { background:#d1fae5; color:#065f46; }
        .badge.completed { background:#dbeafe; color:#1e40af; }
        .badge.planning { background:#f8fafc; color:#475569; }
        .badge.on_hold { background:#fef3c7; color:#92400e; }
        .badge.cancelled { background:#fee2e2; color:#991b1b; }
        .card-footer { display:flex; gap:12px; flex-wrap:wrap; margin-top:18px; }
        .card-footer a { display:inline-flex; align-items:center; justify-content:center; min-width:180px; padding:12px 18px; border-radius:12px; text-decoration:none; background:#1e3d59; color:#fff; }
        @media (max-width: 1024px) { .overview-grid { grid-template-columns: repeat(2, minmax(180px, 1fr)); } .section-grid { grid-template-columns:1fr; } }
        @media (max-width: 640px) { .overview-grid { grid-template-columns:1fr; } }
    </style>
</head>
<body>
    <div id="header"></div>
    <section class="container dashboard-header">
        <h1>Project Management Dashboard</h1>
        <p>Access your live project summary, task performance, and team collaboration metrics from the main product pages.</p>
        <div class="overview-grid" id="overviewGrid"></div>
    </section>
    <section class="container section-grid">
        <div class="section-card">
            <h3>Active Projects</h3>
            <div id="projectList"></div>
        </div>
        <div class="section-card">
            <h3>Team Snapshot</h3>
            <div id="teamSummary"></div>
        </div>
    </section>
    <section class="container section-card" style="margin-top:24px;">
        <h3>Recent Tasks</h3>
        <div id="taskList"></div>
        <div class="card-footer">
            <a href="/project-management-system/pages/task-management.php">Open Task Management</a>
            <a href="/project-management-system/pages/team-collaboration.php">Open Team Collaboration</a>
        </div>
    </section>
    <div id="footer"></div>
    <script>
        fetch("../components/header.html")
            .then(res => res.text())
            .then(data => document.getElementById("header").innerHTML = data);
        fetch("../components/footer.html")
            .then(res => res.text())
            .then(data => document.getElementById("footer").innerHTML = data);

        const overviewGrid = document.getElementById('overviewGrid');
        const projectList = document.getElementById('projectList');
        const teamSummary = document.getElementById('teamSummary');
        const taskList = document.getElementById('taskList');

        function createBadge(status) {
            const normalizedStatus = (status || 'planning').replace(/\s+/g, '_');
            const badge = document.createElement('span');
            badge.className = `badge ${normalizedStatus}`;
            badge.textContent = (status || 'planning').replace(/_/g, ' ');
            return badge;
        }

        function renderOverview(data) {
            overviewGrid.innerHTML = '';
            const cards = [
                { label: 'Total Projects', value: data.projects.length },
                { label: 'Active Projects', value: data.projects.filter(p => p.status === 'active').length },
                { label: 'Total Tasks', value: data.tasks.length },
                { label: 'Team Members', value: data.team.length }
            ];
            cards.forEach(card => {
                const node = document.createElement('div');
                node.className = 'overview-card';
                node.innerHTML = `<h2>${card.value}</h2><p>${card.label}</p>`;
                overviewGrid.appendChild(node);
            });
        }

        function renderProjects(data) {
            if (!data.projects.length) {
                projectList.innerHTML = '<p style="color:#64748b;">No projects found.</p>';
                return;
            }
            const grouped = data.projects.map(project => {
                const tasks = data.tasks.filter(task => task.project_id == project.project_id);
                return { ...project, taskCount: tasks.length };
            });
            projectList.innerHTML = grouped.map(project => `
                <div class="project-row">
                    <div>
                        <div class="row-title">${project.project_name}</div>
                        <p style="margin:6px 0 0; color:#64748b; font-size:13px;">${project.taskCount} task${project.taskCount === 1 ? '' : 's'}</p>
                    </div>
                    <div>${createBadge(project.status).outerHTML}</div>
                </div>
            `).join('');
        }

        function renderTeam(data) {
            if (!data.team.length) {
                teamSummary.innerHTML = '<p style="color:#64748b;">No team data available.</p>';
                return;
            }
            const totalMembers = data.team.length;
            const managers = data.team.filter(member => member.role && member.role.toLowerCase().includes('manager')).length;
            const engineering = data.team.filter(member => member.dept_name && member.dept_name.toLowerCase().includes('engineer')).length;
            teamSummary.innerHTML = `
                <div class="project-row"><div class="row-title">${totalMembers} members</div><div></div></div>
                <div class="project-row"><div class="row-title">${managers} managers</div><div></div></div>
                <div class="project-row"><div class="row-title">${engineering} engineering</div><div></div></div>
                <p style="margin-top:14px; color:#64748b;">Team data is synced from the PMS backend for live collaboration.</p>
            `;
        }

        function renderTasks(data) {
            if (!data.tasks.length) {
                taskList.innerHTML = '<p style="color:#64748b;">No recent tasks to show.</p>';
                return;
            }
            taskList.innerHTML = data.tasks.slice(0, 5).map(task => `
                <div class="task-row">
                    <div>
                        <div class="row-title">${task.task_name}</div>
                        <p style="margin:6px 0 0; color:#64748b; font-size:13px;">${task.project_name || 'No project'} • ${task.assigned_name || 'Unassigned'}</p>
                    </div>
                    <div>${createBadge(task.status)}</div>
                </div>
            `).join('');
        }

        async function loadDashboard() {
            try {
                const [taskRes, teamRes] = await Promise.all([
                    fetch('/project-management-system/pms/api/tasks.php'),
                    fetch('/project-management-system/pms/api/team.php')
                ]);
                const tasksJson = await taskRes.json();
                const teamJson = await teamRes.json();
                const data = {
                    tasks: tasksJson.tasks || [],
                    projects: tasksJson.projects || [],
                    team: teamJson.team || []
                };
                renderOverview(data);
                renderProjects(data);
                renderTeam(data);
                renderTasks(data);
            } catch (error) {
                overviewGrid.innerHTML = '<p style="color:#ef4444;">Unable to load dashboard data. Check the PMS backend.</p>';
                projectList.innerHTML = '';
                teamSummary.innerHTML = '';
                taskList.innerHTML = '';
            }
        }

        loadDashboard();
    </script>
</body>
</html>
