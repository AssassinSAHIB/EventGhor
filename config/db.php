<?php
// Inside config/db.php or at the top of index.php
// config/db.php
session_start();

$host = 'localhost'; // Using IP avoids DNS lookup overhead on localhost
$db   = 'eventghor_db';
$user = 'root'; // Default XAMPP username
$pass = '';     // Default XAMPP password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Disables emulation for true prepared statements (SQLi protection)
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // In production, log this error and show a generic message.
    error_log("Database Connection Error: " . $e->getMessage());
    die("A system architecture error occurred. Please try again later.");
}

/**
 * Utility Function: Cleanup Expired Holds
 * This runs seamlessly to free up inventory if a user abandons checkout.
 */
function cleanupExpiredHolds($pdo) {
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("DELETE FROM temporary_holds WHERE hold_expires_at < ?");
    $stmt->execute([$now]);
}

// Automatically clean up holds on every DB initialization to maintain accurate stock
cleanupExpiredHolds($pdo);
?>