
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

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
    echo '<section class="section"><h1>Event not found</h1><p>This event may no longer be available.</p><a href="events.php">Explore other events</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $event['title'];

$registrationError = '';

$registrationSuccess = $_SESSION['event_registration_success'] ?? '';
unset($_SESSION['event_registration_success']);

if ($registrationSuccess) {
    echo '<script>
        window.addEventListener("load", function() {
            document.getElementById("event-registration").scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
        });
    </script>';
}
unset($_SESSION['event_registration_success']);

$formName = '';
$formEmail = '';
$formPhone = '';
$formQuantity = 1;

// Pre-fill details for logged-in members
if (!empty($_SESSION['user_id'])) {
    $userStmt = $pdo->prepare(
        "SELECT name, email FROM users WHERE user_id = ?"
    );
    $userStmt->execute([$_SESSION['user_id']]);
    $currentUser = $userStmt->fetch();

    if ($currentUser) {
        $formName = $currentUser['name'];
        $formEmail = $currentUser['email'];
    }
}

// Handle event registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $formName = trim($_POST['attendee_name'] ?? '');
    $formEmail = trim($_POST['attendee_email'] ?? '');
    $formPhone = trim($_POST['attendee_phone'] ?? '');
    $formQuantity = (int)($_POST['ticket_quantity'] ?? 1);

    if ($formName === '' || !filter_var($formEmail, FILTER_VALIDATE_EMAIL) || $formPhone === '') {
        $registrationError = 'Please enter your name, a valid email address and phone number.';
    } elseif ($formQuantity < 1 || $formQuantity > 10) {
        $registrationError = 'You can register between 1 and 10 tickets per booking.';
    } else {

        $userId = !empty($_SESSION['user_id'])
            ? (int)$_SESSION['user_id']
            : null;

        try {
            $insert = $pdo->prepare("
                INSERT INTO event_registrations
                (
                    user_id,
                    attendee_name,
                    attendee_email,
                    attendee_phone,
                    event_id,
                    ticket_quantity
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $insert->execute([
                $userId,
                $formName,
                $formEmail,
                $formPhone,
                $id,
                $formQuantity
            ]);

            $_SESSION['event_registration_success'] =
                'Your registration has been received successfully!';

            header('Location: event-details.php?id=' . $id);
            exit;

        } catch (PDOException $e) {
            $registrationError =
                'We could not complete your registration. Please try again.';
        }
    }
}

$eventDate = date('l, d F Y', strtotime($event['event_date']));

$startTime = !empty($event['start_time'])
    ? date('g:i A', strtotime($event['start_time']))
    : 'Time to be announced';

$endTime = !empty($event['end_time'])
    ? date('g:i A', strtotime($event['end_time']))
    : '';

$poster = !empty($event['poster'])
    ? $event['poster']
    : 'assets/images/events/hero.jpg';

require __DIR__ . '/includes/header.php';
?>

<section class="event-detail-page">

    <div class="event-detail-top">
        <a href="events.php" class="event-back-link">
            ← Back to all events
        </a>
    </div>

    <div class="event-detail-layout">

        <div class="event-detail-main">

            <div class="event-detail-poster">
                <img src="<?= e($poster) ?>"
                     alt="<?= e($event['title']) ?>">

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

                <div class="event-detail-description">
                    <h2>About this experience</h2>

                    <p>
                        <?= nl2br(e($event['description'] ?? 'More event information will be available soon.')) ?>
                    </p>
                </div>

                <div class="event-detail-organizer">
                    <span class="eyebrow blue">THE ORGANISER</span>
                    <h3>
                        <?= e($event['organizer_name'] ?: 'Event Organiser') ?>
                    </h3>
                </div>

            </div>
        </div>

        <aside class="event-detail-sidebar">

            <div class="event-booking-card">

                <span class="eyebrow blue">SAVE YOUR SPOT</span>

                <h2>Make it a date.</h2>

                <div class="event-info-item">
                    <span>DATE</span>
                    <strong><?= e($eventDate) ?></strong>
                </div>

                <?php if (!empty($event['end_date']) && $event['end_date'] !== $event['event_date']): ?>
                    <div class="event-info-item">
                        <span>ENDS</span>
                        <strong><?= e(date('d F Y', strtotime($event['end_date']))) ?></strong>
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
                    <span>TICKET PRICE</span>
                    <strong>
                        <?= $event['ticket_price'] !== null
                            ? 'NLe ' . number_format((float)$event['ticket_price'], 2)
                            : 'To be announced' ?>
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

    <!-- EVENT REGISTRATION FORM -->

    <section class="event-registration-placeholder" id="event-registration">

        <span class="eyebrow blue">BE PART OF IT</span>

        <h2>Ready to <em>join us?</em></h2>

        <p>Complete the form below to register for this event.</p>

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

        <form method="POST"
              action="event-details.php?id=<?= $id ?>#event-registration"
              class="event-registration-form">

            <div class="event-form-group">
                <label for="attendee_name">Full name</label>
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

            <div class="event-form-group">
                <label for="attendee_email">Email address</label>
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

            <div class="event-form-group">
                <label for="attendee_phone">Phone number</label>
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

            <div class="event-form-group">
                <label for="ticket_quantity">Number of tickets</label>
                <input
                    type="number"
                    id="ticket_quantity"
                    name="ticket_quantity"
                    min="1"
                    max="10"
                    value="<?= e((string)$formQuantity) ?>"
                    required
                >
            </div>

            <button type="submit" class="event-register-btn">
                Complete registration →
            </button>

            <p class="event-booking-note">
                Registration does not process payment.
                Payment arrangements will be provided separately.
            </p>

        </form>

    </section>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
