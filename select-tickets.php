<?php
// select-tickets.php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

$eventId = $_GET['id'] ?? 1;

// Fetch Categories and Calculate Real-Time Stock (Available Stock minus Active Holds)
$stmt = $pdo->prepare("
    SELECT tc.*, 
    (tc.available_stock - COALESCE((SELECT SUM(quantity) FROM temporary_holds th WHERE th.ticket_category_id = tc.id AND th.hold_expires_at > NOW()), 0)) AS real_available
    FROM ticket_categories tc 
    WHERE tc.event_id = ?
");
$stmt->execute([$eventId]);
$categories = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4" style="max-width: 800px;">
    <h2 class="mb-4">Select Tickets</h2>
    
    <div id="error-message" class="card card-body mb-4" style="display: none; background-color: #FEE2E2; border-color: #EF4444; color: #B91C1C;"></div>

    <div class="card">
        <div class="card-body">
            <?php foreach ($categories as $cat): ?>
                <div class="flex justify-between items-center mb-4" style="border-bottom: 1px solid var(--clr-border); padding-bottom: 1rem;">
                    <div>
                        <h4 style="font-size: 1.125rem;"><?= htmlspecialchars($cat['name']) ?></h4>
                        <p style="color: var(--clr-primary); font-weight: 600;">৳<?= number_format($cat['price'], 2) ?></p>
                        <?php if ($cat['real_available'] <= 10 && $cat['real_available'] > 0): ?>
                            <span style="font-size: 0.75rem; color: var(--clr-error); font-weight: bold;">Only <?= $cat['real_available'] ?> left!</span>
                        <?php elseif ($cat['real_available'] <= 0): ?>
                            <span style="font-size: 0.75rem; color: var(--clr-text-muted);">Sold Out</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="quantity-selector">
                        <button type="button" class="quantity-btn minus" data-id="<?= $cat['id'] ?>">-</button>
                        <input type="text" class="quantity-display qty-input" id="qty-<?= $cat['id'] ?>" data-price="<?= $cat['price'] ?>" data-max="<?= $cat['real_available'] ?>" value="0" readonly style="border:none; background:transparent; width:40px; text-align:center; font-weight:bold;">
                        <button type="button" class="quantity-btn plus" data-id="<?= $cat['id'] ?>">+</button>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="flex justify-between items-center mt-4">
                <div>
                    <span class="text-muted">Total:</span>
                    <h3 id="grand-total" style="color: var(--clr-primary);">৳0.00</h3>
                </div>
                <button id="proceed-btn" class="btn btn-primary" disabled>Proceed to Checkout</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const minuses = document.querySelectorAll('.minus');
    const pluses = document.querySelectorAll('.plus');
    const proceedBtn = document.getElementById('proceed-btn');
    
    function updateTotal() {
        let total = 0;
        let totalQty = 0;
        document.querySelectorAll('.qty-input').forEach(input => {
            let qty = parseInt(input.value);
            let price = parseFloat(input.getAttribute('data-price'));
            total += qty * price;
            totalQty += qty;
        });
        document.getElementById('grand-total').innerText = '৳' + total.toFixed(2);
        proceedBtn.disabled = totalQty === 0;
    }

    minuses.forEach(btn => {
        btn.addEventListener('click', function() {
            let id = this.getAttribute('data-id');
            let input = document.getElementById('qty-' + id);
            let val = parseInt(input.value);
            if (val > 0) { input.value = val - 1; updateTotal(); }
        });
    });

    pluses.forEach(btn => {
        btn.addEventListener('click', function() {
            let id = this.getAttribute('data-id');
            let input = document.getElementById('qty-' + id);
            let max = parseInt(input.getAttribute('data-max'));
            let val = parseInt(input.value);
            if (val < max && val < 5) { // Cap at 5 per user
                input.value = val + 1; updateTotal();
            } else if (val >= max) {
                alert('Maximum available stock reached.');
            }
        });
    });

    proceedBtn.addEventListener('click', function() {
        this.innerHTML = 'Locking Tickets...';
        this.disabled = true;

        let selections = {};
        document.querySelectorAll('.qty-input').forEach(input => {
            let qty = parseInt(input.value);
            if (qty > 0) {
                let id = input.id.replace('qty-', '');
                selections[id] = qty;
            }
        });

        fetch('api/hold_tickets.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ event_id: <?= $eventId ?>, selections: selections })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'checkout.php';
            } else {
                document.getElementById('error-message').innerText = data.message;
                document.getElementById('error-message').style.display = 'block';
                this.innerHTML = 'Proceed to Checkout';
                this.disabled = false;
            }
        })
        .catch(err => {
            console.error(err);
            this.innerHTML = 'Proceed to Checkout';
            this.disabled = false;
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>