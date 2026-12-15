<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Analytics - PMS</title>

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
    font-size: 16px;
    margin-top: 10px;
}

/* =========================
   ANALYTICS SECTION WRAPPER
========================= */
.analytics-section {
    padding: 40px 0 80px;
}

/* =========================
   STATS GRID (CARDS)
========================= */
.analytics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

/* CARD DESIGN */
.analytics-card {
    background: #ffffff;
    padding: 25px 20px;
    border-radius: 14px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.08);
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid transparent;
}

.analytics-card:hover {
    transform: translateY(-6px);
    border-color: #1e3d59;
}

/* BIG NUMBER */
.analytics-card h2 {
    font-size: 32px;
    color: #1e3d59;
    margin-bottom: 8px;
}

/* LABEL */
.analytics-card p {
    color: #666;
    font-size: 14px;
}

/* =========================
   CHART SECTION
========================= */.analytics-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 24px;
}

.analytics-toolbar .status-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 999px;
    background: #eef2ff;
    color: #1e3a8a;
    font-size: 14px;
    font-weight: 600;
}

.analytics-toolbar button {
    border: none;
    background: #1e40af;
    color: white;
    padding: 10px 18px;
    border-radius: 14px;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.analytics-toolbar button:hover {
    transform: translateY(-1px);
}
.chart-grid {
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 22px;
    margin-bottom: 40px;
}

.chart-card {
    background: #ffffff;
    padding: 26px;
    border-radius: 18px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.08);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.chart-card:hover {
    transform: translateY(-4px);
}

.chart-card h3 {
    color: #1e3d59;
    margin-bottom: 14px;
    font-size: 20px;
}

.chart-card p {
    color: #777;
    font-size: 14px;
    margin-bottom: 20px;
}

.chart-card canvas {
    width: 100% !important;
    height: 320px !important;
}

.insight-section {
    margin-top: 40px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
}

.insight-card {
    background: #f9fafb;
    padding: 20px;
    border-radius: 12px;
    border-left: 5px solid #1e3d59;
}

.insight-card h4 {
    color: #1e3d59;
    margin-bottom: 8px;
}

.insight-card p {
    font-size: 13px;
    color: #555;
    line-height: 1.5;
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 900px) {
    .chart-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 28px;
    }

    .chart-card canvas {
        height: 260px !important;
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
    <h1>Analytics Dashboard</h1>
    <p>Monitor your projects, tasks, and team performance in real-time.</p>
</section>

<!-- =========================
     ANALYTICS CONTENT
========================= -->
<section class="container analytics-section">

    <div class="analytics-toolbar">
        <div class="status-pill" id="refreshStatus">Live data disabled</div>
        <button type="button" id="refreshButton">Refresh now</button>
    </div>

    <!-- STATS CARDS -->
    <div class="analytics-grid" id="analyticsCards"></div>

    <!-- CHART ROW -->
    <div class="chart-grid">
        <div class="chart-card">
            <h3>Project Status</h3>
            <p>Distribution of all active projects by stage.</p>
            <canvas id="projectStatusChart"></canvas>
        </div>
        <div class="chart-card">
            <h3>Task Breakdown</h3>
            <p>Status distribution for your latest tasks.</p>
            <canvas id="taskStatusChart"></canvas>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card" style="grid-column: span 2;">
            <h3>Top Projects by Task Load</h3>
            <p>See the busiest projects and where the team is spending most effort.</p>
            <canvas id="topProjectsChart"></canvas>
        </div>
    </div>

    <!-- INSIGHTS -->
    <div class="insight-section" id="insights"></div>

</section>

<!-- FOOTER -->
<div id="footer"></div>

<!-- LOAD HEADER + FOOTER -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
fetch("../components/header.html")
.then(res => res.text())
.then(data => document.getElementById("header").innerHTML = data);

fetch("../components/footer.html")
.then(res => res.text())
.then(data => document.getElementById("footer").innerHTML = data);

const analyticsCards = document.getElementById('analyticsCards');
const insights = document.getElementById('insights');
const refreshStatus = document.getElementById('refreshStatus');
const refreshButton = document.getElementById('refreshButton');
let analyticsInterval;

function renderCard(value, label, accent) {
    return `
        <div class="analytics-card">
            <h2>${value}</h2>
            <p>${label}</p>
        </div>
    `;
}

function formatPercent(value) {
    return value !== null ? `${Math.round(value)}%` : '0%';
}

function chartLabel(status) {
    return status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
}

function renderInsights(data) {
    const completionRate = data.stats.total_tasks > 0 ? (data.stats.completed_tasks / data.stats.total_tasks) * 100 : 0;
    const overdueRate = data.stats.total_tasks > 0 ? (data.stats.overdue_tasks / data.stats.total_tasks) * 100 : 0;
    const activeRatio = data.stats.total_projects > 0 ? (data.stats.active_projects / data.stats.total_projects) * 100 : 0;
    insights.innerHTML = `
        <div class="insight-card">
            <h4>📊 Completion Rate</h4>
            <p>${formatPercent(completionRate)} of tasks are completed. Keep the momentum with the most productive teams.</p>
        </div>
        <div class="insight-card">
            <h4>🚨 Overdue Tasks</h4>
            <p>${formatPercent(overdueRate)} of your task workload is overdue. Review these items to avoid delivery delays.</p>
        </div>
        <div class="insight-card">
            <h4>🏃 Active Work</h4>
            <p>${formatPercent(activeRatio)} of projects are currently active, indicating strong ongoing momentum.</p>
        </div>
    `;
}

function createChart(context, type, labels, values, colors) {
    return new Chart(context, {
        type,
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderColor: '#fff',
                borderWidth: 2,
                hoverOffset: 12
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 24 } } }
        }
    });
}

function createBarChart(context, labels, values) {
    return new Chart(context, {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Task Count', data: values, backgroundColor: '#3b82f6', borderRadius: 10, barThickness: 32 }] },
        options: {
            responsive: true,
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid: { color: '#e2e8f0' } }
            },
            plugins: { legend: { display: false } }
        }
    });
}

async function loadAnalytics() {
    try {
        const res = await fetch('/project-management-system/pms/api/analytics.php');
        const data = await res.json();
        const stats = data.stats || {};
        refreshStatus.textContent = `Live data updated ${new Date().toLocaleTimeString()}`;
        refreshStatus.style.background = '#dbeafe';
        refreshStatus.style.color = '#1e3a8a';
        analyticsCards.innerHTML = '';
        analyticsCards.innerHTML += renderCard(stats.total_projects || 0, 'Total Projects');
        analyticsCards.innerHTML += renderCard(stats.total_tasks || 0, 'Total Tasks');
        analyticsCards.innerHTML += renderCard(stats.completed_tasks || 0, 'Completed Tasks');
        analyticsCards.innerHTML += renderCard(formatPercent(stats.completed_tasks && stats.total_tasks ? (stats.completed_tasks / stats.total_tasks) * 100 : 0), 'Overall Completion');

        renderInsights(data);

        const projectStatusCtx = document.getElementById('projectStatusChart').getContext('2d');
        createChart(
            projectStatusCtx,
            'doughnut',
            ['Planning', 'Active', 'On Hold', 'Completed', 'Cancelled'],
            [stats.planning_projects || 0, stats.active_projects || 0, stats.on_hold_projects || 0, stats.completed_projects || 0, stats.cancelled_projects || 0],
            ['#94a3b8', '#10b981', '#f59e0b', '#3b82f6', '#ef4444']
        );

        const taskStatusCtx = document.getElementById('taskStatusChart').getContext('2d');
        createChart(
            taskStatusCtx,
            'doughnut',
            ['To Do', 'In Progress', 'Done', 'Overdue'],
            [stats.todo_tasks || 0, stats.in_progress_tasks || 0, stats.completed_tasks || 0, stats.overdue_tasks || 0],
            ['#f59e0b', '#3b82f6', '#10b981', '#ef4444']
        );

        const topProjects = data.top_projects || [];
        const topProjectsCtx = document.getElementById('topProjectsChart').getContext('2d');
        createBarChart(
            topProjectsCtx,
            topProjects.map(p => p.project_name),
            topProjects.map(p => p.task_count)
        );
        if (!analyticsInterval) {
            analyticsInterval = setInterval(loadAnalytics, 30000);
        }
    } catch (error) {
        refreshStatus.textContent = 'Live data unavailable';
        refreshStatus.style.background = '#fee2e2';
        refreshStatus.style.color = '#991b1b';
        analyticsCards.innerHTML = '<div style="grid-column:1 / -1; padding:26px; background:#fee2e2; color:#991b1b; border-radius:18px;">Unable to load analytics data. Please verify the PMS backend is available.</div>';
        insights.innerHTML = '';
    }
}

refreshButton.addEventListener('click', loadAnalytics);
loadAnalytics();
</script>

</body>
</html>