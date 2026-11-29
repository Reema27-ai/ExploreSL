
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Explorer';

$pageTitle = 'Trip Details';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$tripId = (int) ($_GET['id'] ?? 0);

if ($tripId <= 0) {
    header('Location: my-trips.php');
    exit;
}

// ========================================
// GET TRIP AND VERIFY OWNERSHIP
// ========================================

$tripStmt = $pdo->prepare("
    SELECT *
    FROM member_trips
    WHERE trip_id = ?
    AND user_id = ?
    LIMIT 1
");

$tripStmt->execute([$tripId, $userId]);
$trip = $tripStmt->fetch(PDO::FETCH_ASSOC);

if (!$trip) {
    header('Location: my-trips.php');
    exit;
}

$errorMessage = '';

// ========================================
// ADD OR REMOVE DESTINATIONS
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, $submittedToken)) {

        $errorMessage = 'Your session has expired. Please refresh and try again.';

    } else {

        $action = $_POST['action'] ?? '';
        $destinationId = (int) ($_POST['destination_id'] ?? 0);

        if ($destinationId <= 0) {

            $errorMessage = 'Please select a valid destination.';

        } elseif ($action === 'add_destination') {

            $checkStmt = $pdo->prepare("
                SELECT destination_id
                FROM destinations
                WHERE destination_id = ?
                LIMIT 1
            ");

            $checkStmt->execute([$destinationId]);

            if (!$checkStmt->fetchColumn()) {

                $errorMessage = 'That destination could not be found.';

            } else {

                $existingStmt = $pdo->prepare("
                    SELECT id
                    FROM trip_destinations
                    WHERE trip_id = ?
                    AND destination_id = ?
                    LIMIT 1
                ");

                $existingStmt->execute([$tripId, $destinationId]);

                if ($existingStmt->fetchColumn()) {

                    $errorMessage = 'This destination is already in your trip.';

                } else {

                    $insertStmt = $pdo->prepare("
                        INSERT INTO trip_destinations
                            (trip_id, destination_id)
                        VALUES (?, ?)
                    ");

                    $insertStmt->execute([$tripId, $destinationId]);

                    header('Location: trip-details.php?id=' . $tripId . '&added=1');
                    exit;
                }
            }

        } elseif ($action === 'remove_destination') {

            $removeStmt = $pdo->prepare("
                DELETE FROM trip_destinations
                WHERE trip_id = ?
                AND destination_id = ?
            ");

            $removeStmt->execute([$tripId, $destinationId]);

            header('Location: trip-details.php?id=' . $tripId . '&removed=1');
            exit;

        } else {

            $errorMessage = 'Invalid action.';
        }
    }
}

// ========================================
// SUCCESS MESSAGES
// ========================================

$successMessage = '';

if (isset($_GET['added'])) {
    $successMessage = 'Destination added to your trip successfully!';
}

if (isset($_GET['removed'])) {
    $successMessage = 'Destination removed from your trip.';
}

// ========================================
// GET AVAILABLE DESTINATIONS
// ========================================

$allDestinationsStmt = $pdo->query("
    SELECT destination_id, name, district
    FROM destinations
    ORDER BY name ASC
");

$allDestinations = $allDestinationsStmt->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// GET DESTINATIONS IN THIS TRIP
// ========================================

$tripDestinationsStmt = $pdo->prepare("
    SELECT
        d.destination_id,
        d.name,
        d.district,
        d.description,
        d.image,
        td.added_at
    FROM trip_destinations td
    INNER JOIN destinations d
        ON td.destination_id = d.destination_id
    WHERE td.trip_id = ?
    ORDER BY td.added_at DESC
");

$tripDestinationsStmt->execute([$tripId]);

$tripDestinations = $tripDestinationsStmt->fetchAll(PDO::FETCH_ASSOC);

$destinationCount = count($tripDestinations);

// ========================================
// IMAGE PATH
// ========================================

function trip_destination_image($image)
{
    if (empty($image)) {
        return '../assets/images/coast.svg';
    }

    if (preg_match('/^https?:\/\//i', $image)) {
        return $image;
    }

    return '../' . ltrim($image, '/');
}

// ========================================
// HEADER
// ========================================

require __DIR__ . '/../includes/header.php';

?>

<section class="member-dashboard trip-details-page">

    <div class="dashboard-shell">

        <!-- =================================
             SIDEBAR
        ================================== -->

        <aside class="dashboard-sidebar">

            <a href="dashboard.php" class="dashboard-sidebar-brand">

                <span class="dashboard-brand-symbol">✦</span>

                <span>
                    <span class="dashboard-brand-name">
                        Explore<span>SL</span>
                    </span>

                    <small class="dashboard-brand-caption">
                        YOUR TRAVEL COMPANION
                    </small>
                </span>

            </a>

            <p class="dashboard-sidebar-label">
                MAIN MENU
            </p>

            <nav class="dashboard-nav">

                <a href="dashboard.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-house"></i>
                    </span>
                    Overview
                </a>

            </nav>

            <p class="dashboard-sidebar-label">
                TRAVEL MANAGEMENT
            </p>

            <nav class="dashboard-nav">

                <a href="airport-pickup.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-plane"></i>
                    </span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </span>
                    My Bookings
                </a>

                <a href="my-trips.php"
                   class="dashboard-nav-link active"
                   aria-current="page">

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

            </nav>

            <p class="dashboard-sidebar-label">
                YOUR DISCOVERIES
            </p>

            <nav class="dashboard-nav">

                <a href="saved.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <i class="fa-solid fa-heart"></i>
                    </span>
                    My Wishlist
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

            </nav>

            <p class="dashboard-sidebar-label">
                ACCOUNT
            </p>

            <nav class="dashboard-nav">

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


        <!-- =================================
             MAIN CONTENT
        ================================== -->

        <div class="dashboard-main">

            <!-- TOP BAR -->

            <div class="dashboard-topbar">

                <div>
                    <span class="dashboard-breadcrumb">
                        EXPLORESL / MY TRIPS / TRIP DETAILS
                    </span>
                </div>

                <div class="dashboard-topbar-actions">

                    <a href="profile.php" class="dashboard-profile-link">

                        <span class="dashboard-profile-avatar">
                            <?= e(strtoupper(substr($userName, 0, 1))) ?>
                        </span>

                        <span class="dashboard-profile-name">
                            <?= e($userName) ?>
                        </span>

                    </a>

                </div>

            </div>


            <!-- BACK LINK -->

            <div class="trip-details-back">
                <a href="my-trips.php">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to My Trips
                </a>
            </div>


            <!-- TRIP INTRODUCTION -->

            <section class="trip-details-hero">

                <span class="dashboard-eyebrow">
                    YOUR PERSONAL TRAVEL COLLECTION
                </span>

                <h1>
                    <?= e($trip['trip_name']) ?><span>.</span>
                </h1>

                <p>
                    Your journey, your plans and all the places
                    you hope to discover along the way.
                </p>

                <div class="trip-details-overview">

                    <div>
                        <i class="fa-regular fa-calendar"></i>

                        <span>ARRIVAL</span>

                        <strong>
                            <?= !empty($trip['start_date'])
                                ? date('M j, Y', strtotime($trip['start_date']))
                                : 'Not set' ?>
                        </strong>
                    </div>

                    <div>
                        <i class="fa-regular fa-calendar-check"></i>

                        <span>DEPARTURE</span>

                        <strong>
                            <?= !empty($trip['end_date'])
                                ? date('M j, Y', strtotime($trip['end_date']))
                                : 'Not set' ?>
                        </strong>
                    </div>

                    <div>
                        <i class="fa-solid fa-location-dot"></i>

                        <span>DESTINATIONS</span>

                        <strong><?= $destinationCount ?> places</strong>
                    </div>

                    <div>
                        <i class="fa-solid fa-circle-info"></i>

                        <span>TRIP STATUS</span>

                        <strong><?= e(ucfirst($trip['trip_status'])) ?></strong>
                    </div>

                </div>

            </section>


            <!-- NOTIFICATIONS -->

            <?php if ($successMessage): ?>

                <div class="trips-notice">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= e($successMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ($errorMessage): ?>

                <div class="trips-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($errorMessage) ?>
                </div>

            <?php endif; ?>


            <!-- TRAVEL NOTES -->

            <?php if (!empty($trip['notes'])): ?>

                <section class="trip-details-notes">

                    <span class="dashboard-eyebrow">
                        YOUR TRAVEL NOTES
                    </span>

                    <h2>A few things to remember.</h2>

                    <p><?= nl2br(e($trip['notes'])) ?></p>

                </section>

            <?php endif; ?>


            <!-- ADD DESTINATIONS -->

            <section class="trip-details-add-section">

                <div class="dashboard-section-heading">

                    <div>
                        <span class="dashboard-eyebrow">
                            BUILD YOUR ITINERARY
                        </span>

                        <h2>Add destinations.</h2>

                        <p>
                            Choose the places you want to visit during this trip.
                        </p>
                    </div>

                </div>

                <form method="POST" class="trip-details-add-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($csrfToken) ?>">

                    <input type="hidden"
                           name="action"
                           value="add_destination">

                    <select name="destination_id" required>

                        <option value="">
                            Select a destination
                        </option>

                        <?php foreach ($allDestinations as $destination): ?>

                            <option value="<?= (int) $destination['destination_id'] ?>">

                                <?= e($destination['name']) ?>

                                <?= !empty($destination['district'])
                                    ? ' — ' . e($destination['district'])
                                    : '' ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button type="submit">
                        <i class="fa-solid fa-plus"></i>
                        Add to my trip
                    </button>

                </form>

            </section>


            <!-- DESTINATION COLLECTION -->

            <section class="trip-details-places">

                <div class="dashboard-section-heading">

                    <div>
                        <span class="dashboard-eyebrow">
                            THE PLACES YOU'VE CHOSEN
                        </span>

                        <h2>Your destinations.</h2>

                        <p>
                            All the places you've added to this journey.
                        </p>
                    </div>

                    <span class="trip-details-place-count">
                        <?= $destinationCount ?>
                        <?= $destinationCount === 1 ? 'PLACE' : 'PLACES' ?>
                    </span>

                </div>


                <?php if (!empty($tripDestinations)): ?>

                    <div class="trip-details-grid">

                        <?php foreach ($tripDestinations as $destination): ?>

                            <article class="trip-details-card">

                                <div class="trip-details-image">

                                    <img
                                        src="<?= e(trip_destination_image($destination['image'])) ?>"
                                        alt="<?= e($destination['name']) ?>"
                                    >

                                </div>

                                <div class="trip-details-card-content">

                                    <?php if (!empty($destination['district'])): ?>

                                        <span class="trip-details-district">
                                            <?= e($destination['district']) ?>
                                        </span>

                                    <?php endif; ?>

                                    <h3>
                                        <?= e($destination['name']) ?>
                                    </h3>

                                    <p>
                                        <?= e(mb_strimwidth(
                                            strip_tags($destination['description'] ?? ''),
                                            0,
                                            125,
                                            '...'
                                        )) ?>
                                    </p>

                                    <div class="trip-details-card-actions">

                                        <a href="../destination-details.php?id=<?= (int) $destination['destination_id'] ?>">
                                            Explore place
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>

                                        <form method="POST"
                                              onsubmit="return confirm('Remove this destination from your trip?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($csrfToken) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="remove_destination">

                                            <input type="hidden"
                                                   name="destination_id"
                                                   value="<?= (int) $destination['destination_id'] ?>">

                                            <button type="submit">
                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="dashboard-empty-bookings">

                        <span class="dashboard-empty-icon">✦</span>

                        <h3>Your itinerary is waiting.</h3>

                        <p>
                            You haven't added any destinations to this trip yet.
                            Choose your first destination above to start planning.
                        </p>

                        <a href="../destinations.php">
                            Discover Sierra Leone ↗
                        </a>

                    </div>

                <?php endif; ?>

            </section>


            <!-- BOTTOM NAVIGATION -->

            <div class="trip-details-bottom-link">

                <a href="my-trips.php">
                    <i class="fa-solid fa-arrow-left"></i>
                    Return to all my trips
                </a>

            </div>

        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
