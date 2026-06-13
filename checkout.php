<?php
// checkout.php
require_once 'config/db.php';
require_once 'includes/header.php';
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Fetch the current holds (Removed complex SQL time calculations)
$stmt = $pdo->prepare("
    SELECT th.quantity, 
           tc.name as tier_name, tc.price, 
           e.title, e.event_date, e.venue, e.image_url 
    FROM temporary_holds th
    JOIN ticket_categories tc ON th.ticket_category_id = tc.id
    JOIN events e ON tc.event_id = e.id
    WHERE th.user_id = ?
");
$stmt->execute([$userId]);
$holds = $stmt->fetchAll();

if (empty($holds)) {
    echo "<div class='container mt-4 mb-4 text-center'>
            <h2>Session Expired</h2>
            <p>Your ticket reservation window has closed. Please select your tickets again.</p>
            <a href='index.php' class='btn btn-primary mt-2'>Return to Events</a>
          </div>";
    require_once 'includes/footer.php';
    exit;
}

// --- THE FIX: Calculate remaining seconds strictly using PHP's session clock ---
if (!isset($_SESSION['checkout_expires_at'])) {
    $_SESSION['checkout_expires_at'] = time() + 300; // Fallback just in case
}

$remainingSeconds = $_SESSION['checkout_expires_at'] - time();

if ($remainingSeconds <= 0) {
    $remainingSeconds = 0;
    unset($_SESSION['checkout_expires_at']); // Clear it so it doesn't loop forever
}

// Calculate Totals & Variables
$subtotal = 0;
$serviceFee = 250.00; // Flat fee as per Figma
$eventTitle = $holds[0]['title'];
$eventDate = $holds[0]['event_date'];
$eventVenue = $holds[0]['venue'];
$eventImage = $holds[0]['image_url'];

foreach ($holds as $item) {
    $subtotal += ($item['price'] * $item['quantity']);
}
$finalTotal = $subtotal + $serviceFee;
?>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2>Secure Checkout</h2>
        <div style="font-weight: bold; color: var(--clr-primary); background: #FDE8E8; padding: 0.5rem 1rem; border-radius: var(--radius-pill);">
            Time left: <span id="timer">05:00</span>
        </div>
    </div>

    <form action="process-payment.php" method="POST" class="flex gap-4 flex-col md-flex-row">
        
        <div style="flex: 2; display: flex; flex-direction: column; gap: 1.5rem;">
            
            <div class="card card-body">
                <h3 class="mb-4">Ticket Summary</h3>
                <div class="flex gap-4 items-center mb-4 pb-4" style="border-bottom: 1px solid var(--clr-border);">
                    <img src="<?= htmlspecialchars($eventImage) ?>" style="width: 80px; height: 80px; border-radius: 8px; object-fit: cover;">
                    <div>
                        <div class="text-sm font-bold" style="color: var(--clr-primary); text-transform: uppercase;">Live Event</div>
                        <h4 style="margin: 0.25rem 0;"><?= htmlspecialchars($eventTitle) ?></h4>
                        <div class="text-sm text-muted"><?= date('M d, Y', strtotime($eventDate)) ?> • <?= htmlspecialchars($eventVenue) ?></div>
                    </div>
                </div>
                
                <?php foreach ($holds as $item): ?>
                <div class="flex justify-between items-center mb-2">
                    <div>
                        <strong><?= htmlspecialchars($item['tier_name']) ?></strong>
                    </div>
                    <div>৳<?= number_format($item['price'], 2) ?> <span class="text-muted">x<?= $item['quantity'] ?></span></div>
                </div>
                <?php endforeach; ?>
                
                <div class="flex justify-between items-center mt-4 pt-4" style="border-top: 1px dashed var(--clr-border);">
                    <div>
                        <strong>Service Fee</strong>
                        <div class="text-sm text-muted">Processing & Platform maintenance</div>
                    </div>
                    <div>৳<?= number_format($serviceFee, 2) ?></div>
                </div>
            </div>

            <div class="card card-body">
                <h3 class="mb-4">Contact Information</h3>
                <div class="flex gap-4 mb-3">
                    <div class="form-group" style="flex: 1;">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" placeholder="As written on NID" required value="<?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="01XXX XXXXXX" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
                    <small class="text-muted">Your e-tickets will be sent to this email address.</small>
                </div>
            </div>

            <div class="card card-body">
                <h3 class="mb-3">Promo Code</h3>
                <div class="flex gap-2">
                    <input type="text" class="form-control" placeholder="e.g. BKASH10" style="flex: 1;">
                    <button type="button" class="btn btn-outline">Apply</button>
                </div>
            </div>

        </div>

        <div style="flex: 1;">
            <div class="card card-body" style="position: sticky; top: 20px;">
                <h3 class="mb-4">Payment Method</h3>
                
                <div class="flex flex-col gap-2 mb-4">
                    <label style="border: 1px solid var(--clr-border); padding: 1rem; border-radius: 8px; display: flex; align-items: center; gap: 1rem; cursor: pointer;">
                        <input type="radio" name="payment_method" value="bKash" required checked style="accent-color: var(--clr-primary);">
                        <strong>bKash</strong>
                    </label>
                    <label style="border: 1px solid var(--clr-border); padding: 1rem; border-radius: 8px; display: flex; align-items: center; gap: 1rem; cursor: pointer;">
                        <input type="radio" name="payment_method" value="Nagad" required style="accent-color: var(--clr-primary);">
                        <strong>Nagad</strong>
                    </label>
                    <label style="border: 1px solid var(--clr-border); padding: 1rem; border-radius: 8px; display: flex; align-items: center; gap: 1rem; cursor: pointer;">
                        <input type="radio" name="payment_method" value="Card" required style="accent-color: var(--clr-primary);">
                        <strong>Visa / Mastercard</strong>
                    </label>
                </div>

                <div class="flex justify-between text-sm mb-2">
                    <span>Subtotal</span>
                    <span>৳<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="flex justify-between text-sm mb-4 pb-4" style="border-bottom: 1px solid var(--clr-border);">
                    <span>Fees & Taxes</span>
                    <span>৳<?= number_format($serviceFee, 2) ?></span>
                </div>
                <div class="flex justify-between items-end mb-4">
                    <span style="font-weight: 800; font-size: 1.2rem;">Final Total</span>
                    <span style="font-weight: 800; font-size: 1.5rem; color: var(--clr-primary);">৳<?= number_format($finalTotal, 2) ?></span>
                </div>

                <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
                <input type="hidden" name="fees" value="<?= $serviceFee ?>">
                <input type="hidden" name="total_amount" value="<?= $finalTotal ?>">

                <button type="submit" class="btn btn-primary btn-block" style="width: 100%; font-size: 1.1rem; padding: 1rem;">Confirm Payment →</button>
                
                <div class="text-center mt-3 text-sm text-muted">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align: middle;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    SSL Secured • Bank Grade
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Grab the remaining seconds securely from PHP Sessions
let timeRemaining = <?= $remainingSeconds ?>;

// If the time is already 0 when the page loads, boot them
if (timeRemaining <= 0) {
    alert("Your reservation session has expired.");
    window.location.href = "index.php";
}

const x = setInterval(function() {
    timeRemaining--; // Subtract 1 second per tick

    if (timeRemaining <= 0) {
        clearInterval(x);
        alert("Your reservation session has expired.");
        window.location.href = "index.php";
    } else {
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        
        // Update the timer UI
        document.getElementById("timer").innerHTML = 
            (minutes < 10 ? "0" : "") + minutes + ":" + 
            (seconds < 10 ? "0" : "") + seconds;
    }
}, 1000);
</script>

<?php require_once 'includes/footer.php'; ?>