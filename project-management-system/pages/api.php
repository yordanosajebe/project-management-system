<?php
// ============================================
//  Public API Documentation page — dynamic PHP
// ============================================
$_pubBase = '/project-management-system';
$_apiBase = $_pubBase . '/pms/api/v1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Reference — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .page-header { padding: 56px 0 24px; }
    .page-header h1 { font-size: 36px; color: #1e3d59; font-weight: 700; margin-bottom: 8px; }
    .page-header p  { color: #555; font-size: 16px; line-height: 1.6; }

    .api-layout {
        padding: 0 0 80px;
        display: grid;
        grid-template-columns: 240px 1fr;
        gap: 28px;
        align-items: start;
    }

    /* Sidebar */
    .api-sidebar {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        padding: 22px 18px;
        position: sticky;
        top: 90px;
    }
    .api-sidebar-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; color:#94a3b8; margin-bottom:12px; }
    .api-sidebar-group { margin-bottom:16px; }
    .api-sidebar-group-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#94a3b8; padding:4px 8px; display:block; }
    .api-sidebar a {
        display: block;
        padding: 7px 10px;
        border-radius: 8px;
        text-decoration: none;
        color: #555;
        font-size: 13.5px;
        font-weight: 500;
        transition: .15s;
        border-left: 3px solid transparent;
        margin-bottom: 2px;
    }
    .api-sidebar a:hover { background:#f4f6f9; color:#1e3d59; padding-left:14px; }
    .api-sidebar a.active { background:#eef2ff; color:#1e3d59; font-weight:700; border-left-color:#1e3d59; padding-left:14px; }

    /* Content */
    .api-content {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        padding: 36px 40px;
    }

    .api-section {
        padding-bottom: 40px;
        border-bottom: 1px solid #e8edf2;
        margin-bottom: 40px;
        scroll-margin-top: 100px;
    }
    .api-section:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }

    .api-section h2 { font-size: 22px; font-weight: 700; color: #1e3d59; margin-bottom: 14px; }
    .api-section h3 { font-size: 15px; font-weight: 700; color: #1e3d59; margin: 22px 0 8px; }
    .api-section p  { color: #555; line-height: 1.7; margin-bottom: 12px; font-size: 14.5px; }

    /* Endpoint row */
    .endpoint {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 8px;
        flex-wrap: wrap;
    }
    .endpoint-desc { color: #555; font-size: 14px; flex: 1; min-width: 200px; padding-top: 2px; }

    /* Method badges */
    .method {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 6px;
        color: white;
        letter-spacing: .4px;
        flex-shrink: 0;
        min-width: 60px;
        justify-content: center;
    }
    .get    { background: #10b981; }
    .post   { background: #3b82f6; }
    .put    { background: #f59e0b; }
    .delete { background: #ef4444; }

    /* Code box */
    .code-box {
        background: #0f172a;
        color: #38bdf8;
        padding: 16px 20px;
        border-radius: 10px;
        font-size: 13px;
        font-family: 'Courier New', monospace;
        overflow-x: auto;
        margin: 12px 0 18px;
        line-height: 1.7;
        white-space: pre;
        position: relative;
    }
    .code-box .comment { color: #64748b; }
    .code-box .key     { color: #a78bfa; }
    .code-box .string  { color: #34d399; }
    .code-box .number  { color: #fb923c; }

    /* Copy button */
    .code-wrap { position: relative; }
    .copy-btn {
        position: absolute;
        top: 10px; right: 10px;
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        color: rgba(255,255,255,0.7);
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 11px;
        cursor: pointer;
        transition: .2s;
        font-family: inherit;
    }
    .copy-btn:hover { background: rgba(255,255,255,0.2); color: white; }

    /* Auth box */
    .auth-box {
        background: #f8fafc;
        border: 1.5px solid #dbe4ee;
        border-left: 4px solid #1e3d59;
        padding: 14px 18px;
        border-radius: 10px;
        margin-bottom: 16px;
        font-size: 14px;
        color: #334155;
    }
    .auth-box code { color: #1e3d59; font-weight: 700; background: #eef2ff; padding: 2px 6px; border-radius: 4px; }

    /* Param table */
    .param-table { width: 100%; border-collapse: collapse; margin: 12px 0 18px; font-size: 13.5px; }
    .param-table th { background: #f1f5f9; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; padding: 8px 12px; text-align: left; border-bottom: 1px solid #dbe4ee; }
    .param-table td { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; color: #334155; vertical-align: top; }
    .param-table tr:last-child td { border-bottom: none; }
    .param-table code { background: #f1f5f9; color: #1e3d59; padding: 1px 5px; border-radius: 4px; font-size: 12px; }
    .required { color: #ef4444; font-size: 11px; font-weight: 700; }
    .optional { color: #94a3b8; font-size: 11px; }

    /* Try it button */
    .try-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        background: #1e3d59;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: .2s;
        font-family: inherit;
        margin-top: 4px;
    }
    .try-btn:hover { background: #16324a; transform: translateY(-1px); }

    /* ── TRY IT PANEL ── */
    .try-panel {
        margin-top: 14px;
        border: 1.5px solid #dbe4ee;
        border-radius: 12px;
        overflow: hidden;
        display: none;
    }
    .try-panel.open { display: block; }

    .try-toolbar {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .try-toolbar-left { display:flex; align-items:center; gap:8px; flex-wrap:wrap; flex:1; }
    .try-url-input {
        flex: 1; min-width: 180px;
        padding: 7px 12px;
        border: 1.5px solid #dbe4ee; border-radius: 8px;
        font-size: 12.5px; font-family: 'Courier New', monospace;
        color: #334155; outline: none; background: white;
        transition: border-color .2s;
    }
    .try-url-input:focus { border-color: #1e3d59; }
    .try-key-input {
        width: 190px; padding: 7px 12px;
        border: 1.5px solid #dbe4ee; border-radius: 8px;
        font-size: 12.5px; font-family: 'Courier New', monospace;
        color: #334155; outline: none; background: white;
        transition: border-color .2s;
    }
    .try-key-input:focus { border-color: #1e3d59; }
    .try-key-input::placeholder { color: #94a3b8; }
    .try-send-btn {
        padding: 7px 18px; background: #10b981; color: white;
        border: none; border-radius: 8px; font-size: 13px; font-weight: 700;
        cursor: pointer; transition: .2s; font-family: inherit; white-space: nowrap; flex-shrink: 0;
    }
    .try-send-btn:hover   { background: #059669; transform: translateY(-1px); }
    .try-send-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; }
    .try-close-btn {
        width: 28px; height: 28px; border: none; background: #f1f5f9;
        border-radius: 7px; cursor: pointer; font-size: 14px; color: #64748b;
        display: flex; align-items: center; justify-content: center; transition: .15s; flex-shrink: 0;
    }
    .try-close-btn:hover { background: #fee2e2; color: #ef4444; }

    .try-status-bar {
        padding: 6px 16px; font-size: 12px; font-family: 'Courier New', monospace;
        display: flex; align-items: center; gap: 10px;
        border-bottom: 1px solid #e2e8f0; background: #f8fafc; min-height: 32px;
    }
    .try-status-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
    .try-status-dot.loading { background:#f59e0b; animation:tryPulse .8s ease-in-out infinite; }
    .try-status-dot.success { background:#10b981; }
    .try-status-dot.error   { background:#ef4444; }
    .try-status-dot.idle    { background:#cbd5e1; }
    @keyframes tryPulse { 0%,100%{opacity:1} 50%{opacity:.3} }
    .try-status-text { color:#475569; }
    .try-status-code { margin-left:auto; font-weight:700; padding:2px 8px; border-radius:5px; font-size:11px; }
    .try-status-code.ok  { background:#d1fae5; color:#065f46; }
    .try-status-code.err { background:#fee2e2; color:#991b1b; }
    .try-time { color:#94a3b8; font-size:11px; }

    .try-result-area {
        background: #0f172a; min-height: 80px;
        max-height: 420px; overflow-y: auto; overflow-x: auto;
        scrollbar-width: thin; scrollbar-color: #334155 #0f172a;
    }
    .try-result-area::-webkit-scrollbar { width:6px; height:6px; }
    .try-result-area::-webkit-scrollbar-thumb { background:#334155; border-radius:4px; }

    .try-loading {
        display: flex; align-items: center; justify-content: center;
        gap: 12px; padding: 32px; color: #64748b; font-size: 14px;
    }
    .try-spinner {
        width: 20px; height: 20px;
        border: 3px solid #1e293b; border-top-color: #38bdf8;
        border-radius: 50%; animation: trySpin .7s linear infinite;
    }
    @keyframes trySpin { to { transform: rotate(360deg); } }

    #apiResult {
        margin: 0; padding: 18px 20px;
        font-family: 'Courier New', monospace; font-size: 12.5px;
        line-height: 1.7; color: #e2e8f0;
        white-space: pre-wrap; word-break: break-all; tab-size: 2;
    }
    .json-key    { color: #a78bfa; }
    .json-string { color: #34d399; }
    .json-number { color: #fb923c; }
    .json-bool   { color: #38bdf8; }
    .json-null   { color: #94a3b8; }

    /* Card views */
    .try-cards {
        padding: 14px;
        display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px;
    }
    .try-card {
        background: #1e293b; border-radius: 10px; padding: 12px 14px;
        border-left: 4px solid #334155; transition: transform .15s;
    }
    .try-card:hover { transform: translateY(-2px); }
    .try-card-title { font-size: 13px; font-weight: 600; color: #e2e8f0; margin-bottom: 6px; line-height: 1.3; }
    .try-card-meta  { font-size: 11px; color: #64748b; display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .try-card-badge { padding:2px 7px; border-radius:6px; font-size:10px; font-weight:700; text-transform:uppercase; }
    .try-card-badge.todo        { background:#1e3a5f; color:#93c5fd; }
    .try-card-badge.in_progress { background:#3b2a00; color:#fcd34d; }
    .try-card-badge.done        { background:#064e3b; color:#6ee7b7; }
    .try-card-badge.low         { background:#064e3b; color:#6ee7b7; }
    .try-card-badge.medium      { background:#3b2a00; color:#fcd34d; }
    .try-card-badge.high        { background:#450a0a; color:#fca5a5; }
    .try-card-badge.critical    { background:#7f1d1d; color:#fecaca; }
    .try-project-card { background:#1e293b; border-radius:10px; padding:14px 16px; border-left:4px solid #334155; transition:transform .15s; }
    .try-project-card:hover { transform:translateY(-2px); }
    .try-project-title { font-size:13.5px; font-weight:700; color:#e2e8f0; margin-bottom:6px; }
    .try-project-meta  { font-size:11.5px; color:#64748b; display:flex; flex-wrap:wrap; gap:8px; }
    .try-user-card { background:#1e293b; border-radius:10px; padding:12px 14px; display:flex; align-items:center; gap:12px; transition:transform .15s; }
    .try-user-card:hover { transform:translateY(-2px); }
    .try-user-avatar { width:36px; height:36px; border-radius:50%; background:#1e3d59; color:white; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px; flex-shrink:0; }
    .try-user-name  { font-size:13px; font-weight:600; color:#e2e8f0; }
    .try-user-title { font-size:11.5px; color:#64748b; margin-top:2px; }

    .try-view-toggle { display:flex; gap:4px; padding:8px 16px; background:#0f172a; border-top:1px solid #1e293b; }
    .try-view-btn { padding:4px 10px; border:1px solid #334155; background:transparent; color:#64748b; border-radius:6px; font-size:11px; cursor:pointer; transition:.15s; font-family:inherit; }
    .try-view-btn.active { background:#1e3d59; border-color:#1e3d59; color:white; }
    .try-view-btn:hover:not(.active) { border-color:#475569; color:#94a3b8; }

    .try-error { padding:20px; color:#fca5a5; font-family:'Courier New',monospace; font-size:13px; line-height:1.6; }
    .try-error-title { color:#ef4444; font-weight:700; margin-bottom:8px; font-size:14px; }

    /* Back to top */
    #apiBackTop {
        position: fixed; bottom: 28px; right: 28px;
        width: 42px; height: 42px;
        background: #1e3d59; color: white;
        border: none; border-radius: 50%;
        font-size: 18px; cursor: pointer;
        box-shadow: 0 4px 16px rgba(0,0,0,0.2);
        display: none; align-items: center; justify-content: center;
        z-index: 100; transition: .2s;
    }
    #apiBackTop.visible { display: flex; }
    #apiBackTop:hover { background: #16324a; transform: translateY(-2px); }

    @media (max-width: 900px) {
        .api-layout { grid-template-columns: 1fr; }
        .api-sidebar { position: static; }
        .api-content { padding: 24px 18px; }
    }
    </style>
</head>
<body>

<div id="header"></div>

<!-- PAGE HEADER -->
<section class="container page-header">
    <h1>📡 API Reference</h1>
    <p>Integrate ProManage with your applications using our secure REST API. All endpoints return JSON.</p>
</section>

<!-- LAYOUT -->
<section class="container api-layout">

    <!-- SIDEBAR -->
    <aside class="api-sidebar">
        <div class="api-sidebar-title">Reference</div>

        <div class="api-sidebar-group">
            <span class="api-sidebar-group-label">Overview</span>
            <a href="#auth"      data-slug="auth">🔐 Authentication</a>
            <a href="#responses" data-slug="responses">📦 Response Format</a>
            <a href="#errors"    data-slug="errors">⚠️ Error Codes</a>
        </div>

        <div class="api-sidebar-group">
            <span class="api-sidebar-group-label">Endpoints</span>
            <a href="#projects" data-slug="projects">📁 Projects</a>
            <a href="#tasks"    data-slug="tasks">✅ Tasks</a>
            <a href="#users"    data-slug="users">👥 Users</a>
        </div>

        <div class="api-sidebar-group">
            <span class="api-sidebar-group-label">Tools</span>
            <a href="<?= $_pubBase ?>/pms/pages/api_keys.php">🔑 Manage API Keys</a>
        </div>
    </aside>

    <!-- CONTENT -->
    <main class="api-content">

        <!-- ── AUTHENTICATION ── -->
        <div class="api-section" id="auth" data-slug="auth">
            <h2>🔐 Authentication</h2>
            <p>All API requests require authentication. You can use an API key or an active PMS session.</p>

            <div class="auth-box">
                Generate your API key at <a href="<?= $_pubBase ?>/pms/pages/api_keys.php" style="color:#1e3d59; font-weight:600;">Settings → API Keys</a>.
            </div>

            <h3>Method 1 — Authorization Header (recommended)</h3>
            <div class="code-wrap">
                <div class="code-box">Authorization: Bearer YOUR_API_KEY</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3>Method 2 — X-API-Key Header</h3>
            <div class="code-wrap">
                <div class="code-box">X-API-Key: YOUR_API_KEY</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3>Method 3 — Query Parameter</h3>
            <div class="code-wrap">
                <div class="code-box">GET <?= $_apiBase ?>/projects.php?api_key=YOUR_API_KEY</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
        </div>

        <!-- ── RESPONSE FORMAT ── -->
        <div class="api-section" id="responses" data-slug="responses">
            <h2>📦 Response Format</h2>
            <p>All responses are JSON with a consistent envelope structure.</p>

            <h3>Success</h3>
            <div class="code-wrap">
                <div class="code-box">{
  <span class="key">"status"</span>:  <span class="string">"success"</span>,
  <span class="key">"message"</span>: <span class="string">"3 project(s) found."</span>,
  <span class="key">"data"</span>:    [ ... ]
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3>Error</h3>
            <div class="code-wrap">
                <div class="code-box">{
  <span class="key">"status"</span>:  <span class="string">"error"</span>,
  <span class="key">"message"</span>: <span class="string">"Project #99 not found."</span>,
  <span class="key">"data"</span>:    <span class="number">null</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
        </div>

        <!-- ── ERROR CODES ── -->
        <div class="api-section" id="errors" data-slug="errors">
            <h2>⚠️ HTTP Status Codes</h2>
            <table class="param-table">
                <thead><tr><th>Code</th><th>Meaning</th></tr></thead>
                <tbody>
                    <tr><td><code>200</code></td><td>Success</td></tr>
                    <tr><td><code>201</code></td><td>Created</td></tr>
                    <tr><td><code>204</code></td><td>No Content (OPTIONS preflight)</td></tr>
                    <tr><td><code>400</code></td><td>Bad Request — missing or invalid parameter</td></tr>
                    <tr><td><code>401</code></td><td>Unauthorized — missing or invalid API key</td></tr>
                    <tr><td><code>403</code></td><td>Forbidden — insufficient role permissions</td></tr>
                    <tr><td><code>404</code></td><td>Not Found — resource does not exist</td></tr>
                    <tr><td><code>405</code></td><td>Method Not Allowed</td></tr>
                    <tr><td><code>409</code></td><td>Conflict — e.g. duplicate email</td></tr>
                    <tr><td><code>422</code></td><td>Unprocessable — validation failed</td></tr>
                    <tr><td><code>500</code></td><td>Server Error</td></tr>
                </tbody>
            </table>
        </div>

        <!-- ── PROJECTS ── -->
        <div class="api-section" id="projects" data-slug="projects">
            <h2>📁 Projects API</h2>
            <p>Base URL: <code style="background:#f1f5f9;padding:2px 8px;border-radius:4px;color:#1e3d59;"><?= $_apiBase ?>/projects.php</code></p>

            <!-- GET all -->
            <h3><span class="method get">GET</span> List Projects</h3>
            <div class="endpoint"><span class="endpoint-desc">Returns all active projects. Supports filtering.</span></div>
            <div class="code-wrap">
                <div class="code-box">GET <?= $_apiBase ?>/projects.php
GET <?= $_apiBase ?>/projects.php?status=active
GET <?= $_apiBase ?>/projects.php?q=website</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
            <table class="param-table">
                <thead><tr><th>Param</th><th>Type</th><th>Description</th></tr></thead>
                <tbody>
                    <tr><td><code>status</code></td><td>string <span class="optional">optional</span></td><td>Filter by status: planning, active, on_hold, completed, cancelled</td></tr>
                    <tr><td><code>q</code></td><td>string <span class="optional">optional</span></td><td>Search by name or description</td></tr>
                    <tr><td><code>id</code></td><td>integer <span class="optional">optional</span></td><td>Get a single project by ID</td></tr>
                </tbody>
            </table>
            <button class="try-btn" onclick="openTryPanel('try-projects', '<?= $_apiBase ?>/projects.php', 'projects')">▶ Try it</button>

            <!-- Try it panel — Projects -->
            <div class="try-panel" id="try-projects" data-endpoint="projects"></div>

            <!-- POST -->
            <h3><span class="method post">POST</span> Create Project</h3>
            <p>Requires <strong>admin</strong> or <strong>manager</strong> role.</p>
            <div class="code-wrap">
                <div class="code-box">POST <?= $_apiBase ?>/projects.php
Content-Type: application/json

{
  <span class="key">"project_name"</span>: <span class="string">"Website Redesign"</span>,
  <span class="key">"description"</span>:  <span class="string">"Redesign the company website"</span>,
  <span class="key">"status"</span>:       <span class="string">"active"</span>,
  <span class="key">"budget"</span>:       <span class="number">15000</span>,
  <span class="key">"start_date"</span>:   <span class="string">"2026-01-01"</span>,
  <span class="key">"end_date"</span>:     <span class="string">"2026-06-30"</span>,
  <span class="key">"client_id"</span>:    <span class="number">1</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
            <table class="param-table">
                <thead><tr><th>Field</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
                <tbody>
                    <tr><td><code>project_name</code></td><td>string</td><td><span class="required">required</span></td><td>Project title</td></tr>
                    <tr><td><code>description</code></td><td>string</td><td><span class="optional">optional</span></td><td>Project description</td></tr>
                    <tr><td><code>status</code></td><td>enum</td><td><span class="optional">optional</span></td><td>Default: planning</td></tr>
                    <tr><td><code>budget</code></td><td>number</td><td><span class="optional">optional</span></td><td>Budget amount</td></tr>
                    <tr><td><code>start_date</code></td><td>date</td><td><span class="optional">optional</span></td><td>YYYY-MM-DD</td></tr>
                    <tr><td><code>end_date</code></td><td>date</td><td><span class="optional">optional</span></td><td>YYYY-MM-DD</td></tr>
                    <tr><td><code>client_id</code></td><td>integer</td><td><span class="optional">optional</span></td><td>Client ID</td></tr>
                </tbody>
            </table>

            <!-- PUT -->
            <h3><span class="method put">PUT</span> Update Project</h3>
            <div class="code-wrap">
                <div class="code-box">PUT <?= $_apiBase ?>/projects.php/1
Content-Type: application/json

{
  <span class="key">"status"</span>: <span class="string">"completed"</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <!-- DELETE -->
            <h3><span class="method delete">DELETE</span> Delete Project</h3>
            <p>Requires <strong>admin</strong> role. Performs a soft-delete.</p>
            <div class="code-wrap">
                <div class="code-box">DELETE <?= $_apiBase ?>/projects.php/1</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
        </div>

        <!-- ── TASKS ── -->
        <div class="api-section" id="tasks" data-slug="tasks">
            <h2>✅ Tasks API</h2>
            <p>Base URL: <code style="background:#f1f5f9;padding:2px 8px;border-radius:4px;color:#1e3d59;"><?= $_apiBase ?>/tasks.php</code></p>

            <h3><span class="method get">GET</span> List Tasks</h3>
            <div class="code-wrap">
                <div class="code-box">GET <?= $_apiBase ?>/tasks.php
GET <?= $_apiBase ?>/tasks.php?project_id=1
GET <?= $_apiBase ?>/tasks.php?status=in_progress
GET <?= $_apiBase ?>/tasks.php?priority=high
GET <?= $_apiBase ?>/tasks.php?assigned_to=2
GET <?= $_apiBase ?>/tasks.php?q=login</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
            <button class="try-btn" onclick="openTryPanel('try-tasks', '<?= $_apiBase ?>/tasks.php', 'tasks')">▶ Try it</button>

            <!-- Try it panel — Tasks -->
            <div class="try-panel" id="try-tasks" data-endpoint="tasks"></div>

            <h3><span class="method post">POST</span> Create Task</h3>
            <div class="code-wrap">
                <div class="code-box">POST <?= $_apiBase ?>/tasks.php
Content-Type: application/json

{
  <span class="key">"task_name"</span>:   <span class="string">"Design login page"</span>,
  <span class="key">"project_id"</span>:  <span class="number">1</span>,
  <span class="key">"assigned_to"</span>: <span class="number">2</span>,
  <span class="key">"priority"</span>:    <span class="string">"high"</span>,
  <span class="key">"status"</span>:      <span class="string">"todo"</span>,
  <span class="key">"deadline"</span>:    <span class="string">"2026-03-01"</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3><span class="method put">PUT</span> Update Task</h3>
            <div class="code-wrap">
                <div class="code-box">PUT <?= $_apiBase ?>/tasks.php/1
Content-Type: application/json

{
  <span class="key">"status"</span>: <span class="string">"done"</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3><span class="method delete">DELETE</span> Delete Task</h3>
            <p>Requires <strong>admin</strong> or <strong>manager</strong> role.</p>
            <div class="code-wrap">
                <div class="code-box">DELETE <?= $_apiBase ?>/tasks.php/1</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
        </div>

        <!-- ── USERS ── -->
        <div class="api-section" id="users" data-slug="users">
            <h2>👥 Users API</h2>
            <p>Base URL: <code style="background:#f1f5f9;padding:2px 8px;border-radius:4px;color:#1e3d59;"><?= $_apiBase ?>/users.php</code></p>
            <p>Password hashes are <strong>never</strong> returned in any response.</p>

            <h3><span class="method get">GET</span> List Users</h3>
            <div class="code-wrap">
                <div class="code-box">GET <?= $_apiBase ?>/users.php
GET <?= $_apiBase ?>/users.php?role=manager
GET <?= $_apiBase ?>/users.php?dept_id=1
GET <?= $_apiBase ?>/users.php?q=john</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
            <button class="try-btn" onclick="openTryPanel('try-users', '<?= $_apiBase ?>/users.php', 'users')">▶ Try it</button>

            <!-- Try it panel — Users -->
            <div class="try-panel" id="try-users" data-endpoint="users"></div>

            <h3><span class="method post">POST</span> Create User</h3>
            <p>Requires <strong>admin</strong> role.</p>
            <div class="code-wrap">
                <div class="code-box">POST <?= $_apiBase ?>/users.php
Content-Type: application/json

{
  <span class="key">"full_name"</span>: <span class="string">"Jane Doe"</span>,
  <span class="key">"email"</span>:     <span class="string">"jane@company.com"</span>,
  <span class="key">"password"</span>:  <span class="string">"secret123"</span>,
  <span class="key">"job_title"</span>: <span class="string">"Frontend Developer"</span>,
  <span class="key">"role"</span>:      <span class="string">"employee"</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3><span class="method put">PUT</span> Update User</h3>
            <p>Admins can update any user. Employees can only update their own profile.</p>
            <div class="code-wrap">
                <div class="code-box">PUT <?= $_apiBase ?>/users.php/1
Content-Type: application/json

{
  <span class="key">"job_title"</span>: <span class="string">"Senior Developer"</span>
}</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>

            <h3><span class="method delete">DELETE</span> Delete User</h3>
            <p>Requires <strong>admin</strong> role. Cannot delete your own account.</p>
            <div class="code-wrap">
                <div class="code-box">DELETE <?= $_apiBase ?>/users.php/1</div>
                <button class="copy-btn" onclick="copyCode(this)">Copy</button>
            </div>
        </div>

    </main>
</section>

<button id="apiBackTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top">↑</button>

<div id="footer"></div>

<script>
fetch('../components/header.html').then(r=>r.text()).then(h=>document.getElementById('header').innerHTML=h);
fetch('../components/footer.html').then(r=>r.text()).then(f=>document.getElementById('footer').innerHTML=f);

// ══════════════════════════════════════════════
//  ACTIVE SIDEBAR HIGHLIGHT ON SCROLL
// ══════════════════════════════════════════════
(function() {
    const sections = document.querySelectorAll('.api-section');
    const links    = document.querySelectorAll('.api-sidebar a[data-slug]');
    const backTop  = document.getElementById('apiBackTop');
    const map      = {};
    links.forEach(l => map[l.dataset.slug] = l);

    const obs = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                links.forEach(l => l.classList.remove('active'));
                if (map[e.target.dataset.slug]) map[e.target.dataset.slug].classList.add('active');
            }
        });
    }, { rootMargin: '-10% 0px -80% 0px' });

    sections.forEach(s => obs.observe(s));
    window.addEventListener('scroll', () => backTop.classList.toggle('visible', scrollY > 400), { passive: true });
    if (sections.length) links[0]?.classList.add('active');
})();

// ── Smooth scroll ─────────────────────────────
document.querySelectorAll('.api-sidebar a[data-slug]').forEach(a => {
    a.addEventListener('click', e => {
        e.preventDefault();
        const t = document.getElementById(a.dataset.slug);
        if (t) { t.scrollIntoView({ behavior: 'smooth', block: 'start' }); history.pushState(null,'','#'+a.dataset.slug); }
    });
});

// ── Copy code ─────────────────────────────────
function copyCode(btn) {
    const box  = btn.previousElementSibling;
    const text = box.innerText;
    navigator.clipboard.writeText(text).then(() => {
        btn.textContent = 'Copied!';
        setTimeout(() => btn.textContent = 'Copy', 2000);
    });
}

// ══════════════════════════════════════════════
//  TRY IT — INTERACTIVE API PLAYGROUND
// ══════════════════════════════════════════════

// Shared API key across all panels (persisted in sessionStorage)
let _sharedApiKey = sessionStorage.getItem('pms_api_key') || '';

/**
 * openTryPanel(panelId, defaultUrl, endpointType)
 * Builds the panel HTML on first open, then toggles visibility.
 */
function openTryPanel(panelId, defaultUrl, endpointType) {
    const panel = document.getElementById(panelId);
    if (!panel) return;

    // Build panel HTML once
    if (!panel.dataset.built) {
        panel.innerHTML = buildPanelHTML(panelId, defaultUrl, endpointType);
        panel.dataset.built = '1';
        // Restore shared key
        const keyInput = panel.querySelector('.try-key-input');
        if (keyInput && _sharedApiKey) keyInput.value = _sharedApiKey;
    }

    panel.classList.toggle('open');

    // Auto-run on first open
    if (panel.classList.contains('open') && !panel.dataset.ran) {
        panel.dataset.ran = '1';
        testAPI(panelId);
    }

    // Scroll panel into view
    if (panel.classList.contains('open')) {
        setTimeout(() => panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 100);
    }
}

function buildPanelHTML(panelId, defaultUrl, endpointType) {
    return `
    <div class="try-toolbar">
        <div class="try-toolbar-left">
            <input class="try-url-input"
                   id="${panelId}-url"
                   value="${defaultUrl}"
                   placeholder="API endpoint URL"
                   onkeydown="if(event.key==='Enter') testAPI('${panelId}')">
            <input class="try-key-input"
                   id="${panelId}-key"
                   placeholder="API key (optional if logged in)"
                   oninput="saveKey(this.value)"
                   title="Your API key — leave blank if you have an active PMS session">
        </div>
        <button class="try-send-btn" id="${panelId}-send" onclick="testAPI('${panelId}')">
            ▶ Send
        </button>
        <button class="try-close-btn" onclick="closeTryPanel('${panelId}')" title="Close">✕</button>
    </div>

    <div class="try-status-bar" id="${panelId}-status">
        <span class="try-status-dot idle" id="${panelId}-dot"></span>
        <span class="try-status-text" id="${panelId}-status-text">Ready — click Send to run the request</span>
    </div>

    <div class="try-result-area" id="${panelId}-result-area">
        <div style="padding:24px; color:#475569; font-size:13px; text-align:center;">
            Click <strong style="color:#38bdf8">▶ Send</strong> to execute the request
        </div>
    </div>

    <div class="try-view-toggle" id="${panelId}-view-toggle" style="display:none;">
        <button class="try-view-btn active" id="${panelId}-view-cards" onclick="switchView('${panelId}','cards')">🃏 Cards</button>
        <button class="try-view-btn"        id="${panelId}-view-json"  onclick="switchView('${panelId}','json')">{ } JSON</button>
    </div>`;
}

function closeTryPanel(panelId) {
    document.getElementById(panelId)?.classList.remove('open');
}

function saveKey(val) {
    _sharedApiKey = val;
    sessionStorage.setItem('pms_api_key', val);
    // Sync to all other panels
    document.querySelectorAll('.try-key-input').forEach(i => { if (i.value !== val) i.value = val; });
}

// ── Store last response per panel for view switching ──
const _panelData = {};

/**
 * testAPI(panelId)
 * Core function: fetches the URL, shows loading, renders result.
 */
async function testAPI(panelId) {
    const urlInput  = document.getElementById(`${panelId}-url`);
    const keyInput  = document.getElementById(`${panelId}-key`);
    const sendBtn   = document.getElementById(`${panelId}-send`);
    const resultArea = document.getElementById(`${panelId}-result-area`);
    const dot        = document.getElementById(`${panelId}-dot`);
    const statusText = document.getElementById(`${panelId}-status-text`);
    const statusBar  = document.getElementById(`${panelId}-status`);
    const viewToggle = document.getElementById(`${panelId}-view-toggle`);

    if (!urlInput || !resultArea) return;

    const url = urlInput.value.trim();
    const key = (keyInput?.value || _sharedApiKey || '').trim();

    if (!url) { statusText.textContent = '⚠ Please enter a URL'; return; }

    // ── Loading state ──
    sendBtn.disabled    = true;
    sendBtn.textContent = '⏳ Sending…';
    dot.className       = 'try-status-dot loading';
    statusText.textContent = 'Sending request…';
    if (viewToggle) viewToggle.style.display = 'none';

    resultArea.innerHTML = `
        <div class="try-loading">
            <div class="try-spinner"></div>
            <span>Fetching from API…</span>
        </div>`;

    const startTime = Date.now();

    try {
        const headers = { 'Accept': 'application/json' };
        if (key) headers['Authorization'] = 'Bearer ' + key;

        const res  = await fetch(url, { headers, credentials: 'include' });
        const elapsed = Date.now() - startTime;
        const text = await res.text();

        let json;
        try { json = JSON.parse(text); } catch(e) { json = null; }

        // ── Update status bar ──
        const isOk = res.ok;
        dot.className = `try-status-dot ${isOk ? 'success' : 'error'}`;
        statusText.textContent = isOk
            ? `✓ ${json?.message || 'Request successful'}`
            : `✗ ${json?.message || res.statusText || 'Request failed'}`;

        const codeEl = document.createElement('span');
        codeEl.className = `try-status-code ${isOk ? 'ok' : 'err'}`;
        codeEl.textContent = `HTTP ${res.status}`;
        const timeEl = document.createElement('span');
        timeEl.className = 'try-time';
        timeEl.textContent = `${elapsed}ms`;
        // Clear old code/time
        statusBar.querySelectorAll('.try-status-code, .try-time').forEach(e => e.remove());
        statusBar.appendChild(codeEl);
        statusBar.appendChild(timeEl);

        if (!isOk || !json) {
            // Show error
            resultArea.innerHTML = `
                <div class="try-error">
                    <div class="try-error-title">⚠ ${res.status} ${res.statusText}</div>
                    <pre style="margin:0">${syntaxHighlight(json || text)}</pre>
                </div>`;
            return;
        }

        // ── Store data for view switching ──
        const endpointType = document.getElementById(panelId)?.dataset.endpoint || '';
        _panelData[panelId] = { json, endpointType, rawText: text };

        // ── Determine if we can show cards ──
        const data = json.data;
        const canShowCards = Array.isArray(data) && data.length > 0 &&
                             ['tasks','projects','users'].includes(endpointType);

        if (canShowCards && viewToggle) {
            viewToggle.style.display = 'flex';
            // Default: cards view
            renderCards(panelId, data, endpointType, resultArea);
            document.getElementById(`${panelId}-view-cards`)?.classList.add('active');
            document.getElementById(`${panelId}-view-json`)?.classList.remove('active');
        } else {
            // JSON view only
            renderJSON(panelId, json, resultArea);
            if (viewToggle) viewToggle.style.display = 'none';
        }

    } catch (err) {
        dot.className = 'try-status-dot error';
        statusText.textContent = '✗ Network error — check the URL and CORS settings';
        resultArea.innerHTML = `
            <div class="try-error">
                <div class="try-error-title">⚠ Network Error</div>
                <div>${escHtml(err.message)}</div>
                <div style="margin-top:8px; color:#94a3b8; font-size:11px;">
                    Make sure the PMS server is running and the URL is correct.
                </div>
            </div>`;
    } finally {
        sendBtn.disabled    = false;
        sendBtn.textContent = '▶ Send';
    }
}

// ── Switch between cards and JSON view ────────
function switchView(panelId, view) {
    const d = _panelData[panelId];
    if (!d) return;
    const resultArea = document.getElementById(`${panelId}-result-area`);
    document.getElementById(`${panelId}-view-cards`)?.classList.toggle('active', view === 'cards');
    document.getElementById(`${panelId}-view-json`)?.classList.toggle('active',  view === 'json');
    if (view === 'cards') {
        renderCards(panelId, d.json.data, d.endpointType, resultArea);
    } else {
        renderJSON(panelId, d.json, resultArea);
    }
}

// ── Render formatted JSON ──────────────────────
function renderJSON(panelId, json, container) {
    container.innerHTML = `<pre id="apiResult">${syntaxHighlight(json)}</pre>`;
}

// ── Render card views ──────────────────────────
function renderCards(panelId, data, type, container) {
    if (!Array.isArray(data) || data.length === 0) {
        container.innerHTML = `<div style="padding:24px; color:#475569; text-align:center; font-size:13px;">📭 No records found</div>`;
        return;
    }

    let html = '<div class="try-cards">';

    if (type === 'tasks') {
        data.forEach(t => {
            const status   = t.status   || 'todo';
            const priority = t.priority || 'medium';
            html += `
            <div class="try-card" style="border-left-color:${priorityColor(priority)}">
                <div class="try-card-title">${escHtml(t.task_name || t.title || 'Untitled')}</div>
                ${t.project_name ? `<div style="font-size:11px;color:#64748b;margin-bottom:4px;">📁 ${escHtml(t.project_name)}</div>` : ''}
                <div class="try-card-meta">
                    <span class="try-card-badge ${status}">${status.replace('_',' ')}</span>
                    <span class="try-card-badge ${priority}">${priority}</span>
                    ${t.assigned_name ? `<span>👤 ${escHtml(t.assigned_name)}</span>` : ''}
                    ${t.deadline      ? `<span>📅 ${escHtml(t.deadline)}</span>`      : ''}
                </div>
            </div>`;
        });

    } else if (type === 'projects') {
        data.forEach(p => {
            const status = p.status || 'planning';
            html += `
            <div class="try-project-card" style="border-left-color:${statusColor(status)}">
                <div class="try-project-title">${escHtml(p.project_name || 'Untitled')}</div>
                <div class="try-project-meta">
                    <span class="try-card-badge ${status}">${status.replace('_',' ')}</span>
                    ${p.client_name ? `<span style="color:#94a3b8">🤝 ${escHtml(p.client_name)}</span>` : ''}
                    ${p.budget      ? `<span style="color:#94a3b8">💰 ${Number(p.budget).toLocaleString()}</span>` : ''}
                    ${p.end_date    ? `<span style="color:#94a3b8">📅 ${escHtml(p.end_date)}</span>` : ''}
                </div>
                ${p.progress ? `
                <div style="margin-top:10px;">
                    <div style="background:#0f172a;border-radius:4px;height:5px;overflow:hidden;">
                        <div style="height:100%;width:${p.progress.percent||0}%;background:#10b981;border-radius:4px;transition:width .4s;"></div>
                    </div>
                    <div style="font-size:10px;color:#64748b;margin-top:3px;">${p.progress.percent||0}% complete</div>
                </div>` : ''}
            </div>`;
        });

    } else if (type === 'users') {
        data.forEach(u => {
            const initials = (u.full_name || 'U').split(' ').map(w => w[0]).join('').substring(0,2).toUpperCase();
            html += `
            <div class="try-user-card">
                <div class="try-user-avatar">${escHtml(initials)}</div>
                <div>
                    <div class="try-user-name">${escHtml(u.full_name || 'Unknown')}</div>
                    <div class="try-user-title">${escHtml(u.job_title || u.role || '')}</div>
                    ${u.dept_name ? `<div style="font-size:10px;color:#475569;margin-top:2px;">🏢 ${escHtml(u.dept_name)}</div>` : ''}
                </div>
            </div>`;
        });
    }

    html += '</div>';
    container.innerHTML = html;
}

// ── JSON syntax highlighter ────────────────────
function syntaxHighlight(json) {
    const str = typeof json === 'string' ? json : JSON.stringify(json, null, 2);
    return str
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, match => {
            let cls = 'json-number';
            if (/^"/.test(match)) {
                cls = /:$/.test(match) ? 'json-key' : 'json-string';
            } else if (/true|false/.test(match)) {
                cls = 'json-bool';
            } else if (/null/.test(match)) {
                cls = 'json-null';
            }
            return `<span class="${cls}">${match}</span>`;
        });
}

// ── Helpers ───────────────────────────────────
function escHtml(s) {
    return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function priorityColor(p) {
    return { low:'#10b981', medium:'#f59e0b', high:'#ef4444', critical:'#7f1d1d' }[p] || '#334155';
}

function statusColor(s) {
    return { planning:'#94a3b8', active:'#10b981', on_hold:'#f59e0b', completed:'#3b82f6', cancelled:'#ef4444' }[s] || '#334155';
}
</script>
</body>
</html>
