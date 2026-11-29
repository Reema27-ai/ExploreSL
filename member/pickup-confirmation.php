
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$pageTitle = 'Pickup Confirmation';

$reference = trim($_GET['reference'] ?? '');

if ($reference === '') {
    header('Location: airport-pickup.php');
    exit;
}

// Retrieve the booking belonging to the logged-in member
$stmt = $pdo->prepare("
    SELECT *
    FROM airport_pickup_bookings
    WHERE booking_reference = ?
    AND user_id = ?
    LIMIT 1
");

$stmt->execute([$reference, $userId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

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

                <a href="airport-pickup.php" class="dashboard-nav-link active">
                    <span class="dashboard-nav-icon">✈</span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▤</span>
                    My Bookings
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

            <div class="pickup-confirmation-page">

                <?php if (!$booking): ?>

                    <div class="pickup-confirmation-error">
                        <span>!</span>

                        <h1>Booking not found</h1>

                        <p>
                            We couldn't find this airport pickup booking
                            under your account.
                        </p>

                        <a href="my-bookings.php">
                            Return to My Bookings →
                        </a>
                    </div>

                <?php else: ?>

                    <div class="pickup-confirmation-card">

                        <div class="pickup-confirmation-icon">
                            ✓
                        </div>

                        <span class="pickup-confirmation-eyebrow">
                            EXPLORESL AIRPORT TRANSFER
                        </span>

                        <h1>Your pickup request<br><em>has been received.</em></h1>

                        <p class="pickup-confirmation-intro">
                            Thank you for choosing ExploreSL.
                            Your airport transfer details are safely recorded.
                        </p>

                        <div class="pickup-confirmation-reference">
                            <span>BOOKING REFERENCE</span>
                            <strong>
                                <?= e($booking['booking_reference']) ?>
                            </strong>
                        </div>

                        <div class="pickup-confirmation-status">

                            <div>
                                <span>Booking status</span>
                                <strong>
                                    <?= e(ucfirst($booking['booking_status'])) ?>
                                </strong>
                            </div>

                            <div>
                                <span>Payment status</span>
                                <strong>
                                    <?= e(ucfirst($booking['payment_status'])) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="pickup-confirmation-details">

                            <h2>Your pickup details</h2>

                            <div class="pickup-confirmation-detail">
                                <span>Airport</span>
                                <strong><?= e($booking['airport_name']) ?></strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Airline</span>
                                <strong><?= e($booking['airline']) ?></strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Flight number</span>
                                <strong><?= e($booking['flight_number']) ?></strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Arrival date</span>
                                <strong>
                                    <?= date('d M Y', strtotime($booking['arrival_date'])) ?>
                                </strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Arrival time</span>
                                <strong>
                                    <?= date('h:i A', strtotime($booking['arrival_time'])) ?>
                                </strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Passengers</span>
                                <strong>
                                    <?= (int) $booking['passenger_count'] ?>
                                </strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Vehicle</span>
                                <strong><?= e($booking['vehicle_type']) ?></strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Destination</span>
                                <strong><?= e($booking['destination_name']) ?></strong>
                            </div>

                            <div class="pickup-confirmation-detail">
                                <span>Destination address</span>
                                <strong><?= e($booking['destination_address']) ?></strong>
                            </div>

                        </div>

                        <div class="pickup-confirmation-total">
                            <span>Total transfer amount</span>
                            <strong>
                                NLe <?= number_format((float) $booking['total_amount'], 2) ?>
                            </strong>
                        </div>

                        <p class="pickup-confirmation-note">
                            This is a booking confirmation, not proof of payment.
                            Your payment status is shown above. No real payment
                            has been processed by this demonstration system.
                        </p>

                        <div class="pickup-confirmation-actions">

                            <a href="my-bookings.php" class="pickup-confirmation-primary">
                                View My Bookings
                            </a>

                            <a href="dashboard.php" class="pickup-confirmation-secondary">
                                Return to Dashboard
                            </a>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
