<?php
// ============================================
//  Landing Page — ProManage PMS
//  If already logged in → go to dashboard
// ============================================
require_once __DIR__ . '/../config/base.php';
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/pages/dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ProManage — Project Management System</title>
<link rel="stylesheet" href="css/style.css">
<style>
/* ── LANDING PAGE STYLES (original colors kept) ── */
* { margin:0; padding:0; box-sizing:border-box; font-family:"Segoe UI",sans-serif; }
body { background:#f4f6f9; color:#1e1e1e; }

.container { width:90%; max-width:1200px; margin:auto; }

/* HEADER */
.main-header {
    background:#1e3d59;
    padding:14px 0;
    position:sticky;
    top:0;
    z-index:1000;
    box-shadow:0 2px 10px rgba(0,0,0,0.2);
}
.navbar { display:flex; justify-content:space-between; align-items:center; }

.logo-wrap { display:flex; align-items:center; gap:10px; text-decoration:none; }
.logo-icon {
    width:36px; height:36px;
    background:rgba(255,255,255,0.15);
    border-radius:9px;
    display:flex; align-items:center; justify-content:center;
}
.logo-text { color:white; font-size:18px; font-weight:700; letter-spacing:.3px; }

nav { display:flex; gap:6px; align-items:center; }
nav a {
    color:white; text-decoration:none; opacity:.85;
    padding:7px 12px; border-radius:6px; font-size:14px; transition:.2s;
}
nav a:hover { background:rgba(255,255,255,0.12); opacity:1; }

.auth-buttons { display:flex; gap:10px; align-items:center; }
.login-btn {
    color:white; text-decoration:none; padding:7px 16px;
    border-radius:7px; border:1.5px solid rgba(255,255,255,0.4);
    font-size:14px; transition:.2s;
}
.login-btn:hover { background:rgba(255,255,255,0.1); }
.signup-btn {
    background:white; color:#1e3d59; padding:7px 16px;
    border-radius:7px; text-decoration:none; font-weight:600;
    font-size:14px; transition:.2s;
}
.signup-btn:hover { background:#f0f4f8; }

.menu-toggle { display:none; background:none; color:white; font-size:24px; border:none; cursor:pointer; }

/* HERO */
.hero {
    display:flex; align-items:center; justify-content:space-between;
    gap:50px; padding:80px 0;
}
.hero-text { flex:1; }
.hero-text h1 { font-size:44px; color:#1e3d59; line-height:1.2; margin-bottom:18px; }
.hero-text p  { font-size:18px; color:#555; line-height:1.7; margin-bottom:28px; }
.hero-btns    { display:flex; gap:14px; flex-wrap:wrap; }
.btn-primary-hero {
    display:inline-block; padding:13px 28px;
    background:#1e3d59; color:white; border-radius:9px;
    text-decoration:none; font-size:15px; font-weight:600; transition:.2s;
}
.btn-primary-hero:hover { background:#162c40; transform:translateY(-2px); }
.btn-outline-hero {
    display:inline-block; padding:13px 28px;
    border:2px solid #1e3d59; color:#1e3d59; border-radius:9px;
    text-decoration:none; font-size:15px; font-weight:600; transition:.2s;
}
.btn-outline-hero:hover { background:#1e3d59; color:white; }

.hero-image { flex:1; text-align:right; }
.hero-image img {
    width:100%; max-width:480px; border-radius:14px;
    box-shadow:0 16px 48px rgba(0,0,0,0.15); transition:.3s;
}
.hero-image img:hover { transform:scale(1.02); }

/* STATS BAR */
.stats-bar {
    background:#1e3d59; color:white;
    padding:28px 0;
}
.stats-bar .container {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(160px,1fr));
    gap:20px; text-align:center;
}
.stat-item h3 { font-size:32px; font-weight:700; margin-bottom:4px; }
.stat-item p  { font-size:13px; opacity:.75; text-transform:uppercase; letter-spacing:.5px; }

/* FEATURES */
.features { padding:80px 0; }
.features h2 { text-align:center; font-size:32px; color:#1e3d59; margin-bottom:10px; }
.features .sub { text-align:center; color:#666; font-size:16px; margin-bottom:48px; }
.feature-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(260px,1fr));
    gap:24px;
}
.feature-card {
    background:white; padding:28px; border-radius:14px;
    box-shadow:0 4px 20px rgba(0,0,0,0.07);
    transition:.3s; border-top:4px solid #1e3d59;
}
.feature-card:hover { transform:translateY(-6px); box-shadow:0 10px 32px rgba(0,0,0,0.12); }
.feature-card .icon { font-size:36px; margin-bottom:14px; }
.feature-card h3 { color:#1e3d59; font-size:18px; margin-bottom:8px; }
.feature-card p  { color:#666; font-size:14px; line-height:1.6; }

/* HOW IT WORKS */
.how-it-works { background:white; padding:80px 0; }
.how-it-works h2 { text-align:center; font-size:32px; color:#1e3d59; margin-bottom:10px; }
.how-it-works .sub { text-align:center; color:#666; font-size:16px; margin-bottom:48px; }
.steps {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(200px,1fr));
    gap:32px; text-align:center;
}
.step-num {
    width:52px; height:52px; border-radius:50%;
    background:#1e3d59; color:white;
    font-size:20px; font-weight:700;
    display:flex; align-items:center; justify-content:center;
    margin:0 auto 16px;
}
.steps h3 { color:#1e3d59; margin-bottom:8px; }
.steps p  { color:#666; font-size:14px; line-height:1.6; }

/* CTA */
.cta {
    background:linear-gradient(135deg, #1e3d59 0%, #2d6a9f 100%);
    color:white; padding:80px 0; text-align:center;
}
.cta h2 { font-size:36px; margin-bottom:14px; }
.cta p  { font-size:17px; opacity:.85; margin-bottom:32px; }
.cta-btn {
    display:inline-block; padding:14px 36px;
    background:white; color:#1e3d59;
    border-radius:9px; font-size:16px; font-weight:700;
    text-decoration:none; transition:.2s;
}
.cta-btn:hover { background:#f0f4f8; transform:translateY(-2px); }

/* FOOTER */
.main-footer { background:#0f172a; color:#cbd5e1; padding:50px 0 20px; }
.footer-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(180px,1fr));
    gap:30px; margin-bottom:32px;
}
.footer-brand h2 { color:white; margin-bottom:10px; font-size:18px; }
.footer-brand p  { font-size:13px; line-height:1.6; }
.footer-section h3 { color:white; margin-bottom:14px; font-size:15px; }
.footer-section a {
    display:block; color:#cbd5e1; text-decoration:none;
    margin-bottom:8px; font-size:13px; transition:.2s;
}
.footer-section a:hover { color:#38bdf8; transform:translateX(4px); }
.footer-bottom {
    border-top:1px solid #1e293b; padding-top:16px;
    text-align:center; font-size:13px; color:#64748b;
}

/* RESPONSIVE */
@media (max-width:768px) {
    .hero { flex-direction:column; text-align:center; padding:50px 0; }
    .hero-text h1 { font-size:32px; }
    .hero-btns { justify-content:center; }
    .hero-image { display:none; }
    nav { display:none; flex-direction:column; position:absolute; background:#1e3d59; top:62px; right:0; width:200px; padding:10px; z-index:999; }
    nav.show { display:flex; }
    .menu-toggle { display:block; }
    .auth-buttons { display:none; }
}
</style>
</head>
<body>

<!-- ═══════════════ HEADER ═══════════════ -->
<header class="main-header">
    <div class="container navbar">

        <a href="<?= BASE ?>/public/index.php" class="logo-wrap">
            <div class="logo-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" fill="white"/>
                    <rect x="14" y="3" width="7" height="7" rx="1.5" fill="white" opacity="0.7"/>
                    <rect x="3" y="14" width="7" height="7" rx="1.5" fill="white" opacity="0.7"/>
                    <rect x="14" y="14" width="7" height="7" rx="1.5" fill="white" opacity="0.4"/>
                </svg>
            </div>
            <span class="logo-text">ProManage</span>
        </a>

        <nav id="navMenu">
            <a href="#features">Features</a>
            <a href="#how-it-works">How It Works</a>
            <a href="<?= BASE ?>/pages/about.php">About</a>
        </nav>

        <div class="auth-buttons">
            <a href="<?= BASE ?>/auth/login.php"    class="login-btn">Login</a>
            <a href="<?= BASE ?>/auth/register.php" class="signup-btn">Get Started</a>
        </div>

        <button class="menu-toggle" onclick="document.getElementById('navMenu').classList.toggle('show')">☰</button>
    </div>
</header>

<!-- ═══════════════ HERO ═══════════════ -->
<section class="hero container">
    <div class="hero-text">
        <h1>Work Smarter,<br>Not Harder</h1>
        <p>Manage projects, track tasks, and collaborate with your team in one powerful system. Built for modern teams.</p>
        <div class="hero-btns">
            <a href="<?= BASE ?>/auth/register.php" class="btn-primary-hero">🚀 Start Free</a>
            <a href="<?= BASE ?>/auth/login.php"    class="btn-outline-hero">Login →</a>
        </div>
    </div>
    <div class="hero-image">
        <img src="assets/photo-1768293336571-c48f8765a82d.jpg" alt="Dashboard Preview">
    </div>
</section>

<!-- ═══════════════ STATS BAR ═══════════════ -->
<div class="stats-bar">
    <div class="container">
        <div class="stat-item"><h3>500+</h3><p>Projects Managed</p></div>
        <div class="stat-item"><h3>1,200+</h3><p>Tasks Completed</p></div>
        <div class="stat-item"><h3>300+</h3><p>Team Members</p></div>
        <div class="stat-item"><h3>99%</h3><p>Uptime</p></div>
    </div>
</div>

<!-- ═══════════════ FEATURES ═══════════════ -->
<section class="features container" id="features">
    <h2>Everything You Need</h2>
    <p class="sub">A complete toolkit to manage your projects from start to finish</p>

    <div class="feature-grid">
        <div class="feature-card">
            <div class="icon">📁</div>
            <h3>Project Management</h3>
            <p>Create, organize, and control all your projects in one place with full visibility.</p>
        </div>
        <div class="feature-card">
            <div class="icon">✅</div>
            <h3>Task Tracking</h3>
            <p>Assign, update, and track tasks in real time. Set priorities and deadlines easily.</p>
        </div>
        <div class="feature-card">
            <div class="icon">🗂️</div>
            <h3>Kanban Board</h3>
            <p>Visualize your workflow with drag-and-drop Kanban boards for every project.</p>
        </div>
        <div class="feature-card">
            <div class="icon">📊</div>
            <h3>Reports & Analytics</h3>
            <p>Monitor performance and project progress with clear charts and insights.</p>
        </div>
        <div class="feature-card">
            <div class="icon">👥</div>
            <h3>Team Collaboration</h3>
            <p>Manage your team, assign roles, and communicate through built-in messaging.</p>
        </div>
        <div class="feature-card">
            <div class="icon">📅</div>
            <h3>Calendar View</h3>
            <p>See all deadlines and project timelines on a monthly calendar at a glance.</p>
        </div>
    </div>
</section>

<!-- ═══════════════ HOW IT WORKS ═══════════════ -->
<section class="how-it-works" id="how-it-works">
    <div class="container">
        <h2>How It Works</h2>
        <p class="sub">Get started in minutes — no setup required</p>
        <div class="steps">
            <div>
                <div class="step-num">1</div>
                <h3>Create Account</h3>
                <p>Register as an employee or admin and set up your workspace instantly.</p>
            </div>
            <div>
                <div class="step-num">2</div>
                <h3>Add Projects</h3>
                <p>Create projects, set budgets, timelines, and assign them to clients.</p>
            </div>
            <div>
                <div class="step-num">3</div>
                <h3>Assign Tasks</h3>
                <p>Break projects into tasks, set priorities, deadlines, and assign to team members.</p>
            </div>
            <div>
                <div class="step-num">4</div>
                <h3>Track Progress</h3>
                <p>Monitor everything from the dashboard with live stats and progress bars.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ CTA ═══════════════ -->
<section class="cta">
    <div class="container">
        <h2>Ready to Get Started?</h2>
        <p>Join your team and start managing projects the smart way.</p>
        <a href="<?= BASE ?>/auth/register.php" class="cta-btn">🚀 Create Free Account</a>
    </div>
</section>

<!-- ═══════════════ FOOTER ═══════════════ -->
<footer class="main-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <h2>ProManage</h2>
                <p>A complete project management system for modern teams. Organize, track, and deliver.</p>
            </div>
            <div class="footer-section">
                <h3>System</h3>
                <a href="<?= BASE ?>/auth/login.php">Login</a>
                <a href="<?= BASE ?>/auth/register.php">Register</a>
                <a href="<?= BASE ?>/pages/dashboard.php">Dashboard</a>
                <a href="<?= BASE ?>/pages/projects.php">Projects</a>
            </div>
            <div class="footer-section">
                <h3>Features</h3>
                <a href="<?= BASE ?>/pages/tasks.php">Task Management</a>
                <a href="<?= BASE ?>/pages/kanban.php">Kanban Board</a>
                <a href="<?= BASE ?>/pages/reports.php">Reports</a>
                <a href="<?= BASE ?>/pages/calendar.php">Calendar</a>
            </div>
            <div class="footer-section">
                <h3>Info</h3>
                <a href="pages/about.php">About Us</a>
                <a href="pages/support.php">Support</a>
                <a href="pages/documentation.php">Documentation</a>
                <a href="pages/help-center.php">Help Center</a>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <a href="https://www.facebook.com" target="_blank">🌐 Facebook</a>
                <a href="https://www.twitter.com"  target="_blank">🐦 Twitter</a>
                <a href="https://www.linkedin.com" target="_blank">💼 LinkedIn</a>
                <a href="https://www.instagram.com" target="_blank">📸 Instagram</a>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= date('Y') ?> ProManage — Project Management System. All rights reserved.
        </div>
    </div>
</footer>

</body>
</html>
