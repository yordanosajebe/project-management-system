<?php
// ============================================
//  Role Permissions
//  Call requireRole() at top of any page
// ============================================

function requireRole(string ...$roles): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE . '/auth/login.php'); exit;
    }
    if (!in_array($_SESSION['role'] ?? '', $roles)) {
        http_response_code(403);
        include __DIR__ . '/../includes/header.php';
        echo '<div class="main" style="padding:60px; text-align:center;">
                <h2 style="color:#ef4444;">⛔ Access Denied</h2>
                <p style="color:#666; margin-top:10px;">You do not have permission to view this page.</p>
                <a href="' . BASE . '/pages/dashboard.php" class="btn btn-primary" style="margin-top:20px;">← Back to Dashboard</a>
              </div>';
        include __DIR__ . '/../includes/footer.php';
        exit;
    }
}

function canDelete(string $targetRole): bool {
    $myRole = $_SESSION['role'] ?? 'employee';
    // Admin can delete anyone
    if ($myRole === 'admin') return true;
    // Manager cannot delete admin or other managers
    if ($myRole === 'manager' && in_array($targetRole, ['admin','manager'])) return false;
    // Employee cannot delete anything
    if ($myRole === 'employee') return false;
    return true;
}

function isAdmin(): bool   { return ($_SESSION['role'] ?? '') === 'admin'; }
function isManager(): bool { return in_array($_SESSION['role'] ?? '', ['admin','manager']); }
