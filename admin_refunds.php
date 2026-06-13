<?php
// admin_refunds.php
require_once 'config/db.php';
date_default_timezone_set('Asia/Dhaka');

// Strict Admin Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php"); 
    exit;
}

$message = '';

// Handle Approve / Decline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $requestId = (int)$_POST['request_id'];
    $action = $_POST['action'];

    try {
        $pdo->beginTransaction();

        // Fetch request details
        $reqStmt = $pdo->prepare("
            SELECT rr.*, oi.ticket_category_id 
            FROM refund_requests rr
            JOIN order_items oi ON rr.order_item_id = oi.id
            WHERE rr.id = ? AND rr.status = 'pending' FOR UPDATE
        ");
        $reqStmt->execute([$requestId]);
        $request = $reqStmt->fetch();

        if ($request) {
            if ($action === 'approve') {
                // 1. Mark as approved
                $pdo->prepare("UPDATE refund_requests SET status = 'approved' WHERE id = ?")->execute([$requestId]);
                
                // 2. Remove the tickets from the user's order item
                $pdo->prepare("UPDATE order_items SET quantity = quantity - ? WHERE id = ?")->execute([$request['refund_quantity'], $request['order_item_id']]);
                
                // 3. Delete the order item entirely if quantity drops to 0 to keep the database clean
                $pdo->prepare("DELETE FROM order_items WHERE quantity <= 0 AND id = ?")->execute([$request['order_item_id']]);

                // 4. Return the stock back to the event so someone else can buy it
                $pdo->prepare("UPDATE ticket_categories SET available_stock = available_stock + ? WHERE id = ?")->execute([$request['refund_quantity'], $request['ticket_category_id']]);

                $message = "<div class='alert' style='background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;'>Refund Approved. Inventory updated automatically.</div>";
            
            } elseif ($action === 'decline') {
                // Just mark it declined, user keeps their tickets
                $pdo->prepare("UPDATE refund_requests SET status = 'declined' WHERE id = ?")->execute([$requestId]);
                $message = "<div class='alert' style='background: #FEE2E2; color: #991B1B; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;'>Refund Request Declined.</div>";
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "<div class='alert' style='background: #FEE2E2; color: #991B1B; padding: 1rem;'>Error processing request.</div>";
    }
}

// Fetch all pending requests
$pendingQuery = $pdo->query("
    SELECT rr.id as request_id, rr.refund_quantity, rr.request_date,
           u.full_name, u.email,
           o.order_number,
           oi.unit_price,
           tc.name as category_name,
           e.title as event_title
    FROM refund_requests rr
    JOIN users u ON rr.user_id = u.id
    JOIN orders o ON rr.order_id = o.id
    JOIN order_items oi ON rr.order_item_id = oi.id
    JOIN ticket_categories tc ON oi.ticket_category_id = tc.id
    JOIN events e ON tc.event_id = e.id
    WHERE rr.status = 'pending'
    ORDER BY rr.request_date ASC
");
$pendingRequests = $pendingQuery->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2>Manage Refund Requests</h2>
        <a href="admin.php" class="btn btn-outline">Back to Dashboard</a>
    </div>

    <?= $message ?>

    <div class="card">
        <div class="card-body">
            <?php if (empty($pendingRequests)): ?>
                <p class="text-center text-muted py-4 mb-0">No pending refund requests right now.</p>
            <?php else: ?>
                <table style="width: 100%; text-align: left; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--clr-border);">
                            <th style="padding: 0.75rem 0;">User Details</th>
                            <th>Event & Ticket</th>
                            <th>Qty</th>
                            <th>Refund Amt.</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingRequests as $req): ?>
                        <tr style="border-bottom: 1px solid var(--clr-border);">
                            <td style="padding: 0.75rem 0;">
                                <span class="font-bold"><?= htmlspecialchars($req['full_name']) ?></span><br>
                                <small class="text-muted">Order: #<?= htmlspecialchars($req['order_number']) ?></small>
                            </td>
                            <td>
                                <?= htmlspecialchars($req['event_title']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($req['category_name']) ?></small>
                            </td>
                            <td style="font-weight: bold;"><?= $req['refund_quantity'] ?></td>
                            <td style="color: var(--clr-primary); font-weight: bold;">
                                ৳<?= number_format($req['refund_quantity'] * $req['unit_price'], 2) ?>
                            </td>
                            <td style="text-align: right;">
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="request_id" value="<?= $req['request_id'] ?>">
                                    <button type="submit" name="action" value="approve" class="btn" style="background: #10B981; color: white; padding: 0.35rem 0.75rem; font-size: 0.85rem; border: none; cursor: pointer;">Approve</button>
                                    <button type="submit" name="action" value="decline" class="btn btn-outline" style="border-color: var(--clr-error); color: var(--clr-error); padding: 0.35rem 0.75rem; font-size: 0.85rem; cursor: pointer;" onclick="return confirm('Are you sure you want to decline this refund?');">Decline</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>