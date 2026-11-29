
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Explorer';

$pageTitle = 'My Trips';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$successMessage = $_SESSION['trip_message'] ?? '';
unset($_SESSION['trip_message']);

$formMode = 'create';
$editingTrip = null;

$formValues = [
    'trip_name' => '',
    'start_date' => '',
    'end_date' => '',
    'notes' => ''
];


// ========================================
// DELETE A TRIP
// ========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'delete'
) {

    $token = $_POST['csrf_token'] ?? '';
    $tripId = (int) ($_POST['trip_id'] ?? 0);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $_SESSION['trip_error'] = 'Invalid request. Please refresh the page.';

    } elseif ($tripId <= 0) {

        $_SESSION['trip_error'] = 'Invalid trip selected.';

    } else {

        $deleteStmt = $pdo->prepare("
            DELETE FROM member_trips
            WHERE trip_id = ?
            AND user_id = ?
        ");

        $deleteStmt->execute([$tripId, $userId]);

        if ($deleteStmt->rowCount() > 0) {
            $_SESSION['trip_message'] = 'Your trip has been deleted successfully!';
        } else {
            $_SESSION['trip_error'] = 'Trip not found or you do not have permission to delete it.';
        }
    }

    header('Location: my-trips.php');
    exit;
}


// Display deletion errors
if (!empty($_SESSION['trip_error'])) {
    $errorMessage = $_SESSION['trip_error'];
    unset($_SESSION['trip_error']);
}


// ========================================
// LOAD A TRIP FOR EDITING
// ========================================

$editId = (int) ($_GET['edit'] ?? 0);

if ($editId > 0) {

    $editStmt = $pdo->prepare("
        SELECT *
        FROM member_trips
        WHERE trip_id = ?
        AND user_id = ?
        LIMIT 1
    ");

    $editStmt->execute([$editId, $userId]);
    $editingTrip = $editStmt->fetch(PDO::FETCH_ASSOC);

    if ($editingTrip) {

        $formMode = 'edit';

        $formValues = [
            'trip_name' => $editingTrip['trip_name'],
            'start_date' => $editingTrip['start_date'] ?? '',
            'end_date' => $editingTrip['end_date'] ?? '',
            'notes' => $editingTrip['notes'] ?? ''
        ];

    } else {

        $errorMessage = 'That trip could not be found.';
    }
}


// ========================================
// CREATE OR EDIT A TRIP
// ========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') !== 'delete'
) {

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? 'create';
    $postedTripId = (int) ($_POST['trip_id'] ?? 0);

    $formValues = [
        'trip_name' => trim($_POST['trip_name'] ?? ''),
        'start_date' => trim($_POST['start_date'] ?? ''),
        'end_date' => trim($_POST['end_date'] ?? ''),
        'notes' => trim($_POST['notes'] ?? '')
    ];

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $errorMessage = 'Invalid request. Please refresh the page.';

    } elseif (!in_array($action, ['create', 'edit'], true)) {

        $errorMessage = 'Invalid trip action.';

    } else {

        if ($action === 'edit') {

            $ownerStmt = $pdo->prepare("
                SELECT *
                FROM member_trips
                WHERE trip_id = ?
                AND user_id = ?
                LIMIT 1
            ");

            $ownerStmt->execute([$postedTripId, $userId]);
            $editingTrip = $ownerStmt->fetch(PDO::FETCH_ASSOC);

            if (!$editingTrip) {
                $errorMessage = 'You cannot edit this trip because it was not found.';
            } else {
                $formMode = 'edit';
            }

        } else {
            $formMode = 'create';
        }

        $tripName = $formValues['trip_name'];
        $startDate = $formValues['start_date'];
        $endDate = $formValues['end_date'];
        $notes = $formValues['notes'];

        $validStart = true;
        $validEnd = true;

        if ($startDate !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $startDate);
            $validStart = $date && $date->format('Y-m-d') === $startDate;
        }

        if ($endDate !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $endDate);
            $validEnd = $date && $date->format('Y-m-d') === $endDate;
        }

        if ($errorMessage === '') {

            if ($tripName === '') {
                $errorMessage = 'Please give your trip a name.';

            } elseif (strlen($tripName) > 180) {
                $errorMessage = 'Your trip name is too long.';

            } elseif (!$validStart || !$validEnd) {
                $errorMessage = 'Please enter valid travel dates.';

            } elseif (
                $startDate !== '' &&
                $endDate !== '' &&
                $endDate < $startDate
            ) {
                $errorMessage = 'Your departure date cannot be before your arrival date.';

            } elseif (strlen($notes) > 10000) {
                $errorMessage = 'Your travel notes are too long.';
            }
        }

        if ($errorMessage === '') {

            if ($action === 'edit') {

                $updateStmt = $pdo->prepare("
                    UPDATE member_trips
                    SET trip_name = ?,
                        start_date = ?,
                        end_date = ?,
                        notes = ?
                    WHERE trip_id = ?
                    AND user_id = ?
                ");

                $updateStmt->execute([
                    $tripName,
                    $startDate !== '' ? $startDate : null,
                    $endDate !== '' ? $endDate : null,
                    $notes !== '' ? $notes : null,
                    $postedTripId,
                    $userId
                ]);

                $_SESSION['trip_message'] = 'Your trip has been updated successfully!';

            } else {

                $createStmt = $pdo->prepare("
                    INSERT INTO member_trips
                        (user_id, trip_name, start_date, end_date, notes)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $createStmt->execute([
                    $userId,
                    $tripName,
                    $startDate !== '' ? $startDate : null,
                    $endDate !== '' ? $endDate : null,
                    $notes !== '' ? $notes : null
                ]);

                $_SESSION['trip_message'] = 'Your new trip has been created successfully!';
            }

            header('Location: my-trips.php');
            exit;
        }
    }
}


// ========================================
// GET MEMBER'S TRIPS + SAVED DESTINATIONS
// ========================================

$tripStmt = $pdo->prepare("
    SELECT
        mt.*,

        (
            SELECT COUNT(*)
            FROM trip_destinations td
            WHERE td.trip_id = mt.trip_id
        ) AS destination_count,

        (
            SELECT GROUP_CONCAT(
                d.name
                ORDER BY td.added_at ASC
                SEPARATOR ', '
            )
            FROM trip_destinations td
            INNER JOIN destinations d
                ON td.destination_id = d.destination_id
            WHERE td.trip_id = mt.trip_id
        ) AS destination_names

    FROM member_trips mt

    WHERE mt.user_id = ?

    ORDER BY
        CASE mt.trip_status
            WHEN 'ongoing' THEN 1
            WHEN 'planned' THEN 2
            WHEN 'completed' THEN 3
            WHEN 'cancelled' THEN 4
        END,
        mt.start_date ASC,
        mt.created_at DESC
");

$tripStmt->execute([$userId]);
$trips = $tripStmt->fetchAll(PDO::FETCH_ASSOC);

$tripCount = count($trips);


// Upcoming airport pickups for sidebar
$pickupStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
    AND booking_status IN ('pending', 'confirmed')
    AND arrival_date >= CURDATE()
");

$pickupStmt->execute([$userId]);
$upcomingPickups = (int) $pickupStmt->fetchColumn();

require __DIR__ . '/../includes/header.php';

?>

<section class="member-dashboard trips-page">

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

                <span class="dashboard-nav-label">
                    YOUR DISCOVERIES
                </span>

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

        <main class="dashboard-main trips-main">

            <div class="trips-topbar">

                <div>
                    <span class="trips-eyebrow">
                        YOUR PERSONAL TRAVEL PLANNER
                    </span>

                    <h1>My Trips<span>.</span></h1>
                </div>

                <a href="../destinations.php" class="trips-explore-link">
                    <i class="fa-solid fa-compass"></i>
                    Discover destinations
                </a>

            </div>


            <!-- INTRODUCTION -->

            <section class="trips-hero">

                <div class="trips-hero-content">

                    <span class="trips-hero-label">
                        EVERY JOURNEY BEGINS WITH A PLAN
                    </span>

                    <h2>
                        Your next adventure,
                        <em>beautifully organised.</em>
                    </h2>

                    <p>
                        Create your travel plans, organise your dates
                        and bring your Sierra Leone adventures together
                        in one place.
                    </p>

                    <div class="trips-hero-count">
                        <span><?= $tripCount ?></span>
                        <span>
                            <?= $tripCount === 1
                                ? 'TRIP CREATED'
                                : 'TRIPS CREATED' ?>
                        </span>
                    </div>

                </div>

            </section>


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


            <!-- CREATE OR EDIT TRIP -->

            <section class="trips-create-section" id="trip-form">

                <div class="trips-section-heading">
                    <div>
                        <span class="trips-section-eyebrow">
                            <?= $formMode === 'edit' ? 'UPDATE YOUR PLANS' : 'START PLANNING' ?>
                        </span>

                        <h2>
                            <?= $formMode === 'edit' ? 'Edit your trip' : 'Create a new trip' ?>
                        </h2>
                    </div>
                </div>

                <form method="POST"
                      action="my-trips.php<?= $formMode === 'edit' && $editingTrip ? '?edit=' . (int)$editingTrip['trip_id'] : '' ?>"
                      class="trips-create-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= e($formMode) ?>"
                    >

                    <?php if ($formMode === 'edit' && $editingTrip): ?>
                        <input
                            type="hidden"
                            name="trip_id"
                            value="<?= (int)$editingTrip['trip_id'] ?>"
                        >
                    <?php endif; ?>

                    <div class="trips-form-group trips-form-full">
                        <label for="trip_name">Give your trip a name</label>

                        <input
                            type="text"
                            id="trip_name"
                            name="trip_name"
                            maxlength="180"
                            placeholder="e.g. My December Freetown Getaway"
                            value="<?= e($formValues['trip_name']) ?>"
                            required
                        >
                    </div>

                    <div class="trips-form-group">
                        <label for="start_date">Arrival date</label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?= e($formValues['start_date']) ?>"
                        >
                    </div>

                    <div class="trips-form-group">
                        <label for="end_date">Departure date</label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?= e($formValues['end_date']) ?>"
                        >
                    </div>

                    <div class="trips-form-group trips-form-full">
                        <label for="notes">Travel notes <span>(optional)</span></label>

                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            placeholder="What would you like to do during this trip?"
                        ><?= e($formValues['notes']) ?></textarea>
                    </div>

                    <div class="trips-form-full trips-form-actions">

                        <button type="submit" class="trips-create-button">
                            <i class="fa-solid <?= $formMode === 'edit' ? 'fa-floppy-disk' : 'fa-plus' ?>"></i>
                            <?= $formMode === 'edit' ? 'Save trip changes' : 'Create my trip' ?>
                        </button>

                        <?php if ($formMode === 'edit'): ?>
                            <a href="my-trips.php" class="trips-cancel-edit">
                                Cancel editing
                            </a>
                        <?php endif; ?>

                    </div>

                </form>

            </section>


            <!-- TRIP COLLECTION -->

            <section class="trips-collection">

                <div class="trips-section-heading">
                    <div>
                        <span class="trips-section-eyebrow">
                            YOUR JOURNEYS
                        </span>

                        <h2>Your travel plans</h2>
                    </div>

                    <span class="trips-total">
                        <?= $tripCount ?> total
                    </span>
                </div>


                <?php if (!empty($trips)): ?>

                    <div class="trips-list">

                        <?php foreach ($trips as $trip): ?>

                            <?php
                                $statusLabels = [
                                    'planned' => 'Planned',
                                    'ongoing' => 'Ongoing',
                                    'completed' => 'Completed',
                                    'cancelled' => 'Cancelled'
                                ];

                                $status = $trip['trip_status'];
                                $destinationCount = (int) $trip['destination_count'];
                            ?>

                            <article class="trip-card">

                                <div class="trip-card-icon">
                                    <i class="fa-solid fa-suitcase-rolling"></i>
                                </div>

                                <div class="trip-card-content">

                                    <span class="trip-card-status status-<?= e($status) ?>">
                                        <?= e($statusLabels[$status] ?? 'Planned') ?>
                                    </span>

                                    <h3><?= e($trip['trip_name']) ?></h3>

                                    <div class="trip-card-dates">

                                        <span>
                                            <i class="fa-regular fa-calendar"></i>

                                            <?php if ($trip['start_date']): ?>
                                                <?= date('M j, Y', strtotime($trip['start_date'])) ?>
                                            <?php else: ?>
                                                Date not set
                                            <?php endif; ?>
                                        </span>

                                        <span class="trip-date-separator">→</span>

                                        <span>
                                            <?php if ($trip['end_date']): ?>
                                                <?= date('M j, Y', strtotime($trip['end_date'])) ?>
                                            <?php else: ?>
                                                Departure not set
                                            <?php endif; ?>
                                        </span>

                                    </div>


                                    <!-- SAVED DESTINATIONS -->

                                    <div class="trip-card-destinations">

                                        <div class="trip-card-destination-heading">

                                            <i class="fa-solid fa-location-dot"></i>

                                            <strong>
                                                <?= $destinationCount ?>
                                                <?= $destinationCount === 1 ? 'destination' : 'destinations' ?>
                                            </strong>

                                        </div>

                                        <?php if ($destinationCount > 0): ?>

                                            <p>
                                                <?= e($trip['destination_names'] ?? '') ?>
                                            </p>

                                        <?php else: ?>

                                            <p class="trip-card-no-destinations">
                                                No destinations added yet.
                                            </p>

                                        <?php endif; ?>

                                    </div>


                                    <?php if (!empty($trip['notes'])): ?>

                                        <p class="trip-card-notes">
                                            <?= e($trip['notes']) ?>
                                        </p>

                                    <?php endif; ?>


                                    <!-- TRIP ACTIONS -->

                                    <div class="trip-card-actions">

                                        <a
                                            href="trip-details.php?id=<?= (int)$trip['trip_id'] ?>"
                                            class="trip-view-link"
                                        >
                                            <i class="fa-solid fa-map-location-dot"></i>
                                            View Trip
                                        </a>

                                        <a
                                            href="my-trips.php?edit=<?= (int)$trip['trip_id'] ?>#trip-form"
                                            class="trip-edit-link"
                                        >
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            Edit trip
                                        </a>

                                        <form
                                            method="POST"
                                            action="my-trips.php"
                                            class="trip-delete-form"
                                            onsubmit="return confirm('Are you sure you want to delete this trip? This action cannot be undone.');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="trip_id"
                                                value="<?= (int)$trip['trip_id'] ?>"
                                            >

                                            <button type="submit" class="trip-delete-button">
                                                <i class="fa-solid fa-trash-can"></i>
                                                Delete trip
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="trips-empty">

                        <div class="trips-empty-icon">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>

                        <span class="trips-section-eyebrow">
                            YOUR NEXT JOURNEY AWAITS
                        </span>

                        <h2>You haven't planned a trip yet.</h2>

                        <p>
                            Start with a name and your travel dates.
                            You can organise destinations and other
                            travel arrangements as your plans grow.
                        </p>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
