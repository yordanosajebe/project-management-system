/**
 * help.js — Help Center interactive logic
 * Handles: live search, FAQ accordion, contact form AJAX
 */

const HelpCenter = (() => {

    const API = 'help_api.php';

    // ══════════════════════════════════════════
    //  INIT
    // ══════════════════════════════════════════
    function init() {
        initSearch();
        loadArticles();
        loadFAQ();
        initContactForm();
    }

    // ══════════════════════════════════════════
    //  SEARCH
    // ══════════════════════════════════════════
    let searchTimer = null;

    function initSearch() {
        const input = document.getElementById('helpSearch');
        const btn   = document.getElementById('helpSearchBtn');
        if (!input) return;

        // Live search on typing (debounced 300ms)
        input.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const q = input.value.trim();
            if (q === '') {
                loadArticles();   // reset to all
                return;
            }
            searchTimer = setTimeout(() => runSearch(q), 300);
        });

        // Search on Enter
        input.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimer);
                runSearch(input.value.trim());
            }
        });

        // Search button click
        btn?.addEventListener('click', () => {
            clearTimeout(searchTimer);
            runSearch(input.value.trim());
        });
    }

    async function runSearch(q) {
        setArticlesLoading(true);
        try {
            const res  = await fetch(`${API}?action=search&q=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (data.success) {
                renderArticles(data.articles, q);
            } else {
                showArticleError(data.message || 'Search failed.');
            }
        } catch (e) {
            showArticleError('Network error. Please try again.');
        } finally {
            setArticlesLoading(false);
        }
    }

    // ══════════════════════════════════════════
    //  HELP ARTICLES
    // ══════════════════════════════════════════
    async function loadArticles() {
        setArticlesLoading(true);
        try {
            const res  = await fetch(`${API}?action=search&q=`);
            const data = await res.json();
            if (data.success) renderArticles(data.articles, '');
        } catch (e) {
            showArticleError('Could not load help articles.');
        } finally {
            setArticlesLoading(false);
        }
    }

    function renderArticles(articles, query) {
        const grid = document.getElementById('helpGrid');
        if (!grid) return;

        // Update search result count
        const countEl = document.getElementById('searchCount');
        if (countEl) {
            countEl.textContent = query
                ? `${articles.length} result${articles.length !== 1 ? 's' : ''} for "${escHtml(query)}"`
                : '';
        }

        if (articles.length === 0) {
            grid.innerHTML = `
                <div class="help-empty" style="grid-column:1/-1">
                    <span>🔍</span>
                    <h3>No results found</h3>
                    <p>Try different keywords or <button class="help-link-btn" onclick="HelpCenter.clearSearch()">browse all topics</button>.</p>
                </div>`;
            return;
        }

        grid.innerHTML = articles.map(a => buildCard(a, query)).join('');

        // Animate cards in
        grid.querySelectorAll('.help-card').forEach((card, i) => {
            card.style.animationDelay = `${i * 40}ms`;
            card.classList.add('help-card-animate');
        });
    }

    function buildCard(article, query) {
        const title   = highlight(escHtml(article.title),   query);
        const content = highlight(escHtml(truncate(article.content, 100)), query);
        return `
        <div class="help-card" data-id="${article.id}">
            <div class="help-card-icon">${escHtml(article.icon || '📄')}</div>
            <h3>${title}</h3>
            <p>${content}</p>
            <span class="help-card-category">${escHtml(article.category)}</span>
        </div>`;
    }

    function setArticlesLoading(on) {
        const grid = document.getElementById('helpGrid');
        if (!grid) return;
        if (on) {
            grid.innerHTML = `
                <div class="help-loading" style="grid-column:1/-1">
                    <div class="help-spinner"></div>
                    <span>Searching…</span>
                </div>`;
        }
    }

    function showArticleError(msg) {
        const grid = document.getElementById('helpGrid');
        if (grid) grid.innerHTML = `<div class="help-error" style="grid-column:1/-1">⚠️ ${escHtml(msg)}</div>`;
    }

    // ══════════════════════════════════════════
    //  FAQ ACCORDION
    // ══════════════════════════════════════════
    async function loadFAQ() {
        const container = document.getElementById('faqList');
        if (!container) return;

        container.innerHTML = `
            <div class="help-loading">
                <div class="help-spinner"></div>
                <span>Loading FAQ…</span>
            </div>`;

        try {
            const res  = await fetch(`${API}?action=faq`);
            const data = await res.json();
            if (data.success) renderFAQ(data.faqs);
            else container.innerHTML = '<p style="color:#888">Could not load FAQ.</p>';
        } catch (e) {
            container.innerHTML = '<p style="color:#888">Network error loading FAQ.</p>';
        }
    }

    function renderFAQ(faqs) {
        const container = document.getElementById('faqList');
        if (!container) return;

        if (faqs.length === 0) {
            container.innerHTML = '<p style="color:#888; padding:16px 0;">No FAQ items yet.</p>';
            return;
        }

        container.innerHTML = faqs.map((f, i) => `
        <div class="faq-item" id="faq-${f.id}" data-open="false">
            <div class="faq-question" onclick="HelpCenter.toggleFAQ(${f.id})">
                <span class="faq-q-text">${escHtml(f.question)}</span>
                <span class="faq-chevron" id="faq-chevron-${f.id}">▾</span>
            </div>
            <div class="faq-answer" id="faq-answer-${f.id}">
                <div class="faq-answer-inner">${escHtml(f.answer)}</div>
            </div>
        </div>`).join('');
    }

    function toggleFAQ(id) {
        const item    = document.getElementById(`faq-${id}`);
        const answer  = document.getElementById(`faq-answer-${id}`);
        const chevron = document.getElementById(`faq-chevron-${id}`);
        if (!item || !answer) return;

        const isOpen = item.dataset.open === 'true';

        // Close all others
        document.querySelectorAll('.faq-item[data-open="true"]').forEach(el => {
            if (el.id !== `faq-${id}`) {
                el.dataset.open = 'false';
                el.querySelector('.faq-answer').style.maxHeight = '0';
                el.querySelector('.faq-chevron').style.transform = 'rotate(0deg)';
                el.classList.remove('faq-open');
            }
        });

        // Toggle this one
        if (isOpen) {
            item.dataset.open          = 'false';
            answer.style.maxHeight     = '0';
            chevron.style.transform    = 'rotate(0deg)';
            item.classList.remove('faq-open');
        } else {
            item.dataset.open          = 'true';
            answer.style.maxHeight     = answer.scrollHeight + 'px';
            chevron.style.transform    = 'rotate(180deg)';
            item.classList.add('faq-open');
        }
    }

    // ══════════════════════════════════════════
    //  CONTACT FORM
    // ══════════════════════════════════════════
    function initContactForm() {
        const form = document.getElementById('contactForm');
        if (!form) return;

        form.addEventListener('submit', async e => {
            e.preventDefault();
            await submitForm(form);
        });
    }

    async function submitForm(form) {
        const btn     = form.querySelector('button[type="submit"]');
        const msgEl   = document.getElementById('formMessage');
        const fields  = form.querySelectorAll('input, textarea');

        // Clear previous state
        clearFormErrors(form);
        if (msgEl) { msgEl.textContent = ''; msgEl.className = 'form-msg'; }

        // Client-side validation
        const name    = form.querySelector('[name="name"]')?.value.trim()    || '';
        const email   = form.querySelector('[name="email"]')?.value.trim()   || '';
        const message = form.querySelector('[name="message"]')?.value.trim() || '';

        let hasError = false;
        if (!name)                          { setFieldError(form, 'name',    'Name is required.');           hasError = true; }
        if (!email)                         { setFieldError(form, 'email',   'Email is required.');          hasError = true; }
        else if (!isValidEmail(email))      { setFieldError(form, 'email',   'Enter a valid email address.'); hasError = true; }
        if (!message)                       { setFieldError(form, 'message', 'Message is required.');        hasError = true; }
        else if (message.length < 10)       { setFieldError(form, 'message', 'Message is too short.');       hasError = true; }
        if (hasError) return;

        // Loading state
        btn.disabled    = true;
        btn.textContent = '⏳ Sending…';
        fields.forEach(f => f.disabled = true);

        try {
            const fd = new FormData(form);
            fd.append('action', 'submit_request');

            const res  = await fetch(API, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                // Success state
                form.reset();
                showFormSuccess(msgEl, data.message);
                // Confetti-like animation on the button
                btn.textContent = '✅ Sent!';
                btn.style.background = '#10b981';
                setTimeout(() => {
                    btn.textContent      = 'Submit Request';
                    btn.style.background = '';
                    btn.disabled         = false;
                    fields.forEach(f => f.disabled = false);
                }, 3000);
            } else {
                showFormError(msgEl, data.message || 'Submission failed. Please try again.');
                btn.disabled    = false;
                btn.textContent = 'Submit Request';
                fields.forEach(f => f.disabled = false);
            }
        } catch (err) {
            showFormError(msgEl, 'Network error. Please check your connection and try again.');
            btn.disabled    = false;
            btn.textContent = 'Submit Request';
            fields.forEach(f => f.disabled = false);
        }
    }

    function setFieldError(form, name, msg) {
        const field = form.querySelector(`[name="${name}"]`);
        if (!field) return;
        field.classList.add('field-error');
        const err = document.createElement('span');
        err.className   = 'field-error-msg';
        err.textContent = msg;
        field.parentNode.insertBefore(err, field.nextSibling);
    }

    function clearFormErrors(form) {
        form.querySelectorAll('.field-error').forEach(f => f.classList.remove('field-error'));
        form.querySelectorAll('.field-error-msg').forEach(e => e.remove());
    }

    function showFormSuccess(el, msg) {
        if (!el) return;
        el.textContent = '✅ ' + msg;
        el.className   = 'form-msg form-msg-success';
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function showFormError(el, msg) {
        if (!el) return;
        el.textContent = '⚠️ ' + msg;
        el.className   = 'form-msg form-msg-error';
    }

    // ══════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════
    function clearSearch() {
        const input = document.getElementById('helpSearch');
        if (input) input.value = '';
        const countEl = document.getElementById('searchCount');
        if (countEl) countEl.textContent = '';
        loadArticles();
    }

    function escHtml(s) {
        return String(s || '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function truncate(str, n) {
        return str.length > n ? str.substring(0, n) + '…' : str;
    }

    function highlight(text, query) {
        if (!query) return text;
        const safe = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return text.replace(new RegExp(`(${safe})`, 'gi'),
            '<mark style="background:#fef08a;color:#1e293b;border-radius:2px;padding:0 1px">$1</mark>');
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    // ── Public API ────────────────────────────
    return { init, toggleFAQ, clearSearch };

})();

// Auto-init when DOM is ready
document.addEventListener('DOMContentLoaded', HelpCenter.init);
