
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

/* -------------------------------------------------
   FETCH APPROVED EVENT
------------------------------------------------- */

$stmt = $pdo->prepare("
    SELECT e.*, ec.category_name
    FROM events e
    LEFT JOIN event_categories ec
        ON e.category_id = ec.category_id
    WHERE e.event_id = ?
    AND e.status = 'approved'
    LIMIT 1
");

$stmt->execute([$id]);
$event = $stmt->fetch();

if (!$event) {

    http_response_code(404);
    $pageTitle = 'Event Not Found';

    require __DIR__ . '/includes/header.php';

    echo '<section class="section">
        <h1>Event not found</h1>
        <p>This event may no longer be available.</p>
        <a href="events.php">Explore other events</a>
    </section>';

    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $event['title'];

/* -------------------------------------------------
   FETCH TICKET TYPES
------------------------------------------------- */

$ticketStmt = $pdo->prepare("
    SELECT *
    FROM event_ticket_types
    WHERE event_id = ?
    AND is_active = 1
    ORDER BY ticket_price ASC
");

$ticketStmt->execute([$id]);
$ticketTypes = $ticketStmt->fetchAll();

$registrationError = '';

$registrationSuccess =
    $_SESSION['event_registration_success'] ?? '';

unset($_SESSION['event_registration_success']);

$formName = '';
$formEmail = '';
$formPhone = '';
$formQuantity = 1;
$selectedTicket = 0;

/* -------------------------------------------------
   PRE-FILL LOGGED-IN MEMBER DETAILS
------------------------------------------------- */

if (!empty($_SESSION['user_id'])) {

    $userStmt = $pdo->prepare("
        SELECT name, email
        FROM users
        WHERE user_id = ?
    ");

    $userStmt->execute([(int)$_SESSION['user_id']]);
    $currentUser = $userStmt->fetch();

    if ($currentUser) {
        $formName = $currentUser['name'];
        $formEmail = $currentUser['email'];
    }
}

/* -------------------------------------------------
   SELECT FIRST AVAILABLE TICKET
------------------------------------------------- */

foreach ($ticketTypes as $ticket) {

    if (
        (int)$ticket['quantity_available'] >
        (int)$ticket['quantity_sold']
    ) {

        $selectedTicket = (int)$ticket['ticket_type_id'];
        break;
    }
}

/* -------------------------------------------------
   HANDLE BOOKING SUBMISSION
------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $formName = trim($_POST['attendee_name'] ?? '');
    $formEmail = trim($_POST['attendee_email'] ?? '');
    $formPhone = trim($_POST['attendee_phone'] ?? '');

    $formQuantity = (int)($_POST['ticket_quantity'] ?? 1);
    $selectedTicket = (int)($_POST['ticket_type_id'] ?? 0);

    if (
        $formName === '' ||
        !filter_var($formEmail, FILTER_VALIDATE_EMAIL) ||
        $formPhone === ''
    ) {

        $registrationError =
            'Please enter your name, a valid email address and phone number.';

    } elseif ($formQuantity < 1 || $formQuantity > 10) {

        $registrationError =
            'You can book between 1 and 10 tickets per booking.';

    } elseif ($selectedTicket < 1) {

        $registrationError =
            'Please select a ticket type.';

    } else {

        $userId = !empty($_SESSION['user_id'])
            ? (int)$_SESSION['user_id']
            : null;

        try {

            $pdo->beginTransaction();

            /* LOCK SELECTED TICKET */

            $checkTicket = $pdo->prepare("
                SELECT *
                FROM event_ticket_types
                WHERE ticket_type_id = ?
                AND event_id = ?
                AND is_active = 1
                LIMIT 1
                FOR UPDATE
            ");

            $checkTicket->execute([
                $selectedTicket,
                $id
            ]);

            $ticket = $checkTicket->fetch();

            if (!$ticket) {

                throw new Exception(
                    'The selected ticket is not available.'
                );
            }

            $remainingTickets =
                (int)$ticket['quantity_available'] -
                (int)$ticket['quantity_sold'];

            if ($remainingTickets < $formQuantity) {

                throw new Exception(
                    'Sorry, there are only ' .
                    max(0, $remainingTickets) .
                    ' tickets remaining for this ticket type.'
                );
            }

            /* CALCULATE TOTAL */

            $unitPrice = (float)$ticket['ticket_price'];

            $totalAmount = $unitPrice * $formQuantity;

            /* GENERATE BOOKING REFERENCE */

            $bookingReference =
                'ESL-' . strtoupper(bin2hex(random_bytes(4)));

            /* GENERATE QR VERIFICATION TOKEN */

            $verificationToken = bin2hex(random_bytes(32));

            /* SAVE BOOKING */

            $insert = $pdo->prepare("
                INSERT INTO event_registrations
                (
                    user_id,
                    attendee_name,
                    attendee_email,
                    attendee_phone,
                    event_id,
                    ticket_type_id,
                    ticket_quantity,
                    total_amount,
                    booking_reference,
                    verification_token,
                    payment_status,
                    booking_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', 'pending')
            ");

            $insert->execute([
                $userId,
                $formName,
                $formEmail,
                $formPhone,
                $id,
                $selectedTicket,
                $formQuantity,
                $totalAmount,
                $bookingReference,
                $verificationToken
            ]);

            /* UPDATE RESERVED TICKET QUANTITY */

            $updateTicket = $pdo->prepare("
                UPDATE event_ticket_types
                SET quantity_sold = quantity_sold + ?
                WHERE ticket_type_id = ?
                AND quantity_sold + ? <= quantity_available
            ");

            $updateTicket->execute([
                $formQuantity,
                $selectedTicket,
                $formQuantity
            ]);

            if ($updateTicket->rowCount() !== 1) {

                throw new Exception(
                    'Ticket availability changed. Please try again.'
                );
            }

            $pdo->commit();

            header(
                'Location: payment.php?ref=' .
                urlencode($bookingReference)
            );

            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $registrationError =
                'We could not complete your booking. Please try again.';

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $registrationError = $e->getMessage();
        }
    }
}

/* -------------------------------------------------
   EVENT INFORMATION
------------------------------------------------- */

$eventDate = date(
    'l, d F Y',
    strtotime($event['event_date'])
);

$startTime = !empty($event['start_time'])
    ? date('g:i A', strtotime($event['start_time']))
    : 'Time to be announced';

$endTime = !empty($event['end_time'])
    ? date('g:i A', strtotime($event['end_time']))
    : '';

$poster = !empty($event['poster'])
    ? $event['poster']
    : 'assets/images/events/hero.jpg';

/* -------------------------------------------------
   WHATSAPP CONTACT
------------------------------------------------- */

$whatsappNumber = preg_replace(
    '/\D+/',
    '',
    $event['enquiry_phone'] ?? ''
);

/* -------------------------------------------------
   FIND LOWEST AVAILABLE TICKET PRICE
------------------------------------------------- */

$availablePrices = [];

foreach ($ticketTypes as $ticket) {

    if (
        (int)$ticket['quantity_available'] >
        (int)$ticket['quantity_sold']
    ) {

        $availablePrices[] = (float)$ticket['ticket_price'];
    }
}

$startingPrice = !empty($availablePrices)
    ? min($availablePrices)
    : null;

require __DIR__ . '/includes/header.php';
?>

<section class="event-detail-page">

    <div class="event-detail-top">

        <a href="events.php" class="event-back-link">
            ← Back to all events
        </a>

    </div>

    <div class="event-detail-layout">

        <!-- MAIN EVENT INFORMATION -->

        <div class="event-detail-main">

            <div class="event-detail-poster">

                <img
                    src="<?= e($poster) ?>"
                    alt="<?= e($event['title']) ?>"
                >

                <?php if (!empty($event['is_featured'])): ?>

                    <span class="event-featured-label">
                        FEATURED EVENT
                    </span>

                <?php endif; ?>

            </div>

            <div class="event-detail-content">

                <span class="eyebrow blue">
                    <?= e($event['category_name'] ?? 'ExploreSL Events') ?>
                </span>

                <h1><?= e($event['title']) ?></h1>

                <!-- EVENT DESCRIPTION -->

                <div class="event-detail-description">

                    <h2>About this experience</h2>

                    <p>
                        <?= nl2br(e(
                            $event['description'] ??
                            'More event information will be available soon.'
                        )) ?>
                    </p>

                </div>

                <!-- ORGANISER AND CONTACT INFORMATION -->

                <div class="event-detail-organizer">

                    <span class="eyebrow blue">
                        THE ORGANISER
                    </span>

                    <h3>
                        <?= e(
                            $event['organizer_name'] ?: 'Event Organiser'
                        ) ?>
                    </h3>

                    <?php if (
                        $whatsappNumber ||
                        !empty($event['enquiry_instagram']) ||
                        !empty($event['enquiry_email']) ||
                        !empty($event['enquiry_url'])
                    ): ?>

                        <div class="event-organizer-contact">

                            <p>
                                Have questions about this event?
                                Get in touch with the organiser.
                            </p>

                            <div class="event-contact-links">

                                <?php if ($whatsappNumber): ?>

                                    <a
                                        href="https://wa.me/<?= e($whatsappNumber) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="event-contact-btn whatsapp-contact-btn"
                                    >
                                        <span>WhatsApp</span>
                                        Chat with organiser ↗
                                    </a>

                                <?php endif; ?>

                                <?php if (!empty($event['enquiry_instagram'])): ?>

                                    <a
                                        href="<?= e($event['enquiry_instagram']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="event-contact-btn instagram-contact-btn"
                                    >
                                        <span>Instagram</span>
                                        Visit organiser's Instagram ↗
                                    </a>

                                <?php endif; ?>

                                <?php if (!empty($event['enquiry_email'])): ?>

                                    <a
                                        href="mailto:<?= e($event['enquiry_email']) ?>"
                                        class="event-contact-btn email-contact-btn"
                                    >
                                        <span>Email</span>
                                        Contact via email ↗
                                    </a>

                                <?php endif; ?>

                                <?php if (!empty($event['enquiry_url'])): ?>

                                    <a
                                        href="<?= e($event['enquiry_url']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="event-contact-btn"
                                    >
                                        <span>Enquiries</span>
                                        Visit enquiry page ↗
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- EVENT SIDEBAR -->

        <aside class="event-detail-sidebar">

            <div class="event-booking-card">

                <span class="eyebrow blue">
                    SAVE YOUR SPOT
                </span>

                <h2>Make it a date.</h2>

                <div class="event-info-item">

                    <span>DATE</span>

                    <strong><?= e($eventDate) ?></strong>

                </div>

                <?php if (
                    !empty($event['end_date']) &&
                    $event['end_date'] !== $event['event_date']
                ): ?>

                    <div class="event-info-item">

                        <span>ENDS</span>

                        <strong>
                            <?= e(date(
                                'd F Y',
                                strtotime($event['end_date'])
                            )) ?>
                        </strong>

                    </div>

                <?php endif; ?>

                <div class="event-info-item">

                    <span>TIME</span>

                    <strong>
                        <?= e($startTime) ?>
                        <?= $endTime ? ' – ' . e($endTime) : '' ?>
                    </strong>

                </div>

                <div class="event-info-item">

                    <span>LOCATION</span>

                    <strong><?= e($event['location']) ?></strong>

                </div>

                <div class="event-info-item">

                    <span>TICKETS FROM</span>

                    <strong>
                        <?= $startingPrice !== null
                            ? 'NLe ' . number_format($startingPrice, 2)
                            : 'Sold out' ?>
                    </strong>

                </div>

                <a href="#event-registration" class="event-register-btn">
                    Get tickets <span>↗</span>
                </a>

                <p class="event-booking-note">
                    Your next Sierra Leone experience starts here.
                </p>

            </div>

        </aside>

    </div>

    <!-- EVENT BOOKING SECTION -->

    <section
        class="event-registration-placeholder"
        id="event-registration"
    >

        <span class="eyebrow blue">
            BE PART OF IT
        </span>

        <h2>Choose your <em>tickets.</em></h2>

        <p>
            Select your preferred ticket type and complete your booking.
        </p>

        <?php if ($registrationSuccess): ?>

            <div class="registration-success">
                <?= e($registrationSuccess) ?>
            </div>

        <?php endif; ?>

        <?php if ($registrationError): ?>

            <div class="registration-error">
                <?= e($registrationError) ?>
            </div>

        <?php endif; ?>

        <?php if (empty($ticketTypes)): ?>

            <div class="registration-error">
                Tickets are not currently available for this event.
            </div>

        <?php else: ?>

            <form
                method="POST"
                action="event-details.php?id=<?= $id ?>#event-registration"
                class="event-registration-form"
                id="eventBookingForm"
            >

                <!-- TICKET TYPE -->

                <div class="event-form-group">

                    <label for="ticket_type_id">
                        Choose your ticket
                    </label>

                    <select
                        id="ticket_type_id"
                        name="ticket_type_id"
                        required
                    >

                        <option value="">
                            Select a ticket type
                        </option>

                        <?php foreach ($ticketTypes as $ticket): ?>

                            <?php
                            $remaining =
                                (int)$ticket['quantity_available'] -
                                (int)$ticket['quantity_sold'];

                            $soldOut = $remaining <= 0;
                            ?>

                            <option
                                value="<?= (int)$ticket['ticket_type_id'] ?>"
                                data-price="<?= e((string)$ticket['ticket_price']) ?>"
                                data-remaining="<?= $remaining ?>"
                                <?= (
                                    $selectedTicket ===
                                    (int)$ticket['ticket_type_id']
                                ) ? 'selected' : '' ?>
                                <?= $soldOut ? 'disabled' : '' ?>
                            >

                                <?= e($ticket['ticket_name']) ?>
                                — NLe <?= number_format(
                                    (float)$ticket['ticket_price'],
                                    2
                                ) ?>

                                <?= $soldOut ? '(SOLD OUT)' : '' ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- TICKET QUANTITY -->

                <div class="event-form-group">

                    <label for="ticket_quantity">
                        Number of tickets
                    </label>

                    <input
                        type="number"
                        id="ticket_quantity"
                        name="ticket_quantity"
                        min="1"
                        max="10"
                        value="<?= e((string)$formQuantity) ?>"
                        required
                    >

                    <small id="ticketAvailability">
                        Select a ticket type to see availability.
                    </small>

                </div>

                <!-- BOOKING TOTAL -->

                <div class="ticket-total-box">

                    <span>YOUR BOOKING TOTAL</span>

                    <strong id="bookingTotal">
                        NLe 0.00
                    </strong>

                    <small>
                        Final amount is calculated securely by the server.
                    </small>

                </div>

                <!-- ATTENDEE NAME -->

                <div class="event-form-group">

                    <label for="attendee_name">
                        Full name
                    </label>

                    <input
                        type="text"
                        id="attendee_name"
                        name="attendee_name"
                        value="<?= e($formName) ?>"
                        placeholder="Enter your full name"
                        maxlength="150"
                        required
                    >

                </div>

                <!-- EMAIL -->

                <div class="event-form-group">

                    <label for="attendee_email">
                        Email address
                    </label>

                    <input
                        type="email"
                        id="attendee_email"
                        name="attendee_email"
                        value="<?= e($formEmail) ?>"
                        placeholder="Enter your email"
                        maxlength="180"
                        required
                    >

                </div>

                <!-- PHONE -->

                <div class="event-form-group">

                    <label for="attendee_phone">
                        Phone number
                    </label>

                    <input
                        type="tel"
                        id="attendee_phone"
                        name="attendee_phone"
                        value="<?= e($formPhone) ?>"
                        placeholder="Enter your phone number"
                        maxlength="30"
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="event-register-btn"
                    id="bookingSubmit"
                >
                    Confirm my booking →
                </button>

                <p class="event-booking-note">
                    Your booking will be recorded with payment marked
                    as unpaid. Online payment processing will be added
                    separately.
                </p>

            </form>

        <?php endif; ?>

    </section>

</section>

<!-- BOOKING TOTAL CALCULATOR -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const ticketSelect =
        document.getElementById('ticket_type_id');

    const quantityInput =
        document.getElementById('ticket_quantity');

    const totalDisplay =
        document.getElementById('bookingTotal');

    const availabilityDisplay =
        document.getElementById('ticketAvailability');

    const submitButton =
        document.getElementById('bookingSubmit');

    function updateBookingTotal() {

        if (!ticketSelect || !quantityInput || !totalDisplay) {
            return;
        }

        const selectedOption =
            ticketSelect.options[ticketSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {

            totalDisplay.textContent = 'NLe 0.00';

            if (availabilityDisplay) {
                availabilityDisplay.textContent =
                    'Select a ticket type to see availability.';
            }

            if (submitButton) {
                submitButton.disabled = true;
            }

            return;
        }

        const price = parseFloat(
            selectedOption.dataset.price || 0
        );

        const remaining = parseInt(
            selectedOption.dataset.remaining || 0
        );

        const quantity = Math.max(
            1,
            Math.min(10, parseInt(quantityInput.value) || 1)
        );

        quantityInput.value = quantity;

        const total = price * quantity;

        totalDisplay.textContent =
            'NLe ' + total.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

        if (availabilityDisplay) {

            availabilityDisplay.textContent =
                remaining + ' tickets remaining for this option.';

            if (remaining < quantity) {

                availabilityDisplay.textContent =
                    'Only ' + remaining +
                    ' tickets are available. Reduce your quantity.';

            }
        }

        if (submitButton) {

            submitButton.disabled =
                remaining < quantity || remaining <= 0;

        }
    }

    if (ticketSelect && quantityInput) {

        ticketSelect.addEventListener(
            'change',
            updateBookingTotal
        );

        quantityInput.addEventListener(
            'input',
            updateBookingTotal
        );

        updateBookingTotal();
    }

    <?php if ($registrationSuccess): ?>

    const registrationSection =
        document.getElementById('event-registration');

    if (registrationSection) {

        registrationSection.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

    }

    <?php endif; ?>

});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
