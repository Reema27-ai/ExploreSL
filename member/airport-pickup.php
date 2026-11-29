
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$pageTitle = 'Airport Pickup';
$pickupCountStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
    AND booking_status IN ('pending', 'confirmed')
    AND arrival_date >= CURDATE()
");

$pickupCountStmt->execute([$userId]);
$upcomingPickups = (int) $pickupCountStmt->fetchColumn();

if (empty($_SESSION['pickup_csrf'])) {
    $_SESSION['pickup_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

$stmt = $pdo->query("
    SELECT *
    FROM airport_pickup_vehicles
    WHERE is_active = 1
    ORDER BY price ASC
");

$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['pickup_csrf'], $token)) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } else {

        $airport = trim($_POST['airport_name'] ?? '');
        $airline = trim($_POST['airline'] ?? '');
        $flightNumber = trim($_POST['flight_number'] ?? '');
        $arrivalDate = $_POST['arrival_date'] ?? '';
        $arrivalTime = $_POST['arrival_time'] ?? '';
        $passengers = (int) ($_POST['passenger_count'] ?? 0);
        $luggage = (int) ($_POST['luggage_count'] ?? 0);
        $destinationType = trim($_POST['destination_type'] ?? '');
        $destinationName = trim($_POST['destination_name'] ?? '');
        $destinationAddress = trim($_POST['destination_address'] ?? '');
        $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
        $specialRequests = trim($_POST['special_requests'] ?? '');

        if (
            !$airport || !$airline || !$flightNumber ||
            !$arrivalDate || !$arrivalTime ||
            $passengers < 1 || $luggage < 0 ||
            !$destinationType || !$destinationName ||
            !$destinationAddress || !$vehicleId
        ) {
            $error = 'Please complete all required fields.';
        } elseif (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $arrivalDate) ||
            $arrivalDate < date('Y-m-d')
        ) {
            $error = 'Please select a valid arrival date.';
        } elseif (
            !preg_match('/^\d{2}:\d{2}$/', $arrivalTime)
        ) {
            $error = 'Please enter a valid arrival time.';
        } else {

            $vehicleStmt = $pdo->prepare("
                SELECT *
                FROM airport_pickup_vehicles
                WHERE vehicle_id = ? AND is_active = 1
                LIMIT 1
            ");

            $vehicleStmt->execute([$vehicleId]);
            $vehicle = $vehicleStmt->fetch(PDO::FETCH_ASSOC);

            if (!$vehicle) {
                $error = 'Please select a valid vehicle.';
            } elseif (
                $passengers > (int) $vehicle['passenger_capacity'] ||
                $luggage > (int) $vehicle['luggage_capacity']
            ) {
                $error = 'The selected vehicle cannot accommodate your passengers or luggage.';
            } else {

                try {
                    $bookingReference = 'EXP-' . strtoupper(bin2hex(random_bytes(4)));

                    $insert = $pdo->prepare("
                        INSERT INTO airport_pickup_bookings (
                            user_id,
                            booking_reference,
                            airport_name,
                            airline,
                            flight_number,
                            arrival_date,
                            arrival_time,
                            passenger_count,
                            luggage_count,
                            destination_type,
                            destination_name,
                            destination_address,
                            vehicle_type,
                            special_requests,
                            total_amount,
                            payment_status,
                            booking_status
                        ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                            'unpaid',
                            'pending'
                        )
                    ");

                    $insert->execute([
                        $userId,
                        $bookingReference,
                        $airport,
                        $airline,
                        $flightNumber,
                        $arrivalDate,
                        $arrivalTime,
                        $passengers,
                        $luggage,
                        $destinationType,
                        $destinationName,
                        $destinationAddress,
                        $vehicle['vehicle_name'],
                        $specialRequests,
                        $vehicle['price']
                    ]);

                    $_SESSION['pickup_csrf'] = bin2hex(random_bytes(32));

                    header(
    'Location: pickup-payment.php?reference=' . urlencode($bookingReference)
);
exit;

                } catch (PDOException $e) {
                    $error = 'Something went wrong while creating your booking. Please try again.';
                }
            }
        }
    }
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

                <a href="airport-pickup.php" class="dashboard-nav-link active" aria-current="page">
                    <span class="dashboard-nav-icon">✈</span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">▤</span>
                    My Bookings
                    <?php if ($upcomingPickups > 0): ?>
                        <span class="dashboard-nav-count"><?= $upcomingPickups ?></span>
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

<div class="airport-pickup-page">

    <!-- HERO -->
    <section class="pickup-hero">
        <div class="container">
            <div class="pickup-hero-content">

                <span class="pickup-eyebrow">
                    YOUR JOURNEY STARTS HERE
                </span>

                <h1>
                    Land in Sierra Leone.<br>
                    <em>Travel in comfort.</em>
                </h1>

                <p>
                    Leave the airport arrangements to us.
                    Choose your vehicle, share your arrival details
                    and plan your journey before you even land.
                </p>

            </div>
        </div>
    </section>

    <div class="container">

        <!-- INTRO -->
        <div class="pickup-intro">
            <span class="pickup-eyebrow">EXPLORE WITH EASE</span>

            <h2>Arrange your airport transfer.</h2>

            <p>
                A smoother arrival begins with a little planning.
                Complete the details below to arrange your journey
                from the airport to your destination.
            </p>
        </div>

        <!-- PROGRESS -->
        <div class="pickup-progress">

            <div class="pickup-progress-step active">
                <span class="pickup-progress-number">01</span>
                Flight
            </div>

            <div class="pickup-progress-step">
                <span class="pickup-progress-number">02</span>
                Passengers
            </div>

            <div class="pickup-progress-step">
                <span class="pickup-progress-number">03</span>
                Destination
            </div>

            <div class="pickup-progress-step">
                <span class="pickup-progress-number">04</span>
                Vehicle
            </div>

            <div class="pickup-progress-step">
                <span class="pickup-progress-number">05</span>
                Review
            </div>

        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger pickup-page-alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="pickup-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['pickup_csrf']) ?>"
            >

            <div class="pickup-layout">

                <!-- MAIN FORM -->
                <div>

                    <!-- FLIGHT -->
                    <section class="pickup-section">

                        <div class="pickup-section-heading">
                            <div class="pickup-section-icon">✈</div>

                            <div>
                                <h3>Flight information</h3>
                                <p>Tell us when you're arriving in Sierra Leone.</p>
                            </div>
                        </div>

                        <div class="pickup-field">
                            <label>Arrival airport</label>

                            <select name="airport_name" class="form-control" required>
                                <option value="Freetown International Airport (Lungi)">
                                    Freetown International Airport (Lungi)
                                </option>
                            </select>
                        </div>

                        <div class="row">

                            <div class="col-md-6 pickup-field">
                                <label>Airline</label>

                                <input
                                    type="text"
                                    name="airline"
                                    class="form-control"
                                    placeholder="e.g. Qatar Airways"
                                    required
                                >
                            </div>

                            <div class="col-md-6 pickup-field">
                                <label>Flight number</label>

                                <input
                                    type="text"
                                    name="flight_number"
                                    class="form-control"
                                    placeholder="e.g. QR145"
                                    required
                                >
                            </div>

                            <div class="col-md-6 pickup-field">
                                <label>Arrival date</label>

                                <input
                                    type="date"
                                    name="arrival_date"
                                    class="form-control"
                                    min="<?= date('Y-m-d') ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6 pickup-field">
                                <label>Arrival time</label>

                                <input
                                    type="time"
                                    name="arrival_time"
                                    class="form-control"
                                    required
                                >
                            </div>

                        </div>

                    </section>

                    <!-- PASSENGERS -->
                    <section class="pickup-section">

                        <div class="pickup-section-heading">
                            <div class="pickup-section-icon">♙</div>

                            <div>
                                <h3>Passenger details</h3>
                                <p>Let's make sure everyone travels comfortably.</p>
                            </div>
                        </div>

                        <div class="row">

                            <div class="col-md-6 pickup-field">
                                <label>Number of passengers</label>

                                <input
                                    type="number"
                                    name="passenger_count"
                                    class="form-control"
                                    min="1"
                                    value="1"
                                    required
                                >
                            </div>

                            <div class="col-md-6 pickup-field">
                                <label>Number of luggage bags</label>

                                <input
                                    type="number"
                                    name="luggage_count"
                                    class="form-control"
                                    min="0"
                                    value="1"
                                    required
                                >
                            </div>

                        </div>

                    </section>

                    <!-- DESTINATION -->
                    <section class="pickup-section">

                        <div class="pickup-section-heading">
                            <div class="pickup-section-icon">⌖</div>

                            <div>
                                <h3>Your destination</h3>
                                <p>Where would you like your driver to take you?</p>
                            </div>
                        </div>

                        <div class="pickup-field">
                            <label>Destination type</label>

                            <select
                                name="destination_type"
                                class="form-control"
                                required
                            >
                                <option value="">Choose destination type</option>
                                <option value="Hotel">Hotel</option>
                                <option value="Home">Home / Residence</option>
                                <option value="Business">Business / Office</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="pickup-field">
                            <label>Hotel or destination name</label>

                            <input
                                type="text"
                                name="destination_name"
                                class="form-control"
                                placeholder="e.g. Radisson Blu Mammy Yoko Hotel"
                                required
                            >
                        </div>

                        <div class="pickup-field">
                            <label>Full destination address</label>

                            <textarea
                                name="destination_address"
                                class="form-control"
                                rows="3"
                                placeholder="Enter the full address or location details"
                                required
                            ></textarea>
                        </div>

                    </section>

                    <!-- VEHICLES -->
                    <section class="pickup-section">

                        <div class="pickup-section-heading">
                            <div class="pickup-section-icon">🚘</div>

                            <div>
                                <h3>Choose your ride</h3>
                                <p>Select a vehicle that suits your group and luggage.</p>
                            </div>
                        </div>

                        <div class="pickup-vehicle-grid">

                            <?php foreach ($vehicles as $vehicle): ?>

                                <label class="pickup-vehicle-card">

                                    <input
                                        type="radio"
                                        name="vehicle_id"
                                        value="<?= (int) $vehicle['vehicle_id'] ?>"
                                        data-price="<?= e((string) $vehicle['price']) ?>"
                                        data-name="<?= e($vehicle['vehicle_name']) ?>"
                                        required
                                    >

                                    <div class="pickup-vehicle-icon">
                                        <?php
                                        $vehicleName = strtolower($vehicle['vehicle_name']);

                                        if (str_contains($vehicleName, 'sedan')) {
                                            echo '🚗';
                                        } elseif (str_contains($vehicleName, 'suv')) {
                                            echo '🚙';
                                        } else {
                                            echo '🚐';
                                        }
                                        ?>
                                    </div>

                                    <span class="pickup-vehicle-name">
                                        <?= e($vehicle['vehicle_name']) ?>
                                    </span>

                                    <div class="pickup-vehicle-description">
                                        <?= e($vehicle['description'] ?? '') ?>
                                    </div>

                                    <div class="pickup-vehicle-capacity">
                                        <span>♙ <?= (int) $vehicle['passenger_capacity'] ?> passengers</span>
                                        <span>▣ <?= (int) $vehicle['luggage_capacity'] ?> bags</span>
                                    </div>

                                    <span class="pickup-vehicle-price">
                                        NLe <?= number_format((float) $vehicle['price'], 2) ?>
                                        <small>/ transfer</small>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                        <?php if (empty($vehicles)): ?>
                            <p class="text-muted">
                                No vehicles are currently available.
                            </p>
                        <?php endif; ?>

                    </section>

                    <!-- REQUESTS -->
                    <section class="pickup-section">

                        <div class="pickup-section-heading">
                            <div class="pickup-section-icon">✦</div>

                            <div>
                                <h3>Anything else we should know?</h3>
                                <p>Share any additional information for your driver.</p>
                            </div>
                        </div>

                        <div class="pickup-field">
                            <label>Special requests <span class="text-muted">(optional)</span></label>

                            <textarea
                                name="special_requests"
                                class="form-control"
                                rows="4"
                                placeholder="Additional information, accessibility needs or other requests..."
                            ></textarea>
                        </div>

                    </section>

                    <button
                        type="submit"
                        class="pickup-submit"
                        <?= empty($vehicles) ? 'disabled' : '' ?>
                    >
                        Continue to booking confirmation →
                    </button>

                    <div class="pickup-trust-note">
                        <span>✓</span>
                        This is a university project demonstration. No real payment will be collected.
                    </div>

                </div>

                <!-- BOOKING SUMMARY -->
                <aside class="pickup-summary">

                    <h3>Your journey, simplified.</h3>

                    <p>
                        A little preparation makes arriving in a new country
                        so much easier.
                    </p>

                    <div class="pickup-summary-divider"></div>

                    <div class="pickup-summary-label">Pickup location</div>

                    <div class="pickup-summary-value">
                        Freetown International Airport
                    </div>

                    <div class="pickup-summary-divider"></div>

                    <div class="pickup-summary-label">Selected vehicle</div>

                    <div class="pickup-summary-value" id="summaryVehicle">
                        Choose a vehicle
                    </div>

                    <div class="pickup-summary-divider"></div>

                    <div class="pickup-summary-label">Estimated transfer price</div>

                    <div class="pickup-summary-price" id="summaryPrice">
                        NLe 0.00
                    </div>

                    <div class="pickup-summary-note">
                        Illustrative university demonstration prices.
                        Final booking details will be shown on the confirmation page.
                    </div>

                    <div class="pickup-summary-divider"></div>

                    <div class="pickup-summary-label">Your booking journey</div>

                    <div class="pickup-summary-value">
                        01. Share flight details
                    </div>

                    <div class="pickup-summary-value mt-3">
                        02. Choose your vehicle
                    </div>

                    <div class="pickup-summary-value mt-3">
                        03. Review your booking
                    </div>

                    <div class="pickup-summary-value mt-3">
                        04. Demo payment
                    </div>

                </aside>

            </div>

        </form>

    </div>

</div>

<script>
document.querySelectorAll('input[name="vehicle_id"]').forEach(function(vehicle) {

    vehicle.addEventListener('change', function() {

        const price = Number(this.dataset.price);
        const name = this.dataset.name;

        document.getElementById('summaryVehicle').textContent = name;

        document.getElementById('summaryPrice').textContent =
            'NLe ' + price.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

    });

});
</script>

        </div><!-- /.dashboard-main -->

    </div><!-- /.dashboard-shell -->

</section><!-- /.member-dashboard -->

<?php require __DIR__ . '/../includes/footer.php'; ?>
