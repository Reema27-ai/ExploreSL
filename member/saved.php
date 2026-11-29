
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Explorer';

$pageTitle = 'My Wishlist';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Remove a saved destination
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        die('Invalid request. Please refresh the page and try again.');
    }

    $destinationId = (int) ($_POST['destination_id'] ?? 0);

    if ($destinationId > 0) {
        $removeStmt = $pdo->prepare("
            DELETE FROM saved_destinations
            WHERE user_id = ?
            AND destination_id = ?
        ");

        $removeStmt->execute([$userId, $destinationId]);
    }

    header('Location: saved.php?removed=1');
    exit;
}

// Count saved destinations
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM saved_destinations
    WHERE user_id = ?
");

$countStmt->execute([$userId]);

$wishlistCount = (int) $countStmt->fetchColumn();

// Upcoming airport pickups for sidebar badge
$pickupStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
    AND booking_status IN ('pending', 'confirmed')
    AND arrival_date >= CURDATE()
");

$pickupStmt->execute([$userId]);

$upcomingPickups = (int) $pickupStmt->fetchColumn();

// Retrieve saved destinations
$savedStmt = $pdo->prepare("
    SELECT d.*
    FROM saved_destinations s
    INNER JOIN destinations d
        ON s.destination_id = d.destination_id
    WHERE s.user_id = ?
    ORDER BY s.id DESC
");

$savedStmt->execute([$userId]);

$destinations = $savedStmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../includes/header.php';

?>

<section class="member-dashboard wishlist-page">

    <div class="dashboard-shell">

        <!-- SIDEBAR -->

        <aside class="dashboard-sidebar">

            <a href="../index.php" class="dashboard-sidebar-brand">
                <span class="dashboard-brand-symbol">✦</span>

                <span>
                    <span class="dashboard-brand-name">
                        Explore<span>SL</span>
                    </span>

                    <span class="dashboard-brand-caption">
                        DISCOVER SIERRA LEONE
                    </span>
                </span>
            </a>

            <nav class="dashboard-nav">

                <span class="dashboard-nav-label">MAIN MENU</span>

                <a href="dashboard.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-house"></i>
                    </span>
                    Overview
                </a>

                <a href="airport-pickup.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-car"></i>
                    </span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </span>
                    My Bookings

                    <?php if ($upcomingPickups > 0): ?>
                        <span class="dashboard-nav-count">
                            <?= $upcomingPickups ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="my-trips.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-route"></i>
                    </span>
                    My Trips
                </a>

                <a href="payments.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-wallet"></i>
                    </span>
                    Payments
                </a>

                <span class="dashboard-nav-label">
                    YOUR DISCOVERIES
                </span>

                <a href="saved.php"
                   class="dashboard-nav-link active"
                   aria-current="page">

                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-heart"></i>
                    </span>

                    My Wishlist

                    <span class="dashboard-nav-count">
                        <?= $wishlistCount ?>
                    </span>
                </a>

                <a href="my-events.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-ticket"></i>
                    </span>
                    Event Interests
                </a>

                <a href="../resources.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </span>
                    Travel Guides
                </a>

                <span class="dashboard-nav-label">ACCOUNT</span>

                <a href="profile.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    My Profile
                </a>

                <a href="../auth/logout.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </span>
                    Sign Out
                </a>

            </nav>

        </aside>


        <!-- MAIN CONTENT -->

        <main class="dashboard-main wishlist-main">

            <div class="wishlist-topbar">

                <div>
                    <span class="wishlist-eyebrow">
                        YOUR PERSONAL COLLECTION
                    </span>

                    <h1>My Wishlist<span>.</span></h1>
                </div>

                <a href="../destinations.php" class="wishlist-explore-link">
                    <i class="fa-solid fa-compass"></i>
                    Explore destinations
                </a>

            </div>


            <!-- WISHLIST INTRO -->

            <section class="wishlist-hero">

                <div class="wishlist-hero-content">

                    <span class="wishlist-hero-label">
                        YOUR NEXT ADVENTURE STARTS HERE
                    </span>

                    <h2>
                        Places worth <em>dreaming about.</em>
                    </h2>

                    <p>
                        Keep the places that inspire you close.
                        Your favourite Sierra Leone destinations,
                        all in one beautiful collection.
                    </p>

                    <div class="wishlist-hero-count">
                        <span><?= $wishlistCount ?></span>
                        <span>
                            <?= $wishlistCount === 1
                                ? 'SAVED DESTINATION'
                                : 'SAVED DESTINATIONS' ?>
                        </span>
                    </div>

                </div>

            </section>


            <!-- NOTIFICATION -->

            <?php if (isset($_GET['removed'])): ?>

                <div class="wishlist-notice">
                    <i class="fa-solid fa-circle-check"></i>
                    Destination removed from your wishlist.
                </div>

            <?php endif; ?>


            <!-- DESTINATIONS -->

            <section class="wishlist-collection">

                <div class="wishlist-section-heading">

                    <div>
                        <span class="wishlist-section-eyebrow">
                            YOUR COLLECTION
                        </span>

                        <h2>Saved destinations</h2>
                    </div>

                    <span class="wishlist-total">
                        <?= $wishlistCount ?> saved
                    </span>

                </div>


                <?php if (!empty($destinations)): ?>

                    <div class="wishlist-grid">

                        <?php foreach ($destinations as $destination): ?>

                            <?php
                                $image = trim((string) ($destination['image'] ?? ''));

                                if ($image === '') {
                                    $image = '../assets/images/coast.svg';
                                } elseif (!preg_match('~^https?://~i', $image)) {
                                    $image = '../' . ltrim($image, '/');
                                }
                            ?>

                            <article class="wishlist-card">

                                <a href="../destination-details.php?id=<?= (int) $destination['destination_id'] ?>"
                                   class="wishlist-card-image">

                                    <img
                                        src="<?= e($image) ?>"
                                        alt="<?= e($destination['name']) ?>"
                                        loading="lazy"
                                    >

                                    <span class="wishlist-image-tag">
                                        <i class="fa-solid fa-bookmark"></i>
                                        SAVED
                                    </span>

                                </a>


                                <div class="wishlist-card-content">

                                    <span class="wishlist-location">
                                        <i class="fa-solid fa-location-dot"></i>

                                        <?= e($destination['district'] ?: 'Sierra Leone') ?>
                                    </span>

                                    <h3>
                                        <?= e($destination['name']) ?>
                                    </h3>

                                    <p>
                                        <?= e(mb_strimwidth(
                                            strip_tags($destination['description'] ?? ''),
                                            0,
                                            105,
                                            '...'
                                        )) ?>
                                    </p>


                                    <div class="wishlist-card-actions">

                                        <a href="../destination-details.php?id=<?= (int) $destination['destination_id'] ?>"
                                           class="wishlist-view-link">

                                            Explore place
                                            <i class="fa-solid fa-arrow-right"></i>

                                        </a>


                                        <form method="POST"
                                              action="saved.php"
                                              onsubmit="return confirm('Remove this destination from your wishlist?');">

                                            <input
                                                type="hidden"
                                                name="destination_id"
                                                value="<?= (int) $destination['destination_id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <button type="submit"
                                                    class="wishlist-remove-btn"
                                                    title="Remove from wishlist">

                                                <i class="fa-regular fa-trash-can"></i>

                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>


                <?php else: ?>

                    <!-- EMPTY WISHLIST -->

                    <div class="wishlist-empty">

                        <div class="wishlist-empty-icon">
                            <i class="fa-regular fa-heart"></i>
                        </div>

                        <span class="wishlist-section-eyebrow">
                            YOUR COLLECTION IS WAITING
                        </span>

                        <h2>
                            Your next favourite place is out there.
                        </h2>

                        <p>
                            You haven't saved any destinations yet.
                            Explore Sierra Leone and collect the places
                            you'd love to visit.
                        </p>

                        <a href="../destinations.php"
                           class="wishlist-empty-button">

                            <i class="fa-solid fa-compass"></i>
                            Discover destinations

                        </a>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
