<?php
// Database credentials – default XAMPP values. Change if your MySQL setup differs.
const DB_HOST = 'localhost';
const DB_NAME = 'biocraft_db';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('<h3 style="font-family:sans-serif">Database connection failed.</h3><p style="font-family:sans-serif">Start MySQL in XAMPP, import <code>database/biocraft_db.sql</code> and check <code>config/database.php</code>.</p>');
        }
    }
    return $pdo;
}
