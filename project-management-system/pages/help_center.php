<?php
// ============================================
//  Help Center — dynamic PHP version
// ============================================
$_pubBase = '/project-management-system';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
    /* ── PAGE HEADER ── */
    .hc-hero {
        background: linear-gradient(135deg, #1e3d59 0%, #2d6a9f 100%);
        padding: 56px 0 48px;
        text-align: center;
        color: white;
    }
    .hc-hero h1 {
        font-size: 38px;
        font-weight: 700;
        margin-bottom: 10px;
    }
    .hc-hero p {
        font-size: 16px;
        opacity: .85;
        margin-bottom: 28px;
        max-width: 560px;
        margin-left: auto;
        margin-right: auto;
        line-height: 1.6;
    }

    /* ── SEARCH BAR ── */
    .hc-search-wrap {
        display: flex;
        justify-content: center;
        max-width: 560px;
        margin: 0 auto;
        position: relative;
    }
    .hc-search-wrap input {
        flex: 1;
        padding: 14px 20px;
        border: none;
        border-radius: 12px 0 0 12px;
        font-size: 15px;
        outline: none;
        font-family: inherit;
        color: #1e293b;
        margin: 0;
    }
    .hc-search-wrap input::placeholder { color: #94a3b8; }
    .hc-search-wrap button {
        padding: 14px 22px;
        background: #10b981;
        color: white;
        border: none;
        border-radius: 0 12px 12px 0;
        cursor: pointer;
        font-size: 15px;
        font-weight: 600;
        font-family: inherit;
        transition: background .2s;
        margin: 0;
    }
    .hc-search-wrap button:hover { background: #059669; }

    /* Search result count */
    #searchCount {
        margin-top: 12px;
        font-size: 13px;
        color: rgba(255,255,255,0.75);
        min-height: 20px;
        text-align: center;
    }

    /* ── MAIN SECTION ── */
    .hc-section { padding: 48px 0 80px; }

    /* ── HELP GRID ── */
    .help-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 18px;
        margin-bottom: 52px;
        min-height: 80px;
    }

    /* ── HELP CARD ── */
    .help-card {
        background: white;
        padding: 22px 20px;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        border: 1.5px solid transparent;
        transition: transform .25s, box-shadow .25s, border-color .25s;
        cursor: default;
        position: relative;
        overflow: hidden;
    }
    .help-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 28px rgba(0,0,0,0.12);
        border-color: #1e3d59;
    }
    .help-card-icon {
        font-size: 28px;
        margin-bottom: 10px;
        display: block;
    }
    .help-card h3 {
        color: #1e3d59;
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 8px;
        line-height: 1.3;
    }
    .help-card p {
        color: #555;
        font-size: 13.5px;
        line-height: 1.6;
        margin: 0 0 10px;
    }
    .help-card-category {
        display: inline-block;
        background: #eef2ff;
        color: #1e3d59;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 8px;
        letter-spacing: .3px;
    }

    /* Card animation */
    @keyframes hcCardIn {
        from { opacity: 0; transform: translateY(12px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .help-card-animate { animation: hcCardIn .3s ease both; }

    /* ── LOADING / EMPTY / ERROR ── */
    .help-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 40px;
        color: #888;
        font-size: 14px;
    }
    .help-spinner {
        width: 20px; height: 20px;
        border: 3px solid #dbe4ee;
        border-top-color: #1e3d59;
        border-radius: 50%;
        animation: hcSpin .7s linear infinite;
    }
    @keyframes hcSpin { to { transform: rotate(360deg); } }

    .help-empty {
        text-align: center;
        padding: 48px 20px;
        color: #888;
    }
    .help-empty span { font-size: 44px; display: block; margin-bottom: 12px; }
    .help-empty h3   { color: #1e3d59; margin-bottom: 8px; font-size: 18px; }
    .help-empty p    { font-size: 14px; }
    .help-link-btn {
        background: none; border: none; color: #1e3d59;
        font-weight: 600; cursor: pointer; font-size: 14px;
        text-decoration: underline; font-family: inherit; padding: 0;
    }
    .help-error { padding: 20px; color: #ef4444; font-size: 14px; }

    /* ── FAQ ── */
    .hc-faq-section { margin-bottom: 52px; }
    .hc-faq-section h2 {
        font-size: 24px;
        font-weight: 700;
        color: #1e3d59;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .faq-item {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        margin-bottom: 10px;
        border: 1.5px solid transparent;
        overflow: hidden;
        transition: border-color .2s, box-shadow .2s;
    }
    .faq-item:hover { border-color: #dbe4ee; }
    .faq-item.faq-open {
        border-color: #1e3d59;
        box-shadow: 0 4px 16px rgba(30,61,89,0.1);
    }

    .faq-question {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        cursor: pointer;
        user-select: none;
        gap: 12px;
    }
    .faq-q-text {
        font-size: 15px;
        font-weight: 600;
        color: #1e3d59;
        line-height: 1.4;
        flex: 1;
    }
    .faq-chevron {
        font-size: 18px;
        color: #94a3b8;
        transition: transform .25s ease;
        flex-shrink: 0;
        line-height: 1;
    }

    .faq-answer {
        max-height: 0;
        overflow: hidden;
        transition: max-height .3s ease;
    }
    .faq-answer-inner {
        padding: 0 20px 18px;
        font-size: 14.5px;
        color: #555;
        line-height: 1.7;
        border-top: 1px solid #f1f5f9;
        padding-top: 14px;
    }

    /* ── CONTACT FORM ── */
    .hc-contact-section h2 {
        font-size: 24px;
        font-weight: 700;
        color: #1e3d59;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .hc-contact-section > p {
        color: #666;
        font-size: 14.5px;
        margin-bottom: 24px;
    }

    .hc-contact-box {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        padding: 32px 36px;
        max-width: 640px;
    }

    .hc-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .hc-form-group {
        margin-bottom: 16px;
        position: relative;
    }
    .hc-form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }
    .hc-form-group input,
    .hc-form-group textarea,
    .hc-form-group select {
        width: 100%;
        padding: 11px 14px;
        border: 1.5px solid #dbe4ee;
        border-radius: 9px;
        font-size: 14px;
        font-family: inherit;
        color: #1e293b;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
        background: white;
        margin: 0;
    }
    .hc-form-group input:focus,
    .hc-form-group textarea:focus,
    .hc-form-group select:focus {
        border-color: #1e3d59;
        box-shadow: 0 0 0 3px rgba(30,61,89,0.08);
    }
    .hc-form-group textarea { resize: vertical; min-height: 110px; }

    /* Field error state */
    .hc-form-group input.field-error,
    .hc-form-group textarea.field-error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
    }
    .field-error-msg {
        display: block;
        font-size: 12px;
        color: #ef4444;
        margin-top: 4px;
    }

    /* Submit button */
    .hc-submit-btn {
        width: 100%;
        padding: 13px;
        background: #1e3d59;
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        font-family: inherit;
        transition: background .2s, transform .15s;
        margin-top: 4px;
    }
    .hc-submit-btn:hover   { background: #16324a; transform: translateY(-1px); }
    .hc-submit-btn:active  { transform: translateY(0); }
    .hc-submit-btn:disabled { opacity: .65; cursor: not-allowed; transform: none; }

    /* Form message */
    .form-msg {
        padding: 12px 16px;
        border-radius: 9px;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 16px;
        display: none;
    }
    .form-msg-success { background: #d1fae5; color: #065f46; display: block; }
    .form-msg-error   { background: #fee2e2; color: #991b1b; display: block; }

    /* Honeypot */
    .hc-honeypot { display: none !important; }

    /* ── RESPONSIVE ── */
    @media (max-width: 768px) {
        .hc-hero h1 { font-size: 28px; }
        .hc-search-wrap { max-width: 100%; }
        .hc-contact-box { padding: 22px 18px; }
        .hc-form-row { grid-template-columns: 1fr; }
        .help-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>

<!-- ── PUBLIC HEADER ── -->
<div id="header"></div>

<!-- ══════════════════════════════════════════
     HERO + SEARCH
══════════════════════════════════════════ -->
<section class="hc-hero">
    <div class="container">
        <h1>🛟 Help Center</h1>
        <p>Find answers, guides, and support for using ProManage effectively.</p>

        <div class="hc-search-wrap">
            <input type="text"
                   id="helpSearch"
                   placeholder="Search help articles…"
                   autocomplete="off"
                   aria-label="Search help articles">
            <button id="helpSearchBtn" type="button">🔍 Search</button>
        </div>

        <div id="searchCount"></div>
    </div>
</section>

<!-- ══════════════════════════════════════════
     MAIN CONTENT
══════════════════════════════════════════ -->
<section class="container hc-section">

    <!-- ── HELP ARTICLES GRID ── -->
    <div class="help-grid" id="helpGrid">
        <!-- Populated by help.js -->
        <div class="help-loading" style="grid-column:1/-1">
            <div class="help-spinner"></div>
            <span>Loading help topics…</span>
        </div>
    </div>

    <!-- ── FAQ ── -->
    <div class="hc-faq-section">
        <h2>❓ Frequently Asked Questions</h2>
        <div id="faqList">
            <div class="help-loading">
                <div class="help-spinner"></div>
                <span>Loading FAQ…</span>
            </div>
        </div>
    </div>

    <!-- ── CONTACT FORM ── -->
    <div class="hc-contact-section">
        <h2>💬 Still Need Help?</h2>
        <p>Send us a message and our support team will respond as quickly as possible.</p>

        <div class="hc-contact-box">

            <!-- Status message -->
            <div class="form-msg" id="formMessage"></div>

            <form id="contactForm" novalidate>
                <!-- Honeypot (hidden from real users, catches bots) -->
                <input type="text" name="website" class="hc-honeypot" tabindex="-1" autocomplete="off">

                <div class="hc-form-row">
                    <div class="hc-form-group">
                        <label for="contactName">Your Name <span style="color:#ef4444">*</span></label>
                        <input type="text" id="contactName" name="name"
                               placeholder="John Smith" maxlength="100">
                    </div>
                    <div class="hc-form-group">
                        <label for="contactEmail">Email Address <span style="color:#ef4444">*</span></label>
                        <input type="email" id="contactEmail" name="email"
                               placeholder="john@company.com" maxlength="150">
                    </div>
                </div>

                <div class="hc-form-group">
                    <label for="contactSubject">Subject <span style="color:#94a3b8; font-weight:400;">(optional)</span></label>
                    <input type="text" id="contactSubject" name="subject"
                           placeholder="Brief description of your issue" maxlength="200">
                </div>

                <div class="hc-form-group">
                    <label for="contactMessage">Message <span style="color:#ef4444">*</span></label>
                    <textarea id="contactMessage" name="message" rows="5"
                              placeholder="Describe your issue in detail…" maxlength="2000"></textarea>
                </div>

                <button type="submit" class="hc-submit-btn">
                    📤 Submit Request
                </button>
            </form>

        </div>
    </div>

</section>

<!-- ── PUBLIC FOOTER ── -->
<div id="footer"></div>

<!-- ══════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════ -->
<script src="help.js"></script>
<script>
// Load public header + footer
fetch('../components/header.html')
    .then(r => r.text())
    .then(h => document.getElementById('header').innerHTML = h);

fetch('../components/footer.html')
    .then(r => r.text())
    .then(f => document.getElementById('footer').innerHTML = f);
</script>

</body>
</html>
