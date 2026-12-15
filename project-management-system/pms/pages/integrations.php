<?php
session_start();
require_once __DIR__ . '/../config/base.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/auth/login.php');
    exit;
}
$pageTitle = 'Integrations';
include __DIR__ . '/../includes/header.php';
?>

<div class="pms-content">

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1>🔗 Integrations</h1>
                    <p>Connect your workspace with the tools your team already uses.</p>
                </div>
                <div id="globalMsg" class="global-msg" style="display:none;"></div>
            </div>

            <!-- Stats bar -->
            <div class="int-stats">
                <div class="int-stat">
                    <span id="statConnected">0</span>
                    <label>Connected</label>
                </div>
                <div class="int-stat-divider"></div>
                <div class="int-stat">
                    <span id="statAvailable">0</span>
                    <label>Available</label>
                </div>
            </div>

            <!-- Section title -->
            <div class="int-section-title">
                <h2>Available Integrations</h2>
                <p>Toggle any integration to connect or disconnect instantly</p>
            </div>

            <!-- Grid -->
            <div class="int-grid" id="intGrid">
                <!-- Cards injected by JS -->
                <div class="int-skeleton"></div>
                <div class="int-skeleton"></div>
                <div class="int-skeleton"></div>
                <div class="int-skeleton"></div>
                <div class="int-skeleton"></div>
                <div class="int-skeleton"></div>
            </div>

        </div>

<!-- ══════════════════════════════════════════
     STYLES
══════════════════════════════════════════ -->
<style>
/* Page header */
.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 28px;
}
.page-header h1 { font-size: 24px; color: var(--text); margin: 0 0 4px; }
.page-header p  { color: var(--gray); margin: 0; font-size: 14px; }

/* Global message */
.global-msg {
    padding: 10px 18px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    animation: fadeIn .3s ease;
}
.global-msg.success { background: #d1fae5; color: #065f46; }
.global-msg.error   { background: #fee2e2; color: #991b1b; }

/* Stats bar */
.int-stats {
    display: flex;
    align-items: center;
    gap: 24px;
    background: white;
    border-radius: 14px;
    padding: 18px 28px;
    box-shadow: var(--shadow);
    margin-bottom: 28px;
    width: fit-content;
}
.int-stat { text-align: center; }
.int-stat span {
    display: block;
    font-size: 28px;
    font-weight: 800;
    color: var(--primary);
    line-height: 1;
}
.int-stat label {
    font-size: 12px;
    color: var(--gray);
    text-transform: uppercase;
    letter-spacing: .5px;
    margin-top: 4px;
    display: block;
}
.int-stat-divider {
    width: 1px;
    height: 40px;
    background: var(--border);
}

/* Section title */
.int-section-title {
    margin-bottom: 22px;
}
.int-section-title h2 { font-size: 18px; color: var(--text); margin: 0 0 4px; }
.int-section-title p  { font-size: 13px; color: var(--gray); margin: 0; }

/* Grid */
.int-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 22px;
}

/* Skeleton loader */
.int-skeleton {
    height: 220px;
    background: linear-gradient(90deg, #f0f4f8 25%, #e8edf2 50%, #f0f4f8 75%);
    background-size: 200% 100%;
    border-radius: 16px;
    animation: shimmer 1.4s infinite;
}
@keyframes shimmer {
    0%   { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* ── Integration Card ── */
.int-card {
    background: white;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.07);
    border: 1.5px solid transparent;
    transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
    position: relative;
    overflow: hidden;
}
.int-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    border-color: var(--primary);
}
.int-card.is-connected {
    border-color: #10b981;
}
.int-card.is-connected::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #10b981, #34d399);
}

/* Card top row */
.int-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 16px;
}

/* Icon */
.int-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.int-icon img {
    width: 30px; height: 30px;
    object-fit: contain;
}

/* Status badge */
.int-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .3px;
}
.int-badge.connected    { background: #d1fae5; color: #065f46; }
.int-badge.disconnected { background: #f1f5f9; color: #64748b; }
.int-badge .badge-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: currentColor;
}

/* Card body */
.int-card-body { margin-bottom: 20px; }
.int-card-body h3 {
    font-size: 16px;
    font-weight: 700;
    color: var(--text);
    margin: 0 0 6px;
}
.int-card-body p {
    font-size: 13px;
    color: var(--gray);
    line-height: 1.5;
    margin: 0;
}
.int-connected-at {
    font-size: 11px;
    color: #10b981;
    margin-top: 6px;
    display: none;
}
.is-connected .int-connected-at { display: block; }

/* Card footer */
.int-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

/* Toggle switch */
.int-toggle {
    position: relative;
    width: 48px;
    height: 26px;
    flex-shrink: 0;
}
.int-toggle input {
    opacity: 0;
    width: 0; height: 0;
    position: absolute;
}
.int-toggle-track {
    position: absolute;
    inset: 0;
    background: #cbd5e1;
    border-radius: 13px;
    cursor: pointer;
    transition: background .3s;
}
.int-toggle-track::after {
    content: '';
    position: absolute;
    top: 3px; left: 3px;
    width: 20px; height: 20px;
    border-radius: 50%;
    background: white;
    box-shadow: 0 1px 4px rgba(0,0,0,0.2);
    transition: transform .3s;
}
.int-toggle input:checked + .int-toggle-track {
    background: #10b981;
}
.int-toggle input:checked + .int-toggle-track::after {
    transform: translateX(22px);
}
.int-toggle input:disabled + .int-toggle-track {
    opacity: .6;
    cursor: not-allowed;
}

/* Action button */
.int-btn {
    flex: 1;
    padding: 9px 16px;
    border: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background .2s, transform .15s, opacity .2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}
.int-btn.connect-btn {
    background: var(--primary);
    color: white;
}
.int-btn.connect-btn:hover { background: #162c40; }
.int-btn.disconnect-btn {
    background: #fee2e2;
    color: #dc2626;
}
.int-btn.disconnect-btn:hover { background: #fecaca; }
.int-btn:disabled {
    opacity: .65;
    cursor: not-allowed;
    transform: none !important;
}
.int-btn:not(:disabled):active { transform: scale(.97); }

/* Spinner */
.spinner {
    width: 14px; height: 14px;
    border: 2px solid rgba(255,255,255,0.4);
    border-top-color: white;
    border-radius: 50%;
    animation: spin .7s linear infinite;
    flex-shrink: 0;
}
.disconnect-btn .spinner {
    border-color: rgba(220,38,38,0.3);
    border-top-color: #dc2626;
}
@keyframes spin { to { transform: rotate(360deg); } }

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* Responsive */
@media (max-width: 640px) {
    .int-grid { grid-template-columns: 1fr; }
    .int-stats { width: 100%; justify-content: center; }
}
</style>

<!-- ══════════════════════════════════════════
     SCRIPT
══════════════════════════════════════════ -->
<script src="<?= BASE ?>/assets/js/integrations.js"></script>
<script>
    Integrations.init('<?= BASE ?>/api/integrations_api.php');
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
