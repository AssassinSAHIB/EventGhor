<?php
// details.php
require_once 'config/db.php';

$eventId = $_GET['id'] ?? 1; // Default to 1 for testing

// Fetch event details
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();

if (!$event) {
    die("Event not found.");
}

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4">
    <img src="<?= htmlspecialchars($event['image_url'] ?? 'https://images.unsplash.com/photo-1540039155732-d6824b5ce662?q=80&w=2000&auto=format&fit=crop') ?>" alt="Event Cover" class="hero-image mb-4">
    
    <div class="flex justify-between items-center mb-4">
        <div>
            <h1 style="font-size: 2.5rem; margin-bottom: 0.5rem;"><?= htmlspecialchars($event['title']) ?></h1>
            <p class="text-muted text-lg">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align: middle; margin-right: 4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <?= htmlspecialchars($event['venue']) ?>
            </p>
        </div>
        <div>
            <div class="card" style="padding: 1rem; text-align: center; border-color: var(--clr-primary);">
                <div style="font-size: 1.5rem; font-weight: 800; color: var(--clr-primary);">
                    <?= date('d', strtotime($event['event_date'])) ?>
                </div>
                <div class="text-muted" style="text-transform: uppercase; font-size: 0.875rem;">
                    <?= date('M Y', strtotime($event['event_date'])) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="flex gap-4">
        <div style="flex: 2;">
            <div class="card card-body">
                <h3>About This Event</h3>
                <hr style="margin: 1rem 0; border: none; border-top: 1px solid var(--clr-border);">
                <p style="color: var(--clr-text-muted); line-height: 1.8;">
                    <?= nl2br(htmlspecialchars($event['description'] ?? 'Join us for an unforgettable experience showcasing the best of cultural talent. Grab your tickets before they sell out!')) ?>
                </p>
            </div>
        </div>
        
        <div style="flex: 1;">
            <div class="card card-body" style="position: sticky; top: 100px;">
                <h3 class="mb-2">Ready to join?</h3>
                <p class="text-sm text-muted mb-4">Secure your spot. Tickets are selling fast!</p>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="select-tickets.php?id=<?= $event['id'] ?>" class="btn btn-primary btn-block">Book Tickets</a>
                <?php else: ?>
                    <a href="auth.php" class="btn btn-outline btn-block">Login to Book</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>