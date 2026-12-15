<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'You');
$openWith = (int)($_GET['with'] ?? 0);

$pageTitle = 'Live Chat';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

        <!-- ══════════════════════════════════════
             FULL-HEIGHT CHAT WRAPPER
        ══════════════════════════════════════ -->
        <div class="chat-root">

            <!-- ── LEFT SIDEBAR ── -->
            <aside class="chat-sidebar">

                <!-- Sidebar Header -->
                <div class="cs-header">
                    <div class="cs-title">
                        <span class="cs-icon">💬</span>
                        <span>Live Chat</span>
                    </div>
                    <div class="cs-subtitle">Team Messaging</div>
                </div>

                <!-- Search -->
                <div class="cs-search">
                    <span class="cs-search-icon">🔍</span>
                    <input id="contactSearch" type="text" placeholder="Search contacts..."
                           oninput="filterContacts(this.value)">
                </div>

                <!-- Contacts label -->
                <div class="cs-label">CONTACTS</div>

                <!-- Contact list -->
                <div id="contactList" class="cs-contacts"></div>

            </aside>

            <!-- ── RIGHT CHAT AREA ── -->
            <main class="chat-main">

                <!-- Empty state -->
                <div id="emptyState" class="chat-empty">
                    <div class="chat-empty-icon">💬</div>
                    <h3>Start a Conversation</h3>
                    <p>Select a team member from the left panel to begin chatting in real-time.</p>
                </div>

                <!-- Active conversation -->
                <div id="conversation" class="chat-conversation" style="display:none;">

                    <!-- Chat Header -->
                    <div class="chat-header">
                        <div class="ch-avatar" id="chatAvatar"></div>
                        <div class="ch-info">
                            <div class="ch-name" id="chatName"></div>
                            <div class="ch-status" id="chatStatus"></div>
                        </div>
                        <div class="ch-actions">
                            <button class="ch-btn" title="Search in chat">🔍</button>
                            <button class="ch-btn" title="More options">⋯</button>
                        </div>
                    </div>

                    <!-- Messages area -->
                    <div id="messages" class="chat-messages"></div>

                    <!-- Input area -->
                    <div class="chat-input-area">
                        <div class="chat-input-box">
                            <textarea id="msgInput"
                                placeholder="Type your message... (Enter to send)"
                                rows="1"
                                onkeydown="handleKey(event)"
                                oninput="autoResize(this)"></textarea>
                            <div class="chat-input-actions">
                                <button class="input-emoji-btn" title="Emoji">😊</button>
                                <button class="input-send-btn" onclick="sendMessage()" title="Send">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <path d="M22 2L11 13" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M22 2L15 22L11 13L2 9L22 2Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                </div><!-- end conversation -->

            </main>

        </div><!-- end chat-root -->

<style>
/* ══════════════════════════════════════════
   CHAT ROOT — full height split layout
══════════════════════════════════════════ */
.chat-root {
    display: flex;
    height: calc(100vh - var(--topbar-h));
    overflow: hidden;
    background: #f4f6f9;
}

/* ══════════════════════════════════════════
   LEFT SIDEBAR
══════════════════════════════════════════ */
.chat-sidebar {
    width: 280px;
    min-width: 260px;
    background: #1e3d59;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    flex-shrink: 0;
}

/* Sidebar header */
.cs-header {
    padding: 22px 20px 16px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.cs-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 20px;
    font-weight: 700;
    color: white;
    margin-bottom: 4px;
}
.cs-icon { font-size: 22px; }
.cs-subtitle {
    font-size: 12px;
    color: rgba(255,255,255,0.45);
    padding-left: 32px;
}

/* Search */
.cs-search {
    margin: 14px 16px 8px;
    background: rgba(255,255,255,0.1);
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 12px;
}
.cs-search-icon { font-size: 13px; opacity: .6; }
.cs-search input {
    background: none;
    border: none;
    outline: none;
    color: white;
    font-size: 13px;
    width: 100%;
    font-family: inherit;
}
.cs-search input::placeholder { color: rgba(255,255,255,0.4); }

/* Section label */
.cs-label {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    color: rgba(255,255,255,0.35);
    padding: 10px 20px 6px;
}

/* Contacts list */
.cs-contacts {
    flex: 1;
    overflow-y: auto;
    padding: 4px 0 12px;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,0.1) transparent;
}
.cs-contacts::-webkit-scrollbar { width: 4px; }
.cs-contacts::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 4px; }

/* Contact item */
.contact-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 20px;
    cursor: pointer;
    transition: background .15s;
    border-left: 3px solid transparent;
    position: relative;
}
.contact-item:hover {
    background: rgba(255,255,255,0.07);
}
.contact-item.active {
    background: rgba(255,255,255,0.12);
    border-left-color: white;
}

/* Avatar */
.contact-avatar {
    width: 42px; height: 42px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    color: white;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 15px;
    flex-shrink: 0;
    position: relative;
}
.online-dot {
    position: absolute; bottom: 1px; right: 1px;
    width: 11px; height: 11px; border-radius: 50%;
    background: #10b981;
    border: 2px solid #1e3d59;
}

/* Contact info */
.contact-info { flex: 1; min-width: 0; }
.contact-name {
    font-size: 14px; font-weight: 600;
    color: white;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.contact-preview {
    font-size: 12px;
    color: rgba(255,255,255,0.45);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    margin-top: 2px;
}

/* Unread badge */
.unread-badge {
    background: #10b981;
    color: white;
    border-radius: 10px;
    padding: 2px 7px;
    font-size: 11px;
    font-weight: 700;
    flex-shrink: 0;
}

/* ══════════════════════════════════════════
   RIGHT CHAT MAIN
══════════════════════════════════════════ */
.chat-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: #f4f6f9;
}

/* Empty state */
.chat-empty {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 40px;
    color: #64748b;
}
.chat-empty-icon {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: .6;
}
.chat-empty h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
}
.chat-empty p {
    font-size: 14px;
    color: #64748b;
    max-width: 300px;
    line-height: 1.6;
}

/* Active conversation */
.chat-conversation {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* ── Chat Header ── */
.chat-header {
    background: white;
    padding: 14px 22px;
    display: flex;
    align-items: center;
    gap: 14px;
    border-bottom: 1px solid #e8edf2;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    flex-shrink: 0;
}
.ch-avatar {
    width: 44px; height: 44px;
    border-radius: 50%;
    background: #1e3d59;
    color: white;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 17px;
    flex-shrink: 0;
}
.ch-info { flex: 1; }
.ch-name {
    font-size: 15px;
    font-weight: 700;
    color: #1e293b;
}
.ch-status {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}
.ch-actions { display: flex; gap: 6px; }
.ch-btn {
    width: 34px; height: 34px;
    border: none; background: #f4f6f9;
    border-radius: 8px; cursor: pointer;
    font-size: 15px;
    display: flex; align-items: center; justify-content: center;
    transition: background .2s;
}
.ch-btn:hover { background: #e8edf2; }

/* ── Messages ── */
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 24px 28px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    scrollbar-width: thin;
    scrollbar-color: #dbe4ee transparent;
}
.chat-messages::-webkit-scrollbar { width: 5px; }
.chat-messages::-webkit-scrollbar-thumb { background: #dbe4ee; border-radius: 4px; }

/* Date divider */
.date-divider {
    text-align: center;
    font-size: 11px;
    color: #94a3b8;
    margin: 12px 0 6px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.date-divider::before,
.date-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: #e2e8f0;
}

/* Bubble wrapper */
.bubble-wrap {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    margin-bottom: 2px;
}
.bubble-wrap.mine { flex-direction: row-reverse; }

/* Bubble */
.bubble {
    max-width: 62%;
    padding: 10px 15px;
    border-radius: 18px;
    font-size: 14px;
    line-height: 1.5;
    word-wrap: break-word;
    white-space: pre-wrap;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.bubble.them {
    background: white;
    color: #1e293b;
    border-bottom-left-radius: 4px;
}
.bubble.mine {
    background: #1e3d59;
    color: white;
    border-bottom-right-radius: 4px;
}

/* Bubble time */
.bubble-time {
    font-size: 10px;
    color: #94a3b8;
    margin-bottom: 3px;
    flex-shrink: 0;
    white-space: nowrap;
}

/* ── Input Area ── */
.chat-input-area {
    padding: 16px 22px 20px;
    background: #f4f6f9;
    flex-shrink: 0;
}
.chat-input-box {
    background: white;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    display: flex;
    align-items: flex-end;
    padding: 10px 10px 10px 18px;
    gap: 10px;
    border: 1.5px solid #e8edf2;
    transition: border-color .2s;
}
.chat-input-box:focus-within {
    border-color: #1e3d59;
    box-shadow: 0 2px 16px rgba(30,61,89,0.12);
}
.chat-input-box textarea {
    flex: 1;
    border: none;
    outline: none;
    resize: none;
    font-size: 14px;
    font-family: inherit;
    line-height: 1.5;
    max-height: 120px;
    overflow-y: auto;
    color: #1e293b;
    background: transparent;
    padding: 4px 0;
}
.chat-input-box textarea::placeholder { color: #94a3b8; }
.chat-input-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
.input-emoji-btn {
    width: 36px; height: 36px;
    border: none; background: #f4f6f9;
    border-radius: 10px; cursor: pointer;
    font-size: 18px;
    display: flex; align-items: center; justify-content: center;
    transition: background .2s;
}
.input-emoji-btn:hover { background: #e8edf2; }
.input-send-btn {
    width: 40px; height: 40px;
    border: none;
    background: #1e3d59;
    border-radius: 12px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: background .2s, transform .15s;
    flex-shrink: 0;
}
.input-send-btn:hover {
    background: #162c40;
    transform: scale(1.05);
}
.input-send-btn:active { transform: scale(.96); }

/* ── Responsive ── */
@media (max-width: 768px) {
    .chat-sidebar { width: 220px; min-width: 200px; }
    .bubble { max-width: 80%; }
}
@media (max-width: 560px) {
    .chat-sidebar { display: none; }
}
</style>

<script>
const ME        = <?= $userId ?>;
const API       = '<?= BASE ?>/api/chat.php';
let activeWith  = <?= $openWith ?>;
let lastId      = 0;
let pollTimer   = null;
let allContacts = [];

// ── INIT ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    loadContacts();
    setInterval(loadContacts, 8000);
});

// ── CONTACTS ─────────────────────────────────
async function loadContacts() {
    try {
        const res  = await fetch(`${API}?action=contacts`);
        const data = await res.json();
        if (!data.contacts) return;
        allContacts = data.contacts;
        renderContacts(allContacts);

        if (activeWith && document.getElementById('conversation').style.display === 'none') {
            const c = allContacts.find(x => x.employee_id == activeWith);
            if (c) openChat(c);
        }
    } catch(e) {}
}

function renderContacts(list) {
    const el = document.getElementById('contactList');
    if (!list.length) {
        el.innerHTML = '<div style="padding:20px; text-align:center; color:rgba(255,255,255,0.4); font-size:13px;">No team members found</div>';
        return;
    }
    el.innerHTML = list.map(c => {
        const initials = c.full_name.split(' ').map(w => w[0]).join('').substring(0,2).toUpperCase();
        const preview  = c.last_msg ? truncate(c.last_msg, 30) : 'No messages yet';
        const badge    = c.unread > 0 ? `<span class="unread-badge">${c.unread}</span>` : '';
        const dot      = c.is_online ? '<div class="online-dot"></div>' : '';
        return `
        <div class="contact-item ${activeWith == c.employee_id ? 'active' : ''}"
             id="contact-${c.employee_id}"
             onclick="openChat(${JSON.stringify(c).replace(/"/g, '&quot;')})">
            <div class="contact-avatar">${initials}${dot}</div>
            <div class="contact-info">
                <div class="contact-name">${esc(c.full_name)}</div>
                <div class="contact-preview">${esc(preview)}</div>
            </div>
            ${badge}
        </div>`;
    }).join('');
}

function filterContacts(q) {
    const filtered = allContacts.filter(c =>
        c.full_name.toLowerCase().includes(q.toLowerCase())
    );
    renderContacts(filtered);
}

// ── OPEN CHAT ────────────────────────────────
function openChat(contact) {
    activeWith = parseInt(contact.employee_id);
    lastId     = 0;

    const initials = contact.full_name.split(' ').map(w => w[0]).join('').substring(0,2).toUpperCase();
    document.getElementById('chatAvatar').textContent = initials;
    document.getElementById('chatName').textContent   = contact.full_name;

    const statusEl = document.getElementById('chatStatus');
    if (contact.is_online) {
        statusEl.innerHTML = '<span style="color:#10b981;">● Online</span>';
    } else {
        statusEl.innerHTML = '<span style="color:#94a3b8;">● Offline</span>';
    }

    document.getElementById('emptyState').style.display   = 'none';
    document.getElementById('conversation').style.display = 'flex';

    document.querySelectorAll('.contact-item').forEach(el => el.classList.remove('active'));
    const el = document.getElementById(`contact-${activeWith}`);
    if (el) el.classList.add('active');

    document.getElementById('messages').innerHTML = '';
    fetchMessages(true);

    clearInterval(pollTimer);
    pollTimer = setInterval(() => fetchMessages(false), 2000);

    document.getElementById('msgInput').focus();
}

// ── FETCH MESSAGES ───────────────────────────
async function fetchMessages(initial) {
    if (!activeWith) return;
    try {
        const res  = await fetch(`${API}?action=messages&with=${activeWith}&last_id=${lastId}`);
        const data = await res.json();
        if (!data.messages || !data.messages.length) return;

        const container  = document.getElementById('messages');
        const wasAtBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 60;

        data.messages.forEach(m => {
            lastId = Math.max(lastId, m.chat_id);
            appendMessage(m, container);
        });

        if (initial || wasAtBottom) container.scrollTop = container.scrollHeight;
        loadContacts();
    } catch(e) {}
}

function appendMessage(m, container) {
    const isMine = parseInt(m.sender_id) === ME;

    // Date divider
    const msgDate  = m.created_at ? m.created_at.substring(0, 10) : '';
    const lastDiv  = container.querySelector('.date-divider:last-of-type');
    const lastDate = lastDiv ? lastDiv.dataset.date : '';
    if (msgDate && msgDate !== lastDate) {
        const div = document.createElement('div');
        div.className    = 'date-divider';
        div.dataset.date = msgDate;
        div.textContent  = formatDate(msgDate);
        container.appendChild(div);
    }

    const wrap = document.createElement('div');
    wrap.className = `bubble-wrap ${isMine ? 'mine' : ''}`;
    wrap.innerHTML = `
        <span class="bubble-time">${m.time}</span>
        <div class="bubble ${isMine ? 'mine' : 'them'}">${esc(m.message)}</div>`;
    container.appendChild(wrap);
}

// ── SEND MESSAGE ─────────────────────────────
async function sendMessage() {
    const input = document.getElementById('msgInput');
    const text  = input.value.trim();
    if (!text || !activeWith) return;

    input.value = '';
    autoResize(input);

    const fd = new FormData();
    fd.append('action',  'send');
    fd.append('to',      activeWith);
    fd.append('message', text);

    try {
        const res  = await fetch(API, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
            const container = document.getElementById('messages');
            const now  = new Date();
            appendMessage({
                chat_id:     data.chat_id,
                sender_id:   ME,
                receiver_id: activeWith,
                message:     text,
                time:        now.toTimeString().substring(0,5),
                created_at:  now.toISOString().substring(0,10)
            }, container);
            lastId = Math.max(lastId, data.chat_id);
            container.scrollTop = container.scrollHeight;
            loadContacts();
        }
    } catch(e) {}
}

// ── KEYBOARD ─────────────────────────────────
function handleKey(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

// ── HELPERS ──────────────────────────────────
function esc(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function truncate(str, n) {
    return str.length > n ? str.substring(0, n) + '…' : str;
}
function formatDate(dateStr) {
    const today     = new Date().toISOString().substring(0,10);
    const yesterday = new Date(Date.now() - 86400000).toISOString().substring(0,10);
    if (dateStr === today)     return 'Today';
    if (dateStr === yesterday) return 'Yesterday';
    return new Date(dateStr).toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
