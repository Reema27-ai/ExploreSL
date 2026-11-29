
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$token = trim($_GET['token'] ?? '');

$booking = null;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {

    $stmt = $pdo->prepare("
        SELECT
            r.booking_reference,
            r.attendee_name,
            r.ticket_quantity,
            r.total_amount,
            r.payment_status,
            r.booking_status,
            e.title AS event_title,
            e.event_date,
            e.start_time,
            e.location,
            t.ticket_name
        FROM event_registrations r
        INNER JOIN events e
            ON r.event_id = e.event_id
        LEFT JOIN event_ticket_types t
            ON r.ticket_type_id = t.ticket_type_id
        WHERE r.verification_token = ?
        LIMIT 1
    ");

    $stmt->execute([$token]);
    $booking = $stmt->fetch();
}

$isValid = $booking &&
    $booking['booking_status'] === 'confirmed';

$pageTitle = 'Ticket Verification';

require __DIR__ . '/includes/header.php';
?>

<section class="ticket-verification-page">

    <div class="ticket-verification-card">

        <?php if ($isValid): ?>

            <div class="verification-icon valid">
                ✓
            </div>

            <span class="eyebrow blue">EXPLORESL TICKET CHECK</span>

            <h1>Booking <em>verified.</em></h1>

            <p class="verification-message">
                This booking exists in the ExploreSL database.
            </p>

            <div class="verification-details">

                <div>
                    <span>BOOKING REFERENCE</span>
                    <strong><?= e($booking['booking_reference']) ?></strong>
                </div>

                <div>
                    <span>ATTENDEE</span>
                    <strong><?= e($booking['attendee_name']) ?></strong>
                </div>

                <div>
                    <span>EVENT</span>
                    <strong><?= e($booking['event_title']) ?></strong>
                </div>

                <div>
                    <span>DATE</span>
                    <strong><?= e(date(
                        'd F Y',
                        strtotime($booking['event_date'])
                    )) ?></strong>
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
                    <span>PAYMENT STATUS</span>
                    <strong><?= e(ucfirst($booking['payment_status'])) ?></strong>
                </div>

            </div>

            <?php if ($booking['payment_status'] !== 'paid'): ?>

                <div class="verification-warning">
                    Booking verified, but payment is still pending.
                    This booking is not yet confirmed as paid admission.
                </div>

            <?php else: ?>

                <div class="verification-success">
                    Payment confirmed. This booking is eligible for
                    admission, subject to event staff checks.
                </div>

            <?php endif; ?>

        <?php else: ?>

            <div class="verification-icon invalid">
                ✕
            </div>

            <span class="eyebrow blue">EXPLORESL TICKET CHECK</span>

            <h1>Ticket <em>not valid.</em></h1>

            <p class="verification-message">
                We couldn't verify this booking. The QR code may be
                incorrect, cancelled or invalid.
            </p>

        <?php endif; ?>

        <a href="events.php" class="event-register-btn">
            Explore more events →
        </a>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
