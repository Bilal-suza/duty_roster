<?php
// ============================================================
//  config/database.php
//  PDO Database Connection — Duty Roster Management System
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'duty_roster_db');
define('DB_USER', 'root');          // ← badilisha na DB user wako
define('DB_PASS', '');              // ← badilisha na DB password yako
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Usionyeshe error details kwa user kwenye production
            error_log("DB Connection failed: " . $e->getMessage());
            die(json_encode([
                'success' => false,
                'message' => 'Database connection failed. Please contact administrator.'
            ]));
        }
    }
    return $pdo;
}
