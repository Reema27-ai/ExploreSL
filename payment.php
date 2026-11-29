
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$reference = trim($_GET['ref'] ?? $_POST['ref'] ?? '');

if ($reference === '') {
    header('Location: events.php');
    exit;
}

// Fetch booking details
$stmt = $pdo->prepare("
    SELECT
        r.*,
        e.title AS event_title,
        e.poster,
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
    exit('Booking not found.');
}

if ($booking['booking_status'] === 'cancelled') {
    exit('This booking has been cancelled.');
}

// Already paid? Go to digital ticket.
if ($booking['payment_status'] === 'paid') {
    header('Location: my-ticket.php?ref=' . urlencode($reference));
    exit;
}

$paymentError = '';
$paymentMethod = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $paymentMethod = $_POST['payment_method'] ?? '';
    $outcome = $_POST['payment_outcome'] ?? '';

    $allowedMethods = [
        'card',
        'orange_money',
        'afrimoney'
    ];

    if (!in_array($paymentMethod, $allowedMethods, true)) {

        $paymentError = 'Please select a valid payment method.';

    } elseif (!in_array($outcome, ['success', 'failure'], true)) {

        $paymentError = 'Invalid payment request.';

    } elseif ($outcome === 'failure') {

        $paymentError = 'Demo payment failed. Please try again.';

    } else {

        try {

            $pdo->beginTransaction();

            $check = $pdo->prepare("
                SELECT *
                FROM event_registrations
                WHERE booking_reference = ?
                LIMIT 1
                FOR UPDATE
            ");

            $check->execute([$reference]);
            $currentBooking = $check->fetch();

            if (!$currentBooking) {
                throw new Exception('Booking not found.');
            }

            if ($currentBooking['payment_status'] === 'paid') {
                throw new Exception('This booking has already been paid.');
            }

            if ($currentBooking['booking_status'] !== 'pending') {
                throw new Exception('This booking cannot be paid.');
            }

            // Generate demonstration transaction reference
            $paymentReference =
                'PAY-' . strtoupper(bin2hex(random_bytes(5)));

            // Record simulated successful payment
            $update = $pdo->prepare("
                UPDATE event_registrations
                SET
                    payment_method = ?,
                    payment_reference = ?,
                    payment_status = 'paid',
                    booking_status = 'confirmed',
                    paid_at = NOW()
                WHERE registration_id = ?
            ");

            $update->execute([
                $paymentMethod,
                $paymentReference,
                $currentBooking['registration_id']
            ]);

            $pdo->commit();

            header(
                'Location: my-ticket.php?ref=' .
                urlencode($reference)
            );
            exit;

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $paymentError = $e->getMessage();
        }
    }
}

$pageTitle = 'Secure Checkout';

require __DIR__ . '/includes/header.php';
?>

<section class="payment-page">

    <div class="payment-heading">
        <span class="eyebrow blue">EXPLORESL CHECKOUT</span>

        <h1>Complete your <em>booking.</em></h1>

        <p>
            Choose your preferred payment method to continue.
        </p>
    </div>

    <div class="payment-layout">

        <div class="payment-method-card">

            <h2>Payment method</h2>

            <p>Select how you would like to pay.</p>

            <?php if ($paymentError): ?>
                <div class="payment-error">
                    <?= e($paymentError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="payment.php">

                <input
                    type="hidden"
                    name="ref"
                    value="<?= e($reference) ?>"
                >

                <label class="payment-option">
                    <input
                        type="radio"
                        name="payment_method"
                        value="card"
                        required
                        <?= $paymentMethod === 'card' ? 'checked' : '' ?>
                    >

                    <span class="payment-option-logos">
    <img src="assets/images/payments/mastercard.png" alt="Mastercard">
</span>

                    <span>
                        <strong>Visa / Mastercard</strong>
                        <small>Debit or credit card demonstration</small>
                    </span>
                </label>

                <label class="payment-option">
                    <input
                        type="radio"
                        name="payment_method"
                        value="orange_money"
                        <?= $paymentMethod === 'orange_money' ? 'checked' : '' ?>
                    >

                    <span class="payment-option-logos">
    <img src="assets/images/payments/orange-money.png" alt="Orange Money">
</span>
                        <strong>Orange Money</strong>
                        <small>Mobile money demonstration</small>
                    </span>
                </label>

                <label class="payment-option">
                    <input
                        type="radio"
                        name="payment_method"
                        value="afrimoney"
                        <?= $paymentMethod === 'afrimoney' ? 'checked' : '' ?>
                    >

                    <span class="payment-option-logos">
    <img src="assets/images/payments/afrimoney.png" alt="Afrimoney">
</span>
                        <strong>Afrimoney</strong>
                        <small>Mobile money demonstration</small>
                    </span>
                </label>

                <input
                    type="hidden"
                    name="payment_outcome"
                    value="success"
                >

                <button type="submit" class="event-register-btn">
                    Complete demo payment →
                </button>

            </form>

            <form method="POST" action="payment.php"
                  class="payment-failure-form">

                <input type="hidden" name="ref"
                       value="<?= e($reference) ?>">

                <input type="hidden" name="payment_method"
                       value="<?= e($paymentMethod ?: 'card') ?>">

                <input type="hidden" name="payment_outcome"
                       value="failure">

                <button type="submit" class="payment-failure-btn">
                    Simulate failed payment
                </button>

            </form>

            <p class="payment-demo-note">
                This is a university project demonstration.
                No real money is charged and no real card or mobile
                money details are collected.
            </p>

        </div>

        <aside class="payment-summary-card">

            <span class="eyebrow blue">BOOKING SUMMARY</span>

            <h2><?= e($booking['event_title']) ?></h2>

            <?php if (!empty($booking['poster'])): ?>
                <img
                    src="<?= e($booking['poster']) ?>"
                    alt="<?= e($booking['event_title']) ?>"
                >
            <?php endif; ?>

            <div class="payment-summary-row">
                <span>Booking reference</span>
                <strong><?= e($booking['booking_reference']) ?></strong>
            </div>

            <div class="payment-summary-row">
                <span>Ticket type</span>
                <strong><?= e($booking['ticket_name'] ?? 'General Admission') ?></strong>
            </div>

            <div class="payment-summary-row">
                <span>Quantity</span>
                <strong><?= (int)$booking['ticket_quantity'] ?></strong>
            </div>

            <div class="payment-summary-total">
                <span>Total amount</span>
                <strong>
                    NLe <?= number_format(
                        (float)$booking['total_amount'],
                        2
                    ) ?>
                </strong>
            </div>

        </aside>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
