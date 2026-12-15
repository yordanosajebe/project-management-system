/**
 * support.js — Support page interactive logic
 * Handles: FAQ accordion, contact form AJAX, live chat button
 */

const Support = (() => {

    const API      = 'support_api.php';
    const PMS_BASE = '/project-management-system/pms';

    // ══════════════════════════════════════════
    //  INIT
    // ══════════════════════════════════════════
    function init() {
        loadFAQ();
        initContactForm();
        initSupportCards();
        initLiveChatBtn();
    }

    // ══════════════════════════════════════════
    //  SUPPORT CARDS — wire up links
    // ══════════════════════════════════════════
    function initSupportCards() {
        // Each card has data-action attribute set in HTML
        document.querySelectorAll('.support-card[data-action]').forEach(card => {
            card.style.cursor = 'pointer';
            card.addEventListener('click', () => {
                const action = card.dataset.action;
                switch (action) {
                    case 'docs':
                        window.location.href = 'documentation.php';
                        break;
                    case 'tutorials':
                        window.location.href = 'tutorials.php';
                        break;
                    case 'chat':
                        window.location.href = PMS_BASE + '/pages/chat.php';
                        break;
                    case 'email':
                        // Smooth scroll to contact form
                        document.getElementById('contactSection')
                            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        break;
                }
            });
        });
    }

    // ══════════════════════════════════════════
    //  FAQ ACCORDION
    // ══════════════════════════════════════════
    async function loadFAQ() {
        const container = document.getElementById('faqList');
        if (!container) return;

        container.innerHTML = `
            <div class="sp-loading">
                <div class="sp-spinner"></div>
                <span>Loading FAQ…</span>
            </div>`;

        try {
            const res  = await fetch(`${API}?action=get_faq`);
            const data = await res.json();

            if (data.success && data.faqs.length > 0) {
                renderFAQ(data.faqs, container);
            } else {
                container.innerHTML = '<p style="color:#888; padding:12px 0;">No FAQ items available.</p>';
            }
        } catch (e) {
            container.innerHTML = '<p style="color:#888; padding:12px 0;">Could not load FAQ. Please refresh.</p>';
        }
    }

    function renderFAQ(faqs, container) {
        container.innerHTML = faqs.map(f => `
        <div class="faq-item" id="faq-${f.id}" data-open="false">
            <div class="faq-question" onclick="Support.toggleFAQ(${f.id})">
                <h4 class="faq-q-text">${escHtml(f.question)}</h4>
                <span class="faq-chevron" id="faq-chevron-${f.id}">▾</span>
            </div>
            <div class="faq-answer" id="faq-answer-${f.id}">
                <p class="faq-answer-text">${escHtml(f.answer)}</p>
            </div>
        </div>`).join('');
    }

    function toggleFAQ(id) {
        const item    = document.getElementById(`faq-${id}`);
        const answer  = document.getElementById(`faq-answer-${id}`);
        const chevron = document.getElementById(`faq-chevron-${id}`);
        if (!item || !answer) return;

        const isOpen = item.dataset.open === 'true';

        // Close all open items first
        document.querySelectorAll('.faq-item[data-open="true"]').forEach(el => {
            if (el.id !== `faq-${id}`) {
                el.dataset.open = 'false';
                el.querySelector('.faq-answer').style.maxHeight = '0';
                el.querySelector('.faq-chevron').style.transform = 'rotate(0deg)';
                el.classList.remove('faq-open');
            }
        });

        // Toggle this item
        if (isOpen) {
            item.dataset.open       = 'false';
            answer.style.maxHeight  = '0';
            chevron.style.transform = 'rotate(0deg)';
            item.classList.remove('faq-open');
        } else {
            item.dataset.open       = 'true';
            answer.style.maxHeight  = answer.scrollHeight + 'px';
            chevron.style.transform = 'rotate(180deg)';
            item.classList.add('faq-open');
        }
    }

    // ══════════════════════════════════════════
    //  CONTACT FORM
    // ══════════════════════════════════════════
    function initContactForm() {
        const form = document.getElementById('supportForm');
        if (!form) return;
        form.addEventListener('submit', e => {
            e.preventDefault();
            submitForm(form);
        });
    }

    async function submitForm(form) {
        const btn    = form.querySelector('button[type="submit"]');
        const msgEl  = document.getElementById('formMessage');
        const inputs = form.querySelectorAll('input, textarea');

        // Clear previous state
        clearErrors(form);
        hideMessage(msgEl);

        // Client-side validation
        const name    = form.querySelector('[name="name"]')?.value.trim()    || '';
        const email   = form.querySelector('[name="email"]')?.value.trim()   || '';
        const message = form.querySelector('[name="message"]')?.value.trim() || '';

        let hasError = false;
        if (!name)                     { markError(form, 'name',    'Name is required.');            hasError = true; }
        if (!email)                    { markError(form, 'email',   'Email is required.');           hasError = true; }
        else if (!validEmail(email))   { markError(form, 'email',   'Enter a valid email address.'); hasError = true; }
        if (!message)                  { markError(form, 'message', 'Message is required.');         hasError = true; }
        else if (message.length < 10)  { markError(form, 'message', 'Message is too short.');        hasError = true; }
        if (hasError) return;

        // Loading state
        btn.disabled    = true;
        btn.textContent = '⏳ Sending…';
        inputs.forEach(i => i.disabled = true);

        try {
            const fd = new FormData(form);
            fd.append('action', 'submit_request');

            const res  = await fetch(API, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                form.reset();
                showMessage(msgEl, data.message, 'success');
                btn.textContent      = '✅ Sent!';
                btn.style.background = '#10b981';
                setTimeout(() => {
                    btn.textContent      = 'Send Message';
                    btn.style.background = '';
                    btn.disabled         = false;
                    inputs.forEach(i => i.disabled = false);
                }, 3500);
            } else {
                showMessage(msgEl, data.message || 'Submission failed. Please try again.', 'error');
                btn.disabled    = false;
                btn.textContent = 'Send Message';
                inputs.forEach(i => i.disabled = false);
            }
        } catch (err) {
            showMessage(msgEl, 'Network error. Please check your connection.', 'error');
            btn.disabled    = false;
            btn.textContent = 'Send Message';
            inputs.forEach(i => i.disabled = false);
        }
    }

    // ══════════════════════════════════════════
    //  LIVE CHAT FLOATING BUTTON
    // ══════════════════════════════════════════
    function initLiveChatBtn() {
        const btn = document.getElementById('liveChatBtn');
        if (!btn) return;

        btn.addEventListener('click', () => {
            // Check if user is logged in via PMS session
            fetch(PMS_BASE + '/api/chat.php?action=unread_count', { credentials: 'include' })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (data && typeof data.count !== 'undefined') {
                        // Logged in → go to PMS chat
                        window.location.href = PMS_BASE + '/pages/chat.php';
                    } else {
                        // Not logged in → scroll to contact form
                        document.getElementById('contactSection')
                            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        showFloatingToast('Please log in to use Live Chat, or send us a message below.');
                    }
                })
                .catch(() => {
                    document.getElementById('contactSection')
                        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
        });
    }

    // ══════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════
    function markError(form, name, msg) {
        const field = form.querySelector(`[name="${name}"]`);
        if (!field) return;
        field.classList.add('sp-field-error');
        const span = document.createElement('span');
        span.className   = 'sp-error-msg';
        span.textContent = msg;
        field.parentNode.insertBefore(span, field.nextSibling);
    }

    function clearErrors(form) {
        form.querySelectorAll('.sp-field-error').forEach(f => f.classList.remove('sp-field-error'));
        form.querySelectorAll('.sp-error-msg').forEach(e => e.remove());
    }

    function showMessage(el, msg, type) {
        if (!el) return;
        el.textContent = (type === 'success' ? '✅ ' : '⚠️ ') + msg;
        el.className   = `sp-form-msg sp-form-msg-${type}`;
        el.style.display = 'block';
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hideMessage(el) {
        if (el) { el.style.display = 'none'; el.textContent = ''; }
    }

    function showFloatingToast(msg) {
        const t = document.createElement('div');
        t.className   = 'sp-toast';
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.classList.add('sp-toast-show'), 10);
        setTimeout(() => { t.classList.remove('sp-toast-show'); setTimeout(() => t.remove(), 400); }, 4000);
    }

    function escHtml(s) {
        return String(s || '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function validEmail(e) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e);
    }

    // ── Public API ────────────────────────────
    return { init, toggleFAQ };

})();

document.addEventListener('DOMContentLoaded', Support.init);
