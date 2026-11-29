
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$pageTitle = 'My Bookings';

// Upcoming airport pickups
$pickupCountStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
    AND booking_status IN ('pending', 'confirmed')
    AND arrival_date >= CURDATE()
");
$pickupCountStmt->execute([$userId]);
$upcomingPickups = (int) $pickupCountStmt->fetchColumn();

// Airport pickup bookings
$pickupStmt = $pdo->prepare("
    SELECT *
    FROM airport_pickup_bookings
    WHERE user_id = ?
    ORDER BY arrival_date DESC, arrival_time DESC
");
$pickupStmt->execute([$userId]);
$pickupBookings = $pickupStmt->fetchAll(PDO::FETCH_ASSOC);

// Event reservations
$eventStmt = $pdo->prepare("
    SELECT
    r.*,
    e.title,
    e.event_date,
    e.location,
    e.poster
    FROM event_registrations r
    INNER JOIN events e ON r.event_id = e.event_id
    WHERE r.user_id = ?
    ORDER BY e.event_date DESC
");
$eventStmt->execute([$userId]);
$eventBookings = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

// Status styling
function exploreslBookingStatusClass($status) {
    return match (strtolower($status ?? 'pending')) {
        'confirmed' => 'confirmed',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
        default => 'pending'
    };
}

function exploreslPaymentStatusClass($status) {
    return match (strtolower($status ?? 'unpaid')) {
        'paid' => 'paid',
        'refunded' => 'refunded',
        'failed' => 'failed',
        default => 'unpaid'
    };
}

require __DIR__ . '/../includes/header.php';
?>

<section class="member-dashboard">

    <div class="dashboard-shell">

        <!-- SIDEBAR -->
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

            <p class="dashboard-sidebar-label">MAIN MENU</p>

            <nav class="dashboard-nav">
                <a href="dashboard.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▦</span>
                    Overview
                </a>
            </nav>

            <p class="dashboard-sidebar-label">TRAVEL MANAGEMENT</p>

            <nav class="dashboard-nav">

                <a href="airport-pickup.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">✈</span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link active" aria-current="page">
                    <span class="dashboard-nav-icon">▤</span>
                    My Bookings

                    <?php if ($upcomingPickups > 0): ?>
                        <span class="dashboard-nav-count">
                            <?= $upcomingPickups ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="my-trips.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">⌂</span>
                    My Trips
                </a>

                <a href="payments.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▣</span>
                    Payments
                </a>

            </nav>

            <p class="dashboard-sidebar-label">YOUR DISCOVERIES</p>

            <nav class="dashboard-nav">

                <a href="saved.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">♡</span>
                    My Wishlist
                </a>

                <a href="my-events.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▦</span>
                    Event Interests
                </a>

                <a href="../resources.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▤</span>
                    Travel Guides
                </a>

            </nav>

            <p class="dashboard-sidebar-label">ACCOUNT</p>

            <nav class="dashboard-nav">

                <a href="profile.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">♙</span>
                    My Profile
                </a>

                <a href="../auth/logout.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">↪</span>
                    Sign Out
                </a>

            </nav>

        </aside>

        <!-- MAIN CONTENT -->
        <div class="dashboard-main">

            <div class="bookings-page">

                <!-- PAGE INTRO -->
<div class="bookings-heading">
    <div class="bookings-heading-content">
        <span class="pickup-eyebrow">
            YOUR TRAVEL, ALL IN ONE PLACE
        </span>

        <h1>My <em>bookings.</em></h1>

        <p>
            Keep track of your airport transfers and event
            reservations. Your next experience is just around
            the corner.
        </p>
    </div>
</div>

                <!-- BOOKING STATISTICS -->
                <div class="bookings-stats">

                    <div class="bookings-stat-card">
                        <span class="bookings-stat-icon">✈</span>
                        <div>
                            <span class="bookings-stat-number">
                                <?= count($pickupBookings) ?>
                            </span>
                            <span class="bookings-stat-label">
                                Airport Transfers
                            </span>
                        </div>
                    </div>

                    <div class="bookings-stat-card">
                        <span class="bookings-stat-icon">▦</span>
                        <div>
                            <span class="bookings-stat-number">
                                <?= count($eventBookings) ?>
                            </span>
                            <span class="bookings-stat-label">
                                Event Reservations
                            </span>
                        </div>
                    </div>

                    <div class="bookings-stat-card">
                        <span class="bookings-stat-icon">▤</span>
                        <div>
                            <span class="bookings-stat-number">
                                <?= count($pickupBookings) + count($eventBookings) ?>
                            </span>
                            <span class="bookings-stat-label">
                                Total Bookings
                            </span>
                        </div>
                    </div>

                </div>

                <!-- AIRPORT TRANSFERS -->
                <section class="bookings-section">

                    <div class="bookings-section-heading">
                        <div>
                            <span class="pickup-eyebrow">YOUR ARRIVALS</span>
                            <h2>Airport transfers</h2>
                            <p>Your scheduled airport pickup arrangements.</p>
                        </div>

                        <a href="airport-pickup.php" class="bookings-new-link">
                            + Arrange a pickup
                        </a>
                    </div>

                    <?php if (!empty($pickupBookings)): ?>

                        <div class="bookings-list">

                            <?php foreach ($pickupBookings as $booking): ?>

                                <article class="booking-card">

                                    <div class="booking-card-top">

                                        <div class="booking-card-type">
                                            <span class="booking-type-icon">✈</span>

                                            <div>
                                                <span class="booking-reference">
                                                    <?= e($booking['booking_reference']) ?>
                                                </span>

                                                <h3>
                                                    <?= e($booking['destination_name']) ?>
                                                </h3>
                                            </div>
                                        </div>

                                        <span class="booking-status <?= exploreslBookingStatusClass($booking['booking_status']) ?>">
                                            <?= e(ucfirst($booking['booking_status'])) ?>
                                        </span>

                                    </div>

                                    <div class="booking-card-details">

                                        <div>
                                            <span class="booking-detail-label">Arrival date</span>
                                            <strong>
                                                <?= date('d M Y', strtotime($booking['arrival_date'])) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Arrival time</span>
                                            <strong>
                                                <?= date('h:i A', strtotime($booking['arrival_time'])) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Flight</span>
                                            <strong>
                                                <?= e($booking['airline']) ?>
                                                <?= e($booking['flight_number']) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Vehicle</span>
                                            <strong>
                                                <?= e($booking['vehicle_type']) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Passengers</span>
                                            <strong>
                                                <?= (int) $booking['passenger_count'] ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Destination type</span>
                                            <strong>
                                                <?= e($booking['destination_type']) ?>
                                            </strong>
                                        </div>

                                    </div>

                                    <div class="booking-card-bottom">

                                        <div>
                                            <span class="booking-detail-label">Transfer price</span>
                                            <strong class="booking-price">
                                                NLe <?= number_format((float) $booking['total_amount'], 2) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Payment</span>
                                            <span class="payment-status <?= exploreslPaymentStatusClass($booking['payment_status']) ?>">
                                                <?= e(ucfirst($booking['payment_status'])) ?>
                                            </span>
                                        </div>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="bookings-empty">
                            <span>✈</span>
                            <h3>No airport transfers yet</h3>
                            <p>
                                Planning a visit to Sierra Leone?
                                Arrange your airport pickup before you arrive.
                            </p>
                            <a href="airport-pickup.php">
                                Arrange airport pickup →
                            </a>
                        </div>

                    <?php endif; ?>

                </section>

                <!-- EVENT RESERVATIONS -->
                <section class="bookings-section">

                    <div class="bookings-section-heading">
                        <div>
                            <span class="pickup-eyebrow">YOUR EXPERIENCES</span>
                            <h2>Event reservations</h2>
                            <p>Your registered events and ticket reservations.</p>
                        </div>

                        <a href="../events.php" class="bookings-new-link">
                            Explore events →
                        </a>
                    </div>

                    <?php if (!empty($eventBookings)): ?>

                        <div class="bookings-list">

                            <?php foreach ($eventBookings as $booking): ?>

                                <article class="booking-card">

                                    <div class="booking-card-top">

                                        <div class="booking-card-type">
                                           <span class="booking-type-icon booking-event-image">
    <?php
    $poster = trim($booking['poster'] ?? '');

    if ($poster !== ''):
        $posterUrl = preg_match('~^(https?://|/)~i', $poster)
            ? $poster
            : '../' . ltrim($poster, '/');
    ?>
        <img src="<?= e($posterUrl) ?>" alt="<?= e($booking['title']) ?>">
    <?php else: ?>
        ▦
    <?php endif; ?>
</span>

                                            <div>
                                                <span class="booking-reference">
                                                    <?= e($booking['booking_reference'] ?? 'Event reservation') ?>
                                                </span>

                                                <h3>
                                                    <?= e($booking['title']) ?>
                                                </h3>
                                            </div>
                                        </div>

                                        <span class="booking-status <?= exploreslBookingStatusClass($booking['booking_status'] ?? 'pending') ?>">
                                            <?= e(ucfirst($booking['booking_status'] ?? 'pending')) ?>
                                        </span>

                                    </div>

                                    <div class="booking-card-details">

                                        <div>
                                            <span class="booking-detail-label">Event date</span>
                                            <strong>
                                                <?= date('d M Y', strtotime($booking['event_date'])) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Location</span>
                                            <strong>
                                                <?= e($booking['location']) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Tickets</span>
                                            <strong>
                                                <?= (int) $booking['ticket_quantity'] ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Booking date</span>
                                            <strong>
                                                <?= date('d M Y', strtotime($booking['created_at'])) ?>
                                            </strong>
                                        </div>

                                    </div>

                                    <div class="booking-card-bottom">

                                        <div>
                                            <span class="booking-detail-label">Booking amount</span>
                                            <strong class="booking-price">
                                                NLe <?= number_format((float) $booking['total_amount'], 2) ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span class="booking-detail-label">Payment</span>
                                            <span class="payment-status <?= exploreslPaymentStatusClass($booking['payment_status'] ?? 'unpaid') ?>">
                                                <?= e(ucfirst($booking['payment_status'] ?? 'unpaid')) ?>
                                            </span>
                                        </div>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="bookings-empty">
                            <span>▦</span>
                            <h3>No event reservations yet</h3>
                            <p>
                                Discover what's happening around Sierra Leone
                                and find your next experience.
                            </p>
                            <a href="../events.php">
                                Explore upcoming events →
                            </a>
                        </div>

                    <?php endif; ?>

                </section>

            </div>

        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
