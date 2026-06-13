<?php
// admin_events.php
require_once 'config/db.php';

// Strict Admin Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Handle Status Change (e.g., Cancelling an event)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_status') {
    $eventId = $_POST['event_id'];
    $newStatus = $_POST['status']; // 'upcoming', 'ongoing', 'completed', 'cancelled'
    
    $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $eventId]);
    $successMessage = "Event status updated successfully.";
}

// Fetch all events
$eventsStmt = $pdo->query("SELECT * FROM events ORDER BY event_date DESC");
$events = $eventsStmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2>Manage Events</h2>
        <a href="admin_event_edit.php" class="btn btn-primary">+ Create New Event</a>
    </div>

    <?php if (isset($successMessage)): ?>
        <div class="card card-body mb-4" style="background-color: #D1FAE5; color: #065F46; border-color: #10B981;">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <table style="width: 100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--clr-border);">
                        <th style="padding: 1rem 0;">Date</th>
                        <th>Event Title</th>
                        <th>Venue</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                    <tr style="border-bottom: 1px solid var(--clr-border);">
                        <td style="padding: 1rem 0;">
                            <?= date('M d, Y', strtotime($event['event_date'])) ?><br>
                            <small class="text-muted"><?= date('h:i A', strtotime($event['event_time'])) ?></small>
                        </td>
                        <td class="font-bold"><?= htmlspecialchars($event['title']) ?></td>
                        <td><?= htmlspecialchars($event['venue']) ?></td>
                        <td>
                            <span style="padding: 0.25rem 0.5rem; border-radius: var(--radius-pill); font-size: 0.8rem; background: <?= $event['status'] === 'cancelled' ? '#FEE2E2' : '#E0E7FF' ?>; color: <?= $event['status'] === 'cancelled' ? '#991B1B' : '#3730A3' ?>;">
                                <?= strtoupper($event['status']) ?>
                            </span>
                        </td>
                        <td style="text-align: right; display: flex; gap: 0.5rem; justify-content: flex-end;">
                            <a href="admin_event_edit.php?id=<?= $event['id'] ?>" class="btn btn-outline" style="padding: 0.3rem 0.8rem; font-size: 0.85rem;">Edit</a>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to change the status of this event?');">
                                <input type="hidden" name="action" value="change_status">
                                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                <?php if($event['status'] !== 'cancelled'): ?>
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="btn" style="background: #FEE2E2; color: #DC2626; padding: 0.3rem 0.8rem; font-size: 0.85rem; border: none; cursor: pointer; border-radius: var(--radius-sm);">Cancel</button>
                                <?php else: ?>
                                    <input type="hidden" name="status" value="upcoming">
                                    <button type="submit" class="btn" style="background: #D1FAE5; color: #059669; padding: 0.3rem 0.8rem; font-size: 0.85rem; border: none; cursor: pointer; border-radius: var(--radius-sm);">Restore</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>