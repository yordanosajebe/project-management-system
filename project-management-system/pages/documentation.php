<?php
// ============================================
//  Documentation — dynamic PHP version
// ============================================

// ── DB connection ─────────────────────────────
$_dbConfig = __DIR__ . '/../pms/config/database.php';
if (!file_exists($_dbConfig)) {
    die('<p style="font-family:sans-serif;color:red;padding:40px">
         Database config not found.</p>');
}
require_once $_dbConfig;

// ── Fetch all active docs ─────────────────────
$_docs       = [];
$_categories = [];

try {
    $pdo = getDB();

    $stmt = $pdo->query(
        "SELECT id, title, content, section_slug, category, icon
         FROM docs
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    $_docs = $stmt->fetchAll();

    // Build ordered unique category list
    foreach ($_docs as $d) {
        if (!in_array($d['category'], $_categories)) {
            $_categories[] = $d['category'];
        }
    }
} catch (Exception $e) {
    // Degrade gracefully — page renders with empty content
}

// ── Search filter ─────────────────────────────
$_search = trim($_GET['q'] ?? '');
if ($_search !== '') {
    $q     = mb_strtolower($_search);
    $_docs = array_filter($_docs, function ($d) use ($q) {
        return str_contains(mb_strtolower($d['title']),   $q)
            || str_contains(mb_strtolower(strip_tags($d['content'])), $q);
    });
}

$_pubBase = '/project-management-system';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentation — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
    /* ── PAGE HEADER ── */
    .doc-page-header {
        padding: 52px 0 28px;
    }
    .doc-page-header h1 {
        font-size: 36px;
        color: #1e3d59;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .doc-page-header p {
        color: #555;
        font-size: 16px;
        line-height: 1.6;
        max-width: 640px;
    }

    /* ── SEARCH BAR ── */
    .doc-search-wrap {
        margin-top: 20px;
        display: flex;
        gap: 0;
        max-width: 480px;
    }
    .doc-search-wrap input {
        flex: 1;
        padding: 11px 16px;
        border: 1.5px solid #dbe4ee;
        border-right: none;
        border-radius: 9px 0 0 9px;
        font-size: 14px;
        outline: none;
        font-family: inherit;
        transition: border-color .2s;
        margin: 0;
    }
    .doc-search-wrap input:focus { border-color: #1e3d59; }
    .doc-search-btn {
        padding: 11px 20px;
        background: #1e3d59;
        color: white;
        border: none;
        border-radius: 0 9px 9px 0;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        font-family: inherit;
        transition: background .2s;
    }
    .doc-search-btn:hover { background: #16324a; }

    <?php if ($_search !== ''): ?>
    .doc-search-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 14px;
        background: #eef2ff;
        color: #1e3d59;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }
    .doc-search-badge a {
        color: #888;
        text-decoration: none;
        font-size: 15px;
        line-height: 1;
    }
    .doc-search-badge a:hover { color: #e53e3e; }
    <?php endif; ?>

    /* ── LAYOUT ── */
    .doc-layout {
        padding: 0 0 80px;
        display: grid;
        grid-template-columns: 260px 1fr;
        gap: 28px;
        align-items: start;
    }

    /* ── SIDEBAR ── */
    .doc-sidebar {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        padding: 22px 18px;
        position: sticky;
        top: 90px;
        max-height: calc(100vh - 110px);
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #dbe4ee transparent;
    }
    .doc-sidebar::-webkit-scrollbar { width: 4px; }
    .doc-sidebar::-webkit-scrollbar-thumb { background: #dbe4ee; border-radius: 4px; }

    .doc-sidebar-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .8px;
        color: #94a3b8;
        margin-bottom: 10px;
        padding: 0 4px;
    }

    /* Category group */
    .doc-sidebar-group { margin-bottom: 18px; }
    .doc-sidebar-group-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: #94a3b8;
        padding: 6px 8px 4px;
        display: block;
    }

    /* Sidebar link */
    .doc-sidebar-link {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        text-decoration: none;
        color: #555;
        font-size: 13.5px;
        font-weight: 500;
        transition: background .15s, color .15s, padding-left .15s;
        border-left: 3px solid transparent;
        margin-bottom: 2px;
    }
    .doc-sidebar-link:hover {
        background: #f4f6f9;
        color: #1e3d59;
        padding-left: 14px;
    }
    .doc-sidebar-link.active {
        background: #eef2ff;
        color: #1e3d59;
        font-weight: 700;
        border-left-color: #1e3d59;
        padding-left: 14px;
    }
    .doc-sidebar-link .link-icon { font-size: 14px; flex-shrink: 0; }

    /* ── CONTENT AREA ── */
    .doc-content-area {
        background: white;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        padding: 36px 40px;
    }

    /* ── SECTION ── */
    .doc-section-block {
        padding-top: 8px;
        padding-bottom: 40px;
        border-bottom: 1px solid #e8edf2;
        scroll-margin-top: 100px;
    }
    .doc-section-block:last-child { border-bottom: none; padding-bottom: 0; }

    /* Section header */
    .doc-section-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .doc-section-icon {
        width: 40px; height: 40px;
        border-radius: 10px;
        background: #eef2ff;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .doc-section-header h2 {
        font-size: 22px;
        font-weight: 700;
        color: #1e3d59;
        margin: 0;
    }
    .doc-section-category {
        font-size: 11px;
        font-weight: 600;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: .5px;
        margin-top: 2px;
    }

    /* Section content typography */
    .doc-section-body { color: #444; line-height: 1.75; font-size: 14.5px; }
    .doc-section-body p  { margin-bottom: 14px; }
    .doc-section-body h4 { color: #1e3d59; font-size: 15px; font-weight: 700; margin: 22px 0 8px; }
    .doc-section-body ul { padding-left: 20px; margin-bottom: 14px; }
    .doc-section-body ul li { margin-bottom: 6px; }
    .doc-section-body strong { color: #1e293b; }
    .doc-section-body em { color: #64748b; }
    .doc-section-body code {
        background: #f1f5f9;
        color: #1e3d59;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 13px;
        font-family: 'Courier New', monospace;
    }
    .doc-section-body .code-box {
        background: #0f172a;
        color: #38bdf8;
        padding: 16px 20px;
        border-radius: 10px;
        font-size: 13px;
        font-family: 'Courier New', monospace;
        overflow-x: auto;
        margin: 14px 0;
        line-height: 1.7;
        white-space: pre-wrap;
        word-break: break-all;
    }

    /* ── EMPTY / NO RESULTS ── */
    .doc-empty {
        text-align: center;
        padding: 60px 20px;
        color: #888;
    }
    .doc-empty span { font-size: 48px; display: block; margin-bottom: 14px; }
    .doc-empty h3   { color: #1e3d59; margin-bottom: 8px; }
    .doc-empty a    { color: #1e3d59; font-weight: 600; }

    /* ── BACK TO TOP ── */
    #docBackTop {
        position: fixed;
        bottom: 28px;
        right: 28px;
        width: 42px; height: 42px;
        background: #1e3d59;
        color: white;
        border: none;
        border-radius: 50%;
        font-size: 18px;
        cursor: pointer;
        box-shadow: 0 4px 16px rgba(0,0,0,0.2);
        display: none;
        align-items: center;
        justify-content: center;
        transition: background .2s, transform .2s;
        z-index: 100;
    }
    #docBackTop:hover { background: #16324a; transform: translateY(-2px); }
    #docBackTop.visible { display: flex; }

    /* ── RESPONSIVE ── */
    @media (max-width: 900px) {
        .doc-layout { grid-template-columns: 1fr; }
        .doc-sidebar { position: static; max-height: none; }
        .doc-content-area { padding: 24px 20px; }
    }
    @media (max-width: 600px) {
        .doc-page-header h1 { font-size: 28px; }
        .doc-search-wrap { max-width: 100%; }
    }
    </style>
</head>
<body>

<!-- ── PUBLIC HEADER ── -->
<div id="header"></div>

<!-- ══════════════════════════════════════════
     PAGE HEADER
══════════════════════════════════════════ -->
<section class="container doc-page-header">
    <h1>📖 Documentation</h1>
    <p>Everything you need to know about ProManage — from setup to advanced features.</p>

    <!-- Search -->
    <form class="doc-search-wrap" method="GET" action="">
        <input type="text"
               name="q"
               placeholder="Search documentation…"
               value="<?= htmlspecialchars($_search) ?>"
               autocomplete="off">
        <button type="submit" class="doc-search-btn">🔍 Search</button>
    </form>

    <?php if ($_search !== ''): ?>
        <div class="doc-search-badge">
            🔍 Results for: "<?= htmlspecialchars($_search) ?>"
            &nbsp;(<?= count($_docs) ?> found)
            <a href="documentation.php" title="Clear search">✕</a>
        </div>
    <?php endif; ?>
</section>

<!-- ══════════════════════════════════════════
     MAIN LAYOUT
══════════════════════════════════════════ -->
<section class="container doc-layout">

    <!-- ── SIDEBAR ── -->
    <aside class="doc-sidebar" id="docSidebar">
        <div class="doc-sidebar-title">Contents</div>

        <?php if (empty($_docs)): ?>
            <p style="color:#888; font-size:13px; padding:8px;">No sections found.</p>
        <?php else: ?>
            <?php
            // Group sidebar links by category
            $grouped = [];
            foreach ($_docs as $d) {
                $grouped[$d['category']][] = $d;
            }
            foreach ($grouped as $catName => $items):
            ?>
                <div class="doc-sidebar-group">
                    <span class="doc-sidebar-group-label"><?= htmlspecialchars($catName) ?></span>
                    <?php foreach ($items as $item): ?>
                        <a href="#<?= htmlspecialchars($item['section_slug']) ?>"
                           class="doc-sidebar-link"
                           data-slug="<?= htmlspecialchars($item['section_slug']) ?>">
                            <span class="link-icon"><?= htmlspecialchars($item['icon']) ?></span>
                            <?= htmlspecialchars($item['title']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>

    <!-- ── CONTENT ── -->
    <main class="doc-content-area" id="docContent">

        <?php if (empty($_docs)): ?>
            <div class="doc-empty">
                <span>📭</span>
                <?php if ($_search !== ''): ?>
                    <h3>No results for "<?= htmlspecialchars($_search) ?>"</h3>
                    <p>Try a different keyword or <a href="documentation.php">browse all sections</a>.</p>
                <?php else: ?>
                    <h3>No documentation yet</h3>
                    <p>Run <code>pms/database/docs.sql</code> to seed the content.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($_docs as $doc): ?>
                <div class="doc-section-block"
                     id="<?= htmlspecialchars($doc['section_slug']) ?>"
                     data-slug="<?= htmlspecialchars($doc['section_slug']) ?>">

                    <div class="doc-section-header">
                        <div class="doc-section-icon"><?= htmlspecialchars($doc['icon']) ?></div>
                        <div>
                            <h2><?= htmlspecialchars($doc['title']) ?></h2>
                            <div class="doc-section-category"><?= htmlspecialchars($doc['category']) ?></div>
                        </div>
                    </div>

                    <div class="doc-section-body">
                        <?= $doc['content'] /* HTML stored in DB — trusted admin content */ ?>
                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>

</section>

<!-- Back to top -->
<button id="docBackTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top">↑</button>

<!-- ── PUBLIC FOOTER ── -->
<div id="footer"></div>

<!-- ══════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════ -->
<script>
// ── Load public header + footer ───────────────
fetch('../components/header.html')
    .then(r => r.text())
    .then(h => document.getElementById('header').innerHTML = h);

fetch('../components/footer.html')
    .then(r => r.text())
    .then(f => document.getElementById('footer').innerHTML = f);

// ── Active section highlight on scroll ────────
(function () {
    const sections = document.querySelectorAll('.doc-section-block');
    const links    = document.querySelectorAll('.doc-sidebar-link');
    const backTop  = document.getElementById('docBackTop');

    if (!sections.length || !links.length) return;

    // Map slug → link element
    const linkMap = {};
    links.forEach(l => { linkMap[l.dataset.slug] = l; });

    function setActive(slug) {
        links.forEach(l => l.classList.remove('active'));
        if (linkMap[slug]) linkMap[slug].classList.add('active');
    }

    // IntersectionObserver — fires when section enters viewport
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                setActive(entry.target.dataset.slug);
            }
        });
    }, {
        rootMargin: '-10% 0px -80% 0px',   // trigger when ~top 20% of viewport
        threshold: 0
    });

    sections.forEach(s => observer.observe(s));

    // Back-to-top button visibility
    window.addEventListener('scroll', () => {
        backTop.classList.toggle('visible', window.scrollY > 400);
    }, { passive: true });

    // Highlight first section on load
    if (sections.length) setActive(sections[0].dataset.slug);
})();

// ── Smooth scroll for sidebar links ───────────
document.querySelectorAll('.doc-sidebar-link').forEach(link => {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        const slug = this.dataset.slug;
        const target = document.getElementById(slug);
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            // Update URL hash without jumping
            history.pushState(null, '', '#' + slug);
        }
    });
});

// ── Jump to hash on page load ─────────────────
(function () {
    const hash = window.location.hash.slice(1);
    if (!hash) return;
    const target = document.getElementById(hash);
    if (target) {
        setTimeout(() => target.scrollIntoView({ behavior: 'smooth', block: 'start' }), 300);
    }
})();
</script>

</body>
</html>
