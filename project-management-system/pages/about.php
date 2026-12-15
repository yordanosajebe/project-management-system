<?php
// ============================================
//  About Page — dynamic PHP version
// ============================================

// ── DB connection ─────────────────────────────
$_dbConfig = __DIR__ . '/../pms/config/database.php';
$_content  = [];   // fallback: empty array

if (file_exists($_dbConfig)) {
    require_once $_dbConfig;
    try {
        $stmt = getDB()->query(
            "SELECT section, title, content, icon
             FROM about_content
             WHERE is_active = 1
             ORDER BY sort_order ASC"
        );
        foreach ($stmt->fetchAll() as $row) {
            $_content[$row['section']] = $row;
        }
    } catch (Exception $e) {
        // Silently degrade — fallback values used below
    }
}

// ── Helper: get a field with fallback ─────────
function aboutGet(array $content, string $section, string $field, string $fallback = ''): string {
    return htmlspecialchars($content[$section][$field] ?? $fallback);
}

// ── Fallback values (shown if DB is empty) ────
$_fallbacks = [
    'intro_heading' => ['title' => 'Who We Are',    'content' => 'ProManage is a modern project management system designed to help teams collaborate efficiently, manage tasks seamlessly, and deliver projects on time.', 'icon' => '🏢'],
    'mission'       => ['title' => 'Our Mission',   'content' => 'To simplify workflows and empower teams of every size to achieve more with less friction.',                                                              'icon' => '🎯'],
    'vision'        => ['title' => 'Our Vision',    'content' => 'To become the most trusted project management platform for modern teams worldwide.',                                                                     'icon' => '🚀'],
    'values'        => ['title' => 'Our Values',    'content' => 'Collaboration, continuous innovation, and radical transparency.',                                                                                        'icon' => '🤝'],
    'learn_more'    => ['title' => 'Why ProManage?','content' => 'Everything your team needs — tasks, chat, analytics, and integrations — in one seamless platform.',                                                     'icon' => '💡'],
    'stats_projects'=> ['title' => '500+',          'content' => 'Projects Managed',  'icon' => '📁'],
    'stats_tasks'   => ['title' => '12,000+',       'content' => 'Tasks Completed',   'icon' => '✅'],
    'stats_teams'   => ['title' => '300+',          'content' => 'Teams Onboarded',   'icon' => '👥'],
    'stats_uptime'  => ['title' => '99.9%',         'content' => 'Platform Uptime',   'icon' => '⚡'],
];

// Merge fallbacks for any missing sections
foreach ($_fallbacks as $sec => $vals) {
    if (!isset($_content[$sec])) {
        $_content[$sec] = array_merge(['section' => $sec], $vals);
    }
}

// ── Cards: mission, vision, values ────────────
$_cards = ['mission', 'vision', 'values'];

$_pubBase = '/project-management-system';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
    :root {
        --primary:      #1e3d59;
        --primary-dark: #16324a;
        --bg-light:     #f4f6f9;
        --text-dark:    #333;
    }

    body {
        margin: 0;
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        background-color: var(--bg-light);
        color: var(--text-dark);
    }

    /* ── PAGE HEADER ── */
    .page-header {
        padding: 60px 20px 20px;
        text-align: center;
    }
    .page-header h1 {
        font-size: 38px;
        color: var(--primary);
        font-weight: 700;
        margin-bottom: 10px;
    }
    .page-header p {
        color: #555;
        font-size: 16px;
        line-height: 1.6;
    }

    /* ── MAIN SECTION ── */
    .about-section {
        padding: 40px 20px 80px;
        max-width: 1100px;
        margin: auto;
    }

    .section-heading {
        text-align: center;
        margin-bottom: 16px;
        font-size: 30px;
        color: var(--primary);
        font-weight: 700;
    }

    .about-text {
        text-align: center;
        max-width: 800px;
        margin: 0 auto 40px;
        font-size: 17px;
        line-height: 1.7;
        color: #555;
    }

    /* ── CARDS ── */
    .features {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-top: 10px;
    }

    .card {
        background: white;
        padding: 28px 24px;
        border-radius: 14px;
        text-align: center;
        box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        border: 1.5px solid transparent;
        transition: transform .3s, box-shadow .3s, border-color .3s, opacity .5s, translate .5s;
        opacity: 0;
        translate: 0 40px;
    }

    .card.show {
        opacity: 1;
        translate: 0 0;
    }

    .card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.13);
        border-color: var(--primary);
    }

    .card-icon {
        font-size: 36px;
        margin-bottom: 12px;
        display: block;
    }

    .card h3 {
        color: var(--primary);
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .card p {
        color: #555;
        font-size: 14.5px;
        line-height: 1.6;
        margin: 0;
    }

    /* ── STATS BAR ── */
    .stats-bar {
        background: var(--primary);
        color: white;
        padding: 40px 20px;
        margin: 0;
    }
    .stats-inner {
        max-width: 1100px;
        margin: auto;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 20px;
        text-align: center;
    }
    .stat-item {
        opacity: 0;
        translate: 0 20px;
        transition: opacity .5s, translate .5s;
    }
    .stat-item.show {
        opacity: 1;
        translate: 0 0;
    }
    .stat-item h3 {
        font-size: 34px;
        font-weight: 800;
        margin-bottom: 6px;
        color: white;
    }
    .stat-item p {
        font-size: 13px;
        opacity: .75;
        text-transform: uppercase;
        letter-spacing: .5px;
        margin: 0;
    }

    /* ── LEARN MORE SECTION ── */
    .learn-more-section {
        padding: 60px 20px;
        max-width: 1100px;
        margin: auto;
        text-align: center;
    }
    .learn-more-section h2 {
        font-size: 28px;
        color: var(--primary);
        font-weight: 700;
        margin-bottom: 14px;
    }
    .learn-more-section p {
        color: #555;
        font-size: 16px;
        line-height: 1.7;
        max-width: 700px;
        margin: 0 auto 32px;
    }
    .learn-more-actions {
        display: flex;
        gap: 14px;
        justify-content: center;
        flex-wrap: wrap;
    }
    .btn-primary-about {
        display: inline-block;
        padding: 13px 28px;
        background: var(--primary);
        color: white;
        border-radius: 9px;
        text-decoration: none;
        font-size: 15px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        font-family: inherit;
        transition: background .2s, transform .15s;
    }
    .btn-primary-about:hover { background: var(--primary-dark); transform: translateY(-2px); }
    .btn-outline-about {
        display: inline-block;
        padding: 13px 28px;
        border: 2px solid var(--primary);
        color: var(--primary);
        border-radius: 9px;
        text-decoration: none;
        font-size: 15px;
        font-weight: 600;
        background: white;
        cursor: pointer;
        font-family: inherit;
        transition: background .2s, color .2s, transform .15s;
    }
    .btn-outline-about:hover { background: var(--primary); color: white; transform: translateY(-2px); }

    /* ── RESPONSIVE ── */
    @media (max-width: 768px) {
        .features { grid-template-columns: 1fr; }
        .page-header h1 { font-size: 28px; }
        .section-heading { font-size: 24px; }
        .learn-more-section h2 { font-size: 22px; }
    }
    </style>
</head>
<body>

<!-- ── PUBLIC HEADER ── -->
<div id="header"></div>

<!-- ══════════════════════════════════════════
     PAGE HEADER
══════════════════════════════════════════ -->
<section class="page-header">
    <h1>About ProManage</h1>
    <p>Smart Project Management for Modern Teams</p>
</section>

<!-- ══════════════════════════════════════════
     WHO WE ARE + CARDS
══════════════════════════════════════════ -->
<section class="about-section">

    <h2 class="section-heading">
        <?= aboutGet($_content, 'intro_heading', 'title', 'Who We Are') ?>
    </h2>

    <p class="about-text">
        <?= aboutGet($_content, 'intro_heading', 'content', '') ?>
    </p>

    <!-- Mission / Vision / Values cards -->
    <div class="features" id="cardsGrid">
        <?php foreach ($_cards as $i => $section):
            $item = $_content[$section] ?? null;
            if (!$item) continue;
        ?>
            <div class="card" style="transition-delay: <?= $i * 100 ?>ms">
                <span class="card-icon"><?= htmlspecialchars($item['icon'] ?? '📄') ?></span>
                <h3><?= htmlspecialchars($item['title']) ?></h3>
                <p><?= htmlspecialchars($item['content']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

</section>

<!-- ══════════════════════════════════════════
     STATS BAR
══════════════════════════════════════════ -->
<div class="stats-bar">
    <div class="stats-inner" id="statsGrid">
        <?php
        $statSections = ['stats_projects', 'stats_tasks', 'stats_teams', 'stats_uptime'];
        foreach ($statSections as $i => $sec):
            $item = $_content[$sec] ?? null;
            if (!$item) continue;
        ?>
            <div class="stat-item" style="transition-delay: <?= $i * 80 ?>ms">
                <h3><?= htmlspecialchars($item['title']) ?></h3>
                <p><?= htmlspecialchars($item['content']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ══════════════════════════════════════════
     LEARN MORE SECTION
══════════════════════════════════════════ -->
<section class="learn-more-section" id="learnMore">
    <h2>
        <?= htmlspecialchars($_content['learn_more']['icon'] ?? '💡') ?>
        <?= aboutGet($_content, 'learn_more', 'title', 'Why ProManage?') ?>
    </h2>
    <p>
        <?= aboutGet($_content, 'learn_more', 'content', '') ?>
    </p>
    <div class="learn-more-actions">
        <a href="<?= $_pubBase ?>/pms/auth/register.php" class="btn-primary-about">
            🚀 Get Started Free
        </a>
        <a href="<?= $_pubBase ?>/pages/help_center.php" class="btn-outline-about">
            💬 Contact Support
        </a>
    </div>
</section>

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

// ── Scroll-reveal animation ───────────────────
// Targets both .card and .stat-item elements
(function () {
    const animatables = document.querySelectorAll('.card, .stat-item');

    function revealOnScroll() {
        const triggerBottom = window.innerHeight * 0.88;
        animatables.forEach(el => {
            if (el.getBoundingClientRect().top < triggerBottom) {
                el.classList.add('show');
            }
        });
    }

    window.addEventListener('scroll', revealOnScroll, { passive: true });
    revealOnScroll();   // run once on load for above-fold elements
})();
</script>

</body>
</html>
