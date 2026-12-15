/**
 * email.js — Email system interactive logic
 * Handles: folder navigation, message list, read view, compose, actions
 */

const EmailApp = (() => {

    const API = 'email_api.php';

    let _currentFolder  = 'inbox';
    let _currentMsgId   = null;
    let _contacts       = [];
    let _messages       = [];

    // ══════════════════════════════════════════
    //  INIT
    // ══════════════════════════════════════════
    function init() {
        loadContacts();
        loadFolder('inbox');
        bindCompose();
        bindSearch();
    }

    // ══════════════════════════════════════════
    //  FOLDER NAVIGATION
    // ══════════════════════════════════════════
    function loadFolder(folder) {
        _currentFolder = folder;
        _currentMsgId  = null;

        // Highlight active folder link
        document.querySelectorAll('.em-folder-link').forEach(a => {
            a.classList.toggle('active', a.dataset.folder === folder);
        });

        // Update heading
        const labels = { inbox:'📥 Inbox', sent:'📤 Sent', important:'⭐ Important', trash:'🗑️ Trash' };
        const heading = document.getElementById('folderHeading');
        if (heading) heading.textContent = labels[folder] || folder;

        // Clear read pane
        showReadPane(null);

        // Load messages
        fetchMessages(folder);
    }

    async function fetchMessages(folder) {
        setListLoading(true);
        try {
            const res  = await fetch(`${API}?action=get_messages&folder=${folder}`);
            const data = await res.json();

            if (!data.success) {
                if (data.auth === false) {
                    showAuthWall();
                    return;
                }
                showListError(data.message);
                return;
            }

            _messages = data.messages || [];
            renderMessageList(_messages);
            updateBadges(data.counts || {});
        } catch (e) {
            showListError('Network error. Please refresh.');
        } finally {
            setListLoading(false);
        }
    }

    // ══════════════════════════════════════════
    //  MESSAGE LIST
    // ══════════════════════════════════════════
    function renderMessageList(messages) {
        const list = document.getElementById('emailList');
        if (!list) return;

        if (messages.length === 0) {
            list.innerHTML = `
                <div class="em-empty">
                    <span>📭</span>
                    <p>No messages in ${_currentFolder}</p>
                </div>`;
            return;
        }

        list.innerHTML = messages.map(m => buildListItem(m)).join('');
    }

    function buildListItem(m) {
        const isUnread  = !parseInt(m.is_read) && m.direction !== 'sent';
        const isStarred = parseInt(m.starred);
        const name      = escHtml(m.other_name || m.other_email || 'Unknown');
        const subject   = escHtml(m.subject || '(No Subject)');
        const preview   = escHtml(truncate(stripTags(m.body || ''), 60));
        const time      = formatTime(m.created_at);
        const prefix    = m.direction === 'sent' ? '→ ' : '';

        return `
        <div class="em-item ${isUnread ? 'em-unread' : ''} ${_currentMsgId == m.id ? 'em-active' : ''}"
             id="em-item-${m.id}"
             data-id="${m.id}"
             onclick="EmailApp.openMessage(${m.id})">
            <div class="em-item-star ${isStarred ? 'starred' : ''}"
                 onclick="EmailApp.toggleStar(event, ${m.id}, ${isStarred ? 0 : 1})"
                 title="${isStarred ? 'Unstar' : 'Star'}">
                ${isStarred ? '★' : '☆'}
            </div>
            <div class="em-item-body">
                <div class="em-item-top">
                    <span class="em-item-from">${prefix}${name}</span>
                    <span class="em-item-time">${time}</span>
                </div>
                <div class="em-item-subject">${subject}</div>
                <div class="em-item-preview">${preview}</div>
            </div>
            ${isUnread ? '<span class="em-unread-dot"></span>' : ''}
        </div>`;
    }

    // ══════════════════════════════════════════
    //  OPEN / READ MESSAGE
    // ══════════════════════════════════════════
    async function openMessage(id) {
        _currentMsgId = id;

        // Highlight in list
        document.querySelectorAll('.em-item').forEach(el => el.classList.remove('em-active'));
        document.getElementById(`em-item-${id}`)?.classList.add('em-active');

        // Show loading in read pane
        const pane = document.getElementById('readPane');
        if (pane) {
            pane.innerHTML = `
                <div class="em-loading" style="padding:60px">
                    <div class="em-spinner"></div>
                    <span>Loading…</span>
                </div>`;
        }

        try {
            const res  = await fetch(`${API}?action=get_message&id=${id}`);
            const data = await res.json();

            if (!data.success) { showReadError(data.message); return; }

            const m = data.message;
            showReadPane(m);

            // Mark as read in list UI
            const item = document.getElementById(`em-item-${id}`);
            if (item) {
                item.classList.remove('em-unread');
                item.querySelector('.em-unread-dot')?.remove();
            }

            // Refresh unread count
            refreshCounts();
        } catch (e) {
            showReadError('Could not load message.');
        }
    }

    function showReadPane(m) {
        const pane = document.getElementById('readPane');
        if (!pane) return;

        if (!m) {
            pane.innerHTML = `
                <div class="em-read-empty">
                    <span>✉️</span>
                    <p>Select a message to read</p>
                </div>`;
            return;
        }

        const from    = escHtml(m.sender_name   || m.sender_email   || 'Unknown');
        const to      = escHtml(m.receiver_name || m.receiver_email || 'Unknown');
        const subject = escHtml(m.subject || '(No Subject)');
        const body    = escHtml(m.body || '').replace(/\n/g, '<br>');
        const date    = formatFullDate(m.created_at);
        const starred = parseInt(m.starred);

        pane.innerHTML = `
        <div class="em-read-header">
            <h2 class="em-read-subject">${subject}</h2>
            <div class="em-read-meta">
                <span><strong>From:</strong> ${from}</span>
                <span><strong>To:</strong> ${to}</span>
                <span><strong>Date:</strong> ${date}</span>
            </div>
            <div class="em-read-actions">
                <button class="em-action-btn" onclick="EmailApp.replyTo(${m.message_id})" title="Reply">
                    ↩️ Reply
                </button>
                <button class="em-action-btn ${starred ? 'starred' : ''}"
                        onclick="EmailApp.toggleStar(event, ${m.message_id}, ${starred ? 0 : 1})"
                        title="${starred ? 'Unstar' : 'Star'}">
                    ${starred ? '★ Starred' : '☆ Star'}
                </button>
                <button class="em-action-btn em-danger-btn"
                        onclick="EmailApp.moveToTrash(${m.message_id})"
                        title="Move to Trash">
                    🗑️ Trash
                </button>
            </div>
        </div>
        <div class="em-read-body">${body}</div>`;
    }

    function showReadError(msg) {
        const pane = document.getElementById('readPane');
        if (pane) pane.innerHTML = `<div class="em-error" style="padding:32px">⚠️ ${escHtml(msg)}</div>`;
    }

    // ══════════════════════════════════════════
    //  COMPOSE
    // ══════════════════════════════════════════
    function bindCompose() {
        const form = document.getElementById('composeForm');
        if (!form) return;

        form.addEventListener('submit', async e => {
            e.preventDefault();
            await sendMessage(form);
        });

        // Close modal on backdrop click
        document.getElementById('composeModal')?.addEventListener('click', e => {
            if (e.target.id === 'composeModal') closeCompose();
        });

        // Escape key
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeCompose();
        });
    }

    function openCompose(prefill = {}) {
        const modal = document.getElementById('composeModal');
        if (!modal) return;

        // Reset form
        document.getElementById('composeForm')?.reset();
        clearComposeErrors();
        hideComposeMsg();

        // Pre-fill if replying
        if (prefill.to)      document.getElementById('composeTo').value      = prefill.to;
        if (prefill.subject) document.getElementById('composeSubject').value = prefill.subject;
        if (prefill.body)    document.getElementById('composeBody').value    = prefill.body;

        modal.classList.add('open');
        document.getElementById('composeTo')?.focus();
    }

    function closeCompose() {
        document.getElementById('composeModal')?.classList.remove('open');
    }

    async function sendMessage(form) {
        const btn = form.querySelector('button[type="submit"]');
        const msgEl = document.getElementById('composeMsgEl');

        clearComposeErrors();
        hideComposeMsg();

        const to      = form.querySelector('[name="to"]')?.value.trim()      || '';
        const subject = form.querySelector('[name="subject"]')?.value.trim() || '';
        const body    = form.querySelector('[name="body"]')?.value.trim()    || '';

        let hasError = false;
        if (!to)      { setComposeError('to',      'Recipient is required.');  hasError = true; }
        if (!subject) { setComposeError('subject', 'Subject is required.');    hasError = true; }
        if (!body)    { setComposeError('body',    'Message body is required.'); hasError = true; }
        if (hasError) return;

        btn.disabled    = true;
        btn.textContent = '⏳ Sending…';

        try {
            const fd = new FormData(form);
            fd.append('action', 'send');

            const res  = await fetch(API, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                showComposeMsg('✅ ' + data.message, 'success');
                form.reset();
                btn.textContent      = '✅ Sent!';
                btn.style.background = '#10b981';
                setTimeout(() => {
                    closeCompose();
                    btn.textContent      = '📤 Send';
                    btn.style.background = '';
                    btn.disabled         = false;
                    if (_currentFolder === 'sent') loadFolder('sent');
                }, 2000);
            } else {
                showComposeMsg('⚠️ ' + (data.message || 'Send failed.'), 'error');
                btn.disabled    = false;
                btn.textContent = '📤 Send';
            }
        } catch (e) {
            showComposeMsg('⚠️ Network error. Please try again.', 'error');
            btn.disabled    = false;
            btn.textContent = '📤 Send';
        }
    }

    function replyTo(id) {
        const msg = _messages.find(m => m.id == id) || {};
        openCompose({
            to:      msg.other_email || '',
            subject: msg.subject ? 'Re: ' + msg.subject : '',
        });
    }

    // ══════════════════════════════════════════
    //  ACTIONS
    // ══════════════════════════════════════════
    async function toggleStar(e, id, starred) {
        e.stopPropagation();
        try {
            const fd = new FormData();
            fd.append('action',  'star');
            fd.append('id',      id);
            fd.append('starred', starred);
            await fetch(API, { method: 'POST', body: fd });

            // Update list item star
            const item = document.getElementById(`em-item-${id}`);
            if (item) {
                const star = item.querySelector('.em-item-star');
                if (star) {
                    star.textContent = starred ? '★' : '☆';
                    star.classList.toggle('starred', !!starred);
                    star.setAttribute('onclick', `EmailApp.toggleStar(event, ${id}, ${starred ? 0 : 1})`);
                }
            }
            refreshCounts();
        } catch (e) {}
    }

    async function moveToTrash(id) {
        try {
            const fd = new FormData();
            fd.append('action', 'move_folder');
            fd.append('id',     id);
            fd.append('folder', 'trash');
            const res  = await fetch(API, { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                // Remove from current list
                document.getElementById(`em-item-${id}`)?.remove();
                showReadPane(null);
                refreshCounts();
                // Show empty state if list is now empty
                if (!document.querySelector('.em-item')) {
                    document.getElementById('emailList').innerHTML = `
                        <div class="em-empty"><span>📭</span><p>No messages in ${_currentFolder}</p></div>`;
                }
            }
        } catch (e) {}
    }

    // ══════════════════════════════════════════
    //  SEARCH
    // ══════════════════════════════════════════
    function bindSearch() {
        const input = document.getElementById('emailSearch');
        if (!input) return;
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            if (!q) { renderMessageList(_messages); return; }
            const filtered = _messages.filter(m =>
                (m.subject    || '').toLowerCase().includes(q) ||
                (m.body       || '').toLowerCase().includes(q) ||
                (m.other_name || '').toLowerCase().includes(q)
            );
            renderMessageList(filtered);
        });
    }

    // ══════════════════════════════════════════
    //  CONTACTS (for compose autocomplete)
    // ══════════════════════════════════════════
    async function loadContacts() {
        try {
            const res  = await fetch(`${API}?action=get_contacts`);
            const data = await res.json();
            if (data.success) {
                _contacts = data.contacts;
                buildContactDatalist();
            }
        } catch (e) {}
    }

    function buildContactDatalist() {
        const dl = document.getElementById('contactsList');
        if (!dl) return;
        dl.innerHTML = _contacts.map(c =>
            `<option value="${escHtml(c.email)}">${escHtml(c.name)} &lt;${escHtml(c.email)}&gt;</option>`
        ).join('');
    }

    // ══════════════════════════════════════════
    //  BADGE COUNTS
    // ══════════════════════════════════════════
    async function refreshCounts() {
        try {
            const res  = await fetch(`${API}?action=get_messages&folder=${_currentFolder}`);
            const data = await res.json();
            if (data.counts) updateBadges(data.counts);
        } catch (e) {}
    }

    function updateBadges(counts) {
        const map = {
            'inbox':     counts.unread    || 0,
            'sent':      counts.sent      || 0,
            'important': counts.important || 0,
            'trash':     counts.trash     || 0,
        };
        Object.entries(map).forEach(([folder, count]) => {
            const badge = document.getElementById(`badge-${folder}`);
            if (!badge) return;
            badge.textContent = count > 0 ? count : '';
            badge.style.display = count > 0 ? 'inline-flex' : 'none';
        });
    }

    // ══════════════════════════════════════════
    //  AUTH WALL
    // ══════════════════════════════════════════
    function showAuthWall() {
        const list = document.getElementById('emailList');
        const pane = document.getElementById('readPane');
        const wall = `
            <div class="em-auth-wall">
                <span>🔐</span>
                <h3>Login Required</h3>
                <p>Please log in to access your email inbox.</p>
                <a href="/project-management-system/pms/auth/login.php" class="em-login-btn">
                    Login to ProManage
                </a>
            </div>`;
        if (list) list.innerHTML = wall;
        if (pane) pane.innerHTML = '';
    }

    // ══════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════
    function setListLoading(on) {
        const list = document.getElementById('emailList');
        if (!list) return;
        if (on) list.innerHTML = `
            <div class="em-loading">
                <div class="em-spinner"></div>
                <span>Loading messages…</span>
            </div>`;
    }

    function showListError(msg) {
        const list = document.getElementById('emailList');
        if (list) list.innerHTML = `<div class="em-error">⚠️ ${escHtml(msg)}</div>`;
    }

    function setComposeError(name, msg) {
        const field = document.querySelector(`[name="${name}"]`);
        if (!field) return;
        field.classList.add('em-field-error');
        const span = document.createElement('span');
        span.className   = 'em-error-msg';
        span.textContent = msg;
        field.parentNode.insertBefore(span, field.nextSibling);
    }

    function clearComposeErrors() {
        document.querySelectorAll('.em-field-error').forEach(f => f.classList.remove('em-field-error'));
        document.querySelectorAll('.em-error-msg').forEach(e => e.remove());
    }

    function showComposeMsg(msg, type) {
        const el = document.getElementById('composeMsgEl');
        if (!el) return;
        el.textContent  = msg;
        el.className    = `em-compose-msg em-compose-msg-${type}`;
        el.style.display = 'block';
    }

    function hideComposeMsg() {
        const el = document.getElementById('composeMsgEl');
        if (el) { el.style.display = 'none'; el.textContent = ''; }
    }

    function escHtml(s) {
        return String(s || '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function stripTags(s) {
        return String(s || '').replace(/<[^>]*>/g, '');
    }

    function truncate(s, n) {
        return s.length > n ? s.substring(0, n) + '…' : s;
    }

    function formatTime(dt) {
        if (!dt) return '';
        const d   = new Date(dt);
        const now = new Date();
        if (d.toDateString() === now.toDateString()) {
            return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        }
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

    function formatFullDate(dt) {
        if (!dt) return '';
        return new Date(dt).toLocaleString('en-US', {
            month: 'short', day: 'numeric', year: 'numeric',
            hour: '2-digit', minute: '2-digit'
        });
    }

    // ── Public API ────────────────────────────
    return {
        init,
        loadFolder,
        openMessage,
        openCompose,
        closeCompose,
        toggleStar,
        moveToTrash,
        replyTo,
    };

})();

document.addEventListener('DOMContentLoaded', EmailApp.init);
