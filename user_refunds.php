<?php
// user_refunds.php
require_once 'config/db.php';
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

$userId = $_SESSION['user_id'];
$message = '';

// Handle Refund Request Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_refund'])) {
    $orderId = $_POST['order_id'];
    $orderItemId = $_POST['order_item_id'];
    $refundQty = (int)$_POST['refund_quantity'];

    // Verify the item belongs to the user and hasn't been refunded already
    $verifyStmt = $pdo->prepare("SELECT quantity FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE oi.id = ? AND o.user_id = ?");
    $verifyStmt->execute([$orderItemId, $userId]);
    $item = $verifyStmt->fetch();

    if ($item && $refundQty > 0 && $refundQty <= $item['quantity']) {
        $insertStmt = $pdo->prepare("INSERT INTO refund_requests (user_id, order_id, order_item_id, refund_quantity) VALUES (?, ?, ?, ?)");
        $insertStmt->execute([$userId, $orderId, $orderItemId, $refundQty]);
        $message = "<div class='alert alert-success' style='background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; text-align: center; font-weight: bold;'>Refund Request Successful. Our admins will review it shortly.</div>";
    }
}

// Fetch user's purchased tickets that are eligible for refund
// We subtract any quantities that are already pending a refund so they can't double-request
$stmt = $pdo->prepare("
    SELECT oi.id as order_item_id, oi.quantity, oi.unit_price, 
           o.order_number, o.created_at, o.id as order_id,
           tc.name as category_name,
           e.title as event_title, e.event_date, e.image_url,
           COALESCE((SELECT SUM(refund_quantity) FROM refund_requests WHERE order_item_id = oi.id AND status = 'pending'), 0) as pending_qty
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN ticket_categories tc ON oi.ticket_category_id = tc.id
    JOIN events e ON tc.event_id = e.id
    WHERE o.user_id = ? AND (LOWER(o.payment_status) IN ('completed', 'paid') OR o.payment_status IS NULL)
    HAVING (oi.quantity - pending_qty) > 0
    ORDER BY o.created_at DESC
");
$stmt->execute([$userId]);
$inventory = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2>My Ticket Inventory</h2>
        <a href="index.php" class="btn btn-outline">Back to Events</a>
    </div>

    <?= $message ?>

    <?php if (empty($inventory)): ?>
        <div class="card card-body text-center py-5">
            <p class="text-muted mb-0">You do not have any eligible tickets available for refund.</p>
        </div>
    <?php else: ?>
        <div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
            <?php foreach ($inventory as $item): ?>
                <?php $availableToRefund = $item['quantity'] - $item['pending_qty']; ?>
                <div class="card">
                    <img src="<?= htmlspecialchars($item['image_url']) ?>" style="width: 100%; height: 150px; object-fit: cover; border-top-left-radius: var(--radius-md); border-top-right-radius: var(--radius-md);">
                    <div class="card-body">
                        <div class="flex justify-between items-start mb-2">
                            <h4 style="margin: 0; font-size: 1.1rem;"><?= htmlspecialchars($item['event_title']) ?></h4>
                            <span class="badge" style="background: #F3F4F6; color: #374151; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">#<?= htmlspecialchars($item['order_number']) ?></span>
                        </div>
                        <p class="text-sm text-muted mb-3"><?= date('M d, Y', strtotime($item['event_date'])) ?></p>
                        
                        <div style="background: #F9FAFB; padding: 0.75rem; border-radius: var(--radius-sm); margin-bottom: 1rem;">
                            <div class="flex justify-between text-sm mb-1">
                                <span>Type:</span>
                                <strong><?= htmlspecialchars($item['category_name']) ?></strong>
                            </div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>Owned:</span>
                                <strong><?= $availableToRefund ?> Tickets</strong>
                            </div>
                            <div class="flex justify-between text-sm text-primary">
                                <span>Refund Value:</span>
                                <strong>৳<?= number_format($item['unit_price'], 2) ?> / ea</strong>
                            </div>
                        </div>

                        <form method="POST" onsubmit="return confirm('Are you sure you want to request a refund for this ticket?');">
                            <input type="hidden" name="order_id" value="<?= $item['order_id'] ?>">
                            <input type="hidden" name="order_item_id" value="<?= $item['order_item_id'] ?>">
                            
                            <div class="flex gap-2">
                                <select name="refund_quantity" class="form-control" style="width: 80px;" required>
                                    <?php for ($i = 1; $i <= $availableToRefund; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="submit" name="request_refund" class="btn btn-outline" style="flex: 1; border-color: var(--clr-error); color: var(--clr-error);">Request Refund</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>