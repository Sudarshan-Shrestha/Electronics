<?php
/**
 * Database connection.
 * Edit these four values to match your local MySQL setup
 * (defaults match a fresh XAMPP / WAMP / MAMP install).
 */
$DB_HOST = 'localhost';
$DB_NAME = 'technova_electronics';
$DB_USER = 'sudarshan';
$DB_PASS = 'sudarshan123';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Make sure MySQL is running and you have '
        . 'imported sql/technova.sql. (' . $e->getMessage() . ')');
}
