<?php
// index.php
require_once 'config/db.php';
require_once 'includes/header.php';

// Fetch Trending Events (limit 6)
$trendingStmt = $pdo->query("SELECT * FROM events WHERE status = 'upcoming' LIMIT 6");
$trendingEvents = $trendingStmt->fetchAll();

// Fetch Hero Slider Events (limit 3)
$heroStmt = $pdo->query("SELECT * FROM events WHERE status = 'upcoming' ORDER BY id DESC LIMIT 3");
$heroEvents = $heroStmt->fetchAll();
?>

<div class="slider-container" style="position: relative; height: 500px; overflow: hidden; background: #000;">
    <?php foreach($heroEvents as $index => $event): ?>
    <div class="slide <?= $index === 0 ? 'active' : '' ?>" id="slide-<?= $index ?>" 
         style="position: absolute; width: 100%; height: 100%; transition: opacity 0.8s ease; opacity: <?= $index === 0 ? '1' : '0' ?>;">
        <img src="<?= htmlspecialchars($event['image_url']) ?>" style="width: 100%; height: 100%; object-fit: cover; opacity: 0.6;">
        <div class="container" style="position: relative; z-index: 10; height: 100%; display: flex; flex-direction: column; justify-content: center; color: white;">
            <span style="background: var(--clr-primary); padding: 0.5rem 1rem; border-radius: var(--radius-pill); width: max-content; margin-bottom: 1rem; font-size: 0.8rem; font-weight: bold;">FEATURED EVENT</span>
            <h1 style="font-size: 3.5rem; margin-bottom: 1rem;"><?= htmlspecialchars($event['title']) ?></h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem; max-width: 600px;"><?= htmlspecialchars($event['venue']) ?> • <?= date('M d, Y', strtotime($event['event_date'])) ?></p>
            <a href="details.php?id=<?= $event['id'] ?>" class="btn btn-primary" style="width: max-content; padding: 1rem 2.5rem;">Get Tickets Now</a>
        </div>
    </div>
    <?php endforeach; ?>
    
    <div class="slider-dots" style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; gap: 10px; z-index: 20;">
        <?php foreach($heroEvents as $index => $event): ?>
            <div class="dot <?= $index === 0 ? 'active' : '' ?>" onclick="setSlide(<?= $index ?>)" style="width: 12px; height: 12px; border-radius: 50%; background: rgba(255,255,255,0.5); cursor: pointer;"></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="container mt-4 mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2>Trending Events</h2>
        <a href="events.php" style="color: var(--clr-primary); font-weight: 600;">See All Events →</a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 2rem;">
        <?php foreach($trendingEvents as $event): ?>
        <div class="card event-card" style="transition: transform 0.3s ease; cursor: pointer;" onclick="location.href='details.php?id=<?= $event['id'] ?>'">
            <div style="position: relative;">
                <img src="<?= htmlspecialchars($event['image_url']) ?>" style="width: 100%; height: 220px; object-fit: cover;">
                <div style="position: absolute; top: 15px; left: 15px; background: white; padding: 5px 12px; border-radius: var(--radius-sm); text-align: center; font-weight: 800; box-shadow: var(--shadow-sm);">
                    <div style="font-size: 1.1rem; color: var(--clr-primary);"><?= date('d', strtotime($event['event_date'])) ?></div>
                    <div style="font-size: 0.7rem; color: var(--clr-text-muted); text-transform: uppercase;"><?= date('M', strtotime($event['event_date'])) ?></div>
                </div>
            </div>
            <div class="card-body">
                <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($event['title']) ?></h3>
                <p class="text-sm text-muted" style="display: flex; align-items: center; gap: 5px; margin-bottom: 1rem;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                    <?= htmlspecialchars($event['venue']) ?>
                </p>
                <div class="flex justify-between items-center" style="border-top: 1px solid var(--clr-border); pt-1rem; margin-top: 1rem; padding-top: 1rem;">
                    <span style="font-weight: 700; color: var(--clr-primary);">Starting from ৳500</span>
                    <button class="btn btn-outline" style="padding: 0.4rem 1rem; font-size: 0.8rem;">View Details</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.slide');
const dots = document.querySelectorAll('.dot');

function setSlide(index) {
    slides[currentSlide].style.opacity = 0;
    dots[currentSlide].classList.remove('active');
    dots[currentSlide].style.background = 'rgba(255,255,255,0.5)';
    
    currentSlide = index;
    
    slides[currentSlide].style.opacity = 1;
    dots[currentSlide].classList.add('active');
    dots[currentSlide].style.background = 'var(--clr-primary)';
}

setInterval(() => {
    let next = (currentSlide + 1) % slides.length;
    setSlide(next);
}, 5000);
</script>

<style>
.event-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }
</style>

<?php require_once 'includes/footer.php'; ?>