<?php
// ============================================
//  Tutorials — dynamic PHP version
//  Replaces tutorials.html
// ============================================

// ── DB connection (shared with PMS) ──────────
$_dbConfig = __DIR__ . '/../pms/config/database.php';
if (!file_exists($_dbConfig)) {
    die('<p style="font-family:sans-serif;color:red;padding:40px">
         Database config not found. Check path to pms/config/database.php.</p>');
}
require_once $_dbConfig;

// ── Fetch all active tutorials ────────────────
$_tutorials = [];
$_categories = ['All'];
try {
    $pdo  = getDB();

    // All tutorials ordered by sort_order
    $stmt = $pdo->query(
        "SELECT id, title, description, thumbnail, video_url, category
         FROM tutorials
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    $_tutorials = $stmt->fetchAll();

    // Distinct categories
    $catStmt = $pdo->query(
        "SELECT DISTINCT category FROM tutorials WHERE is_active = 1 ORDER BY category ASC"
    );
    foreach ($catStmt->fetchAll(PDO::FETCH_COLUMN) as $c) {
        $_categories[] = $c;
    }
} catch (Exception $e) {
    // Silently degrade — page still renders, just empty
}

// ── Featured video: first tutorial or fallback ─
$_featured = $_tutorials[0] ?? [
    'id'        => 0,
    'title'     => '🎥 Full PMS Tutorial',
    'video_url' => 'https://www.youtube.com/embed/2JYT5f2isg4',
];

// ── Active category filter (from URL) ─────────
$_activeCategory = htmlspecialchars(trim($_GET['category'] ?? 'All'));
if (!in_array($_activeCategory, $_categories)) $_activeCategory = 'All';

// ── Filter tutorials for display ──────────────
$_displayed = ($_activeCategory === 'All')
    ? $_tutorials
    : array_filter($_tutorials, fn($t) => $t['category'] === $_activeCategory);

// ── API base URL ──────────────────────────────
$_apiBase = '/project-management-system/pms/api/tutorials_api.php';
$_pubBase = '/project-management-system';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutorials — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
    /* ── PAGE HEADER ── */
    .tut-page-header {
        padding: 56px 0 24px;
        text-align: center;
    }
    .tut-page-header h1 {
        font-size: 38px;
        color: #1e3d59;
        font-weight: 700;
        margin-bottom: 10px;
    }
    .tut-page-header p {
        color: #555;
        font-size: 16px;
        max-width: 600px;
        margin: 0 auto;
        line-height: 1.6;
    }

    /* ── CATEGORY FILTER PILLS ── */
    .tut-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: center;
        margin: 24px 0 36px;
    }
    .tut-filter-btn {
        padding: 7px 18px;
        border-radius: 20px;
        border: 1.5px solid #dbe4ee;
        background: white;
        color: #555;
        font-size: 13.5px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        transition: all .2s;
        font-family: inherit;
    }
    .tut-filter-btn:hover,
    .tut-filter-btn.active {
        background: #1e3d59;
        border-color: #1e3d59;
        color: white;
    }

    /* ── TUTORIAL GRID ── */
    .tutorial-section { padding: 0 0 60px; }

    .tutorial-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 22px;
    }

    /* ── TUTORIAL CARD ── */
    .tutorial-card {
        background: white;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        border: 1.5px solid transparent;
        transition: transform .25s, box-shadow .25s, border-color .25s;
        cursor: pointer;
    }
    .tutorial-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 32px rgba(0,0,0,0.13);
        border-color: #1e3d59;
    }
    .tutorial-card.active-card {
        border-color: #1e3d59;
        box-shadow: 0 0 0 3px rgba(30,61,89,0.15);
    }

    /* Thumbnail */
    .tut-thumb-wrap {
        position: relative;
        overflow: hidden;
        height: 165px;
    }
    .tut-thumb-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .35s;
        display: block;
    }
    .tutorial-card:hover .tut-thumb-wrap img {
        transform: scale(1.05);
    }
    .tut-play-overlay {
        position: absolute;
        inset: 0;
        background: rgba(30,61,89,0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity .25s;
    }
    .tutorial-card:hover .tut-play-overlay { opacity: 1; }
    .tut-play-icon {
        width: 52px; height: 52px;
        background: white;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.25);
    }

    /* Category badge */
    .tut-category-badge {
        position: absolute;
        top: 10px; left: 10px;
        background: #1e3d59;
        color: white;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 10px;
        letter-spacing: .3px;
    }

    /* Card body */
    .tut-card-body { padding: 18px 20px 20px; }
    .tut-card-body h3 {
        color: #1e3d59;
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 8px;
        line-height: 1.3;
    }
    .tut-card-body p {
        color: #555;
        font-size: 13.5px;
        line-height: 1.6;
        margin-bottom: 14px;
    }
    .tutorial-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        background: #1e3d59;
        color: white;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: background .2s, transform .15s;
        font-family: inherit;
        text-decoration: none;
    }
    .tutorial-btn:hover {
        background: #16324a;
        transform: translateY(-1px);
    }

    /* ── EMPTY STATE ── */
    .tut-empty {
        text-align: center;
        padding: 60px 20px;
        color: #888;
        grid-column: 1 / -1;
    }
    .tut-empty span { font-size: 48px; display: block; margin-bottom: 12px; }

    /* ── VIDEO PLAYER SECTION ── */
    .video-section { margin-top: 56px; }

    .video-box {
        background: white;
        border-radius: 16px;
        box-shadow: 0 6px 24px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .video-header {
        padding: 20px 28px 16px;
        border-bottom: 1px solid #eee;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .video-header h2 {
        color: #1e3d59;
        font-size: 20px;
        font-weight: 700;
        margin: 0;
        transition: color .2s;
    }

    .video-category-tag {
        background: #eef2ff;
        color: #1e3d59;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 10px;
    }

    .video-frame-wrap {
        position: relative;
        padding-bottom: 50%;   /* 16:9 ratio */
        background: #0f172a;
    }

    .video-frame-wrap iframe {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }

    /* Loading overlay */
    .video-loading {
        position: absolute;
        inset: 0;
        background: #0f172a;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
        transition: opacity .3s;
    }
    .video-loading.hidden { opacity: 0; pointer-events: none; }
    .video-spinner {
        width: 40px; height: 40px;
        border: 4px solid rgba(255,255,255,0.15);
        border-top-color: white;
        border-radius: 50%;
        animation: tutSpin .8s linear infinite;
    }
    @keyframes tutSpin { to { transform: rotate(360deg); } }

    .video-footer {
        padding: 16px 28px;
        color: #666;
        font-size: 14px;
        border-top: 1px solid #eee;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* ── RESPONSIVE ── */
    @media (max-width: 768px) {
        .tut-page-header h1 { font-size: 28px; }
        .tutorial-grid { grid-template-columns: 1fr; }
        .video-frame-wrap { padding-bottom: 56.25%; }
        .video-header { flex-direction: column; align-items: flex-start; }
    }
    </style>
</head>
<body>

<!-- ── PUBLIC HEADER (PHP include) ── -->
<div id="header"></div>

<!-- ══════════════════════════════════════════
     PAGE HEADER
══════════════════════════════════════════ -->
<section class="container tut-page-header">
    <h1>🎓 Tutorials</h1>
    <p>Learn how to use ProManage step-by-step with easy guides and video walkthroughs.</p>
</section>

<!-- ══════════════════════════════════════════
     CATEGORY FILTER
══════════════════════════════════════════ -->
<div class="container">
    <div class="tut-filters" id="tutFilters">
        <?php foreach ($_categories as $cat): ?>
            <button class="tut-filter-btn <?= $cat === $_activeCategory ? 'active' : '' ?>"
                    data-category="<?= htmlspecialchars($cat) ?>"
                    onclick="filterByCategory(this)">
                <?= htmlspecialchars($cat) ?>
            </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- ══════════════════════════════════════════
     TUTORIAL CARDS
══════════════════════════════════════════ -->
<section class="container tutorial-section">
    <div class="tutorial-grid" id="tutorialGrid">

        <?php if (empty($_displayed)): ?>
            <div class="tut-empty">
                <span>📭</span>
                <p>No tutorials found<?= $_activeCategory !== 'All' ? ' in "' . htmlspecialchars($_activeCategory) . '"' : '' ?>.</p>
            </div>
        <?php else: ?>
            <?php foreach ($_displayed as $i => $tut): ?>
                <div class="tutorial-card <?= $i === 0 ? 'active-card' : '' ?>"
                     id="tut-card-<?= (int)$tut['id'] ?>"
                     data-id="<?= (int)$tut['id'] ?>"
                     data-video="<?= htmlspecialchars($tut['video_url']) ?>"
                     data-title="<?= htmlspecialchars($tut['title']) ?>"
                     data-category="<?= htmlspecialchars($tut['category']) ?>"
                     onclick="loadVideo(this)">

                    <!-- Thumbnail -->
                    <div class="tut-thumb-wrap">
                        <img src="<?= htmlspecialchars($tut['thumbnail']) ?>"
                             alt="<?= htmlspecialchars($tut['title']) ?>"
                             loading="lazy"
                             onerror="this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&q=80'">
                        <div class="tut-play-overlay">
                            <div class="tut-play-icon">▶</div>
                        </div>
                        <span class="tut-category-badge"><?= htmlspecialchars($tut['category']) ?></span>
                    </div>

                    <!-- Body -->
                    <div class="tut-card-body">
                        <h3><?= htmlspecialchars($tut['title']) ?></h3>
                        <p><?= htmlspecialchars($tut['description']) ?></p>
                        <button class="tutorial-btn"
                                data-video="<?= htmlspecialchars($tut['video_url']) ?>"
                                data-title="<?= htmlspecialchars($tut['title']) ?>"
                                data-category="<?= htmlspecialchars($tut['category']) ?>">
                            ▶ Watch Tutorial
                        </button>
                    </div>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</section>

<!-- ══════════════════════════════════════════
     VIDEO PLAYER
══════════════════════════════════════════ -->
<section class="container video-section" id="videoSection">
    <div class="video-box">

        <div class="video-header">
            <h2 id="videoTitle">🎥 <?= htmlspecialchars($_featured['title']) ?></h2>
            <span class="video-category-tag" id="videoCategoryTag">
                <?= htmlspecialchars($_featured['category'] ?? 'Tutorial') ?>
            </span>
        </div>

        <div class="video-frame-wrap">
            <!-- Loading spinner -->
            <div class="video-loading" id="videoLoading">
                <div class="video-spinner"></div>
            </div>
            <iframe id="videoFrame"
                    src="<?= htmlspecialchars($_featured['video_url']) ?>?rel=0&modestbranding=1"
                    title="<?= htmlspecialchars($_featured['title']) ?>"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen
                    onload="document.getElementById('videoLoading').classList.add('hidden')">
            </iframe>
        </div>

        <div class="video-footer">
            <span id="videoDesc">Click any tutorial card above to load its video here.</span>
            <a href="https://www.youtube.com" target="_blank" rel="noopener"
               style="color:#1e3d59; font-weight:600; font-size:13px;">
                Open on YouTube ↗
            </a>
        </div>

    </div>
</section>

<!-- ── PUBLIC FOOTER (PHP include) ── -->
<div id="footer"></div>

<!-- ══════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════ -->
<script>
const API_BASE = '<?= $_apiBase ?>';

// ── Load public header + footer ───────────────
fetch('../components/header.html')
    .then(r => r.text())
    .then(h => document.getElementById('header').innerHTML = h);

fetch('../components/footer.html')
    .then(r => r.text())
    .then(f => document.getElementById('footer').innerHTML = f);

// ── Load video from data attributes ──────────
function loadVideo(source) {
    // source can be a card div or a button
    const videoUrl  = source.dataset.video;
    const title     = source.dataset.title;
    const category  = source.dataset.category || 'Tutorial';

    if (!videoUrl) return;

    // Update active card highlight
    document.querySelectorAll('.tutorial-card').forEach(c => c.classList.remove('active-card'));
    const card = source.closest('.tutorial-card') || source;
    card.classList.add('active-card');

    // Show loading spinner
    const loading = document.getElementById('videoLoading');
    loading.classList.remove('hidden');

    // Update iframe
    const frame = document.getElementById('videoFrame');
    frame.src   = videoUrl + '?rel=0&modestbranding=1&autoplay=1';
    frame.title = title;

    // Update header
    document.getElementById('videoTitle').textContent       = '🎥 ' + title;
    document.getElementById('videoCategoryTag').textContent = category;
    document.getElementById('videoDesc').textContent        = 'Now playing: ' + title;

    // Smooth scroll to video
    document.getElementById('videoSection').scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

// ── Category filter (client-side, no reload) ──
function filterByCategory(btn) {
    const category = btn.dataset.category;

    // Update active pill
    document.querySelectorAll('.tut-filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    // Filter cards
    document.querySelectorAll('.tutorial-card').forEach(card => {
        const match = category === 'All' || card.dataset.category === category;
        card.style.display = match ? '' : 'none';
    });

    // Show/hide empty state
    const grid    = document.getElementById('tutorialGrid');
    const visible = [...grid.querySelectorAll('.tutorial-card')]
                        .filter(c => c.style.display !== 'none');

    let emptyEl = grid.querySelector('.tut-empty');
    if (visible.length === 0) {
        if (!emptyEl) {
            emptyEl = document.createElement('div');
            emptyEl.className = 'tut-empty';
            emptyEl.innerHTML = `<span>📭</span><p>No tutorials in "${category}".</p>`;
            grid.appendChild(emptyEl);
        }
    } else {
        emptyEl?.remove();
    }
}

// ── Hide loading spinner when iframe loads ────
document.getElementById('videoFrame').addEventListener('load', () => {
    document.getElementById('videoLoading').classList.add('hidden');
});
</script>

</body>
</html>
