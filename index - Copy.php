<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$featured = $pdo->query("
    SELECT d.*, c.category_name
    FROM destinations d
    LEFT JOIN categories c
    ON d.category_id = c.category_id
    ORDER BY d.destination_id DESC
    LIMIT 8
")->fetchAll();

// Get the featured destination image
$hero = $pdo->prepare("
    SELECT image
    FROM destinations
    WHERE name = ?
    LIMIT 1
");

$hero->execute(['River Number Two Beach']);

$heroImage = $hero->fetchColumn() ?: 'assets/images/coast.svg';

$pageTitle = 'Discover Sierra Leone';

require __DIR__ . '/includes/header.php';
?>

<section class="hero hero-home"
    style="background-image:url('<?= e($heroImage) ?>')">

    <div class="hero-shade"></div>

    <div class="hero-content">

        <span class="eyebrow hero-eyebrow">
            <i></i> THE BEAUTY OF SIERRA LEONE
        </span>

        <h2>
    There's a whole world<br>
    <em>waiting to be explored.</em>
</h2>

        <p>
            Discover breathtaking coastlines, hidden islands,
            extraordinary wildlife and stories that stay with you.
        </p>

        <form class="hero-search" action="destinations.php" method="get">
            <span class="search-symbol">⌕</span>
            <input type="search" name="q"
                placeholder="Where would you love to go?"
                aria-label="Search destinations">
            <button type="submit">
                Discover <span>↗</span>
            </button>
        </form>

        <div class="hero-highlights">
            <span>✦ Beautiful coastlines</span>
            <span>✦ Untold stories</span>
            <span>✦ Unforgettable journeys</span>
        </div>

        <a href="destinations.php" class="hero-explore-link">
            Explore Sierra Leone <span>↗</span>
        </a>

    </div>

    <div class="hero-location-card">
        <span class="location-dot"></span>
        <div>
            <small>FEATURED LOCATION</small>
            <strong>River Number Two</strong>
            <span>Western Area Rural · Sierra Leone</span>
        </div>
        <span class="location-arrow">↗</span>
    </div>

    <div class="hero-caption">
        <span>08° 29′ N · 13° 14′ W</span>
        <span>WEST AFRICA</span>
    </div>

    <a class="scroll-cue" href="#discover">
        <span></span> SCROLL TO DISCOVER
    </a>

</section>
<section class="welcome-strip"><span>CURATED FOR THE CURIOUS</span><span class="strip-line"></span><span>LOCAL STORIES · REMARKABLE PLACES · REAL EXPERIENCES</span></section>
<section class="section discover-section" id="discover">
  <div class="section-heading"><div><span class="eyebrow blue">YOUR JOURNEY BEGINS HERE</span><h2>Find your own<br><em>piece of paradise.</em></h2></div><div class="heading-aside"><p>From peaceful islands to vibrant city life, discover the places that make Sierra Leone special.</p><a class="text-link" href="destinations.php">Explore all destinations <span>↗</span></a></div></div>
  <?php if ($featured): ?>
  <div class="destination-grid home-destination-grid">
    <?php foreach ($featured as $index => $d): ?>
      <a class="destination-card" href="destination-details.php?id=<?= (int)$d['destination_id'] ?>">
        <div class="destination-image" style="background-image:url('<?= e($d['image'] ?: 'assets/images/coast.svg') ?>')"><span class="card-number">0<?= $index+1 ?></span><span class="card-arrow">↗</span></div>
        <div class="destination-info"><span><?= e($d['category_name'] ?? 'DESTINATION') ?><?= !empty($d['district']) ? ' · '.e($d['district']) : '' ?></span><h3><?= e($d['name']) ?></h3><b>Discover this place <span>→</span></b></div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <div class="empty-feature"><p>Our destination collection is being prepared. Check back soon for places to explore.</p><a class="text-link" href="destinations.php">Browse destinations ↗</a></div>
  <?php endif; ?>
</section>
<section class="experience-band"><div class="experience-image"></div><div class="experience-copy"><span class="eyebrow">MORE THAN A DESTINATION</span><h2>Come for the views.<br><em>Stay for the stories.</em></h2><p>Find useful travel guides, discover upcoming cultural events and connect with people who know and love Sierra Leone.</p><a class="btn btn-gold" href="about.php">Get to know ExploreSL <span>↗</span></a></div></section>
<section class="section journey-section"><div class="section-heading centered-heading"><div><span class="eyebrow blue">EXPLORE YOUR WAY</span><h2>Make every moment <em>count.</em></h2></div></div><div class="journey-grid"><a href="events.php"><span class="journey-icon">✧</span><h3>Events & culture</h3><p>Find gatherings, celebrations and experiences worth remembering.</p><b>See what's on ↗</b></a><a href="resources.php"><span class="journey-icon">⌘</span><h3>Travel smarter</h3><p>Get practical information and helpful guides before you go.</p><b>Browse travel guides ↗</b></a><a href="community.php"><span class="journey-icon">◎</span><h3>Share the journey</h3><p>Connect with locals and fellow explorers, and swap useful tips.</p><b>Meet the community ↗</b></a></div></section>
<section class="cta section"><span class="eyebrow">YOUR SIERRA LEONE STORY STARTS HERE</span><h2>
    There's a whole world<br>
    <em>waiting to be explored.</em>
</h2>
<p>Create an account to save places and stay connected to the ExploreSL community.</p><a class="btn btn-light" href="auth/register.php">Become an explorer <span>↗</span></a></section>
<?php require __DIR__.'/includes/footer.php'; ?>
