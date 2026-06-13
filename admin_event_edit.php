<?php
// admin_event_edit.php
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$eventId = $_GET['id'] ?? null;
$event = ['title' => '', 'venue' => '', 'event_date' => '', 'event_time' => '', 'description' => '', 'image_url' => '', 'status' => 'upcoming'];
$categories = [];
$message = '';

// Handle POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'save_event') {
        // Save Event Logic
        $title = $_POST['title'];
        $venue = $_POST['venue'];
        $event_date = $_POST['event_date'];
        $event_time = $_POST['event_time'];
        $description = $_POST['description'];
        $status = $_POST['status'];
        
        // Default to the text URL if provided
        $image_url = $_POST['image_url'];

        // --- FILE UPLOAD LOGIC ---
        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", basename($_FILES['event_image']['name']));
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['event_image']['tmp_name'], $targetPath)) {
                $image_url = $targetPath; 
            } else {
                $message = "Failed to upload image.";
            }
        }
        // -----------------------------

        if ($eventId) {
            $stmt = $pdo->prepare("UPDATE events SET title=?, venue=?, event_date=?, event_time=?, description=?, image_url=?, status=? WHERE id=?");
            $stmt->execute([$title, $venue, $event_date, $event_time, $description, $image_url, $status, $eventId]);
            $message = "Event updated successfully.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO events (title, venue, event_date, event_time, description, image_url, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $venue, $event_date, $event_time, $description, $image_url, $status]);
            $eventId = $pdo->lastInsertId(); 
            header("Location: admin_event_edit.php?id=" . $eventId . "&success=created");
            exit;
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'add_category') {
        // Add Ticket Category Logic
        $name = $_POST['cat_name'];
        $price = $_POST['cat_price'];
        $capacity = $_POST['cat_capacity'];
        
        $stmt = $pdo->prepare("INSERT INTO ticket_categories (event_id, name, price, total_capacity, available_stock) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$eventId, $name, $price, $capacity, $capacity]); 
        $message = "Ticket category added.";
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update_category') {
        // Update Ticket Category Price/Stock Logic
        $catId = $_POST['cat_id'];
        $price = $_POST['cat_price'];
        $capacity = $_POST['cat_capacity'];
        $stock = $_POST['cat_stock']; 
        
        $stmt = $pdo->prepare("UPDATE ticket_categories SET price=?, total_capacity=?, available_stock=? WHERE id=?");
        $stmt->execute([$price, $capacity, $stock, $catId]);
        $message = "Ticket category updated.";
    }
}

// Fetch existing data if editing
if ($eventId) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch() ?: $event;

    $catStmt = $pdo->prepare("SELECT * FROM ticket_categories WHERE event_id = ?");
    $catStmt->execute([$eventId]);
    $categories = $catStmt->fetchAll();
}

if (isset($_GET['success']) && $_GET['success'] === 'created') $message = "Event created! Now add ticket categories below.";

require_once 'includes/header.php';
?>

<style>
    /* Admin Specific Frontend Styles */
    .admin-layout {
        display: flex;
        flex-direction: column;
        gap: 2rem;
    }
    @media(min-width: 768px) {
        .admin-layout { flex-direction: row; }
    }
    .admin-main { flex: 2; }
    .admin-sidebar { flex: 1; min-width: 300px; }
    
    .form-group { margin-bottom: 1.5rem; }
    .form-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--clr-text-muted);
        margin-bottom: 0.5rem;
    }
    
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem; }
    
    /* Modern Image Upload Box */
    .upload-area {
        border: 2px dashed var(--clr-border);
        border-radius: var(--radius-md);
        padding: 2rem;
        text-align: center;
        background: var(--clr-background);
        transition: all 0.2s ease;
        position: relative;
    }
    .upload-area:hover {
        border-color: var(--clr-primary);
        background: #fdf8f5;
    }
    .upload-area input[type="file"] {
        cursor: pointer;
    }
    
    /* Ticket Category Cards */
    .category-card {
        background: var(--clr-background);
        border: 1px solid var(--clr-border);
        border-radius: var(--radius-sm);
        padding: 1rem;
        margin-bottom: 1rem;
    }
</style>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2 style="font-size: 1.8rem;"><?= $eventId ? 'Edit Event' : 'Create New Event' ?></h2>
        <a href="admin_events.php" class="btn btn-outline" style="padding: 0.5rem 1rem;">&larr; Back to Events</a>
    </div>

    <?php if ($message): ?>
        <div class="card card-body mb-4" style="background-color: #D1FAE5; color: #065F46; border-color: #10B981;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="admin-layout">
        <div class="admin-main">
            <div class="card card-body">
                <h3 class="mb-4" style="border-bottom: 1px solid var(--clr-border); padding-bottom: 1rem;">Event Details</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_event">
                    
                    <div class="form-group">
                        <label class="form-label">Event Title</label>
                        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($event['title']) ?>" required style="width: 100%;">
                    </div>

                    <div class="form-group grid-2">
                        <div>
                            <label class="form-label">Date</label>
                            <input type="date" name="event_date" class="form-control" value="<?= htmlspecialchars($event['event_date']) ?>" required style="width: 100%;">
                        </div>
                        <div>
                            <label class="form-label">Time</label>
                            <input type="time" name="event_time" class="form-control" value="<?= htmlspecialchars($event['event_time']) ?>" required style="width: 100%;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Venue / Location</label>
                        <input type="text" name="venue" class="form-control" value="<?= htmlspecialchars($event['venue']) ?>" required style="width: 100%;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Event Cover Image</label>
                        
                        <div class="upload-area mb-2">
                            <p class="text-sm font-bold mb-1" style="color: var(--clr-primary);">Click to upload image</p>
                            <p class="text-xs text-muted mb-2">PNG, JPG up to 5MB</p>
                            <input type="file" name="event_image" accept="image/*" style="width: 100%; max-width: 250px; margin: 0 auto;">
                        </div>
                        
                        <p class="text-xs text-muted mb-1 font-bold">OR paste an external image URL:</p>
                        <input type="text" name="image_url" class="form-control" value="<?= htmlspecialchars($event['image_url']) ?>" style="width: 100%;" placeholder="https://example.com/image.jpg">
                        
                        <?php if($event['image_url']): ?>
                            <div class="mt-2 flex items-center gap-2">
                                <img src="<?= htmlspecialchars($event['image_url']) ?>" alt="Current Cover" style="width: 50px; height: 50px; object-fit: cover; border-radius: var(--radius-sm);">
                                <span class="text-xs text-muted">Current Active Image</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Event Description</label>
                        <textarea name="description" class="form-control" rows="6" style="width: 100%; resize: vertical;"><?= htmlspecialchars($event['description']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Event Status</label>
                        <select name="status" class="form-control" style="width: 100%;">
                            <option value="upcoming" <?= $event['status'] == 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                            <option value="ongoing" <?= $event['status'] == 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                            <option value="completed" <?= $event['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $event['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 1rem;">Save Event Details</button>
                </form>
            </div>
        </div>

        <div class="admin-sidebar">
            <?php if (!$eventId): ?>
                <div class="card card-body text-center" style="background: var(--clr-background); border: 1px dashed var(--clr-border);">
                    <svg width="48" height="48" fill="none" stroke="var(--clr-border)" viewBox="0 0 24 24" style="margin: 0 auto 1rem;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path></svg>
                    <p class="text-muted font-bold">Tickets Locked</p>
                    <p class="text-sm text-muted mt-1">Save the event details first on the left to start adding ticket categories.</p>
                </div>
            <?php else: ?>
                
                <div class="card card-body mb-4">
                    <h3 class="mb-3" style="font-size: 1.2rem;">Add Ticket Category</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_category">
                        <div class="form-group">
                            <input type="text" name="cat_name" placeholder="Name (e.g. VIP, Regular)" class="form-control mb-2" required style="width: 100%;">
                            <div class="grid-2">
                                <input type="number" name="cat_price" placeholder="Price (৳)" class="form-control" required style="width: 100%;">
                                <input type="number" name="cat_capacity" placeholder="Capacity" class="form-control" required style="width: 100%;">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline" style="width: 100%;">+ Add Category</button>
                    </form>
                </div>

                <h3 class="mb-3" style="font-size: 1.2rem;">Existing Categories</h3>
                <?php foreach ($categories as $cat): ?>
                    <div class="category-card">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_category">
                            <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                            
                            <h4 class="mb-3" style="color: var(--clr-primary); border-bottom: 1px solid var(--clr-border); padding-bottom: 0.5rem;"><?= htmlspecialchars($cat['name']) ?></h4>
                            
                            <div class="grid-3 mb-3">
                                <div>
                                    <label class="text-xs font-bold text-muted mb-1 block">Price ৳</label>
                                    <input type="number" name="cat_price" value="<?= $cat['price'] ?>" class="form-control" style="width: 100%; padding: 0.4rem; font-size: 0.85rem;">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-muted mb-1 block">Capacity</label>
                                    <input type="number" name="cat_capacity" value="<?= $cat['total_capacity'] ?>" class="form-control" style="width: 100%; padding: 0.4rem; font-size: 0.85rem;">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-muted mb-1 block">Stock Left</label>
                                    <input type="number" name="cat_stock" value="<?= $cat['available_stock'] ?>" class="form-control" style="width: 100%; padding: 0.4rem; font-size: 0.85rem;">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="padding: 0.4rem; font-size: 0.85rem; width: 100%;">Update Changes</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <?php if(empty($categories)) echo "<p class='text-sm text-muted text-center mt-4'>No tickets added yet.</p>"; ?>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>