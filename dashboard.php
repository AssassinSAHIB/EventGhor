<?php
// dashboard.php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Fetch user's completed orders with event and ticket details
$stmt = $pdo->prepare("
    SELECT o.id as order_id, o.order_number, o.total_amount, o.created_at,
           oi.quantity,
           tc.name as category_name,
           e.title as event_title, e.event_date, e.event_time, e.venue, e.image_url
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN ticket_categories tc ON oi.ticket_category_id = tc.id
    JOIN events e ON tc.event_id = e.id
    WHERE o.user_id = ? AND o.payment_status = 'completed'
    ORDER BY o.created_at DESC
");
$stmt->execute([$userId]);
$tickets = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4">
    <div class="flex gap-4 flex-col md-flex-row">
        
        <div style="flex: 1; max-width: 300px;">
            <div class="card card-body text-center">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name'] ?? 'User') ?>&background=8A5E43&color=fff&size=128" alt="Profile" style="border-radius: 50%; margin-bottom: 1rem;">
                <h3 style="margin-bottom: 0.25rem;"><?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></h3>
                <p class="text-sm text-muted mb-4">Event Enthusiast</p>
                <div class="flex flex-col gap-1" style="text-align: left;">
                    <a href="dashboard.php" class="btn btn-outline" style="justify-content: flex-start; border-color: var(--clr-primary); color: var(--clr-primary); background: #fbf8f6;">My Tickets</a>
                    <a href="#" class="btn btn-outline" style="justify-content: flex-start; border: none;">Account Settings</a>
                    <a href="logout.php" class="btn btn-outline" style="justify-content: flex-start; border: none; color: var(--clr-error);">Logout</a>
                </div>
            </div>
        </div>

        <div style="flex: 3;">
            <h2 class="mb-4">My Tickets</h2>
            
            <?php if (empty($tickets)): ?>
                <div class="card card-body text-center py-5">
                    <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: var(--clr-border); margin: 0 auto 1rem;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path></svg>
                    <h4 class="text-muted">No tickets found</h4>
                    <p class="text-sm text-muted mb-4">Looks like you haven't booked any events yet.</p>
                    <a href="index.php" class="btn btn-primary">Browse Events</a>
                </div>
            <?php else: ?>
                <div class="flex flex-col gap-3">
                    <?php foreach ($tickets as $ticket): ?>
                        <div class="card flex flex-col md-flex-row overflow-hidden" style="border-left: 4px solid var(--clr-primary);">
                            <img src="<?= htmlspecialchars($ticket['image_url']) ?>" alt="Event" style="width: 200px; object-fit: cover;">
                            <div class="card-body flex-1 flex justify-between items-center" style="width: 100%;">
                                <div>
                                    <div class="text-sm font-bold mb-1" style="color: var(--clr-primary); text-transform: uppercase;">
                                        <?= date('D, M d, Y', strtotime($ticket['event_date'])) ?> • <?= date('h:i A', strtotime($ticket['event_time'])) ?>
                                    </div>
                                    <h3 class="mb-1"><?= htmlspecialchars($ticket['event_title']) ?></h3>
                                    <p class="text-sm text-muted mb-2"><?= htmlspecialchars($ticket['venue']) ?></p>
                                    <div class="flex gap-2">
                                        <span style="background: #F3F4F6; padding: 0.25rem 0.75rem; border-radius: var(--radius-pill); font-size: 0.75rem; font-weight: 600;">
                                            <?= htmlspecialchars($ticket['category_name']) ?> (x<?= $ticket['quantity'] ?>)
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm text-muted mb-2">Order #<?= htmlspecialchars($ticket['order_number']) ?></p>
                                    <a href="confirmation.php?order_id=<?= $ticket['order_id'] ?>" class="btn btn-primary text-sm">View Ticket</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>