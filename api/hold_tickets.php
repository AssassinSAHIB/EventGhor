<?php
// api/hold_tickets.php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$selections = $data['selections'] ?? [];

if (empty($selections)) {
    echo json_encode(['success' => false, 'message' => 'No tickets selected.']);
    exit;
}

try {
    // Start transaction to lock rows and guarantee atomic inventory operations
    $pdo->beginTransaction();
    
    $userId = $_SESSION['user_id'];
    $sessionId = session_id();
    $holdExpiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    // 1. Clear any existing expired or active holds for THIS user (prevents hoarding)
    $stmt = $pdo->prepare("DELETE FROM temporary_holds WHERE user_id = ?");
    $stmt->execute([$userId]);

    // 2. Validate and insert new holds
    foreach ($selections as $catId => $qty) {
        if ($qty <= 0) continue;

        // Query available stock while applying a row-level lock (FOR UPDATE)
        $stmt = $pdo->prepare("
            SELECT (tc.available_stock - COALESCE((SELECT SUM(quantity) FROM temporary_holds th WHERE th.ticket_category_id = tc.id AND th.hold_expires_at > NOW()), 0)) AS real_stock
            FROM ticket_categories tc WHERE tc.id = ? FOR UPDATE
        ");
        $stmt->execute([$catId]);
        $stock = $stmt->fetchColumn();

        if ($stock === false || $stock < $qty) {
            throw new Exception("Not enough inventory available for one of your selections. Another user may have just locked them.");
        }

        // Insert into temporary_holds
        $stmt = $pdo->prepare("INSERT INTO temporary_holds (session_id, user_id, ticket_category_id, quantity, hold_expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$sessionId, $userId, $catId, $qty, $holdExpiresAt]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack(); // Ensure this exists!
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>