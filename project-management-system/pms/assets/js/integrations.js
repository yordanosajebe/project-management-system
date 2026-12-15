/**
 * integrations.js
 * Handles all AJAX logic for the Integrations page.
 */

const Integrations = (() => {

    // ── Service definitions ───────────────────
    const SERVICES = [
        {
            key:   'email',
            name:  'Email System',
            desc:  'Sync emails for real-time notifications and team communication.',
            icon:  'https://cdn-icons-png.flaticon.com/512/732/732200.png',
            color: '#fef3c7',
        },
        {
            key:   'slack',
            name:  'Slack',
            desc:  'Receive project updates and collaborate with your team instantly.',
            icon:  'https://cdn-icons-png.flaticon.com/512/2111/2111615.png',
            color: '#fce7f3',
        },
        {
            key:   'google_drive',
            name:  'Google Drive',
            desc:  'Store, share, and manage project files securely in the cloud.',
            icon:  'https://cdn-icons-png.flaticon.com/512/5968/5968705.png',
            color: '#dcfce7',
        },
        {
            key:   'github',
            name:  'GitHub',
            desc:  'Track development progress and link commits to tasks.',
            icon:  'https://cdn-icons-png.flaticon.com/512/5968/5968885.png',
            color: '#f1f5f9',
        },
        {
            key:   'google_calendar',
            name:  'Google Calendar',
            desc:  'Sync project deadlines and schedule team meetings automatically.',
            icon:  'https://cdn-icons-png.flaticon.com/512/732/732221.png',
            color: '#dbeafe',
        },
        {
            key:   'zoom',
            name:  'Zoom',
            desc:  'Schedule and launch meetings directly from your project dashboard.',
            icon:  'https://cdn-icons-png.flaticon.com/512/906/906334.png',
            color: '#ede9fe',
        },
        {
            key:   'trello',
            name:  'Trello',
            desc:  'Sync Trello boards and cards with your PMS projects.',
            icon:  'https://cdn-icons-png.flaticon.com/512/6124/6124991.png',
            color: '#dbeafe',
        },
        {
            key:   'notion',
            name:  'Notion',
            desc:  'Link Notion pages and databases to your project documentation.',
            icon:  'https://cdn-icons-png.flaticon.com/512/5968/5968705.png',
            color: '#f8fafc',
        },
        {
            key:   'dropbox',
            name:  'Dropbox',
            desc:  'Access and attach Dropbox files directly inside your tasks.',
            icon:  'https://cdn-icons-png.flaticon.com/512/5968/5968549.png',
            color: '#dbeafe',
        },
        {
            key:   'jira',
            name:  'Jira',
            desc:  'Import Jira issues and sync sprint progress with PMS tasks.',
            icon:  'https://cdn-icons-png.flaticon.com/512/5968/5968875.png',
            color: '#ede9fe',
        },
    ];

    let API_URL = '';
    // Map of service_key → { is_connected, connected_at }
    let state   = {};

    // ── Public init ───────────────────────────
    function init(apiUrl) {
        API_URL = apiUrl;
        loadStatus();
    }

    // ── Load current statuses from server ─────
    async function loadStatus() {
        try {
            const res  = await fetch(`${API_URL}?action=get_status`);
            const data = await res.json();

            if (data.success && data.integrations) {
                state = data.integrations;
            }
        } catch (e) {
            // If not logged in or DB not ready, state stays empty (all disconnected)
        }
        renderGrid();
    }

    // ── Render all cards ──────────────────────
    function renderGrid() {
        const grid = document.getElementById('intGrid');
        if (!grid) return;

        grid.innerHTML = SERVICES.map(s => buildCard(s)).join('');
        updateStats();
    }

    // ── Build a single card HTML ──────────────
    function buildCard(service) {
        const info      = state[service.key] || { is_connected: false, connected_at: null };
        const connected = !!info.is_connected;
        const cardClass = connected ? 'int-card is-connected' : 'int-card';
        const badgeHtml = connected
            ? `<span class="int-badge connected"><span class="badge-dot"></span>Connected</span>`
            : `<span class="int-badge disconnected"><span class="badge-dot"></span>Disconnected</span>`;
        const connectedAt = info.connected_at
            ? `<div class="int-connected-at">✓ Connected ${escHtml(info.connected_at)}</div>`
            : `<div class="int-connected-at"></div>`;
        const btnClass = connected ? 'int-btn disconnect-btn' : 'int-btn connect-btn';
        const btnLabel = connected ? 'Disconnect' : 'Connect';

        return `
        <div class="${cardClass}" id="card-${service.key}" data-service="${service.key}">
            <div class="int-card-top">
                <div class="int-icon" style="background:${service.color};">
                    <img src="${service.icon}" alt="${escHtml(service.name)}"
                         onerror="this.style.display='none'">
                </div>
                <div id="badge-${service.key}">${badgeHtml}</div>
            </div>

            <div class="int-card-body">
                <h3>${escHtml(service.name)}</h3>
                <p>${escHtml(service.desc)}</p>
                <div id="connectedAt-${service.key}">${connectedAt}</div>
            </div>

            <div class="int-card-footer">
                <!-- Toggle switch -->
                <label class="int-toggle" title="${btnLabel} ${escHtml(service.name)}">
                    <input type="checkbox"
                           id="toggle-${service.key}"
                           ${connected ? 'checked' : ''}
                           onchange="Integrations.handleToggle('${service.key}', this)">
                    <span class="int-toggle-track"></span>
                </label>

                <!-- Action button -->
                <button class="${btnClass}"
                        id="btn-${service.key}"
                        onclick="Integrations.handleBtn('${service.key}')">
                    ${btnLabel}
                </button>
            </div>
        </div>`;
    }

    // ── Handle toggle switch change ───────────
    function handleToggle(serviceKey, checkbox) {
        // Sync button action with toggle
        handleAction(serviceKey, checkbox.checked ? 'connect' : 'disconnect');
    }

    // ── Handle button click ───────────────────
    function handleBtn(serviceKey) {
        const info      = state[serviceKey] || { is_connected: false };
        const connected = !!info.is_connected;
        handleAction(serviceKey, connected ? 'disconnect' : 'connect');
    }

    // ── Core action: connect or disconnect ────
    async function handleAction(serviceKey, action) {
        const btn    = document.getElementById(`btn-${serviceKey}`);
        const toggle = document.getElementById(`toggle-${serviceKey}`);
        if (!btn || btn.disabled) return;

        // ── Disable controls while processing ──
        btn.disabled    = true;
        toggle.disabled = true;
        btn.innerHTML   = `<span class="spinner"></span> ${action === 'connect' ? 'Connecting…' : 'Disconnecting…'}`;

        try {
            const fd = new FormData();
            fd.append('action',  action);
            fd.append('service', serviceKey);

            const res  = await fetch(API_URL, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                // Update local state
                state[serviceKey] = {
                    is_connected: action === 'connect',
                    connected_at: data.connected_at || null,
                };
                updateCard(serviceKey);
                showGlobalMsg(data.message, 'success');
            } else {
                // Revert toggle on failure
                toggle.checked  = action !== 'connect';
                showGlobalMsg(data.message || 'Something went wrong.', 'error');
                restoreBtn(serviceKey);
            }
        } catch (e) {
            toggle.checked = action !== 'connect';
            showGlobalMsg('Network error. Please try again.', 'error');
            restoreBtn(serviceKey);
        } finally {
            btn.disabled    = false;
            toggle.disabled = false;
        }
    }

    // ── Update a single card after state change ─
    function updateCard(serviceKey) {
        const card = document.getElementById(`card-${serviceKey}`);
        if (!card) return;

        const info      = state[serviceKey] || { is_connected: false };
        const connected = !!info.is_connected;

        // Card class
        card.classList.toggle('is-connected', connected);

        // Badge
        document.getElementById(`badge-${serviceKey}`).innerHTML = connected
            ? `<span class="int-badge connected"><span class="badge-dot"></span>Connected</span>`
            : `<span class="int-badge disconnected"><span class="badge-dot"></span>Disconnected</span>`;

        // Connected-at
        const caEl = document.getElementById(`connectedAt-${serviceKey}`);
        if (caEl) {
            caEl.innerHTML = connected && info.connected_at
                ? `<div class="int-connected-at">✓ Connected ${escHtml(info.connected_at)}</div>`
                : `<div class="int-connected-at"></div>`;
        }

        // Button
        const btn = document.getElementById(`btn-${serviceKey}`);
        btn.className = connected ? 'int-btn disconnect-btn' : 'int-btn connect-btn';
        btn.textContent = connected ? 'Disconnect' : 'Connect';

        // Toggle
        document.getElementById(`toggle-${serviceKey}`).checked = connected;

        updateStats();
    }

    // ── Restore button to its previous state ──
    function restoreBtn(serviceKey) {
        const info      = state[serviceKey] || { is_connected: false };
        const connected = !!info.is_connected;
        const btn       = document.getElementById(`btn-${serviceKey}`);
        if (!btn) return;
        btn.className   = connected ? 'int-btn disconnect-btn' : 'int-btn connect-btn';
        btn.textContent = connected ? 'Disconnect' : 'Connect';
    }

    // ── Update stats bar ──────────────────────
    function updateStats() {
        const total     = SERVICES.length;
        const connected = Object.values(state).filter(s => s.is_connected).length;
        const sc = document.getElementById('statConnected');
        const sa = document.getElementById('statAvailable');
        if (sc) sc.textContent = connected;
        if (sa) sa.textContent = total - connected;
    }

    // ── Global message toast ──────────────────
    let msgTimer;
    function showGlobalMsg(text, type) {
        const el = document.getElementById('globalMsg');
        if (!el) return;
        el.textContent  = type === 'success' ? '✅ ' + text : '⚠️ ' + text;
        el.className    = `global-msg ${type}`;
        el.style.display = 'block';
        clearTimeout(msgTimer);
        msgTimer = setTimeout(() => { el.style.display = 'none'; }, 4000);
    }

    // ── Escape HTML ───────────────────────────
    function escHtml(str) {
        return String(str)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Public API ────────────────────────────
    return { init, handleToggle, handleBtn };

})();
