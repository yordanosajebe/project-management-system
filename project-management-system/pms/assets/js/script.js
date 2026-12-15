// ============================================
//  PMS — script.js  (Global utilities)
// ============================================

// ── Auto-hide alerts ─────────────────────────
document.addEventListener('DOMContentLoaded', function () {

    // Auto-hide .alert elements after 4s
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity    = '0';
            setTimeout(() => el.remove(), 500);
        }, 4000);
    });

    // Live table search
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            const filter = this.value.toLowerCase();
            document.querySelectorAll('#dataTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
            });
        });
    }

    // Confirm delete buttons
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) e.preventDefault();
        });
    });

    // Form validation
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function (e) {
            let valid = true;
            this.querySelectorAll('[required]').forEach(field => {
                const err = field.parentElement.querySelector('.field-error');
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    if (err) err.textContent = 'This field is required.';
                    valid = false;
                } else {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                    if (err) err.textContent = '';
                }
            });
            if (!valid) e.preventDefault();
        });
    });

    // Loading overlay on form submit
    document.querySelectorAll('form[data-loading]').forEach(form => {
        form.addEventListener('submit', function () {
            showLoading();
        });
    });
});

// ── Toast notifications ───────────────────────
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    const toast = document.createElement('div');
    toast.className = 'toast ' + (type !== 'success' ? type : '');
    toast.innerHTML = `<span>${icons[type] || '✅'}</span><span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.transition = 'opacity 0.4s, transform 0.4s';
        toast.style.opacity    = '0';
        toast.style.transform  = 'translateX(100%)';
        setTimeout(() => toast.remove(), 400);
    }, 3500);
}

// ── Loading overlay ───────────────────────────
function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.style.display = 'flex';
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.style.display = 'none';
}

// ── Confirm dialog ────────────────────────────
function confirmAction(message, callback) {
    if (confirm(message)) callback();
}

// ── Format numbers ────────────────────────────
function formatNumber(n) {
    return Number(n).toLocaleString();
}

// ── Time ago ──────────────────────────────────
function timeAgo(dateStr) {
    const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
    if (diff < 60)     return 'just now';
    if (diff < 3600)   return Math.floor(diff/60) + 'm ago';
    if (diff < 86400)  return Math.floor(diff/3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff/86400) + 'd ago';
    return new Date(dateStr).toLocaleDateString();
}

// ── Show success toast from URL param ─────────
(function() {
    const params = new URLSearchParams(window.location.search);
    const msg    = params.get('toast');
    if (msg) {
        setTimeout(() => showToast(decodeURIComponent(msg)), 300);
        // Clean URL
        const url = new URL(window.location);
        url.searchParams.delete('toast');
        window.history.replaceState({}, '', url);
    }
})();
