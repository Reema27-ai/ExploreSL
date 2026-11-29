
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$reference = trim($_GET['ref'] ?? '');
$verificationToken = '';

if ($reference === '') {
    header('Location: events.php');
    exit;
}

// Fetch booking and related event/ticket details
$stmt = $pdo->prepare("
    SELECT
        r.*,
        e.title AS event_title,
        e.event_date,
        e.start_time,
        e.end_time,
        e.location,
        e.poster,
        e.organizer_name,
        t.ticket_name
    FROM event_registrations r
    INNER JOIN events e
        ON r.event_id = e.event_id
    LEFT JOIN event_ticket_types t
        ON r.ticket_type_id = t.ticket_type_id
    WHERE r.booking_reference = ?
    LIMIT 1
");

$stmt->execute([$reference]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    $pageTitle = 'Ticket Not Found';

    require __DIR__ . '/includes/header.php';
    ?>

    <section class="section">
        <h1>Ticket not found</h1>
        <p>We couldn't find a booking with that reference.</p>
        <a href="events.php">Explore events</a>
    </section>

    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = 'My Digital Ticket';

$eventDate = date(
    'l, d F Y',
    strtotime($booking['event_date'])
);

$eventTime = !empty($booking['start_time'])
    ? date('g:i A', strtotime($booking['start_time']))
    : 'To be announced';

$poster = !empty($booking['poster'])
    ? $booking['poster']
    : 'assets/images/events/hero.jpg';

$isPaid = $booking['payment_status'] === 'paid';
$verificationUrl =
    'http://' . $_SERVER['HTTP_HOST'] .
    rtrim(dirname($_SERVER['PHP_SELF']), '/') .
    '/verify-ticket.php?token=' .
    urlencode($booking['verification_token']);

require __DIR__ . '/includes/header.php';
?>

<section class="digital-ticket-page">

    <div class="digital-ticket-heading">
        <span class="eyebrow blue">YOUR EXPLORESL EXPERIENCE</span>
        <h1>Your digital <em>ticket.</em></h1>
        <p>Keep your booking details safe and ready for your event.</p>
    </div>

    <div class="digital-ticket-card">

        <div class="digital-ticket-brand">
            <strong>EXPLORESL</strong>

            <span class="ticket-status <?= $isPaid ? 'paid' : 'unpaid' ?>">
                <?= $isPaid ? 'PAID' : 'PAYMENT PENDING' ?>
            </span>
        </div>

        <div class="digital-ticket-poster">
            <img
                src="<?= e($poster) ?>"
                alt="<?= e($booking['event_title']) ?>"
            >
        </div>

        <div class="digital-ticket-event">

            <span class="eyebrow blue">EVENT ADMISSION</span>

            <h2><?= e($booking['event_title']) ?></h2>

            <p><?= e($booking['organizer_name'] ?: 'ExploreSL Events') ?></p>

        </div>

        <div class="digital-ticket-details">

            <div>
                <span>ATTENDEE</span>
                <strong><?= e($booking['attendee_name']) ?></strong>
            </div>

            <div>
                <span>EVENT DATE</span>
                <strong><?= e($eventDate) ?></strong>
            </div>

            <div>
                <span>TIME</span>
                <strong><?= e($eventTime) ?></strong>
            </div>

            <div>
                <span>VENUE</span>
                <strong><?= e($booking['location']) ?></strong>
            </div>

            <div>
                <span>TICKET TYPE</span>
                <strong><?= e($booking['ticket_name'] ?? 'General Admission') ?></strong>
            </div>

            <div>
                <span>QUANTITY</span>
                <strong><?= (int)$booking['ticket_quantity'] ?></strong>
            </div>

            <div>
                <span>TOTAL AMOUNT</span>
                <strong>NLe <?= number_format((float)$booking['total_amount'], 2) ?></strong>
            </div>

            <div>
                <span>PAYMENT STATUS</span>
                <strong><?= e(ucfirst($booking['payment_status'])) ?></strong>
            </div>

        </div>

        <div class="digital-ticket-reference">
    <span>YOUR BOOKING REFERENCE</span>
    <strong><?= e($booking['booking_reference']) ?></strong>
</div>

<div class="digital-ticket-qr">
    <h3>SCAN TO VERIFY TICKET</h3>

    <img
        src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=<?= urlencode($verificationUrl) ?>"
        alt="Ticket verification QR code"
    >

    <p>Present this QR code at the event entrance.</p>
</div>

        <div class="digital-ticket-footer">
            <span>Thank you for choosing ExploreSL.</span>
            <span>Discover. Experience. Explore.</span>
        </div>

    </div>

    <div class="digital-ticket-actions">

        <button type="button" onclick="window.print()">
            Print / Save Ticket
        </button>

        <a href="events.php">Explore more events</a>

    </div>

    <?php if (!$isPaid): ?>
        <p class="digital-ticket-warning">
            Your booking is recorded, but payment is still pending.
            This is not yet a paid admission ticket.
        </p>
    <?php endif; ?>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
