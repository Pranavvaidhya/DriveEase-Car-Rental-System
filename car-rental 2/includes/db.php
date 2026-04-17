<?php
require_once __DIR__ . '/config.php';

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:Poppins,sans-serif;background:#fee2e2;color:#dc2626;padding:20px;border-radius:8px;margin:20px;">
                <strong>Database Connection Failed!</strong><br>
                ' . htmlspecialchars($e->getMessage()) . '<br><br>
                <small>Check includes/config.php — DB_HOST, DB_USER, DB_PASS, DB_NAME</small>
                </div>');
        }
    }
    return $pdo;
}
