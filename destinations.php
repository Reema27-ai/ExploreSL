
<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';

// Search and category filters
$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['category'] ?? 0);

// Fetch all matching destinations
$sql = "SELECT d.*, c.category_name
        FROM destinations d
        LEFT JOIN categories c ON d.category_id = c.category_id
        WHERE (d.name LIKE ? OR d.district LIKE ? OR d.description LIKE ?)";

$args = ["%$q%", "%$q%", "%$q%"];

if ($cat) {
    $sql .= " AND d.category_id = ?";
    $args[] = $cat;
}

$sql .= " ORDER BY d.name";

$st = $pdo->prepare($sql);
$st->execute($args);
$destinations = $st->fetchAll();

// Fetch categories
$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name"
)->fetchAll();

// Fetch featured destinations
$featured = $pdo->query(
    "SELECT d.*, c.category_name
     FROM destinations d
     LEFT JOIN categories c ON d.category_id = c.category_id
     ORDER BY d.destination_id DESC
     LIMIT 4"
)->fetchAll();

$pageTitle = 'Explore Sierra Leone';

require __DIR__.'/includes/header.php';
?>

<!-- EXPLORE PAGE CONTENT WILL GO HERE -->

<section class="explore-hero">
    <div class="explore-hero-overlay"></div>

    <div class="explore-hero-content">
        <span class="explore-eyebrow">
            DISCOVER THE BEAUTY OF SIERRA LEONE
        </span>

        <h1>
            Find your <em>somewhere.</em>
        </h1>

        <p>
            From hidden island escapes to breathtaking coastlines,
            discover the places that make Sierra Leone unforgettable.
        </p>

        <form class="explore-search" method="get" action="destinations.php">
            <div class="explore-search-input">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="q"
                    value="<?=e($q)?>"
                    placeholder="Search destinations, places or districts..."
                >
            </div>

            <button type="submit">
                Discover places <span>↗</span>
            </button>
        </form>

        <div class="explore-hero-note">
            <i class="fa-solid fa-location-dot"></i>
            Explore the extraordinary. Experience Sierra Leone.
        </div>
    </div>
</section>

<section class="section explore-results">

    <div class="explore-section-heading">
        <span class="eyebrow blue">YOUR NEXT DISCOVERY</span>
        <h2>Where will you <em>go next?</em></h2>
        <p>Find a destination that matches your kind of adventure.</p>
    </div>

    <form class="filter-bar" method="get" action="destinations.php">

        <input
            type="text"
            name="q"
            value="<?=e($q)?>"
            placeholder="Search places or districts..."
        >

        <select name="category">
            <option value="0">All categories</option>

            <?php foreach($categories as $c): ?>
                <option
                    value="<?=$c['category_id']?>"
                    <?=$cat == $c['category_id'] ? 'selected' : ''?>
                >
                    <?=e($c['category_name'])?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn btn-gradient" type="submit">
            <i class="fa-solid fa-magnifying-glass"></i> Search
        </button>

        <a href="destinations.php" class="explore-reset">Clear filters</a>

    </form>

    <div class="explore-results-heading">
        <h2>All destinations</h2>
        <span><?=count($destinations)?> places to discover</span>
    </div>

    <div class="destination-grid">

        <?php foreach($destinations as $d): ?>

            <a class="destination-card"
               href="destination-details.php?id=<?=(int)$d['destination_id']?>">

                <div class="destination-image"
                     style="background-image:url('<?=e($d['image'] ?: 'assets/images/coast.svg')?>')">

                    <span class="destination-tag">
                        <?=e($d['category_name'] ?? 'Destination')?>
                    </span>

                </div>

                <div class="destination-info">

                    <span>
                        <i class="fa-solid fa-location-dot"></i>
                        <?=e($d['district'] ?? 'Sierra Leone')?>
                    </span>

                    <h3><?=e($d['name'])?></h3>

                    <b>Explore destination ↗</b>

                </div>

            </a>

        <?php endforeach; ?>

        <?php if(empty($destinations)): ?>
            <p>No destinations found. Try another search.</p>
        <?php endif; ?>

    </div>

</section>


<?php require __DIR__.'/includes/footer.php'; ?>
