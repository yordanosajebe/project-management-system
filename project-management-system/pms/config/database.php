<?php
// ============================================
//  Database Configuration
//  Uses PDO for secure prepared statements
// ============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'pms_db');
define('DB_USER', 'root');
define('DB_PASS', '');       // change if your MySQL has a password

/**
 * Returns a singleton PDO connection.
 * Call getDB() anywhere you need the database.
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die("
                <div style='font-family:sans-serif;text-align:center;margin-top:80px;color:#c0392b'>
                    <h2>⚠️ Database Connection Failed</h2>
                    <p>" . htmlspecialchars($e->getMessage()) . "</p>
                    <p style='color:#555'>Make sure <strong>pms_db</strong> exists and credentials in <code>config/database.php</code> are correct.</p>
                </div>
            ");
        }
    }

    return $pdo;
}
