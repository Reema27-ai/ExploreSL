
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$pageTitle = 'Secure Checkout';

$reference = trim($_GET['reference'] ?? $_POST['reference'] ?? '');

if ($reference === '') {
    header('Location: airport-pickup.php');
    exit;
}

// CSRF protection
if (empty($_SESSION['pickup_payment_csrf'])) {
    $_SESSION['pickup_payment_csrf'] = bin2hex(random_bytes(32));
}

$paymentError = '';
$paymentMethod = '';

// Fetch booking belonging to the logged-in member
$stmt = $pdo->prepare("
    SELECT *
    FROM airport_pickup_bookings
    WHERE booking_reference = ?
    AND user_id = ?
    LIMIT 1
");

$stmt->execute([$reference, $userId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

if ($booking['booking_status'] === 'cancelled') {
    exit('This booking has been cancelled.');
}

// Already paid? Return to confirmation.
if ($booking['payment_status'] === 'paid') {
    header(
        'Location: pickup-confirmation.php?reference=' .
        urlencode($reference)
    );
    exit;
}

// Process demonstration payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $paymentMethod = $_POST['payment_method'] ?? '';
    $outcome = $_POST['payment_outcome'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    $allowedMethods = [
        'card',
        'orange_money',
        'afrimoney'
    ];

    if (
        !hash_equals(
            $_SESSION['pickup_payment_csrf'],
            $csrfToken
        )
    ) {

        $paymentError = 'Your session has expired. Please refresh and try again.';

    } elseif (!in_array($paymentMethod, $allowedMethods, true)) {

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
                FROM airport_pickup_bookings
                WHERE booking_reference = ?
                AND user_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $check->execute([$reference, $userId]);
            $currentBooking = $check->fetch(PDO::FETCH_ASSOC);

            if (!$currentBooking) {
                throw new Exception('Booking not found.');
            }

            if ($currentBooking['payment_status'] === 'paid') {
                throw new Exception('This booking has already been paid.');
            }

            if ($currentBooking['booking_status'] !== 'pending') {
                throw new Exception('This booking cannot be paid.');
            }

            // Generate demonstration payment reference
            $paymentReference =
                'PAY-' . strtoupper(bin2hex(random_bytes(5)));

            // Record simulated successful payment
            $update = $pdo->prepare("
                UPDATE airport_pickup_bookings
                SET
                    payment_method = ?,
                    payment_reference = ?,
                    payment_status = 'paid',
                    booking_status = 'confirmed',
                    paid_at = NOW()
                WHERE pickup_id = ?
                AND user_id = ?
            ");

            $update->execute([
                $paymentMethod,
                $paymentReference,
                $currentBooking['pickup_id'],
                $userId
            ]);

            $pdo->commit();

            unset($_SESSION['pickup_payment_csrf']);

            header(
                'Location: pickup-confirmation.php?reference=' .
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

require __DIR__ . '/../includes/header.php';
?>

<section class="payment-page">

    <div class="payment-heading">

        <span class="eyebrow blue">
            EXPLORESL CHECKOUT
        </span>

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

            <form method="POST" action="pickup-payment.php">

                <input
                    type="hidden"
                    name="reference"
                    value="<?= e($reference) ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['pickup_payment_csrf']) ?>"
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
                        <img
                            src="../assets/images/payments/mastercard.png"
                            alt="Mastercard"
                        >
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
                        <img
                            src="../assets/images/payments/orange-money.png"
                            alt="Orange Money"
                        >
                    </span>

                    <span>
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
                        <img
                            src="../assets/images/payments/afrimoney.png"
                            alt="Afrimoney"
                        >
                    </span>

                    <span>
                        <strong>Afrimoney</strong>
                        <small>Mobile money demonstration</small>
                    </span>

                </label>

                <input
                    type="hidden"
                    name="payment_outcome"
                    value="success"
                >

                <button
                    type="submit"
                    class="event-register-btn"
                >
                    Complete demo payment →
                </button>

            </form>

            <form
                method="POST"
                action="pickup-payment.php"
                class="payment-failure-form"
            >

                <input
                    type="hidden"
                    name="reference"
                    value="<?= e($reference) ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['pickup_payment_csrf']) ?>"
                >

                <input
                    type="hidden"
                    name="payment_method"
                    value="<?= e($paymentMethod ?: 'card') ?>"
                >

                <input
                    type="hidden"
                    name="payment_outcome"
                    value="failure"
                >

                <button
                    type="submit"
                    class="payment-failure-btn"
                >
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

            <span class="eyebrow blue">
                BOOKING SUMMARY
            </span>

            <h2>Airport Pickup</h2>

            <div class="payment-summary-row">
                <span>Booking reference</span>
                <strong>
                    <?= e($booking['booking_reference']) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Airport</span>
                <strong>
                    <?= e($booking['airport_name']) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Airline</span>
                <strong>
                    <?= e($booking['airline']) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Flight number</span>
                <strong>
                    <?= e($booking['flight_number']) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Arrival date</span>
                <strong>
                    <?= date('d M Y', strtotime($booking['arrival_date'])) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Arrival time</span>
                <strong>
                    <?= date('h:i A', strtotime($booking['arrival_time'])) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Passengers</span>
                <strong>
                    <?= (int) $booking['passenger_count'] ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Vehicle</span>
                <strong>
                    <?= e($booking['vehicle_type']) ?>
                </strong>
            </div>

            <div class="payment-summary-row">
                <span>Destination</span>
                <strong>
                    <?= e($booking['destination_name']) ?>
                </strong>
            </div>

            <div class="payment-summary-total">
                <span>Total amount</span>
                <strong>
                    NLe <?= number_format(
                        (float) $booking['total_amount'],
                        2
                    ) ?>
                </strong>
            </div>

        </aside>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
