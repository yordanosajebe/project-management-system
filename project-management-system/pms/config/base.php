<?php
// ============================================
//  Base Path Configuration
//  Auto-detects the base URL so the app works
//  from any folder name inside htdocs.
// ============================================

// e.g. if URL is http://localhost/myproject/pms/auth/login.php
// then BASE = /myproject/pms
function getBase(): string {
    // Find the path up to and including the 'pms' folder
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $pos = strpos($scriptPath, '/pms/');
    if ($pos !== false) {
        return substr($scriptPath, 0, $pos + 4); // includes /pms
    }
    // Fallback: go up from current script to pms root
    return rtrim(dirname(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']))), '/') . '/pms';
}

define('BASE', getBase());
