// =============================================
//  app.js — App-wide utilities
// =============================================

// ── Route guard ──────────────────────────────
function protectPage() {
    const protectedPaths = ['dashboard', 'projects', 'tasks', 'analytics', 'kangan'];
    const isProtected = protectedPaths.some(p => window.location.pathname.includes(p));

    if (isProtected && !Session.isLoggedIn()) {
        window.location.href = '/project-management-system/pms/auth/login.php';
    }
}

protectPage();

// ── Active nav highlight ─────────────────────
function setActiveNav() {
    document.querySelectorAll('nav a, .sidebar a').forEach(link => {
        if (link.href === window.location.href) {
            link.classList.add('active');
        }
    });
}

setActiveNav();

// ── Dark mode ────────────────────────────────
function toggleDarkMode() {
    document.body.classList.toggle('dark');
    localStorage.setItem('darkMode', document.body.classList.contains('dark'));
}

// Restore dark mode preference
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark');
}

// ── Show logged-in user name ─────────────────
function showUserName(selector = '#userName') {
    const user = Session.get();
    const el   = document.querySelector(selector);
    if (el && user) el.textContent = user.name;
}
