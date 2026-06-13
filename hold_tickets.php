<?php
// hold_tickets.php
require_once 'config/db.php';
date_default_timezone_set('Asia/Dhaka');

if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tickets'])) {
    $userId = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();

        // 1. Clear any abandoned holds for this user to start fresh
        $stmt = $pdo->prepare("SELECT id, ticket_category_id, quantity FROM temporary_holds WHERE user_id = ?");
        $stmt->execute([$userId]);
        $existingHolds = $stmt->fetchAll();
        
        foreach ($existingHolds as $hold) {
            $pdo->prepare("UPDATE ticket_categories SET available_stock = available_stock + ? WHERE id = ?")
                ->execute([$hold['quantity'], $hold['ticket_category_id']]);
            $pdo->prepare("DELETE FROM temporary_holds WHERE id = ?")
                ->execute([$hold['id']]);
        }

        // 2. Process new selections
        $hasValidTickets = false;
        
        // --- THE FIX: Create a bulletproof session timer ---
        $currentTime = time();
        $_SESSION['checkout_expires_at'] = $currentTime + 300; // Exactly 5 minutes from right now
        $expiresAtDb = date('Y-m-d H:i:s', $currentTime + 300); // Standard format for DB cleanup later

        foreach ($_POST['tickets'] as $categoryId => $quantity) {
            $qty = (int)$quantity;
            if ($qty > 0) {
                $hasValidTickets = true;
                
                // Check stock safely
                $stockStmt = $pdo->prepare("SELECT available_stock FROM ticket_categories WHERE id = ? FOR UPDATE");
                $stockStmt->execute([$categoryId]);
                $currentStock = $stockStmt->fetchColumn();

                if ($currentStock >= $qty) {
                    // Deduct stock temporarily
                    $pdo->prepare("UPDATE ticket_categories SET available_stock = available_stock - ? WHERE id = ?")
                        ->execute([$qty, $categoryId]);
                    
                    // Create the database hold
                    $pdo->prepare("INSERT INTO temporary_holds (user_id, ticket_category_id, quantity, hold_expires_at) VALUES (?, ?, ?, ?)")
                        ->execute([$userId, $categoryId, $qty, $expiresAtDb]);
                } else {
                    throw new Exception("Not enough tickets available for one of your selections.");
                }
            }
        }

        $pdo->commit();

        if ($hasValidTickets) {
            header("Location: checkout.php");
            exit;
        } else {
            // Redirect back if they submitted 0 tickets
            header("Location: index.php"); 
            exit;
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Booking Error: " . $e->getMessage());
    }
}
?>