
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$pageTitle = 'My Payments';

/* =========================================
   FETCH AIRPORT PICKUP PAYMENTS
========================================= */

$pickupStmt = $pdo->prepare("
    SELECT
        pickup_id AS record_id,
        booking_reference,
        payment_reference,
        total_amount,
        payment_status,
        payment_method,
        paid_at,
        created_at,
        'Airport Pickup' AS payment_type,
        destination_name AS description
    FROM airport_pickup_bookings
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$pickupStmt->execute([$userId]);
$pickupPayments = $pickupStmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   FETCH EVENT PAYMENTS
========================================= */

$eventStmt = $pdo->prepare("
    SELECT
        r.registration_id AS record_id,
        r.booking_reference,
        r.payment_reference,
        r.total_amount,
        r.payment_status,
        r.payment_method,
        r.paid_at,
        r.created_at,
        'Event Registration' AS payment_type,
        e.title AS description,
        e.poster AS poster
    FROM event_registrations r
    INNER JOIN events e ON r.event_id = e.event_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$eventStmt->execute([$userId]);
$eventPayments = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   COMBINE PAYMENT RECORDS
========================================= */

$payments = array_merge($pickupPayments, $eventPayments);

usort($payments, function ($a, $b) {
    return strtotime($b['created_at']) <=> strtotime($a['created_at']);
});

/* =========================================
   PAYMENT STATISTICS
========================================= */

$totalPayments = count($payments);
$amountPaid = 0;
$amountPending = 0;
$paidCount = 0;
$pendingCount = 0;

foreach ($payments as $payment) {
    $amount = (float) $payment['total_amount'];
    $status = strtolower($payment['payment_status'] ?? 'unpaid');

    if ($status === 'paid') {
        $amountPaid += $amount;
        $paidCount++;
    } elseif ($status === 'unpaid') {
        $amountPending += $amount;
        $pendingCount++;
    }
}

/* =========================================
   DISPLAY HELPERS
========================================= */

function exploreslPaymentClass($status) {
    return match (strtolower($status ?? 'unpaid')) {
        'paid' => 'paid',
        'failed' => 'failed',
        'refunded' => 'refunded',
        default => 'unpaid'
    };
}

function exploreslPaymentMethod($method) {
    return match ($method) {
        'card' => 'Card',
        'orange_money' => 'Orange Money',
        'afrimoney' => 'Afrimoney',
        default => 'Not selected'
    };
}

require __DIR__ . '/../includes/header.php';
?>

<section class="member-dashboard payments-page">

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

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▤</span>
                    My Bookings
                </a>

                <a href="my-trips.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">⌂</span>
                    My Trips
                </a>

                <a href="payments.php" class="dashboard-nav-link active" aria-current="page">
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

            <div class="payments-content">

                <!-- PAGE INTRO -->
                <div class="payments-heading">
                    <span class="pickup-eyebrow">YOUR TRANSACTION OVERVIEW</span>

                    <h1>My <em>payments.</em></h1>

                    <p>
                        Keep track of payments connected to your airport
                        transfers and event reservations, all in one place.
                    </p>

                    <span class="payments-demo-label">
                        <i class="fa-solid fa-flask"></i>
                        DEMO PAYMENT SYSTEM
                    </span>
                </div>

                <!-- PAYMENT STATISTICS -->
                <div class="payments-stats">

                    <div class="payments-stat-card">
                        <span class="payments-stat-icon">▣</span>
                        <div>
                            <span class="payments-stat-number">
                                <?= $totalPayments ?>
                            </span>
                            <span class="payments-stat-label">Total Records</span>
                        </div>
                    </div>

                    <div class="payments-stat-card">
                        <span class="payments-stat-icon">✓</span>
                        <div>
                            <span class="payments-stat-number">
                                NLe <?= number_format($amountPaid, 2) ?>
                            </span>
                            <span class="payments-stat-label">Amount Paid</span>
                        </div>
                    </div>

                    <div class="payments-stat-card">
                        <span class="payments-stat-icon">◷</span>
                        <div>
                            <span class="payments-stat-number">
                                NLe <?= number_format($amountPending, 2) ?>
                            </span>
                            <span class="payments-stat-label">Pending Amount</span>
                        </div>
                    </div>

                </div>

                <!-- PAYMENT HISTORY -->
                <section class="payments-history">

                    <div class="payments-section-heading">
                        <div>
                            <span class="pickup-eyebrow">YOUR TRANSACTIONS</span>
                            <h2>Payment history</h2>
                            <p>
                                A record of your booking-related payments.
                            </p>
                        </div>

                        <span class="payments-record-count">
                            <?= $totalPayments ?> RECORD<?= $totalPayments === 1 ? '' : 'S' ?>
                        </span>
                    </div>

                    <?php if (!empty($payments)): ?>

                        <div class="payments-list">

                            <?php foreach ($payments as $payment): ?>

                                <article class="payments-card">

                                    <div class="payments-card-icon <?= $payment['payment_type'] === 'Event Registration' ? 'payments-event-image' : '' ?>">

    <?php if ($payment['payment_type'] === 'Airport Pickup'): ?>

        <i class="fa-solid fa-plane"></i>

    <?php else: ?>

        <?php
        $poster = trim($payment['poster'] ?? '');

        if ($poster !== ''):
            $posterUrl = preg_match('~^(https?://|/)~i', $poster)
                ? $poster
                : '../' . ltrim($poster, '/');
        ?>

            <img src="<?= e($posterUrl) ?>" alt="<?= e($payment['description']) ?>">

        <?php else: ?>

            <i class="fa-solid fa-ticket"></i>

        <?php endif; ?>

    <?php endif; ?>

</div>

                                    <div class="payments-card-main">

                                        <div class="payments-card-title">
                                            <div>
                                                <span class="payments-type">
                                                    <?= e($payment['payment_type']) ?>
                                                </span>

                                                <h3>
                                                    <?= e($payment['description']) ?>
                                                </h3>
                                            </div>

                                            <span class="payments-status <?= exploreslPaymentClass($payment['payment_status']) ?>">
                                                <?= e(ucfirst($payment['payment_status'] ?? 'unpaid')) ?>
                                            </span>
                                        </div>

                                        <div class="payments-card-meta">

                                            <span>
                                                <i class="fa-solid fa-hashtag"></i>
                                                <?= e($payment['booking_reference'] ?? 'No reference') ?>
                                            </span>

                                            <span>
                                                <i class="fa-regular fa-calendar"></i>
                                                <?= date('d M Y', strtotime($payment['created_at'])) ?>
                                            </span>

                                            <span>
                                                <i class="fa-solid fa-wallet"></i>
                                                <?= e(exploreslPaymentMethod($payment['payment_method'])) ?>
                                            </span>

                                        </div>

                                        <?php if (!empty($payment['payment_reference'])): ?>
                                            <div class="payments-reference">
                                                Payment reference:
                                                <strong><?= e($payment['payment_reference']) ?></strong>
                                            </div>
                                        <?php endif; ?>

                                    </div>

                                    <div class="payments-card-amount">
                                        <span>BOOKING AMOUNT</span>

                                        <strong>
                                            NLe <?= number_format((float) $payment['total_amount'], 2) ?>
                                        </strong>

                                        <?php if (!empty($payment['paid_at']) && $payment['payment_status'] === 'paid'): ?>
                                            <small>
                                                Paid <?= date('d M Y', strtotime($payment['paid_at'])) ?>
                                            </small>
                                        <?php else: ?>
                                            <small>Booking record</small>
                                        <?php endif; ?>
                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="payments-empty">
                            <span class="payments-empty-icon">
                                <i class="fa-solid fa-wallet"></i>
                            </span>

                            <h3>No payment records yet</h3>

                            <p>
                                Once you make a booking, its payment information
                                will appear here.
                            </p>

                            <a href="my-bookings.php">
                                View my bookings →
                            </a>
                        </div>

                    <?php endif; ?>

                </section>

                <!-- PAYMENT INFORMATION -->
                <div class="payments-information">
                    <span><i class="fa-solid fa-circle-info"></i></span>

                    <div>
                        <strong>About this payment system</strong>
                        <p>
                            ExploreSL currently uses a demonstration payment
                            system for academic project purposes. No real
                            transactions are processed through this page.
                        </p>
                    </div>
                </div>

            </div>

        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
