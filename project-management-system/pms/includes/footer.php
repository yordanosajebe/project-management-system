<?php
// ============================================================
//  PMS Unified Footer — closes pms-content, outputs full footer
// ============================================================
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'employee';
$_pubBase = '/project-management-system';
?>

</div><!-- /.pms-content -->

<!-- ╔══════════════════════════════════════════════════════════╗
     ║  FULL PUBLIC FOOTER                                     ║
     ╚══════════════════════════════════════════════════════════╝ -->
<footer class="pms-footer" id="pmsFooter">
    <div class="pms-footer-inner">

        <div class="pms-footer-grid">

            <!-- Brand -->
            <div class="pms-footer-brand">
                <a href="<?= $_pubBase ?>/index.html">
                    <img src="<?= $_pubBase ?>/assets/images.jpg"
                         alt="ProManage"
                         style="height:44px; width:auto; border-radius:8px; background:white; padding:3px; display:block; margin-bottom:12px;">
                </a>
                <p>A modern project management system to help teams collaborate, track tasks, and deliver projects on time.</p>
            </div>

            <!-- App -->
            <div class="pms-footer-col">
                <h4>App</h4>
                <a href="<?= BASE ?>/pages/dashboard.php">Dashboard</a>
                <a href="<?= BASE ?>/pages/projects.php">Projects</a>
                <a href="<?= BASE ?>/pages/tasks.php">Tasks</a>
                <a href="<?= BASE ?>/pages/workboard.php">Work Board</a>
                <a href="<?= BASE ?>/pages/calendar.php">Calendar</a>
                <a href="<?= BASE ?>/pages/chat.php">Live Chat</a>
            </div>

            <!-- Team & Reports -->
            <div class="pms-footer-col">
                <h4>Team &amp; Reports</h4>
                <?php if ($role === 'admin' || $role === 'manager'): ?>
                    <a href="<?= BASE ?>/pages/team_members.php">Team Members</a>
                    <a href="<?= BASE ?>/pages/departments.php">Departments</a>
                    <a href="<?= BASE ?>/pages/clients.php">Clients</a>
                    <a href="<?= BASE ?>/pages/export.php">Export</a>
                <?php endif; ?>
                <a href="<?= BASE ?>/pages/reports.php">Reports</a>
                <a href="<?= BASE ?>/pages/activity.php">Activity Log</a>
            </div>

            <!-- Resources -->
            <div class="pms-footer-col">
                <h4>Resources</h4>
                <a href="<?= $_pubBase ?>/pages/documentation.php">Documentation</a>
                <a href="<?= $_pubBase ?>/pages/tutorials.php">Tutorials</a>
                <a href="<?= $_pubBase ?>/pages/api.php">API Reference</a>
                <a href="<?= $_pubBase ?>/pages/help-center.php">Help Center</a>
                <a href="<?= $_pubBase ?>/pages/support.php">Support</a>
                <a href="<?= $_pubBase ?>/pages/about.php">About Us</a>
            </div>

            <!-- Account -->
            <div class="pms-footer-col">
                <h4>Account</h4>
                <a href="<?= BASE ?>/pages/profile.php">My Profile</a>
                <?php if ($role === 'admin'): ?>
                    <a href="<?= BASE ?>/pages/settings.php">Settings</a>
                <?php endif; ?>
                <a href="<?= BASE ?>/pages/notifications.php">Notifications</a>
                <a href="<?= BASE ?>/pages/integrations.php">Integrations</a>
                <a href="<?= BASE ?>/auth/logout.php">Logout</a>
            </div>

        </div><!-- /.pms-footer-grid -->

        <div class="pms-footer-bottom">
            <span>© <?= date('Y') ?> ProManage — Project Management Solutions Ltd. All rights reserved.</span>
            <div class="pms-footer-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="https://www.linkedin.com" target="_blank" rel="noopener">LinkedIn</a>
                <a href="https://github.com"       target="_blank" rel="noopener">GitHub</a>
            </div>
        </div>

    </div><!-- /.pms-footer-inner -->
</footer>

<!-- Toast notifications -->
<div class="toast-container" id="toastContainer"></div>

<script src="<?= BASE ?>/assets/js/script.js"></script>
</body>
</html>
