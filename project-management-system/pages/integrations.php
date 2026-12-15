<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Integrations - PMS</title>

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
   SECTION WRAPPER
========================= */
.integration-section {
    padding: 40px 0 80px;
}

/* =========================
   GRID SYSTEM
========================= */
.integration-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 25px;
}

/* =========================
   CARD DESIGN
========================= */
.integration-card {
    background: #ffffff;
    padding: 25px;
    border-radius: 14px;
    text-align: center;
    box-shadow: 0 8px 22px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    border: 1px solid transparent;
}

.integration-card:hover {
    transform: translateY(-6px);
    border-color: #1e3d59;
}

/* ICON */
.integration-card img {
    width: 60px;
    height: 60px;
    margin-bottom: 12px;
    object-fit: contain;
}

/* TITLE */
.integration-card h3 {
    color: #1e3d59;
    margin-bottom: 8px;
    font-size: 18px;
}

/* DESCRIPTION */
.integration-card p {
    font-size: 14px;
    color: #666;
    line-height: 1.5;
}

/* CONNECT BUTTON */
.connect-btn {
    margin-top: 15px;
    display: inline-block;
    padding: 8px 14px;
    background: #1e3d59;
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    transition: 0.3s;
}

.connect-btn:hover {
    background: #16324a;
    transform: scale(1.05);
}

/* =========================
   FEATURE SECTION HEADER
========================= */
.section-title {
    text-align: center;
    margin-bottom: 30px;
}

.section-title h2 {
    color: #1e3d59;
    font-size: 24px;
}

.section-title p {
    color: #777;
    font-size: 14px;
    margin-top: 5px;
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 768px) {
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
    <h1>Integrations</h1>
    <p>Connect your PMS system with powerful tools to improve productivity, automation, and teamwork.</p>
</section>

<!-- =========================
     MAIN SECTION
========================= -->
<section class="container integration-section">

    <!-- Smart banner: shown only when logged in -->
    <div id="appBanner" style="display:none; background:#1e3d59; color:white; border-radius:14px; padding:16px 24px; margin-bottom:28px; display:none; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
        <div>
            <strong style="font-size:15px;">🔗 Manage your real integrations</strong>
            <p style="margin:4px 0 0; font-size:13px; opacity:.8;">You're logged in — connect services and save your preferences in the PMS app.</p>
        </div>
        <a href="/project-management-system/pms/pages/integrations.php"
           style="background:white; color:#1e3d59; padding:9px 20px; border-radius:8px; font-weight:700; text-decoration:none; font-size:13px; white-space:nowrap;">
            Open Integrations App →
        </a>
    </div>

    <div class="section-title">
        <h2>Available Integrations</h2>
        <p>Connect, sync, and automate your workflow easily</p>
    </div>

    <div class="integration-grid">

        <div class="integration-card">
            <img src="https://cdn-icons-png.flaticon.com/512/732/732200.png" alt="Email">
            <h3>Email System</h3>
            <p>Sync emails for real-time notifications and communication.</p>
            <a href="#" class="connect-btn">Connect</a>
        </div>

        <div class="integration-card">
            <img src="https://cdn-icons-png.flaticon.com/512/2111/2111615.png" alt="Slack">
            <h3>Slack</h3>
            <p>Receive updates and collaborate with your team instantly.</p>
            <a href="#" class="connect-btn">Connect</a>
        </div>

        <div class="integration-card">
            <img src="https://cdn-icons-png.flaticon.com/512/5968/5968705.png" alt="Google Drive">
            <h3>Google Drive</h3>
            <p>Store, share, and manage project files securely.</p>
            <a href="#" class="connect-btn">Connect</a>
        </div>

        <div class="integration-card">
            <img src="https://cdn-icons-png.flaticon.com/512/5968/5968885.png" alt="GitHub">
            <h3>GitHub</h3>
            <p>Track development progress and manage repositories.</p>
            <a href="#" class="connect-btn">Connect</a>
        </div>

        <div class="integration-card">
            <img src="https://cdn-icons-png.flaticon.com/512/732/732221.png" alt="Calendar">
            <h3>Google Calendar</h3>
            <p>Sync deadlines and schedule meetings automatically.</p>
            <a href="#" class="connect-btn">Connect</a>
        </div>

        <div class="integration-card">
            <img src="https://cdn-icons-png.flaticon.com/512/906/906334.png" alt="Zoom">
            <h3>Zoom</h3>
            <p>Schedule and manage meetings directly from PMS.</p>
            <a href="#" class="connect-btn">Connect</a>
        </div>

    </div>

</section>

<!-- FOOTER -->
<div id="footer"></div>

<!-- =========================
     LOAD HEADER & FOOTER
========================= -->
<script>
fetch("../components/header.html")
.then(res => res.text())
.then(data => document.getElementById("header").innerHTML = data);

fetch("../components/footer.html")
.then(res => res.text())
.then(data => document.getElementById("footer").innerHTML = data);

// Show app banner if user is logged in
fetch('/project-management-system/pms/api/chat.php?action=unread_count', { credentials: 'include' })
    .then(r => r.ok ? r.json() : null)
    .then(data => {
        if (data && typeof data.count !== 'undefined') {
            const banner = document.getElementById('appBanner');
            if (banner) banner.style.display = 'flex';
        }
    }).catch(() => {});
</script>

</body>
</html>