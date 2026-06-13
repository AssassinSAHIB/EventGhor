<?php
// events.php
require_once 'config/db.php';
require_once 'includes/header.php';

// Filter Logic
$search = $_GET['q'] ?? '';
$city = $_GET['city'] ?? '';
$min_price = $_GET['min'] ?? 0;
$max_price = $_GET['max'] ?? 10000;

$query = "SELECT DISTINCT e.* FROM events e 
          JOIN ticket_categories tc ON e.id = tc.event_id 
          WHERE e.status = 'upcoming'";
$params = [];

if ($search) {
    $query .= " AND e.title LIKE ?";
    $params[] = "%$search%";
}
if ($city) {
    $query .= " AND e.venue LIKE ?";
    $params[] = "%$city%";
}
$query .= " AND tc.price BETWEEN ? AND ?";
$params[] = $min_price;
$params[] = $max_price;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<div class="container mt-4 mb-4">
    <div class="flex gap-4">
        <aside style="flex: 1; min-width: 280px;">
            <div class="card card-body">
                <h3 class="mb-4">Filters</h3>
                
                <form action="events.php" method="GET">
                    <div class="form-group">
                        <label class="form-label">Search</label>
                        <input type="text" name="q" class="form-control" placeholder="Artist, Venue..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Location</label>
                        <div class="flex flex-wrap gap-1">
                            <?php $cities = ['Dhaka', 'Chattogram', 'Sylhet']; 
                            foreach($cities as $c): ?>
                                <label style="cursor: pointer;">
                                    <input type="radio" name="city" value="<?= $c ?>" <?= $city == $c ? 'checked' : '' ?> style="display:none;" onchange="this.form.submit()">
                                    <span style="padding: 5px 12px; border-radius: var(--radius-pill); border: 1px solid var(--clr-border); font-size: 0.8rem; display: inline-block; background: <?= $city == $c ? 'var(--clr-primary)' : 'white' ?>; color: <?= $city == $c ? 'white' : 'var(--clr-text-main)' ?>;">
                                        <?= $c ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Price Range (৳)</label>
                        <input type="range" name="max" min="0" max="10000" step="500" value="<?= $max_price ?>" style="width: 100%; accent-color: var(--clr-primary);" oninput="priceVal.innerText = this.value">
                        <div class="flex justify-between text-sm mt-1">
                            <span>0</span>
                            <span id="priceVal" class="font-bold"><?= $max_price ?></span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                    <a href="events.php" class="btn btn-outline btn-block mt-2" style="font-size: 0.8rem;">Clear All</a>
                </form>
            </div>
        </aside>

        <main style="flex: 3;">
            <div class="flex justify-between items-center mb-4">
                <h2 style="font-size: 1.5rem;"><?= count($events) ?> Events Found</h2>
                <select class="form-control" style="width: auto;">
                    <option>Newest First</option>
                    <option>Price: Low to High</option>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
                <?php if(empty($events)): ?>
                    <p class="text-muted">No events match your criteria.</p>
                <?php endif; ?>
                <?php foreach($events as $event): ?>
                    <div class="card" onclick="location.href='details.php?id=<?= $event['id'] ?>'" style="cursor: pointer;">
                        <img src="<?= htmlspecialchars($event['image_url']) ?>" style="width: 100%; height: 180px; object-fit: cover;">
                        <div class="card-body">
                            <h4 class="mb-1"><?= htmlspecialchars($event['title']) ?></h4>
                            <p class="text-sm text-muted mb-2"><?= htmlspecialchars($event['venue']) ?></p>
                            <span style="font-weight: 700; color: var(--clr-primary);">৳<?= number_format(500) ?>+</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>