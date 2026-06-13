<?php
// api/release_expired.php
require_once '../config/db.php';

/**
 * CLEANUP LOGIC:
 * 1. Find all holds where current time > hold_expires_at.
 * 2. Group them by category to batch update stock (Performance Optimization).
 * 3. Update ticket_categories.available_stock.
 * 4. Delete the hold records.
 */

try {
    $pdo->beginTransaction();

    // 1. Identify expired holds
    $expiredStmt = $pdo->query("SELECT ticket_category_id, quantity, id FROM temporary_holds WHERE hold_expires_at < NOW()");
    $expiredHolds = $expiredStmt->fetchAll();

    if ($expiredHolds) {
        foreach ($expiredHolds as $hold) {
    // DO NOT UPDATE ticket_categories here. 
    // The stock was never deducted, so it doesn't need to be restored.
    $deleteHold = $pdo->prepare("DELETE FROM temporary_holds WHERE id = ?");
    $deleteHold->execute([$hold['id']]);
}
    }

    $pdo->commit();
    
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'released_count' => count($expiredHolds)]);
    }

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Janitor Error: " . $e->getMessage());
    if (php_sapi_name() !== 'cli') {
        echo json_encode(['success' => false, 'error' => 'Stock restoration failed.']);
    }
}