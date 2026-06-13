<?php
// process-payment.php

require_once 'config/db.php';
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // 1. Fetch holds AND unit_price directly from the database
        $stmt = $pdo->prepare("
            SELECT th.ticket_category_id, th.quantity, tc.price AS unit_price 
            FROM temporary_holds th
            JOIN ticket_categories tc ON th.ticket_category_id = tc.id 
            WHERE th.user_id = ?
        ");
        $stmt->execute([$userId]);
        $holds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($holds)) {
            throw new Exception("No valid tickets found to process. Your session may have expired.");
        }

        // 2. Securely calculate totals on the server-side
        // (Never trust hidden HTML inputs for pricing!)
        $subtotal = 0;
        foreach ($holds as $hold) {
            $subtotal += ($hold['quantity'] * $hold['unit_price']);
        }
        
        $fees = 250.00; // Flat service fee
        $totalAmount = $subtotal + $fees;
        $paymentMethod = $_POST['payment_method'] ?? 'Card';
        $createdAt = date('Y-m-d H:i:s'); // Explicitly pass timestamp

        // Generate a unique order number (e.g., ORD-7B3A1C)
        $orderNumber = 'ORD-' . strtoupper(substr(uniqid(), -6));

        // 3. Insert into `orders` strictly matching your entities
        $insertOrderStmt = $pdo->prepare("
            INSERT INTO orders (order_number, user_id, subtotal, fees, total_amount, payment_method, payment_status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 'completed', ?)
        ");
        $insertOrderStmt->execute([$orderNumber, $userId, $subtotal, $fees, $totalAmount, $paymentMethod, $createdAt]);
        
        // Grab the newly generated Order ID
        $orderId = $pdo->lastInsertId();

        // 4. Insert into `order_items` strictly matching your entities
        $insertItemStmt = $pdo->prepare("
            INSERT INTO order_items (order_id, ticket_category_id, quantity, unit_price) 
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($holds as $hold) {
            $insertItemStmt->execute([
                $orderId, 
                $hold['ticket_category_id'], 
                $hold['quantity'],
                $hold['unit_price']
            ]);
        }

        // 5. Clear the temporary holds (Inventory is already safely deducted!)
        $pdo->prepare("DELETE FROM temporary_holds WHERE user_id = ?")->execute([$userId]);

        $pdo->commit();

        // Clean up session timer
        if (isset($_SESSION['checkout_expires_at'])) {
            unset($_SESSION['checkout_expires_at']);
        }

        // 6. Redirect to Confirmation Page
        header("Location: confirmation.php?order_id=" . $orderId); 
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Payment Error: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
    exit;
}
?>