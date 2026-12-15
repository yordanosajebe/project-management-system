<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Team Collaboration - PMS</title>

<link rel="stylesheet" href="../css/style.css">

<style>
.page-header {
    padding: 60px 0 10px;
}
.page-header h1 {
    font-size: 36px;
    color: #1e3d59;
}
.page-header p {
    color: #555;
    margin-top: 10px;
    font-size: 16px;
    max-width: 820px;
}
.team-section {
    padding: 40px 0 80px;
}
.team-grid {
    display: grid;
    grid-template-columns: 1.7fr 0.9fr;
    gap: 24px;
}
.team-list {
    display: grid;
    gap: 20px;
}
.team-controls {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
}
.team-search {
    width: 100%;
    max-width: 420px;
}
.team-search input {
    width: 100%;
    padding: 14px 16px;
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
.team-widget {
    background: white;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
}
.team-widget h3 {
    margin-bottom: 16px;
    font-size: 20px;
    color: #1e3d59;
}
.team-widget p {
    color: #556078;
    line-height: 1.7;
    margin-bottom: 18px;
}
.team-card {
    background: white;
    padding: 22px;
    border-radius: 18px;
    display: grid;
    grid-template-columns: 72px 1fr;
    gap: 18px;
    align-items: center;
    box-shadow: 0 6px 20px rgba(0,0,0,0.05);
    cursor: pointer;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.team-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.12);
}
.team-card img {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #1e3d59;
}
.team-card-body {
    display: grid;
    gap: 8px;
}
.team-card-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.team-card-title h3 {
    margin: 0;
    font-size: 18px;
    color: #1e3d59;
}
.badge {
    background: #e2e8f0;
    color: #1e3d59;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
}
.team-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    color: #556078;
    font-size: 13px;
}
.team-card-meta span {
    display: inline-flex;
    gap: 6px;
    align-items: center;
}
.team-card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.project-list {
    color: #475569;
    font-size: 13px;
    line-height: 1.6;
}
.team-card-footer {
    font-size: 13px;
    color: #64748b;
}
.popup-card {
    max-width: 420px;
    width: 100%;
    text-align: left;
}
.popup-card h2 {
    margin: 0 0 8px;
    color: #1e3d59;
}
.popup-card p {
    color: #475569;
    margin: 6px 0;
}
.info-row {
    display: grid;
    gap: 8px;
    margin: 18px 0;
}
.info-row span {
    display: flex;
    justify-content: space-between;
    color: #334155;
}
.popup-card button {
    width: 100%;
    padding: 12px 0;
    border: none;
    border-radius: 10px;
    background: #1e3d59;
    color: white;
    font-weight: 600;
    cursor: pointer;
}
@media (max-width: 980px) {
    .team-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 640px) {
    .team-card {
        grid-template-columns: 1fr;
        text-align: left;
    }
    .team-card img {
        margin: 0 auto;
    }
}
</style>

</head>

<body>

<!-- HEADER -->
<div id="header"></div>

<!-- PAGE HEADER -->
<section class="container page-header">
    <h1>Team Collaboration</h1>
    <p>Work together with your team in real-time and boost productivity.</p>
</section>

<!-- TEAM MEMBERS -->
<section class="container team-section">
    <div class="team-grid">
        <div>
            <div class="team-controls">
                <div>
                    <h2 style="margin:0; color:#1e3d59; font-size:26px;">Live Team Board</h2>
                    <p style="margin:8px 0 0; color:#64748b; max-width:560px;">Browse your working team, see assignments, and open individual profiles for collaboration details.</p>
                </div>
                <div class="team-search">
                    <input id="memberSearch" type="search" placeholder="Search team members..." aria-label="Search team members">
                </div>
                <div class="status-pill" id="teamRefreshStatus">Live syncing</div>
            </div>
            <div class="team-list" id="teamList"></div>
        </div>
        <aside class="team-widget">
            <h3>Team Collaboration Hub</h3>
            <p>Use the team panel to explore members, see current projects, and jump into messaging or task boards in the PMS backend.</p>
            <div style="display:grid; gap:14px; margin-top:20px;">
                <a href="/project-management-system/pms/pages/team_members.php" class="btn btn-primary" style="width:100%; text-align:center;">Manage Team in PMS</a>
                <a href="/project-management-system/pms/pages/tasks.php" class="btn btn-gray" style="width:100%; text-align:center;">View Tasks</a>
                <a href="/project-management-system/pms/pages/messages.php" class="btn btn-gray" style="width:100%; text-align:center;">Open Messages</a>
            </div>
            <div style="margin-top:28px;">
                <strong style="display:block; margin-bottom:12px; color:#334155;">Project status</strong>
                <div id="projectSummary"></div>
            </div>
        </aside>
    </div>
</section>

<!-- FOOTER -->
<div id="footer"></div>
<script>
fetch("../components/header.html")
    .then(res => res.text())
    .then(data => document.getElementById("header").innerHTML = data);
fetch("../components/footer.html")
    .then(res => res.text())
    .then(data => document.getElementById("footer").innerHTML = data);

const teamList = document.getElementById('teamList');
const memberSearch = document.getElementById('memberSearch');
const projectSummary = document.getElementById('projectSummary');
const teamRefreshStatus = document.getElementById('teamRefreshStatus');
let teamData = [];
let teamRefreshInterval;

function createCard(member) {
    const card = document.createElement('div');
    card.className = 'team-card';
    card.innerHTML = `
        <img src="https://i.pravatar.cc/120?u=${encodeURIComponent(member.email)}" alt="${member.full_name}">
        <div class="team-card-body">
            <div class="team-card-title">
                <h3>${member.full_name}</h3>
                <span class="badge">${member.role || 'Employee'}</span>
            </div>
            <div class="team-card-meta">
                <span>💼 ${member.job_title || 'Team member'}</span>
                <span>🏢 ${member.dept_name || 'General'}</span>
                <span>👤 ${member.manager_name ? 'Manager: ' + member.manager_name : 'No manager'}</span>
            </div>
            <div class="team-card-bottom">
                <div class="project-list"><strong>Projects:</strong> ${member.projects || 'No active projects'}</div>
                <div class="team-card-footer">Tasks: ${member.tasks_count ?? 0}</div>
            </div>
            <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
                <button type="button" onclick="openMemberModal(${member.employee_id})" style="border:none; background:#1e3d59; color:#fff; border-radius:10px; padding:10px 14px; cursor:pointer;">View profile</button>
                <a href="/project-management-system/pms/pages/messages.php" class="btn btn-gray" style="padding:10px 14px; border-radius:10px; text-decoration:none;">Message</a>
            </div>
        </div>
    `;
    return card;
}

function renderTeam(filter = '') {
    teamList.innerHTML = '';
    const query = filter.trim().toLowerCase();
    const members = teamData.filter(member => {
        return member.full_name.toLowerCase().includes(query) ||
               (member.job_title || '').toLowerCase().includes(query) ||
               (member.dept_name || '').toLowerCase().includes(query);
    });

    if (members.length === 0) {
        teamList.innerHTML = '<div style="padding:40px 20px; background:#fff; border-radius:16px; box-shadow:0 8px 24px rgba(0,0,0,0.05); color:#64748b; text-align:center;">No members match your search.</div>';
        return;
    }

    members.forEach(member => teamList.appendChild(createCard(member)));
}

function renderProjectSummary(projects) {
    projectSummary.innerHTML = projects.map(project => {
        const color = project.status === 'active' ? '#10b981' : project.status === 'completed' ? '#3b82f6' : '#f59e0b';
        return `<div style="display:flex; align-items:center; justify-content:space-between; padding:12px 0; border-bottom:1px solid #e2e8f0;">
                    <span>${project.project_name}</span>
                    <span style="color:${color}; font-weight:700;">${project.status.replace(/_/g, ' ')}</span>
                </div>`;
    }).join('');
}

async function loadTeam() {
    try {
        const res = await fetch('/project-management-system/pms/api/team.php');
        const json = await res.json();
        teamRefreshStatus.textContent = `Live updated ${new Date().toLocaleTimeString()}`;
        teamData = json.team || [];
        renderTeam();
        renderProjectSummary(json.projects || []);
    } catch (error) {
        teamList.innerHTML = '<div style="padding:40px; background:#fff; border-radius:16px; box-shadow:0 8px 24px rgba(0,0,0,0.05); color:#ef4444; text-align:center;">Unable to load team data. Please ensure the PMS backend is available.</div>';
    }
}

memberSearch.addEventListener('input', () => renderTeam(memberSearch.value));
teamRefreshInterval = setInterval(loadTeam, 30000);

let popup, overlay;
function createTeamPopup() {
    popup = document.createElement('div');
    popup.style.position = 'fixed';
    popup.style.top = '50%';
    popup.style.left = '50%';
    popup.style.transform = 'translate(-50%, -50%)';
    popup.style.background = 'white';
    popup.style.padding = '26px';
    popup.style.borderRadius = '18px';
    popup.style.boxShadow = '0 18px 45px rgba(0,0,0,0.18)';
    popup.style.display = 'none';
    popup.style.zIndex = '1000';
    popup.style.maxWidth = '420px';
    popup.style.width = '100%';
    document.body.appendChild(popup);

    overlay = document.createElement('div');
    overlay.style.position = 'fixed';
    overlay.style.top = '0';
    overlay.style.left = '0';
    overlay.style.width = '100%';
    overlay.style.height = '100%';
    overlay.style.background = 'rgba(0,0,0,0.5)';
    overlay.style.display = 'none';
    overlay.style.zIndex = '999';
    document.body.appendChild(overlay);
    overlay.addEventListener('click', closeMemberModal);
}

function openMemberModal(id) {
    const member = teamData.find(m => m.employee_id === id);
    if (!member) return;
    if (!popup) createTeamPopup();
    popup.innerHTML = `
        <div class="popup-card">
            <h2>${member.full_name}</h2>
            <p><strong>${member.job_title || 'Team member'}</strong></p>
            <div class="info-row">
                <span><strong>Email</strong><small>${member.email}</small></span>
                <span><strong>Phone</strong><small>${member.phone || 'N/A'}</small></span>
                <span><strong>Department</strong><small>${member.dept_name || 'General'}</small></span>
                <span><strong>Manager</strong><small>${member.manager_name || 'N/A'}</small></span>
                <span><strong>Projects</strong><small>${member.projects || 'None assigned'}</small></span>
                <span><strong>Tasks</strong><small>${member.tasks_count ?? 0}</small></span>
            </div>
            <button onclick="closeMemberModal()">Close profile</button>
        </div>
    `;
    overlay.style.display = 'block';
    popup.style.display = 'block';
}

function closeMemberModal() {
    if (popup) popup.style.display = 'none';
    if (overlay) overlay.style.display = 'none';
}

loadTeam();
</script>

</body>
</html>