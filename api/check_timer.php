<?php
// api/check_timer.php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['expired' => true]);
    exit;
}

// Fetch the hold for this specific user
$stmt = $pdo->prepare("SELECT MAX(hold_expires_at) FROM temporary_holds WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$expiresAt = $stmt->fetchColumn();

if (!$expiresAt) {
    echo json_encode(['expired' => true]);
} else {
    $remaining = strtotime($expiresAt) - time();
    echo json_encode([
        'expired' => $remaining <= 0,
        'seconds_left' => max(0, $remaining)
    ]);
}