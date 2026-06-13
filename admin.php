<?php
// admin.php
require_once 'config/db.php';

// Strict Admin Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php"); 
    exit;
}

// 1. Analytics Aggregation 
$statsQuery = $pdo->query("
    SELECT 
        COUNT(DISTINCT o.id) as total_orders,
        SUM(o.total_amount) as total_revenue,
        SUM(o.fees) as platform_revenue,
        (
            SELECT SUM(quantity) 
            FROM order_items oi 
            JOIN orders o2 ON oi.order_id = o2.id 
            WHERE LOWER(o2.payment_status) IN ('completed', 'paid') OR o2.payment_status IS NULL
        ) as total_tickets_sold
    FROM orders o 
    WHERE LOWER(o.payment_status) IN ('completed', 'paid') OR o.payment_status IS NULL
");
$stats = $statsQuery->fetch();

// 2. Event Inventory Health 
$inventoryQuery = $pdo->query("
    SELECT 
        e.title, e.event_date,
        tc.id as category_id,
        tc.name as category_name,
        tc.total_capacity,
        COALESCE((
            SELECT SUM(oi.quantity) 
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            WHERE oi.ticket_category_id = tc.id 
            AND (LOWER(o.payment_status) IN ('completed', 'paid') OR o.payment_status IS NULL)
        ), 0) as tickets_sold
    FROM events e
    JOIN ticket_categories tc ON e.id = tc.event_id
    ORDER BY e.event_date ASC
");
$inventory = $inventoryQuery->fetchAll();

// 3. Recent Transactions 
$ordersQuery = $pdo->query("
    SELECT o.order_number, u.full_name, o.total_amount, o.payment_method, o.created_at
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE LOWER(o.payment_status) IN ('completed', 'paid') OR o.payment_status IS NULL
    ORDER BY o.created_at DESC
    LIMIT 10
");
$recentOrders = $ordersQuery->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2>Admin Analytics Dashboard</h2>
        <div style="display: flex; gap: 0.75rem;">
            <a href="admin_events.php" class="btn btn-primary" style="padding: 0.5rem 1rem;">Manage Events & Tickets</a>
            <a href="logout.php" class="btn btn-outline" style="border-color: var(--clr-error); color: var(--clr-error); padding: 0.5rem 1rem;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align: middle; margin-right: 4px; display: inline-block; margin-top: -2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Log Out
            </a>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card card-body text-center" style="border-top: 4px solid var(--clr-primary);">
            <p class="text-sm text-muted mb-1 font-bold">TOTAL GROSS REVENUE</p>
            <h2 style="font-size: 2rem; color: var(--clr-primary);">৳<?= number_format($stats['total_revenue'] ?? 0, 2) ?></h2>
        </div>
        <div class="card card-body text-center" style="border-top: 4px solid #10B981;">
            <p class="text-sm text-muted mb-1 font-bold">PLATFORM FEES (5%)</p>
            <h2 style="font-size: 2rem; color: #10B981;">৳<?= number_format($stats['platform_revenue'] ?? 0, 2) ?></h2>
        </div>
        <div class="card card-body text-center" style="border-top: 4px solid #3B82F6;">
            <p class="text-sm text-muted mb-1 font-bold">TOTAL TICKETS SOLD</p>
            <h2 style="font-size: 2rem; color: #3B82F6;"><?= $stats['total_tickets_sold'] ?? 0 ?> <span class="text-sm">Tickets</span></h2>
        </div>
    </div>

    <div class="flex gap-4 flex-col md-flex-row">
        <div style="flex: 2;">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-4">Inventory Health</h3>
                    <table style="width: 100%; text-align: left; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--clr-border);">
                                <th style="padding: 0.5rem 0;">Event</th>
                                <th>Category</th>
                                <th>Capacity</th>
                                <th>Sold</th>
                                <th>Available</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventory as $item): ?>
                                <?php 
                                    // THE FIX: Ignore the desynced DB column and calculate True Available dynamically
                                    $trueAvailable = max(0, $item['total_capacity'] - $item['tickets_sold']);
                                    $percentSold = ($item['total_capacity'] > 0) ? ($item['tickets_sold'] / $item['total_capacity']) * 100 : 0;
                                    $statusColor = $percentSold > 90 ? '#DC2626' : ($percentSold > 50 ? '#D97706' : '#059669');
                                ?>
                            <tr style="border-bottom: 1px solid var(--clr-border);">
                                <td style="padding: 0.75rem 0;">
                                    <span class="font-bold"><?= htmlspecialchars($item['title']) ?></span><br>
                                    <small class="text-muted"><?= date('M d, Y', strtotime($item['event_date'])) ?></small>
                                </td>
                                <td><?= htmlspecialchars($item['category_name']) ?></td>
                                <td><?= $item['total_capacity'] ?></td>
                                <td style="font-weight: bold; color: var(--clr-primary);"><?= $item['tickets_sold'] ?></td>
                                <td style="color: <?= $statusColor ?>; font-weight: bold;"><?= $trueAvailable ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="flex: 1;">
            <div class="card">
                <div class="card-body">
                    <h3 class="mb-4">Recent Orders</h3>
                    <div class="flex flex-col gap-3">
                        <?php if (empty($recentOrders)): ?>
                            <p class="text-sm text-muted text-center py-4">No completed orders yet.</p>
                        <?php endif; ?>
                        
                        <?php foreach ($recentOrders as $order): ?>
                            <div style="border-bottom: 1px solid var(--clr-border); padding-bottom: 0.5rem;">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="font-bold text-sm">#<?= htmlspecialchars($order['order_number']) ?></span>
                                    <span class="text-sm" style="color: var(--clr-primary); font-weight: 600;">৳<?= number_format($order['total_amount'], 2) ?></span>
                                </div>
                                <div class="text-sm text-muted"><?= htmlspecialchars($order['full_name']) ?></div>
                                <div class="text-xs text-muted mt-1" style="text-transform: uppercase;">
                                    <?= htmlspecialchars($order['payment_method']) ?> • <?= date('M d, g:i A', strtotime($order['created_at'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>