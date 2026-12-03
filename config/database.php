<?php
// XAMPP defaults. Environment variables can override these on another computer.
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . (getenv('HMS_DB_HOST') ?: '127.0.0.1') . ';dbname=' . (getenv('HMS_DB_NAME') ?: 'hospital_management') . ';charset=utf8mb4', getenv('HMS_DB_USER') ?: 'root', getenv('HMS_DB_PASSWORD') ?: '', [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, ]);
    }
    return $pdo;
}
