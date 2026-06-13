<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Assume config/db.php is included in the main file before header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventGhor - The Cultural Curator of Bangladesh</title>
    <link rel="stylesheet" href="/eventghor/assets/css/style.css">

<link rel="stylesheet" href="/eventghor/assets/css/style.css">
    <style>
        .nav-actions { display: flex; align-items: center; gap: 1rem; }
        .nav-icon { width: 24px; height: 24px; cursor: pointer; color: var(--clr-text-main); }
        .user-avatar { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid var(--clr-primary); cursor: pointer; }
        footer { background-color: #F8F9FA; padding: 4rem 0 2rem 0; border-top: 1px solid var(--clr-border); margin-top: auto;}
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 2rem; margin-bottom: 3rem;}
        .footer-col h4 { margin-bottom: 1.5rem; font-size: 1rem; color: var(--clr-primary); }
        .footer-col ul li { margin-bottom: 0.75rem; color: var(--clr-text-muted); font-size: 0.9rem; cursor: pointer;}
        .footer-col ul li:hover { color: var(--clr-primary); }
    </style>
</head>
<body class="flex flex-col" style="min-height: 100vh;">

<header class="navbar">
    <div class="container flex justify-between  items-center">
        <div class="flex items-center gap-4">
            <a href="index.php" class="navbar-brand">EventGhor</a>
            <nav class="navbar-nav hidden md-flex">
            <a href="index.php" style="color: var(--clr-primary); border-bottom: 2px solid var(--clr-primary); padding-bottom: 4px;">Home</a>
            <a href="events.php">Events</a>
            <a href="index.php">Contact us</a>
            <a href="index.php">Help</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin_refunds.php" style="color: #D97706; font-weight: 600;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align: middle; margin-top: -2px; display: inline-block;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-6 6l6 6"></path></svg>
                        Refund Requests
                    </a>
                <?php else: ?>
                    <a href="user_refunds.php">Refunds</a>
                <?php endif; ?>
            <?php endif; ?>
            
        </nav>
        </div>

        <div class="nav-actions">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
            
            <?php if (isset($_SESSION['user_id'])): 
                // Dynamically route the user based on their role
                $profileLink = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'admin.php' : 'dashboard.php';
            ?>
                <a href="<?= $profileLink ?>">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name'] ?? 'User') ?>&background=random" class="user-avatar" alt="Profile">
                </a>
            <?php else: ?>
                <a href="auth.php" class="btn btn-outline" style="padding: 0.4rem 1rem; font-size: 0.9rem;">Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>