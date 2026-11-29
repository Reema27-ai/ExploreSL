
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Get event categories
$categories = $pdo->query(
    "SELECT * FROM event_categories ORDER BY category_name ASC"
)->fetchAll();

// Get selected category
$selectedCategory = (int)($_GET['category'] ?? 0);

// Get approved upcoming events
$sql = "
    SELECT
        e.*,
        ec.category_name,
        (
            SELECT MIN(ett.ticket_price)
            FROM event_ticket_types ett
            WHERE ett.event_id = e.event_id
              AND ett.is_active = 1
              AND ett.quantity_available > ett.quantity_sold
        ) AS starting_price
    FROM events e
    LEFT JOIN event_categories ec
        ON e.category_id = ec.category_id
    WHERE e.status = 'approved'
      AND e.event_date >= CURDATE()
";

$params = [];

if ($selectedCategory > 0) {
    $sql .= " AND e.category_id = ?";
    $params[] = $selectedCategory;
}

$sql .= " ORDER BY e.event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Get featured event
$featuredSql = "
    SELECT
        e.*,
        ec.category_name,
        (
            SELECT MIN(ett.ticket_price)
            FROM event_ticket_types ett
            WHERE ett.event_id = e.event_id
              AND ett.is_active = 1
              AND ett.quantity_available > ett.quantity_sold
        ) AS starting_price
    FROM events e
    LEFT JOIN event_categories ec
        ON e.category_id = ec.category_id
    WHERE e.status = 'approved'
      AND e.is_featured = 1
      AND e.event_date >= CURDATE()
";

$featuredParams = [];

if ($selectedCategory > 0) {
    $featuredSql .= " AND e.category_id = ?";
    $featuredParams[] = $selectedCategory;
}

$featuredSql .= " ORDER BY e.event_date ASC LIMIT 1";

$featuredStmt = $pdo->prepare($featuredSql);
$featuredStmt->execute($featuredParams);
$featured = $featuredStmt->fetch();

$pageTitle = 'Events';
require __DIR__ . '/includes/header.php';
?>

<!-- EVENTS HERO -->
<section class="events-hero">
    <div class="events-hero-content">
        <span class="eyebrow">EXPLORESL ENTERTAINMENT</span>

        <h1>
            Feel the rhythm.<br>
            Find your <em>moment.</em>
        </h1>

        <p>
            From unforgettable concerts and beach parties
            to art exhibitions and cultural celebrations,
            discover what's happening across Sierra Leone.
        </p>

        <a href="#upcoming-events" class="events-hero-btn">
            Explore upcoming events
        </a>
    </div>
</section>


<!-- BROWSE BY CATEGORY -->
<section class="section events-category-section">

    <div class="events-section-heading">
        <span class="eyebrow blue">FIND YOUR EXPERIENCE</span>
        <h2>Explore by <em>interest.</em></h2>
        <p>Whatever your vibe, there's something happening for you.</p>
    </div>

    <div class="events-category-grid">

        <?php
        $categoryImages = [
            'Music & Concerts' => 'music.jpg',
            'Parties & Nightlife' => 'parties.jpg',
            'Art & Painting Exhibitions' => 'art.jpg',
            'Fashion & Lifestyle' => 'fashion.jpg',
            'Comedy & Theatre' => 'comedy.jpg',
            'Festivals & Celebrations' => 'festivals.jpg',
            'Celebrity Appearances' => 'celebrities.jpg',
            'Brunches & Social Gatherings' => 'brunch.jpg'
        ];

        foreach ($categories as $cat):
            $image = $categoryImages[$cat['category_name']] ?? 'default.jpg';
        ?>

            <a
                href="events.php?category=<?= (int)$cat['category_id'] ?>#upcoming-events"
                class="events-category-card"
                style="background-image: url('assets/images/events/categories/<?= e($image) ?>');"
            >
                <span><?= e($cat['category_name']) ?></span>
            </a>

        <?php endforeach; ?>

    </div>
</section>


<!-- FEATURED EVENT -->
<?php if ($featured): ?>

<section class="section featured-event-section">

    <div class="events-section-heading">
        <span class="eyebrow blue">DON'T MISS THIS</span>
        <h2>In the <em>spotlight.</em></h2>
    </div>

    <div class="featured-event-card">

        <?php if (!empty($featured['poster'])): ?>
            <img
                src="<?= e($featured['poster']) ?>"
                alt="<?= e($featured['title']) ?>"
            >
        <?php else: ?>
            <div class="event-image-placeholder">
                EXPLORESL FEATURED EVENT
            </div>
        <?php endif; ?>

        <div class="featured-event-info">

            <span class="eyebrow blue">
                <?= e($featured['category_name'] ?? 'Entertainment') ?>
            </span>

            <h2><?= e($featured['title']) ?></h2>

            <p><?= e($featured['description']) ?></p>

            <p>
                <?= e(date('d M Y', strtotime($featured['event_date']))) ?>
                · <?= e($featured['location']) ?>
            </p>

            <span class="event-price">
                <?php if ($featured['starting_price'] === null): ?>
                    Tickets unavailable
                <?php else: ?>
                    Tickets from NLe
                    <?= number_format((float)$featured['starting_price'], 2) ?>
                <?php endif; ?>
            </span>

            <a href="event-details.php?id=<?= (int)$featured['event_id'] ?>"
   class="events-hero-btn">
    View event & get tickets →
</a>

        </div>
    </div>

</section>

<?php endif; ?>


<!-- UPCOMING EVENTS -->
<section class="section events-list-section" id="upcoming-events">

    <div class="events-section-heading">
        <span class="eyebrow blue">SAVE THE DATE</span>
        <h2>What's <em>coming up.</em></h2>
        <p>Find your next unforgettable experience.</p>
    </div>

    <!-- CATEGORY FILTERS -->
    <div class="events-filter">

        <a
            href="events.php#upcoming-events"
            class="<?= $selectedCategory === 0 ? 'active' : '' ?>"
        >
            All events
        </a>

        <?php foreach ($categories as $cat): ?>

            <a
                href="events.php?category=<?= (int)$cat['category_id'] ?>#upcoming-events"
                class="<?= $selectedCategory === (int)$cat['category_id'] ? 'active' : '' ?>"
            >
                <?= e($cat['category_name']) ?>
            </a>

        <?php endforeach; ?>

    </div>


    <!-- EVENT CARDS -->
    <?php if ($events): ?>

        <div class="events-card-grid">

            <?php foreach ($events as $ev): ?>

                <article class="event-card">

                    <div class="event-card-image">

                        <?php if (!empty($ev['poster'])): ?>

                            <img
                                src="<?= e($ev['poster']) ?>"
                                alt="<?= e($ev['title']) ?>"
                            >

                        <?php else: ?>

                            <div class="event-image-placeholder">
                                EXPLORESL EVENTS
                            </div>

                        <?php endif; ?>

                        <span class="event-category-label">
                            <?= e($ev['category_name'] ?? 'Entertainment') ?>
                        </span>

                    </div>

                    <div class="event-card-content">

                        <span class="event-date">
                            <?= e(date('d M Y', strtotime($ev['event_date']))) ?>
                        </span>

                        <h3><?= e($ev['title']) ?></h3>

                        <p><?= e($ev['location']) ?></p>

                        <p class="event-description">
                            <?= e($ev['description']) ?>
                        </p>

                        <div class="event-card-bottom">

                            <span>
                                <?php if ($ev['starting_price'] === null): ?>
                                    Tickets unavailable
                                <?php else: ?>
                                    From NLe
                                    <?= number_format((float)$ev['starting_price'], 2) ?>
                                <?php endif; ?>
                            </span>

                            <a href="event-details.php?id=<?= (int)$ev['event_id'] ?>">
                                View event & tickets →
                            </a>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="events-empty">
            <h3>Something exciting is on its way.</h3>

            <p>
                No upcoming events have been published in this category yet.
                Check back soon!
            </p>

            <?php if ($selectedCategory > 0): ?>
                <a href="events.php#upcoming-events">
                    Browse all events
                </a>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</section>


<!-- DETTY DECEMBER -->
<section class="detty-december-section">

    <div class="detty-december-content">

        <span class="eyebrow">THE FESTIVE SEASON</span>

        <h2>
            December is <em>calling.</em>
        </h2>

        <p>
            Concerts, beach parties, celebrity appearances,
            brunches and unforgettable celebrations.
            Experience the festive season in Sierra Leone.
        </p>

        <a href="#upcoming-events">Discover events</a>

    </div>

</section>


<!-- HOST AN EVENT -->
<section class="section host-event-section">

    <span class="eyebrow blue">ARE YOU AN ORGANIZER?</span>

    <h2>Make your event <em>part of the experience.</em></h2>

    <p>
        Share your upcoming event with people discovering
        entertainment and experiences across Sierra Leone.
    </p>

    <a href="member/submit-event.php">
        Submit your event
    </a>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
