<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Project Management</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .projects-header { padding: 60px 0 20px; }
        .projects-header h1 { margin: 0 0 10px; color: #1e3d59; font-size: 36px; }
        .projects-header p { color: #556078; max-width: 760px; margin: 0; }
        .projects-controls { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:18px; margin-top:20px; }
        .search-box { max-width:380px; width:100%; }
        .search-box input { width:100%; padding:12px 14px; border:1px solid #dbe4ee; border-radius:12px; }
        .projects-list { display:grid; grid-template-columns: repeat(2,minmax(240px,1fr)); gap:20px; margin-top:24px; }
        .project-card { background:#ffffff; border-radius:20px; padding:24px; box-shadow:0 10px 28px rgba(20,34,62,0.08); display:flex; flex-direction:column; gap:14px; }
        .project-card h3 { margin:0; color:#102a43; }
        .project-card p { margin:0; color:#64748b; line-height:1.7; }
        .card-row { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .badge { display:inline-flex; align-items:center; justify-content:center; padding:6px 12px; border-radius:999px; font-size:12px; font-weight:700; text-transform:capitalize; }
        .badge.active { background:#d1fae5; color:#065f46; }
        .badge.completed { background:#dbeafe; color:#1e40af; }
        .badge.planning { background:#f8fafc; color:#475569; }
        .badge.on_hold { background:#fef3c7; color:#92400e; }
        .badge.cancelled { background:#fee2e2; color:#991b1b; }
        .card-footer a { display:inline-flex; align-items:center; justify-content:center; padding:12px 18px; border-radius:12px; text-decoration:none; background:#1e3d59; color:#fff; }
        @media (max-width: 1024px) { .projects-list { grid-template-columns:1fr; } }
    </style>
</head>
<body>
    <div id="header"></div>
    <section class="container projects-header">
        <h1>Projects</h1>
        <p>Browse your live project portfolio, review task progress, and keep teams aligned from the main product pages.</p>
        <div class="projects-controls">
            <div class="search-box">
                <input id="projectSearch" type="search" placeholder="Search projects..." aria-label="Search projects">
            </div>
            <div class="card-footer" style="margin:0;">
                <a href="/project-management-system/pages/task-management.php">Task Board</a>
                <a href="/project-management-system/pages/team-collaboration.php">Team Hub</a>
            </div>
        </div>
    </section>
    <section class="container projects-list" id="projectsGrid"></section>
    <div id="footer"></div>
    <script>
        fetch("../components/header.html")
            .then(res => res.text())
            .then(data => document.getElementById("header").innerHTML = data);
        fetch("../components/footer.html")
            .then(res => res.text())
            .then(data => document.getElementById("footer").innerHTML = data);

        const projectsGrid = document.getElementById('projectsGrid');
        const projectSearch = document.getElementById('projectSearch');
        let allProjects = [];
        let allTasks = [];

        function createBadge(status) {
            const normalizedStatus = (status || 'planning').replace(/\s+/g, '_');
            const badge = document.createElement('span');
            badge.className = `badge ${normalizedStatus}`;
            badge.textContent = (status || 'planning').replace(/_/g, ' ');
            return badge;
        }

        function renderProjects() {
            const query = projectSearch.value.trim().toLowerCase();
            const filtered = allProjects.filter(project => project.project_name.toLowerCase().includes(query));
            if (!filtered.length) {
                projectsGrid.innerHTML = '<p style="color:#64748b;">No projects match your search.</p>';
                return;
            }
            projectsGrid.innerHTML = filtered.map(project => {
                const projectTasks = allTasks.filter(task => task.project_id == project.project_id);
                const doneCount = projectTasks.filter(task => task.status === 'done').length;
                const totalCount = projectTasks.length;
                const progress = totalCount ? `${Math.round(doneCount / totalCount * 100)}%` : '0%';
                return `
                    <div class="project-card">
                        <div class="card-row">
                            <h3>${project.project_name}</h3>
                            ${createBadge(project.status).outerHTML}
                        </div>
                        <p>${project.description || 'No description available.'}</p>
                        <div class="card-row">
                            <span>${totalCount} task${totalCount === 1 ? '' : 's'}</span>
                            <span>${progress} complete</span>
                        </div>
                        <a href="/project-management-system/pms/pages/projects.php" aria-label="Open projects in PMS">Manage in PMS</a>
                    </div>
                `;
            }).join('');
        }

        async function loadProjects() {
            try {
                const res = await fetch('/project-management-system/pms/api/tasks.php');
                const data = await res.json();
                allProjects = data.projects || [];
                allTasks = data.tasks || [];
                renderProjects();
            } catch (error) {
                projectsGrid.innerHTML = '<p style="color:#ef4444;">Unable to load project data. Please ensure the PMS backend is available.</p>';
            }
        }

        projectSearch.addEventListener('input', renderProjects);
        loadProjects();
    </script>
</body>
</html>
