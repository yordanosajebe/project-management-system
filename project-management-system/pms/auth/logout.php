<?php
session_start();
require_once __DIR__ . '/../config/base.php';
require_once __DIR__ . '/../controllers/activityController.php';

// Log logout activity before destroying session
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'Logged out', 'system', 0);
}

session_unset();
session_destroy();
header('Location: ' . BASE . '/auth/login.php');
exit;
