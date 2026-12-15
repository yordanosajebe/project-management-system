<?php
// Entry point — redirect based on session
session_start();
require_once __DIR__ . '/config/base.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE . '/pages/dashboard.php');
} else {
    header('Location: ' . BASE . '/auth/login.php');
}
exit;
