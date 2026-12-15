<?php
// ============================================
//  Support Center — dynamic PHP version
// ============================================
$_pubBase = '/project-management-system';
$_pmsBase = $_pubBase . '/pms';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Center — ProManage</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
    /* ── PAGE HEADER ── */
    .sp-hero {
        background: linear-gradient(135deg, #1e3d59 0%, #2d6a9f 100%);
        padding: 56px 0 48px;
        text-align: center;
        color: white;
    }
    .sp-hero h1 {
        font-size: 38px;
        font-weight: 700;
        margin-bottom: 10px;
    }
    .sp-hero p {
        font-size: 16px;
        opacity: .85;
        max-width: 640px;
        margin: 0 auto;
        line-height: 1.6;
    }

    /* ── MAIN SECTION ── */
    .support-section { padding: 48px 0 80px; }

    /* ── SUPPORT CARDS ── */
    .support-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 56px;
    }

    .support-card {
        background: white;
        padding: 26px 22px;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        border-left: 4px solid transparent;
        transition: transform .25s, box-shadow .25s, border-color .25s;
        cursor: pointer;
        text-decoration: none;
        display: block;
        color: inherit;
    }
    .support-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 28px rgba(0,0,0,0.13);
        border-left-color: #1e3d59;
    }
    .support-card .sc-icon {
        font-size: 32px;
        margin-bottom: 12px;
        display: block;
    }
    .support-card h3 {
        color: #1e3d59;
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .support-card p {
        color: #666;
        font-size: 14px;
        line-height: 1.6;
        margin: 0 0 12px;
    }
    .sc-link {
        font-size: 13px;
        font-weight: 600;
        color: #1e3d59;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: gap .2s;
    }
    .support-card:hover .sc-link { gap: 8px; }

    /* ── FAQ ── */
    .sp-faq-section { margin-bottom: 56px; }
    .sp-faq-section h2 {
        font-size: 26px;
        font-weight: 700;
        color: #1e3d59;
        text-align: center;
        margin-bottom: 24px;
    }

    /* Loading / error */
    .sp-loading {
        display: flex; align-items: center; justify-content: center;
        gap: 12px; padding: 32px; color: #888; font-size: 14px;
    }
    .sp-spinner {
        width: 20px; height: 20px;
        border: 3px solid #dbe4ee; border-top-color: #1e3d59;
        border-radius: 50%; animation: spSpin .7s linear infinite;
    }
    @keyframes spSpin { to { transform: rotate(360deg); } }

    /* FAQ item */
    .faq-item {
        background: white;
        border-radius: 12px;
        margin-bottom: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        border: 1.5px solid transparent;
        overflow: hidden;
        transition: border-color .2s, box-shadow .2s;
    }
    .faq-item:hover { border-color: #dbe4ee; }
    .faq-item.faq-open {
        border-color: #1e3d59;
        box-shadow: 0 4px 18px rgba(30,61,89,0.1);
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
        margin: 0;
        flex: 1;
        line-height: 1.4;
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
    .faq-answer-text {
        padding: 0 20px 18px;
        font-size: 14.5px;
        color: #555;
        line-height: 1.7;
        margin: 0;
        border-top: 1px solid #f1f5f9;
        padding-top: 14px;
    }

    /* ── CONTACT FORM ── */
    .contact-section {
        display: flex;
        justify-content: center;
        scroll-margin-top: 100px;
    }

    .contact-box {
        width: 100%;
        max-width: 620px;
        background: white;
        padding: 36px 40px;
        border-radius: 16px;
        box-shadow: 0 6px 24px rgba(0,0,0,0.09);
    }
    .contact-box h2 {
        color: #1e3d59;
        font-size: 22px;
        font-weight: 700;
        text-align: center;
        margin-bottom: 6px;
    }
    .contact-box .contact-sub {
        text-align: center;
        color: #888;
        font-size: 14px;
        margin-bottom: 24px;
    }

    /* Form groups */
    .sp-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    .sp-form-group {
        margin-bottom: 14px;
        position: relative;
    }
    .sp-form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
    }
    .sp-form-group input,
    .sp-form-group textarea {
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
    .sp-form-group input:focus,
    .sp-form-group textarea:focus {
        border-color: #1e3d59;
        box-shadow: 0 0 0 3px rgba(30,61,89,0.08);
    }
    .sp-form-group textarea { resize: vertical; min-height: 110px; }

    /* Field error */
    .sp-form-group input.sp-field-error,
    .sp-form-group textarea.sp-field-error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
    }
    .sp-error-msg {
        display: block;
        font-size: 12px;
        color: #ef4444;
        margin-top: 4px;
    }

    /* Submit button */
    .sp-submit-btn {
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
        margin-top: 6px;
    }
    .sp-submit-btn:hover   { background: #16324a; transform: translateY(-1px); }
    .sp-submit-btn:active  { transform: translateY(0); }
    .sp-submit-btn:disabled { opacity: .65; cursor: not-allowed; transform: none; }

    /* Form message */
    .sp-form-msg {
        padding: 12px 16px;
        border-radius: 9px;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 16px;
        display: none;
        line-height: 1.5;
    }
    .sp-form-msg-success { background: #d1fae5; color: #065f46; display: block; }
    .sp-form-msg-error   { background: #fee2e2; color: #991b1b; display: block; }

    /* Honeypot */
    .sp-honeypot { display: none !important; }

    /* ── LIVE CHAT FLOAT BUTTON ── */
    #liveChatBtn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: #1e3d59;
        color: white;
        padding: 14px 20px;
        border-radius: 50px;
        cursor: pointer;
        box-shadow: 0 6px 20px rgba(30,61,89,0.35);
        font-size: 14px;
        font-weight: 600;
        font-family: inherit;
        border: none;
        transition: background .2s, transform .2s, box-shadow .2s;
        display: flex;
        align-items: center;
        gap: 8px;
        z-index: 500;
    }
    #liveChatBtn:hover {
        background: #16324a;
        transform: scale(1.06) translateY(-2px);
        box-shadow: 0 10px 28px rgba(30,61,89,0.4);
    }
    #liveChatBtn .chat-pulse {
        width: 8px; height: 8px;
        background: #10b981;
        border-radius: 50%;
        animation: chatPulse 1.5s ease-in-out infinite;
    }
    @keyframes chatPulse {
        0%,100% { transform: scale(1); opacity: 1; }
        50%      { transform: scale(1.4); opacity: .7; }
    }

    /* ── TOAST ── */
    .sp-toast {
        position: fixed;
        bottom: 80px;
        right: 24px;
        background: #1e293b;
        color: white;
        padding: 12px 18px;
        border-radius: 10px;
        font-size: 13.5px;
        max-width: 300px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        z-index: 600;
        opacity: 0;
        transform: translateY(10px);
        transition: opacity .3s, transform .3s;
        line-height: 1.5;
    }
    .sp-toast.sp-toast-show { opacity: 1; transform: translateY(0); }

    /* ── RESPONSIVE ── */
    @media (max-width: 768px) {
        .sp-hero h1 { font-size: 28px; }
        .contact-box { padding: 24px 18px; }
        .sp-form-row { grid-template-columns: 1fr; }
        .support-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>

<!-- ── PUBLIC HEADER ── -->
<div id="header"></div>

<!-- ══════════════════════════════════════════
     HERO
══════════════════════════════════════════ -->
<section class="sp-hero">
    <div class="container">
        <h1>🛟 Support Center</h1>
        <p>Get help instantly with documentation, tutorials, live chat, or email support. We're here 24/7.</p>
    </div>
</section>

<!-- ══════════════════════════════════════════
     MAIN CONTENT
══════════════════════════════════════════ -->
<section class="container support-section">

    <!-- ── SUPPORT OPTION CARDS ── -->
    <div class="support-grid">

        <!-- Documentation -->
        <div class="support-card" data-action="docs"
             role="button" tabindex="0"
             aria-label="Open Documentation">
            <span class="sc-icon">📘</span>
            <h3>Documentation</h3>
            <p>Step-by-step guides to understand every feature of ProManage.</p>
            <span class="sc-link">Read docs →</span>
        </div>

        <!-- Tutorials -->
        <div class="support-card" data-action="tutorials"
             role="button" tabindex="0"
             aria-label="Open Tutorials">
            <span class="sc-icon">🎥</span>
            <h3>Tutorials</h3>
            <p>Watch video guides to quickly learn how the system works.</p>
            <span class="sc-link">Watch now →</span>
        </div>

        <!-- Live Chat -->
        <div class="support-card" data-action="chat"
             role="button" tabindex="0"
             aria-label="Open Live Chat">
            <span class="sc-icon">💬</span>
            <h3>Live Chat</h3>
            <p>Talk instantly with your team for real-time help and collaboration.</p>
            <span class="sc-link">Start chatting →</span>
        </div>

        <!-- Email Support -->
        <div class="support-card" data-action="email"
             role="button" tabindex="0"
             aria-label="Scroll to contact form">
            <span class="sc-icon">📧</span>
            <h3>Email Support</h3>
            <p>Send detailed issues and receive a response within 24 hours.</p>
            <span class="sc-link">Send message →</span>
        </div>

    </div>

    <!-- ── FAQ ── -->
    <div class="sp-faq-section">
        <h2>❓ Frequently Asked Questions</h2>
        <div id="faqList">
            <div class="sp-loading">
                <div class="sp-spinner"></div>
                <span>Loading FAQ…</span>
            </div>
        </div>
    </div>

    <!-- ── CONTACT FORM ── -->
    <div class="contact-section" id="contactSection">
        <div class="contact-box">

            <h2>📩 Contact Support</h2>
            <p class="contact-sub">Fill in the form below and we'll get back to you as soon as possible.</p>

            <!-- Status message -->
            <div class="sp-form-msg" id="formMessage"></div>

            <form id="supportForm" novalidate>
                <!-- Honeypot -->
                <input type="text" name="website" class="sp-honeypot" tabindex="-1" autocomplete="off">

                <div class="sp-form-row">
                    <div class="sp-form-group">
                        <label for="spName">Your Name <span style="color:#ef4444">*</span></label>
                        <input type="text" id="spName" name="name"
                               placeholder="John Smith" maxlength="100">
                    </div>
                    <div class="sp-form-group">
                        <label for="spEmail">Email Address <span style="color:#ef4444">*</span></label>
                        <input type="email" id="spEmail" name="email"
                               placeholder="john@company.com" maxlength="150">
                    </div>
                </div>

                <div class="sp-form-group">
                    <label for="spSubject">Subject <span style="color:#94a3b8; font-weight:400;">(optional)</span></label>
                    <input type="text" id="spSubject" name="subject"
                           placeholder="Brief description of your issue" maxlength="200">
                </div>

                <div class="sp-form-group">
                    <label for="spMessage">Message <span style="color:#ef4444">*</span></label>
                    <textarea id="spMessage" name="message" rows="5"
                              placeholder="Describe your issue in detail…" maxlength="3000"></textarea>
                </div>

                <button type="submit" class="sp-submit-btn">
                    📤 Send Message
                </button>
            </form>

        </div>
    </div>

</section>

<!-- ══════════════════════════════════════════
     LIVE CHAT FLOATING BUTTON
══════════════════════════════════════════ -->
<button id="liveChatBtn" aria-label="Open Live Chat">
    <span class="chat-pulse"></span>
    💬 Live Chat
</button>

<!-- ── PUBLIC FOOTER ── -->
<div id="footer"></div>

<!-- ══════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════ -->
<script src="support.js"></script>
<script>
fetch('../components/header.html')
    .then(r => r.text())
    .then(h => document.getElementById('header').innerHTML = h);

fetch('../components/footer.html')
    .then(r => r.text())
    .then(f => document.getElementById('footer').innerHTML = f);
</script>

</body>
</html>
