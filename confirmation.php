<?php
// confirmation.php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

// Fixed to accurately grab the parameter
$orderId = $_GET['order_id'] ?? null;

if (!$orderId) {
    die("Invalid Order ID.");
}

// Fetch complete order details
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name, u.phone_number,
           oi.quantity, oi.unit_price,
           tc.name as category_name,
           e.title as event_title, e.event_date, e.event_time, e.venue, e.image_url
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN order_items oi ON o.id = oi.order_id
    JOIN ticket_categories tc ON oi.ticket_category_id = tc.id
    JOIN events e ON tc.event_id = e.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$orderItems = $stmt->fetchAll();

// If the array is empty, the order doesn't exist or belong to this user
if (!$orderItems) {
    die("Ticket not found or access denied.");
}

// Assign the primary order variables using the first row
$order = $orderItems[0];

require_once 'includes/header.php';
?>

<style>
    /* Specific Ticket Styles */
    .ticket-wrapper {
        max-width: 800px;
        margin: 2rem auto;
        display: flex;
        background: #fff;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        border: 1px solid var(--clr-border);
    }
    .ticket-visual {
        flex: 1;
        background: linear-gradient(rgba(138, 94, 67, 0.9), rgba(138, 94, 67, 0.9)), url('<?= htmlspecialchars($order['image_url']) ?>') center/cover;
        color: #fff;
        padding: 2rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .ticket-details {
        flex: 2;
        padding: 2rem;
        position: relative;
    }
    .ticket-tear-line {
        width: 0;
        border-left: 2px dashed var(--clr-border);
        position: relative;
    }
    .ticket-tear-line::before, .ticket-tear-line::after {
        content: '';
        position: absolute;
        width: 30px;
        height: 30px;
        background: var(--clr-background);
        border-radius: 50%;
        left: -16px;
    }
    .ticket-tear-line::before { top: -15px; border-bottom: 1px solid var(--clr-border); }
    .ticket-tear-line::after { bottom: -15px; border-top: 1px solid var(--clr-border); }
    
    .barcode-container {
        margin-top: 2rem;
        text-align: center;
    }
    .barcode {
        font-family: 'Libre Barcode 39 Text', monospace;
        font-size: 3rem;
        line-height: 1;
        color: #1a1a1a;
        letter-spacing: 2px;
    }
    
    @media print {
        body * { visibility: hidden; }
        .ticket-wrapper, .ticket-wrapper * { visibility: visible; }
        .ticket-wrapper { position: absolute; left: 0; top: 0; margin: 0; box-shadow: none; width: 100%; }
        header, footer, .no-print { display: none !important; }
    }
</style>

<link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+39+Text&display=swap" rel="stylesheet">

<div class="container text-center mb-4 mt-4 no-print">
    <h2 style="color: #4A7C59; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
        <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        Payment Successful!
    </h2>
    <p class="text-muted">Your tickets are confirmed and ready.</p>
    <button onclick="window.print()" class="btn btn-outline mt-2">Print Ticket</button>
</div>

<div class="ticket-wrapper">
    <div class="ticket-visual">
        <div>
            <div style="font-size: 0.875rem; text-transform: uppercase; letter-spacing: 2px; opacity: 0.8;">EventGhor Pass</div>
            <h2 style="font-size: 2rem; margin-top: 0.5rem; line-height: 1.1;"><?= htmlspecialchars($order['event_title']) ?></h2>
        </div>
        <div>
            <div style="font-size: 2rem; font-weight: 800;"><?= date('d', strtotime($order['event_date'])) ?></div>
            <div style="text-transform: uppercase; opacity: 0.8;"><?= date('M Y', strtotime($order['event_date'])) ?></div>
        </div>
    </div>
    
    <div class="ticket-tear-line"></div>
    
    <div class="ticket-details">
        <div class="flex justify-between items-start mb-4">
            <div>
                <p class="text-sm text-muted mb-1">NAME</p>
                <p class="font-bold"><?= htmlspecialchars($order['full_name']) ?></p>
            </div>
            <div class="text-right">
                <p class="text-sm text-muted mb-1">ORDER NUMBER</p>
                <p class="font-bold">#<?= htmlspecialchars($order['order_number']) ?></p>
            </div>
        </div>
        
        <div class="flex justify-between items-start mb-4">
            <div>
                <p class="text-sm text-muted mb-1">VENUE</p>
                <p class="font-bold"><?= htmlspecialchars($order['venue']) ?></p>
            </div>
            <div class="text-right">
                <p class="text-sm text-muted mb-1">TIME</p>
                <p class="font-bold"><?= date('h:i A', strtotime($order['event_time'])) ?></p>
            </div>
        </div>
        
        <?php foreach($orderItems as $item): ?>
            <div class="flex justify-between items-start mb-2" style="background: #F8F9FA; padding: 1rem; border-radius: var(--radius-sm);">
                <div>
                    <p class="text-sm text-muted mb-1">TICKET TYPE</p>
                    <p class="font-bold" style="color: var(--clr-primary);"><?= htmlspecialchars($item['category_name']) ?> (x<?= $item['quantity'] ?>)</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-muted mb-1">ITEM TOTAL</p>
                    <p class="font-bold">৳<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></p>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="text-right mt-3 pt-3" style="border-top: 1px solid var(--clr-border);">
            <p class="text-sm text-muted mb-1">TOTAL PAID (Inc. Fees)</p>
            <p class="font-bold" style="font-size: 1.25rem;">৳<?= number_format($order['total_amount'], 2) ?></p>
        </div>

        <div class="barcode-container">
            <div class="barcode">*<?= htmlspecialchars($order['order_number']) ?>*</div>
            <p class="text-sm text-muted mt-1">Scan at the entrance</p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>