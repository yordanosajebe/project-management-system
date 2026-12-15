<?php
// ============================================
//  Email — dynamic PHP version
// ============================================
$_pubBase = '/project-management-system';
$_pmsBase = $_pubBase . '/pms';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
    /* ── PAGE HEADER ── */
    .em-page-header {
        padding: 40px 0 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }
    .em-page-header h1 { font-size: 28px; color: #1e3d59; font-weight: 700; margin: 0; }
    .em-page-header p  { color: #666; font-size: 14px; margin: 4px 0 0; }

    .em-compose-trigger {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 20px;
        background: #1e3d59;
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        font-family: inherit;
        transition: background .2s, transform .15s;
        box-shadow: 0 2px 10px rgba(30,61,89,0.25);
    }
    .em-compose-trigger:hover { background: #16324a; transform: translateY(-1px); }

    /* ── SEARCH ── */
    .em-search-wrap {
        position: relative;
        max-width: 320px;
        flex: 1;
    }
    .em-search-wrap input {
        width: 100%;
        padding: 9px 14px 9px 36px;
        border: 1.5px solid #dbe4ee;
        border-radius: 9px;
        font-size: 13.5px;
        outline: none;
        font-family: inherit;
        transition: border-color .2s;
        margin: 0;
        background: white;
    }
    .em-search-wrap input:focus { border-color: #1e3d59; }
    .em-search-icon {
        position: absolute;
        left: 11px; top: 50%;
        transform: translateY(-50%);
        font-size: 14px;
        pointer-events: none;
        color: #94a3b8;
    }

    /* ── LAYOUT ── */
    .em-layout {
        display: grid;
        grid-template-columns: 220px 1fr 1fr;
        gap: 16px;
        padding-bottom: 80px;
        align-items: start;
    }

    /* ── SIDEBAR ── */
    .em-sidebar {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        padding: 18px 14px;
        position: sticky;
        top: 90px;
    }
    .em-sidebar-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .8px;
        color: #94a3b8;
        padding: 0 6px;
        margin-bottom: 10px;
    }
    .em-folder-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 9px 10px;
        border-radius: 9px;
        text-decoration: none;
        color: #555;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
        font-family: inherit;
        transition: background .15s, color .15s;
        margin-bottom: 2px;
        border-left: 3px solid transparent;
    }
    .em-folder-link:hover { background: #f4f6f9; color: #1e3d59; }
    .em-folder-link.active {
        background: #eef2ff;
        color: #1e3d59;
        font-weight: 700;
        border-left-color: #1e3d59;
    }
    .em-folder-left { display: flex; align-items: center; gap: 8px; }
    .em-badge {
        background: #ef4444;
        color: white;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 8px;
        min-width: 18px;
        text-align: center;
        display: none;
    }

    /* ── MESSAGE LIST ── */
    .em-list-panel {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .em-list-header {
        padding: 14px 18px;
        border-bottom: 1px solid #e8edf2;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    #folderHeading {
        font-size: 16px;
        font-weight: 700;
        color: #1e3d59;
        margin: 0;
    }
    #emailList {
        flex: 1;
        overflow-y: auto;
        max-height: calc(100vh - 260px);
        scrollbar-width: thin;
        scrollbar-color: #dbe4ee transparent;
    }

    /* Email list item */
    .em-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 16px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background .15s;
        position: relative;
    }
    .em-item:hover   { background: #f8fafc; }
    .em-item.em-active { background: #eef2ff; }
    .em-item.em-unread .em-item-from    { font-weight: 700; color: #1e293b; }
    .em-item.em-unread .em-item-subject { font-weight: 700; color: #1e293b; }

    .em-item-star {
        font-size: 16px;
        color: #cbd5e1;
        cursor: pointer;
        flex-shrink: 0;
        padding: 2px;
        transition: color .15s, transform .15s;
        line-height: 1;
        margin-top: 2px;
    }
    .em-item-star:hover  { color: #f59e0b; transform: scale(1.2); }
    .em-item-star.starred { color: #f59e0b; }

    .em-item-body { flex: 1; min-width: 0; }
    .em-item-top  { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 3px; }
    .em-item-from    { font-size: 13.5px; font-weight: 500; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .em-item-time    { font-size: 11.5px; color: #94a3b8; flex-shrink: 0; }
    .em-item-subject { font-size: 13px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 2px; }
    .em-item-preview { font-size: 12px; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .em-unread-dot {
        position: absolute;
        right: 14px; top: 50%;
        transform: translateY(-50%);
        width: 8px; height: 8px;
        background: #1e3d59;
        border-radius: 50%;
    }

    /* ── READ PANE ── */
    .em-read-panel {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    #readPane {
        flex: 1;
        overflow-y: auto;
        max-height: calc(100vh - 200px);
        scrollbar-width: thin;
        scrollbar-color: #dbe4ee transparent;
    }

    .em-read-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 60px 20px;
        color: #94a3b8;
        text-align: center;
        height: 100%;
        min-height: 300px;
    }
    .em-read-empty span { font-size: 52px; margin-bottom: 14px; opacity: .5; }
    .em-read-empty p    { font-size: 14px; }

    .em-read-header {
        padding: 24px 28px 18px;
        border-bottom: 1px solid #e8edf2;
    }
    .em-read-subject {
        font-size: 20px;
        font-weight: 700;
        color: #1e3d59;
        margin: 0 0 12px;
        line-height: 1.3;
    }
    .em-read-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 13px;
        color: #64748b;
        margin-bottom: 14px;
    }
    .em-read-meta strong { color: #334155; }
    .em-read-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .em-action-btn {
        padding: 7px 14px;
        border: 1.5px solid #dbe4ee;
        background: white;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        font-family: inherit;
        transition: background .15s, border-color .15s;
        color: #334155;
    }
    .em-action-btn:hover { background: #f4f6f9; border-color: #1e3d59; color: #1e3d59; }
    .em-action-btn.starred { color: #f59e0b; border-color: #f59e0b; }
    .em-danger-btn:hover { background: #fff1f2; border-color: #ef4444; color: #ef4444; }

    .em-read-body {
        padding: 24px 28px;
        font-size: 14.5px;
        color: #334155;
        line-height: 1.8;
        white-space: pre-wrap;
        word-break: break-word;
    }

    /* ── LOADING / EMPTY / ERROR ── */
    .em-loading {
        display: flex; align-items: center; justify-content: center;
        gap: 12px; padding: 40px; color: #888; font-size: 14px;
    }
    .em-spinner {
        width: 20px; height: 20px;
        border: 3px solid #dbe4ee; border-top-color: #1e3d59;
        border-radius: 50%; animation: emSpin .7s linear infinite;
    }
    @keyframes emSpin { to { transform: rotate(360deg); } }
    .em-empty {
        display: flex; flex-direction: column; align-items: center;
        justify-content: center; padding: 48px 20px; color: #94a3b8; text-align: center;
    }
    .em-empty span { font-size: 40px; margin-bottom: 10px; opacity: .5; }
    .em-empty p    { font-size: 13.5px; margin: 0; }
    .em-error { padding: 20px; color: #ef4444; font-size: 14px; }

    /* ── AUTH WALL ── */
    .em-auth-wall {
        display: flex; flex-direction: column; align-items: center;
        justify-content: center; padding: 60px 20px; text-align: center; color: #64748b;
    }
    .em-auth-wall span { font-size: 52px; margin-bottom: 14px; }
    .em-auth-wall h3   { color: #1e3d59; font-size: 20px; margin-bottom: 8px; }
    .em-auth-wall p    { font-size: 14px; margin-bottom: 20px; }
    .em-login-btn {
        display: inline-block; padding: 11px 24px;
        background: #1e3d59; color: white; border-radius: 9px;
        text-decoration: none; font-weight: 700; font-size: 14px;
        transition: background .2s;
    }
    .em-login-btn:hover { background: #16324a; }

    /* ── COMPOSE MODAL ── */
    .em-modal-backdrop {
        display: none;
        position: fixed; inset: 0;
        background: rgba(0,0,0,0.45);
        z-index: 1000;
        align-items: center; justify-content: center;
        padding: 20px;
        backdrop-filter: blur(2px);
    }
    .em-modal-backdrop.open { display: flex; }

    .em-modal {
        background: white;
        border-radius: 16px;
        width: 100%; max-width: 540px;
        box-shadow: 0 24px 64px rgba(0,0,0,0.22);
        animation: emModalIn .22s ease;
        overflow: hidden;
    }
    @keyframes emModalIn {
        from { opacity: 0; transform: translateY(-14px) scale(.97); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .em-modal-header {
        display: flex; align-items: center; justify-content: space-between;
        padding: 18px 24px 14px; border-bottom: 1px solid #e8edf2;
    }
    .em-modal-header h3 { font-size: 17px; font-weight: 700; color: #1e3d59; margin: 0; }
    .em-modal-close {
        width: 30px; height: 30px; border: none; background: #f1f5f9;
        border-radius: 7px; cursor: pointer; font-size: 14px; color: #64748b;
        display: flex; align-items: center; justify-content: center; transition: .15s;
    }
    .em-modal-close:hover { background: #fee2e2; color: #ef4444; }

    .em-modal-body { padding: 18px 24px; }

    .em-form-group { margin-bottom: 14px; }
    .em-form-group label {
        display: block; font-size: 12.5px; font-weight: 600;
        color: #334155; margin-bottom: 5px;
    }
    .em-form-group input,
    .em-form-group textarea {
        width: 100%; padding: 10px 13px;
        border: 1.5px solid #dbe4ee; border-radius: 9px;
        font-size: 14px; font-family: inherit; color: #1e293b;
        outline: none; transition: border-color .2s, box-shadow .2s;
        background: white; margin: 0;
    }
    .em-form-group input:focus,
    .em-form-group textarea:focus {
        border-color: #1e3d59;
        box-shadow: 0 0 0 3px rgba(30,61,89,0.08);
    }
    .em-form-group textarea { resize: vertical; min-height: 120px; }
    .em-form-group input.em-field-error,
    .em-form-group textarea.em-field-error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
    }
    .em-error-msg { display: block; font-size: 12px; color: #ef4444; margin-top: 4px; }

    .em-modal-footer {
        padding: 14px 24px 18px; border-top: 1px solid #e8edf2;
        display: flex; justify-content: flex-end; gap: 10px;
    }
    .em-send-btn {
        padding: 10px 22px; background: #1e3d59; color: white;
        border: none; border-radius: 9px; font-size: 14px; font-weight: 700;
        cursor: pointer; font-family: inherit; transition: background .2s, transform .15s;
    }
    .em-send-btn:hover   { background: #16324a; transform: translateY(-1px); }
    .em-send-btn:disabled { opacity: .65; cursor: not-allowed; transform: none; }
    .em-cancel-btn {
        padding: 10px 18px; background: #f1f5f9; color: #555;
        border: none; border-radius: 9px; font-size: 14px; font-weight: 600;
        cursor: pointer; font-family: inherit; transition: background .15s;
    }
    .em-cancel-btn:hover { background: #e2e8f0; }

    .em-compose-msg {
        padding: 10px 14px; border-radius: 8px; font-size: 13.5px;
        font-weight: 500; margin-bottom: 12px; display: none;
    }
    .em-compose-msg-success { background: #d1fae5; color: #065f46; display: block; }
    .em-compose-msg-error   { background: #fee2e2; color: #991b1b; display: block; }

    /* ── RESPONSIVE ── */
    @media (max-width: 1024px) {
        .em-layout { grid-template-columns: 200px 1fr; }
        .em-read-panel { display: none; }
    }
    @media (max-width: 768px) {
        .em-layout { grid-template-columns: 1fr; }
        .em-sidebar { position: static; }
        .em-modal { max-width: 100%; border-radius: 12px 12px 0 0; }
        .em-modal-backdrop { align-items: flex-end; padding: 0; }
    }
    </style>
</head>
<body>

<!-- ── PUBLIC HEADER ── -->
<div id="header"></div>

<!-- ══════════════════════════════════════════
     PAGE HEADER
══════════════════════════════════════════ -->
<section class="container">
    <div class="em-page-header">
        <div>
            <h1>📧 Email</h1>
            <p>Internal messaging and support communication</p>
        </div>
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
            <div class="em-search-wrap">
                <span class="em-search-icon">🔍</span>
                <input type="text" id="emailSearch" placeholder="Search messages…" autocomplete="off">
            </div>
            <button class="em-compose-trigger" onclick="EmailApp.openCompose()">
                ✏️ Compose
            </button>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════
     MAIN LAYOUT
══════════════════════════════════════════ -->
<section class="container em-layout">

    <!-- ── SIDEBAR ── -->
    <aside class="em-sidebar">
        <div class="em-sidebar-title">Folders</div>

        <button class="em-folder-link active" data-folder="inbox"
                onclick="EmailApp.loadFolder('inbox')">
            <span class="em-folder-left">📥 Inbox</span>
            <span class="em-badge" id="badge-inbox"></span>
        </button>

        <button class="em-folder-link" data-folder="sent"
                onclick="EmailApp.loadFolder('sent')">
            <span class="em-folder-left">📤 Sent</span>
            <span class="em-badge" id="badge-sent" style="background:#64748b;"></span>
        </button>

        <button class="em-folder-link" data-folder="important"
                onclick="EmailApp.loadFolder('important')">
            <span class="em-folder-left">⭐ Important</span>
            <span class="em-badge" id="badge-important" style="background:#f59e0b;"></span>
        </button>

        <button class="em-folder-link" data-folder="trash"
                onclick="EmailApp.loadFolder('trash')">
            <span class="em-folder-left">🗑️ Trash</span>
            <span class="em-badge" id="badge-trash" style="background:#94a3b8;"></span>
        </button>

        <div style="margin-top:20px; padding-top:16px; border-top:1px solid #f1f5f9;">
            <a href="<?= $_pmsBase ?>/pages/messages.php"
               style="display:flex; align-items:center; gap:8px; padding:9px 10px; border-radius:9px; text-decoration:none; color:#555; font-size:13.5px; transition:.15s;"
               onmouseover="this.style.background='#f4f6f9'"
               onmouseout="this.style.background=''">
                💬 PMS Messages
            </a>
        </div>
    </aside>

    <!-- ── MESSAGE LIST ── -->
    <div class="em-list-panel">
        <div class="em-list-header">
            <h2 id="folderHeading">📥 Inbox</h2>
        </div>
        <div id="emailList">
            <div class="em-loading">
                <div class="em-spinner"></div>
                <span>Loading messages…</span>
            </div>
        </div>
    </div>

    <!-- ── READ PANE ── -->
    <div class="em-read-panel">
        <div id="readPane">
            <div class="em-read-empty">
                <span>✉️</span>
                <p>Select a message to read</p>
            </div>
        </div>
    </div>

</section>

<!-- ══════════════════════════════════════════
     COMPOSE MODAL
══════════════════════════════════════════ -->
<div class="em-modal-backdrop" id="composeModal">
    <div class="em-modal" role="dialog" aria-modal="true" aria-labelledby="composeTitle">

        <div class="em-modal-header">
            <h3 id="composeTitle">✏️ New Message</h3>
            <button class="em-modal-close" onclick="EmailApp.closeCompose()" aria-label="Close">✕</button>
        </div>

        <div class="em-modal-body">
            <div class="em-compose-msg" id="composeMsgEl"></div>

            <form id="composeForm" novalidate>
                <div class="em-form-group">
                    <label for="composeTo">To <span style="color:#ef4444">*</span></label>
                    <input type="text" id="composeTo" name="to"
                           placeholder="Email address or name"
                           list="contactsList" autocomplete="off">
                    <datalist id="contactsList"></datalist>
                </div>
                <div class="em-form-group">
                    <label for="composeSubject">Subject <span style="color:#ef4444">*</span></label>
                    <input type="text" id="composeSubject" name="subject"
                           placeholder="Message subject" maxlength="255">
                </div>
                <div class="em-form-group">
                    <label for="composeBody">Message <span style="color:#ef4444">*</span></label>
                    <textarea id="composeBody" name="body" rows="6"
                              placeholder="Write your message…" maxlength="5000"></textarea>
                </div>
            </form>
        </div>

        <div class="em-modal-footer">
            <button class="em-cancel-btn" onclick="EmailApp.closeCompose()">Cancel</button>
            <button class="em-send-btn" type="submit" form="composeForm"
                    onclick="document.getElementById('composeForm').dispatchEvent(new Event('submit'))">
                📤 Send
            </button>
        </div>

    </div>
</div>

<!-- ── PUBLIC FOOTER ── -->
<div id="footer"></div>

<!-- ══════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════ -->
<script src="email.js"></script>
<script>
fetch('../components/header.html')
    .then(r => r.text())
    .then(h => document.getElementById('header').innerHTML = h);

fetch('../components/footer.html')
    .then(r => r.text())
    .then(f => document.getElementById('footer').innerHTML = f);
</script>

</body>
</html>
