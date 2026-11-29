
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Explorer';

// Saved destinations
$savedStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM saved_destinations
    WHERE user_id = ?
");
$savedStmt->execute([$userId]);
$saved = (int) $savedStmt->fetchColumn();

// Event registrations
$eventStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM event_registrations
    WHERE user_id = ?
");
$eventStmt->execute([$userId]);
$eventCount = (int) $eventStmt->fetchColumn();

// Airport pickup bookings
$pickupStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
");
$pickupStmt->execute([$userId]);
$pickupCount = (int) $pickupStmt->fetchColumn();

// Upcoming / pending pickup bookings
$upcomingStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
    AND booking_status IN ('pending', 'confirmed')
    AND arrival_date >= CURDATE()
");
$upcomingStmt->execute([$userId]);
$upcomingPickups = (int) $upcomingStmt->fetchColumn();

// Recent airport pickup bookings
$recentStmt = $pdo->prepare("
    SELECT
        booking_reference,
        airport_name,
        arrival_date,
        arrival_time,
        destination_name,
        vehicle_type,
        booking_status,
        payment_status
    FROM airport_pickup_bookings
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 3
");
$recentStmt->execute([$userId]);
$recentBookings = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My dashboard';

require __DIR__ . '/../includes/header.php';
?>

<section class="member-dashboard overview-redesign">

    <div class="dashboard-shell">

        <!-- SIDEBAR: PRESERVED -->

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

                <a href="dashboard.php"
                   class="dashboard-nav-link active"
                   aria-current="page">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                    </span>
                    Overview
                </a>

            </nav>

            <p class="dashboard-sidebar-label">TRAVEL MANAGEMENT</p>

            <nav class="dashboard-nav">

                <a href="airport-pickup.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 14l8-3V5a2 2 0 0 1 4 0v4l6 3v2l-6-1v3l2 1v2l-4-1-4 1v-2l2-1v-3l-8 1z"/>
                        </svg>
                    </span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 10h18"/>
                            <path d="m9 15 2 2 2-2"/>
                        </svg>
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
                        <svg viewBox="0 0 24 24">
                            <path d="M3 11l9-8 9 8"/>
                            <path d="M5 10v10h14V10"/>
                            <path d="M9 20v-6h6v6"/>
                        </svg>
                    </span>
                    My Trips
                </a>

                <a href="payments.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                            <path d="M2 10h20M6 15h4"/>
                        </svg>
                    </span>
                    Payments
                </a>

            </nav>

            <p class="dashboard-sidebar-label">YOUR DISCOVERIES</p>

            <nav class="dashboard-nav">

                <a href="saved.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"/>
                        </svg>
                    </span>
                    My Wishlist
                </a>

                <a href="my-events.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 10h18"/>
                            <path d="m9 15 2 2 2-2"/>
                        </svg>
                    </span>
                    Event Interests
                </a>

                <a href="../resources.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>
                            <path d="M8 7h8M8 11h8"/>
                        </svg>
                    </span>
                    Travel Guides
                </a>

            </nav>

            <p class="dashboard-sidebar-label">ACCOUNT</p>

            <nav class="dashboard-nav">

                <a href="profile.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>
                    </span>
                    My Profile
                </a>

                <a href="../auth/logout.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M10 17l5-5-5-5"/>
                            <path d="M15 12H3"/>
                            <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                        </svg>
                    </span>
                    Sign Out
                </a>

            </nav>

        </aside>


        <!-- MAIN DASHBOARD CONTENT -->

        <div class="dashboard-main overview-main">

            <!-- TOP BAR: PRESERVED -->

            <div class="dashboard-topbar">

                <div>
                    <span class="dashboard-breadcrumb">
                        EXPLORESL / MY DASHBOARD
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


            <!-- ORIGINAL WELCOME BANNER: UNCHANGED -->

            <div class="dashboard-welcome">

                <div class="dashboard-welcome-content">

                    <span class="dashboard-eyebrow">
                        YOUR EXPLORESL SPACE
                    </span>

                    <h1>
                        Welcome back,
                        <em><?= e($userName) ?>.</em>
                    </h1>

                    <p>
                        Your Sierra Leone journey starts here.
                        Manage your travel plans, organise your
                        discoveries and prepare for your next adventure.
                    </p>

                    <a href="../destinations.php"
                       class="dashboard-primary-button">
                        Explore destinations <span>↗</span>
                    </a>

                </div>

            </div>


            <!-- TRAVEL OVERVIEW -->

            <section class="overview-section">

                <div class="overview-section-heading">
                    <div>
                        <span class="dashboard-eyebrow">YOUR ACTIVITY</span>
                        <h2>Your travel overview.</h2>
                        <p>A little snapshot of your ExploreSL activity.</p>
                    </div>
                </div>

                <div class="overview-stat-grid">

                    <a href="my-bookings.php" class="overview-stat-card">
                        <div class="overview-stat-top">
                            <div class="overview-stat-icon">
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <path d="M3 14l8-3V5a2 2 0 0 1 4 0v4l6 3v2l-6-1v3l2 1v2l-4-1-4 1v-2l2-1v-3l-8 1z"/>
                                </svg>
                            </div>
                            <span class="overview-stat-arrow">↗</span>
                        </div>
                        <strong><?= $pickupCount ?></strong>
                        <span>Airport pickups</span>
                        <small><?= $upcomingPickups ?> upcoming</small>
                    </a>

                    <a href="saved.php" class="overview-stat-card">
                        <div class="overview-stat-top">
                            <div class="overview-stat-icon">
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"/>
                                </svg>
                            </div>
                            <span class="overview-stat-arrow">↗</span>
                        </div>
                        <strong><?= $saved ?></strong>
                        <span>Saved destinations</span>
                        <small>Your personal wishlist</small>
                    </a>

                    <a href="my-events.php" class="overview-stat-card">
                        <div class="overview-stat-top">
                            <div class="overview-stat-icon">
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                                    <path d="M16 3v4M8 3v4M3 10h18"/>
                                    <path d="m9 15 2 2 2-2"/>
                                </svg>
                            </div>
                            <span class="overview-stat-arrow">↗</span>
                        </div>
                        <strong><?= $eventCount ?></strong>
                        <span>Event interests</span>
                        <small>Events you've registered for</small>
                    </a>

                </div>

            </section>


            <!-- AIRPORT PICKUP FEATURE -->

            <section class="overview-section">

                <div class="overview-pickup-feature">

                    <div class="overview-pickup-content">
                        <span class="overview-feature-label">
                            ARRIVING IN SIERRA LEONE?
                        </span>

                        <h2>
                            A smoother arrival
                            <em>starts here.</em>
                        </h2>

                        <p>
                            Take the stress out of your arrival.
                            Arrange your airport transfer in advance
                            and travel comfortably to your hotel or
                            preferred destination.
                        </p>

                        <a href="airport-pickup.php"
                           class="overview-feature-button">
                            Arrange airport pickup <span>↗</span>
                        </a>
                    </div>

                    <div class="overview-pickup-art">
                        <div class="overview-pickup-orbit"></div>
                        <div class="overview-pickup-circle">
                            <svg viewBox="0 0 180 150"
                                 fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <path d="M90 12L90 75"
                                      stroke="#087F8C"
                                      stroke-width="2"
                                      stroke-linecap="round"
                                      stroke-dasharray="5 6"/>
                                <path d="M90 12L83 22M90 12L97 22"
                                      stroke="#087F8C"
                                      stroke-width="2"
                                      stroke-linecap="round"/>
                                <path d="M24 100L47 92L57 48C59 40 67 35 75 35H105C113 35 121 40 123 48L133 92L156 100V121H24V100Z"
                                      fill="#D8B675"
                                      stroke="#092B38"
                                      stroke-width="2"/>
                                <path d="M59 55H121L129 88H51L59 55Z"
                                      fill="#EAF5F2"
                                      stroke="#092B38"
                                      stroke-width="2"/>
                                <path d="M90 55V88"
                                      stroke="#092B38"
                                      stroke-width="2"/>
                                <circle cx="52" cy="121" r="11" fill="#092B38"/>
                                <circle cx="128" cy="121" r="11" fill="#092B38"/>
                                <circle cx="52" cy="121" r="4" fill="#EAF5F2"/>
                                <circle cx="128" cy="121" r="4" fill="#EAF5F2"/>
                                <path d="M32 103H148"
                                      stroke="#092B38"
                                      stroke-width="2"/>
                            </svg>
                        </div>
                        <span class="overview-pickup-decoration">✦</span>
                    </div>

                </div>

            </section>


            <!-- RECENT BOOKINGS -->

            <section class="overview-section">

                <div class="overview-section-heading overview-bookings-heading">
                    <div>
                        <span class="dashboard-eyebrow">YOUR JOURNEY</span>
                        <h2>Recent bookings.</h2>
                        <p>Keep an eye on your airport pickup arrangements.</p>
                    </div>

                    <a href="my-bookings.php" class="overview-view-all">
                        View all bookings <span>↗</span>
                    </a>
                </div>

                <?php if (!empty($recentBookings)): ?>

                    <div class="overview-bookings-list">

                        <?php foreach ($recentBookings as $booking): ?>

                            <div class="overview-booking-item">

                                <div class="overview-booking-icon">
                                    <svg viewBox="0 0 24 24"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.7"
                                         stroke-linecap="round"
                                         stroke-linejoin="round">
                                        <path d="M3 14l8-3V5a2 2 0 0 1 4 0v4l6 3v2l-6-1v3l2 1v2l-4-1-4 1v-2l2-1v-3l-8 1z"/>
                                    </svg>
                                </div>

                                <div class="overview-booking-details">
                                    <strong>
                                        <?= e($booking['booking_reference']) ?>
                                    </strong>

                                    <span>
                                        <?= e($booking['airport_name']) ?>
                                        &rarr;
                                        <?= e($booking['destination_name']) ?>
                                    </span>

                                    <small>
                                        <?= e(date('d M Y', strtotime($booking['arrival_date']))) ?>
                                        ·
                                        <?= e(date('h:i A', strtotime($booking['arrival_time']))) ?>
                                    </small>
                                </div>

                                <div class="overview-booking-meta">
                                    <span class="overview-booking-vehicle">
                                        <?= e($booking['vehicle_type']) ?>
                                    </span>

                                    <span class="status-<?= e($booking['booking_status']) ?>">
                                        <?= e(ucfirst($booking['booking_status'])) ?>
                                    </span>

                                    <small>
                                        Payment:
                                        <?= e(ucfirst($booking['payment_status'])) ?>
                                    </small>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="overview-empty-bookings">
                        <span class="overview-empty-icon">✦</span>
                        <h3>Your next journey starts here.</h3>
                        <p>
                            You haven't made an airport pickup booking yet.
                            When you're ready, we'll help arrange your arrival.
                        </p>
                        <a href="airport-pickup.php">
                            Book your first pickup ↗
                        </a>
                    </div>

                <?php endif; ?>

            </section>


            <!-- DISCOVERY BANNER -->

            <section class="overview-discover">

    <div class="overview-discover-content">
        <span class="overview-feature-label">
            YOUR NEXT ADVENTURE
        </span>

        <h2>
            Sierra Leone is waiting
            <em>to be discovered.</em>
        </h2>

        <p>
            From beautiful beaches to hidden gems and
            unforgettable experiences, there's always
            somewhere new to explore.
        </p>

        <a href="../destinations.php">
            Find your next destination <span>↗</span>
        </a>
    </div>


</section>


            <!-- QUICK LINKS -->

            <section class="overview-section overview-quick-links-section">

                <div class="overview-section-heading">
                    <div>
                        <span class="dashboard-eyebrow">YOUR SHORTCUTS</span>
                        <h2>Everything in one place.</h2>
                        <p>Quick access to your travel essentials.</p>
                    </div>
                </div>

                <div class="overview-quick-links">

                    <a href="my-trips.php" class="overview-quick-link">
                        <span class="overview-quick-icon">
                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M3 11l9-8 9 8"/>
                                <path d="M5 10v10h14V10"/>
                                <path d="M9 20v-6h6v6"/>
                            </svg>
                        </span>
                        <span>
                            <strong>My Trips</strong>
                            <small>Organise your journeys</small>
                        </span>
                        <span class="overview-quick-arrow">↗</span>
                    </a>

                    <a href="saved.php" class="overview-quick-link">
                        <span class="overview-quick-icon">
                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"/>
                            </svg>
                        </span>
                        <span>
                            <strong>My Wishlist</strong>
                            <small>Places you've saved</small>
                        </span>
                        <span class="overview-quick-arrow">↗</span>
                    </a>

                    <a href="payments.php" class="overview-quick-link">
                        <span class="overview-quick-icon">
                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="2" y="5" width="20" height="14" rx="2"/>
                                <path d="M2 10h20M6 15h4"/>
                            </svg>
                        </span>
                        <span>
                            <strong>Payments</strong>
                            <small>Review your transactions</small>
                        </span>
                        <span class="overview-quick-arrow">↗</span>
                    </a>

                    <a href="my-events.php" class="overview-quick-link">
                        <span class="overview-quick-icon">
                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="16" rx="2"/>
                                <path d="M16 3v4M8 3v4M3 10h18"/>
                            </svg>
                        </span>
                        <span>
                            <strong>Event Interests</strong>
                            <small>Explore local experiences</small>
                        </span>
                        <span class="overview-quick-arrow">↗</span>
                    </a>

                </div>

            </section>

        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
