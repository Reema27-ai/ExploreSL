
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$msg = '';
$error = '';

/* -------------------------------------------------
   IMAGE UPLOAD HELPER
------------------------------------------------- */

function admin_event_upload_image($file, $folder)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('An image upload failed. Please try again.');
    }

    if ($file['size'] > 8 * 1024 * 1024) {
        throw new RuntimeException('Each image must be smaller than 8MB.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif'
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WEBP and GIF images are allowed.');
    }

    $root = dirname(__DIR__);
    $uploadDirectory = $root . '/assets/images/events/' . $folder;

    if (!is_dir($uploadDirectory)) {
        if (!mkdir($uploadDirectory, 0755, true)) {
            throw new RuntimeException('Could not create the image folder.');
        }
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];

    if (!move_uploaded_file(
        $file['tmp_name'],
        $uploadDirectory . '/' . $filename
    )) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return 'assets/images/events/' . $folder . '/' . $filename;
}

/* -------------------------------------------------
   URL HELPER
------------------------------------------------- */

function admin_event_clean_url($value)
{
    $value = trim($value ?? '');

    if ($value === '') {
        return null;
    }

    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Please enter a valid URL.');
    }

    $scheme = strtolower(parse_url($value, PHP_URL_SCHEME) ?? '');

    if (!in_array($scheme, ['http', 'https'], true)) {
        throw new RuntimeException('Links must begin with http:// or https://.');
    }

    return $value;
}

/* -------------------------------------------------
   LOAD CATEGORIES
------------------------------------------------- */

$categories = $pdo->query("
    SELECT category_id, category_name
    FROM event_categories
    ORDER BY category_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* -------------------------------------------------
   HANDLE FORM ACTIONS
------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    try {

        /* ADD OR UPDATE EVENT */

        if ($action === 'add' || $action === 'update') {

            $eventId = (int)($_POST['event_id'] ?? 0);

            $title = trim($_POST['title'] ?? '');
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $eventDate = $_POST['event_date'] ?? '';
            $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
            $startTime = !empty($_POST['start_time']) ? $_POST['start_time'] : null;
            $endTime = !empty($_POST['end_time']) ? $_POST['end_time'] : null;
            $location = trim($_POST['location'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $organizer = trim($_POST['organizer_name'] ?? '');

            $bookingUrl = admin_event_clean_url($_POST['booking_url'] ?? '');
            $enquiryUrl = admin_event_clean_url($_POST['enquiry_url'] ?? '');
            $enquiryInstagram = admin_event_clean_url($_POST['enquiry_instagram'] ?? '');

            $enquiryPhone = trim($_POST['enquiry_phone'] ?? '');
            $enquiryEmail = trim($_POST['enquiry_email'] ?? '');

            $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

            if ($title === '' || $eventDate === '' || $location === '') {
                throw new RuntimeException('Please complete the event title, date and location.');
            }

            if ($categoryId <= 0) {
                throw new RuntimeException('Please select an event category.');
            }

            if ($endDate && $endDate < $eventDate) {
                throw new RuntimeException('The event end date cannot be before its start date.');
            }

            if ($enquiryEmail !== '' && !filter_var($enquiryEmail, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Please enter a valid enquiry email address.');
            }

            $categoryStmt = $pdo->prepare("
                SELECT category_name
                FROM event_categories
                WHERE category_id = ?
            ");

            $categoryStmt->execute([$categoryId]);
            $categoryName = $categoryStmt->fetchColumn();

            if (!$categoryName) {
                throw new RuntimeException('The selected category does not exist.');
            }

            /* HANDLE MAIN POSTER */

            $poster = null;

            if (
                isset($_FILES['poster']) &&
                $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $poster = admin_event_upload_image(
                    $_FILES['poster'],
                    'posters'
                );
            }

            /* ADD EVENT */

            if ($action === 'add') {

                $stmt = $pdo->prepare("
                    INSERT INTO events (
                        title,
                        category_id,
                        category,
                        event_date,
                        end_date,
                        start_time,
                        end_time,
                        location,
                        description,
                        poster,
                        organizer_name,
                        booking_url,
                        enquiry_phone,
                        enquiry_email,
                        enquiry_url,
                        enquiry_instagram,
                        status,
                        is_featured
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                        'approved', ?
                    )
                ");

                $stmt->execute([
                    $title,
                    $categoryId,
                    $categoryName,
                    $eventDate,
                    $endDate,
                    $startTime,
                    $endTime,
                    $location,
                    $description,
                    $poster,
                    $organizer ?: null,
                    $bookingUrl,
                    $enquiryPhone ?: null,
                    $enquiryEmail ?: null,
                    $enquiryUrl,
                    $enquiryInstagram,
                    $isFeatured
                ]);

                $eventId = (int)$pdo->lastInsertId();

            } else {

                if ($eventId <= 0) {
                    throw new RuntimeException('Invalid event selected.');
                }

                /* UPDATE WITH NEW POSTER */

                if ($poster !== null) {

                    $stmt = $pdo->prepare("
                        UPDATE events SET
                            title = ?,
                            category_id = ?,
                            category = ?,
                            event_date = ?,
                            end_date = ?,
                            start_time = ?,
                            end_time = ?,
                            location = ?,
                            description = ?,
                            poster = ?,
                            organizer_name = ?,
                            booking_url = ?,
                            enquiry_phone = ?,
                            enquiry_email = ?,
                            enquiry_url = ?,
                            enquiry_instagram = ?,
                            is_featured = ?
                        WHERE event_id = ?
                    ");

                    $stmt->execute([
                        $title,
                        $categoryId,
                        $categoryName,
                        $eventDate,
                        $endDate,
                        $startTime,
                        $endTime,
                        $location,
                        $description,
                        $poster,
                        $organizer ?: null,
                        $bookingUrl,
                        $enquiryPhone ?: null,
                        $enquiryEmail ?: null,
                        $enquiryUrl,
                        $enquiryInstagram,
                        $isFeatured,
                        $eventId
                    ]);

                } else {

                    /* UPDATE WITHOUT NEW POSTER */

                    $stmt = $pdo->prepare("
                        UPDATE events SET
                            title = ?,
                            category_id = ?,
                            category = ?,
                            event_date = ?,
                            end_date = ?,
                            start_time = ?,
                            end_time = ?,
                            location = ?,
                            description = ?,
                            organizer_name = ?,
                            booking_url = ?,
                            enquiry_phone = ?,
                            enquiry_email = ?,
                            enquiry_url = ?,
                            enquiry_instagram = ?,
                            is_featured = ?
                        WHERE event_id = ?
                    ");

                    $stmt->execute([
                        $title,
                        $categoryId,
                        $categoryName,
                        $eventDate,
                        $endDate,
                        $startTime,
                        $endTime,
                        $location,
                        $description,
                        $organizer ?: null,
                        $bookingUrl,
                        $enquiryPhone ?: null,
                        $enquiryEmail ?: null,
                        $enquiryUrl,
                        $enquiryInstagram,
                        $isFeatured,
                        $eventId
                    ]);
                }
            }

            /* UPLOAD MULTIPLE GALLERY PHOTOS */

            if (
                isset($_FILES['gallery']['name']) &&
                is_array($_FILES['gallery']['name'])
            ) {

                $galleryCount = count($_FILES['gallery']['name']);

                if ($galleryCount > 15) {
                    throw new RuntimeException('You can upload a maximum of 15 gallery photos at once.');
                }

                for ($i = 0; $i < $galleryCount; $i++) {

                    if ($_FILES['gallery']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    $galleryFile = [
                        'name' => $_FILES['gallery']['name'][$i],
                        'type' => $_FILES['gallery']['type'][$i],
                        'tmp_name' => $_FILES['gallery']['tmp_name'][$i],
                        'error' => $_FILES['gallery']['error'][$i],
                        'size' => $_FILES['gallery']['size'][$i]
                    ];

                    $imagePath = admin_event_upload_image(
                        $galleryFile,
                        'gallery'
                    );

                    $galleryStmt = $pdo->prepare("
                        INSERT INTO event_gallery (event_id, image_path)
                        VALUES (?, ?)
                    ");

                    $galleryStmt->execute([$eventId, $imagePath]);
                }
            }

            header('Location: events.php?message=' .
                ($action === 'add' ? 'added' : 'updated'));
            exit;
        }

        /* -------------------------------------------------
           ADD TICKET TYPE
        ------------------------------------------------- */

        if ($action === 'ticket_add') {

            $eventId = (int)($_POST['event_id'] ?? 0);
            $ticketName = trim($_POST['ticket_name'] ?? '');
            $ticketPrice = $_POST['ticket_price'] ?? '';
            $ticketQuantity = (int)($_POST['ticket_quantity'] ?? 0);

            if ($eventId <= 0) {
                throw new RuntimeException('Invalid event selected.');
            }

            if ($ticketName === '') {
                throw new RuntimeException('Please enter a ticket name.');
            }

            if (!is_numeric($ticketPrice) || (float)$ticketPrice < 0) {
                throw new RuntimeException('Please enter a valid ticket price.');
            }

            if ($ticketQuantity < 1) {
                throw new RuntimeException('Ticket quantity must be at least 1.');
            }

            $eventCheck = $pdo->prepare("
                SELECT event_id FROM events WHERE event_id = ?
            ");
            $eventCheck->execute([$eventId]);

            if (!$eventCheck->fetchColumn()) {
                throw new RuntimeException('The selected event does not exist.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO event_ticket_types (
                    event_id,
                    ticket_name,
                    ticket_price,
                    quantity_available
                ) VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $eventId,
                $ticketName,
                $ticketPrice,
                $ticketQuantity
            ]);

            header('Location: events.php?edit=' . $eventId . '&message=ticket_added');
            exit;
        }

        /* -------------------------------------------------
           UPDATE TICKET TYPE
        ------------------------------------------------- */

        if ($action === 'ticket_update') {

            $eventId = (int)($_POST['event_id'] ?? 0);
            $ticketId = (int)($_POST['ticket_type_id'] ?? 0);
            $ticketName = trim($_POST['ticket_name'] ?? '');
            $ticketPrice = $_POST['ticket_price'] ?? '';
            $ticketQuantity = (int)($_POST['ticket_quantity'] ?? 0);

            if ($eventId <= 0 || $ticketId <= 0) {
                throw new RuntimeException('Invalid ticket selected.');
            }

            if ($ticketName === '') {
                throw new RuntimeException('Please enter a ticket name.');
            }

            if (!is_numeric($ticketPrice) || (float)$ticketPrice < 0) {
                throw new RuntimeException('Please enter a valid ticket price.');
            }

            if ($ticketQuantity < 1) {
                throw new RuntimeException('Ticket quantity must be at least 1.');
            }

            $stmt = $pdo->prepare("
                SELECT quantity_sold
                FROM event_ticket_types
                WHERE ticket_type_id = ? AND event_id = ?
            ");

            $stmt->execute([$ticketId, $eventId]);
            $quantitySold = $stmt->fetchColumn();

            if ($quantitySold === false) {
                throw new RuntimeException('Ticket type not found.');
            }

            if ($ticketQuantity < (int)$quantitySold) {
                throw new RuntimeException(
                    'Available quantity cannot be less than the number of tickets already sold.'
                );
            }

            $stmt = $pdo->prepare("
                UPDATE event_ticket_types
                SET
                    ticket_name = ?,
                    ticket_price = ?,
                    quantity_available = ?
                WHERE ticket_type_id = ? AND event_id = ?
            ");

            $stmt->execute([
                $ticketName,
                $ticketPrice,
                $ticketQuantity,
                $ticketId,
                $eventId
            ]);

            header('Location: events.php?edit=' . $eventId . '&message=ticket_updated');
            exit;
        }

        /* -------------------------------------------------
           ACTIVATE OR DEACTIVATE TICKET TYPE
        ------------------------------------------------- */

        if ($action === 'ticket_toggle') {

            $eventId = (int)($_POST['event_id'] ?? 0);
            $ticketId = (int)($_POST['ticket_type_id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT is_active
                FROM event_ticket_types
                WHERE ticket_type_id = ? AND event_id = ?
            ");

            $stmt->execute([$ticketId, $eventId]);
            $currentStatus = $stmt->fetchColumn();

            if ($currentStatus === false) {
                throw new RuntimeException('Ticket type not found.');
            }

            $newStatus = ((int)$currentStatus === 1) ? 0 : 1;

            $stmt = $pdo->prepare("
                UPDATE event_ticket_types
                SET is_active = ?
                WHERE ticket_type_id = ? AND event_id = ?
            ");

            $stmt->execute([$newStatus, $ticketId, $eventId]);

            header('Location: events.php?edit=' . $eventId . '&message=ticket_status');
            exit;
        }

        /* -------------------------------------------------
           DELETE TICKET TYPE
           SOLD TICKETS ARE NEVER DELETED
        ------------------------------------------------- */

        if ($action === 'ticket_delete') {

            $eventId = (int)($_POST['event_id'] ?? 0);
            $ticketId = (int)($_POST['ticket_type_id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT quantity_sold
                FROM event_ticket_types
                WHERE ticket_type_id = ? AND event_id = ?
            ");

            $stmt->execute([$ticketId, $eventId]);
            $quantitySold = $stmt->fetchColumn();

            if ($quantitySold === false) {
                throw new RuntimeException('Ticket type not found.');
            }

            if ((int)$quantitySold > 0) {

                $stmt = $pdo->prepare("
                    UPDATE event_ticket_types
                    SET is_active = 0
                    WHERE ticket_type_id = ? AND event_id = ?
                ");

                $stmt->execute([$ticketId, $eventId]);

                header('Location: events.php?edit=' . $eventId . '&message=ticket_deactivated');
                exit;
            }

            $stmt = $pdo->prepare("
                DELETE FROM event_ticket_types
                WHERE ticket_type_id = ? AND event_id = ?
            ");

            $stmt->execute([$ticketId, $eventId]);

            header('Location: events.php?edit=' . $eventId . '&message=ticket_deleted');
            exit;
        }

        /* APPROVE OR REJECT */

        if ($action === 'approve' || $action === 'reject') {

            $eventId = (int)($_POST['event_id'] ?? 0);

            $newStatus = $action === 'approve' ? 'approved' : 'rejected';

            $stmt = $pdo->prepare("
                UPDATE events
                SET status = ?
                WHERE event_id = ?
            ");

            $stmt->execute([$newStatus, $eventId]);

            header('Location: events.php?message=' . $newStatus);
            exit;
        }

        /* DELETE GALLERY IMAGE */

        if ($action === 'delete_gallery') {

            $imageId = (int)($_POST['image_id'] ?? 0);
            $eventId = (int)($_POST['event_id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT image_path
                FROM event_gallery
                WHERE image_id = ? AND event_id = ?
            ");

            $stmt->execute([$imageId, $eventId]);
            $imagePath = $stmt->fetchColumn();

            if ($imagePath) {

                $pdo->prepare("
                    DELETE FROM event_gallery
                    WHERE image_id = ? AND event_id = ?
                ")->execute([$imageId, $eventId]);

                $galleryPrefix = 'assets/images/events/gallery/';

                if (strpos($imagePath, $galleryPrefix) === 0) {

                    $fullPath = dirname(__DIR__) . '/' . $imagePath;

                    if (is_file($fullPath)) {
                        unlink($fullPath);
                    }
                }
            }

            header('Location: events.php?edit=' . $eventId . '&message=image_deleted');
            exit;
        }

    } catch (Throwable $exception) {

        $error = $exception->getMessage();
    }
}

/* -------------------------------------------------
   SUCCESS MESSAGES
------------------------------------------------- */

if (isset($_GET['message'])) {

    $messages = [
        'added' => 'New event added successfully.',
        'updated' => 'Event updated successfully.',
        'approved' => 'Event approved successfully.',
        'rejected' => 'Event rejected successfully.',
        'image_deleted' => 'Gallery image deleted successfully.',
        'ticket_added' => 'Ticket type added successfully.',
        'ticket_updated' => 'Ticket type updated successfully.',
        'ticket_status' => 'Ticket status updated successfully.',
        'ticket_deleted' => 'Ticket type deleted successfully.',
        'ticket_deactivated' => 'This ticket has been deactivated because tickets have already been sold.'
    ];

    $msg = $messages[$_GET['message']] ?? '';
}

/* -------------------------------------------------
   LOAD EVENT FOR EDITING
------------------------------------------------- */

$editingEvent = null;
$editingGallery = [];
$editingTickets = [];

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT *
        FROM events
        WHERE event_id = ?
    ");

    $stmt->execute([$editId]);
    $editingEvent = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($editingEvent) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM event_gallery
            WHERE event_id = ?
            ORDER BY image_id DESC
        ");

        $stmt->execute([$editId]);
        $editingGallery = $stmt->fetchAll(PDO::FETCH_ASSOC);

        /* LOAD TICKET TYPES */

        $stmt = $pdo->prepare("
            SELECT *
            FROM event_ticket_types
            WHERE event_id = ?
            ORDER BY ticket_type_id ASC
        ");

        $stmt->execute([$editId]);
        $editingTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/* -------------------------------------------------
   EVENT STATISTICS
------------------------------------------------- */

$totalEvents = $pdo->query("
    SELECT COUNT(*) FROM events
")->fetchColumn();

$pendingEvents = $pdo->query("
    SELECT COUNT(*) FROM events WHERE status = 'pending'
")->fetchColumn();

$approvedEvents = $pdo->query("
    SELECT COUNT(*) FROM events WHERE status = 'approved'
")->fetchColumn();

$rejectedEvents = $pdo->query("
    SELECT COUNT(*) FROM events WHERE status = 'rejected'
")->fetchColumn();

/* -------------------------------------------------
   ALL EVENTS
------------------------------------------------- */

$rows = $pdo->query("
    SELECT e.*, ec.category_name
    FROM events e
    LEFT JOIN event_categories ec
        ON e.category_id = ec.category_id
    ORDER BY e.submitted_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* -------------------------------------------------
   FORM DEFAULT VALUES
------------------------------------------------- */

$formEvent = $editingEvent ?: [];

$pageTitle = 'Manage Events';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <p class="admin-eyebrow">EXPLORESL EVENT MANAGEMENT</p>

            <h1>Manage events.</h1>

            <p>Manage event listings, photographs, enquiries and community submissions.</p>

            <?php if ($msg): ?>
                <div class="admin-success-message">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="admin-success-message" style="background:#fff0f0;color:#a12626;">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <!-- EVENT STATISTICS -->

            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <span>Total Events</span>
                    <strong><?= number_format($totalEvents) ?></strong>
                    <small>All submissions</small>
                </div>

                <div class="admin-stat-card">
                    <span>Pending Review</span>
                    <strong><?= number_format($pendingEvents) ?></strong>
                    <small>Awaiting approval</small>
                </div>

                <div class="admin-stat-card">
                    <span>Approved</span>
                    <strong><?= number_format($approvedEvents) ?></strong>
                    <small>Accepted events</small>
                </div>

                <div class="admin-stat-card">
                    <span>Rejected</span>
                    <strong><?= number_format($rejectedEvents) ?></strong>
                    <small>Declined submissions</small>
                </div>

            </div>

            <!-- CREATE / EDIT EVENT -->

            <div class="admin-dashboard-intro">

                <p class="admin-eyebrow">
                    <?= $editingEvent ? 'UPDATE EVENT' : 'CREATE EVENT' ?>
                </p>

                <h2>
                    <?= $editingEvent ? 'Edit event details' : 'Add a new event' ?>
                </h2>

                <p>
                    <?= $editingEvent
                        ? 'Update the information and photographs for this event.'
                        : 'Create and publish an event on ExploreSL.' ?>
                </p>

            </div>

            <form
                method="post"
                enctype="multipart/form-data"
                class="form-card admin-form admin-event-form"
            >

                <input
                    type="hidden"
                    name="action"
                    value="<?= $editingEvent ? 'update' : 'add' ?>"
                >

                <?php if ($editingEvent): ?>
                    <input
                        type="hidden"
                        name="event_id"
                        value="<?= (int)$editingEvent['event_id'] ?>"
                    >
                <?php endif; ?>

                <h3>Basic information</h3>

                <label>Event title</label>
                <input
                    type="text"
                    name="title"
                    value="<?= e($formEvent['title'] ?? '') ?>"
                    maxlength="180"
                    required
                >

                <label>Event category</label>

                <select name="category_id" required>
                    <option value="">Select a category</option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int)$category['category_id'] ?>"
                            <?= (int)($formEvent['category_id'] ?? 0) === (int)$category['category_id'] ? 'selected' : '' ?>
                        >
                            <?= e($category['category_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label>Location</label>
                <input
                    type="text"
                    name="location"
                    value="<?= e($formEvent['location'] ?? '') ?>"
                    maxlength="180"
                    required
                >

                <label>Event description</label>
                <textarea name="description" rows="5"><?= e($formEvent['description'] ?? '') ?></textarea>

                <label>Organiser name</label>
                <input
                    type="text"
                    name="organizer_name"
                    value="<?= e($formEvent['organizer_name'] ?? '') ?>"
                    maxlength="180"
                >

                <hr>

                <h3>Date and time</h3>

                <label>Event date</label>
                <input
                    type="date"
                    name="event_date"
                    value="<?= e($formEvent['event_date'] ?? '') ?>"
                    required
                >

                <label>End date (optional)</label>
                <input
                    type="date"
                    name="end_date"
                    value="<?= e($formEvent['end_date'] ?? '') ?>"
                >

                <label>Start time</label>
                <input
                    type="time"
                    name="start_time"
                    value="<?= e($formEvent['start_time'] ?? '') ?>"
                >

                <label>End time</label>
                <input
                    type="time"
                    name="end_time"
                    value="<?= e($formEvent['end_time'] ?? '') ?>"
                >

                <hr>

                <h3>Event photographs</h3>

                <?php if (!empty($formEvent['poster'])): ?>

                    <p>Current event poster:</p>

                    <img
                        src="<?= e('../' . $formEvent['poster']) ?>"
                        alt="Current event poster"
                        style="width:180px;max-height:220px;object-fit:cover;border-radius:12px;margin-bottom:15px;"
                    >

                <?php endif; ?>

                <label>Event poster</label>
                <input
                    type="file"
                    name="poster"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                >

                <small>Maximum size: 8MB. Leave empty to keep the current poster.</small>

                <label>Additional event photographs</label>

                <input
                    type="file"
                    name="gallery[]"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    multiple
                >

                <small>You can select up to 15 photos at once. Each photo must be under 8MB.</small>

                <?php if (!empty($editingGallery)): ?>

                    <h4>Existing gallery photographs</h4>

                    <div style="display:flex;flex-wrap:wrap;gap:12px;margin:15px 0;">

                        <?php foreach ($editingGallery as $image): ?>

                            <div style="width:120px;">

                                <img
                                    src="<?= e('../' . $image['image_path']) ?>"
                                    alt="Event gallery photograph"
                                    style="width:120px;height:100px;object-fit:cover;border-radius:10px;"
                                >

                                <form method="post" onsubmit="return confirm('Delete this photograph?')">

                                    <input type="hidden" name="action" value="delete_gallery">

                                    <input
                                        type="hidden"
                                        name="event_id"
                                        value="<?= (int)$editingEvent['event_id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="image_id"
                                        value="<?= (int)$image['image_id'] ?>"
                                    >

                                    <button type="submit" class="admin-reject-btn" style="width:100%;margin-top:5px;">
                                        Delete photo
                                    </button>

                                </form>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <hr>

                <h3>Booking and enquiries</h3>

                <label>Ticket booking URL</label>
                <input
                    type="url"
                    name="booking_url"
                    value="<?= e($formEvent['booking_url'] ?? '') ?>"
                    placeholder="https://example.com/tickets"
                >

                <label>WhatsApp enquiry number</label>
                <input
                    type="text"
                    name="enquiry_phone"
                    value="<?= e($formEvent['enquiry_phone'] ?? '') ?>"
                    placeholder="+232..."
                >

                <label>Enquiry email</label>
                <input
                    type="email"
                    name="enquiry_email"
                    value="<?= e($formEvent['enquiry_email'] ?? '') ?>"
                    placeholder="organiser@example.com"
                >

                <label>External enquiry link</label>
                <input
                    type="url"
                    name="enquiry_url"
                    value="<?= e($formEvent['enquiry_url'] ?? '') ?>"
                    placeholder="https://example.com/contact"
                >

                <label>Instagram enquiry link</label>
                <input
                    type="url"
                    name="enquiry_instagram"
                    value="<?= e($formEvent['enquiry_instagram'] ?? '') ?>"
                    placeholder="https://www.instagram.com/organiser/"
                >

                <hr>

                <h3>Featured event</h3>

                <label style="display:flex;align-items:center;gap:10px;">
                    <input
                        type="checkbox"
                        name="is_featured"
                        value="1"
                        <?= !empty($formEvent['is_featured']) ? 'checked' : '' ?>
                    >
                    Feature this event on ExploreSL
                </label>

                <button type="submit" class="btn btn-gradient">
                    <?= $editingEvent ? 'Save event changes' : 'Add and publish event' ?>
                </button>

                <?php if ($editingEvent): ?>

                    <a
                        href="events.php"
                        class="btn"
                        style="display:inline-block;margin-top:12px;"
                    >
                        Cancel editing
                    </a>

                <?php endif; ?>

            </form>

            <!-- TICKET MANAGEMENT -->

            <?php if ($editingEvent): ?>

                <div class="admin-dashboard-intro" style="margin-top:35px;">

                    <p class="admin-eyebrow">EVENT TICKETS</p>

                    <h2>Manage ticket types</h2>

                    <p>
                        Add different ticket options and set their prices and quantities.
                    </p>

                </div>

                <div class="form-card admin-form">

                    <h3>Add a new ticket type</h3>

                    <form method="post">

                        <input type="hidden" name="action" value="ticket_add">

                        <input
                            type="hidden"
                            name="event_id"
                            value="<?= (int)$editingEvent['event_id'] ?>"
                        >

                        <label>Ticket name</label>

                        <input
                            type="text"
                            name="ticket_name"
                            placeholder="e.g. Regular, VIP, VVIP or Early Bird"
                            maxlength="100"
                            required
                        >

                        <label>Ticket price (NLe)</label>

                        <input
                            type="number"
                            name="ticket_price"
                            min="0"
                            step="0.01"
                            placeholder="e.g. 150"
                            required
                        >

                        <label>Quantity available</label>

                        <input
                            type="number"
                            name="ticket_quantity"
                            min="1"
                            step="1"
                            placeholder="e.g. 100"
                            required
                        >

                        <button type="submit" class="btn btn-gradient">
                            Add ticket type
                        </button>

                    </form>

                </div>

                <div class="admin-event-list" style="margin-top:20px;">

                    <h3>Existing ticket types</h3>

                    <?php if (!empty($editingTickets)): ?>

                        <?php foreach ($editingTickets as $ticket): ?>

                            <div class="admin-event-item" style="display:block;margin-bottom:18px;">

                                <div style="display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;align-items:center;">

                                    <div>

                                        <h3><?= e($ticket['ticket_name']) ?></h3>

                                        <p>
                                            <strong>Price:</strong>
                                            NLe <?= number_format((float)$ticket['ticket_price'], 2) ?>
                                        </p>

                                        <p>
                                            <strong>Sold:</strong>
                                            <?= (int)$ticket['quantity_sold'] ?>
                                        </p>

                                        <p>
                                            <strong>Total quantity:</strong>
                                            <?= (int)$ticket['quantity_available'] ?>
                                        </p>

                                        <p>
                                            <strong>Remaining:</strong>
                                            <?= max(
                                                0,
                                                (int)$ticket['quantity_available'] -
                                                (int)$ticket['quantity_sold']
                                            ) ?>
                                        </p>

                                        <span class="admin-event-status <?= (int)$ticket['is_active'] === 1 ? 'status-approved' : 'status-rejected' ?>">
                                            <?= (int)$ticket['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                        </span>

                                    </div>

                                </div>

                                <hr>

                                <!-- EDIT TICKET -->

                                <form method="post">

                                    <input type="hidden" name="action" value="ticket_update">

                                    <input
                                        type="hidden"
                                        name="event_id"
                                        value="<?= (int)$editingEvent['event_id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="ticket_type_id"
                                        value="<?= (int)$ticket['ticket_type_id'] ?>"
                                    >

                                    <label>Ticket name</label>

                                    <input
                                        type="text"
                                        name="ticket_name"
                                        value="<?= e($ticket['ticket_name']) ?>"
                                        maxlength="100"
                                        required
                                    >

                                    <label>Ticket price (NLe)</label>

                                    <input
                                        type="number"
                                        name="ticket_price"
                                        min="0"
                                        step="0.01"
                                        value="<?= e($ticket['ticket_price']) ?>"
                                        required
                                    >

                                    <label>Total quantity available</label>

                                    <input
                                        type="number"
                                        name="ticket_quantity"
                                        min="<?= (int)$ticket['quantity_sold'] ?>"
                                        step="1"
                                        value="<?= (int)$ticket['quantity_available'] ?>"
                                        required
                                    >

                                    <button type="submit" class="btn btn-gradient">
                                        Save ticket changes
                                    </button>

                                </form>

                                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:15px;">

                                    <!-- ACTIVATE / DEACTIVATE -->

                                    <form method="post">

                                        <input type="hidden" name="action" value="ticket_toggle">

                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value="<?= (int)$editingEvent['event_id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="ticket_type_id"
                                            value="<?= (int)$ticket['ticket_type_id'] ?>"
                                        >

                                        <button type="submit" class="admin-approve-btn">
                                            <?= (int)$ticket['is_active'] === 1 ? 'Deactivate ticket' : 'Activate ticket' ?>
                                        </button>

                                    </form>

                                    <!-- DELETE TICKET -->

                                    <form
                                        method="post"
                                        onsubmit="return confirm('Are you sure you want to delete this ticket type?')"
                                    >

                                        <input type="hidden" name="action" value="ticket_delete">

                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value="<?= (int)$editingEvent['event_id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="ticket_type_id"
                                            value="<?= (int)$ticket['ticket_type_id'] ?>"
                                        >

                                        <button type="submit" class="admin-reject-btn">
                                            Delete ticket
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>No ticket types have been added to this event yet.</p>

                    <?php endif; ?>

                </div>

            <?php else: ?>

                <div class="admin-dashboard-intro" style="margin-top:25px;">
                    <p>
                        To manage ticket types, first save an event and then click
                        <strong>Edit event</strong> beside it in the event list.
                    </p>
                </div>

            <?php endif; ?>

            <!-- EVENT SUBMISSIONS -->

            <div class="admin-dashboard-intro">

                <p class="admin-eyebrow">EVENT MODERATION</p>

                <h2>All event submissions</h2>

                <p>Review events submitted by members and manage their publication status.</p>

            </div>

            <div class="admin-event-list">

                <?php foreach ($rows as $r): ?>

                    <div class="admin-event-item">

                        <div class="admin-event-details">

                            <h3><?= e($r['title']) ?></h3>

                            <p>
                                <strong>Category:</strong>
                                <?= e($r['category_name'] ?? $r['category'] ?? 'Uncategorised') ?>
                            </p>

                            <p>
                                <strong>Date:</strong>
                                <?= e($r['event_date']) ?>
                            </p>

                            <p>
                                <strong>Location:</strong>
                                <?= e($r['location']) ?>
                            </p>

                            <p>
                                <?= e($r['description']) ?>
                            </p>

                            <?php if (!empty($r['is_featured'])): ?>
                                <p><strong>Featured event</strong></p>
                            <?php endif; ?>

                            <span class="admin-event-status status-<?= e($r['status'] ?? 'pending') ?>">
                                <?= e(ucfirst($r['status'] ?? 'Pending')) ?>
                            </span>

                        </div>

                        <div class="admin-event-actions">

                            <a
                                href="events.php?edit=<?= (int)$r['event_id'] ?>"
                                class="admin-approve-btn"
                                style="text-decoration:none;"
                            >
                                Edit event & tickets
                            </a>

                            <?php if (($r['status'] ?? 'pending') === 'pending'): ?>

                                <form method="post">

                                    <input type="hidden" name="event_id" value="<?= (int)$r['event_id'] ?>">
                                    <input type="hidden" name="action" value="approve">

                                    <button type="submit" class="admin-approve-btn">
                                        Approve
                                    </button>

                                </form>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Are you sure you want to reject this event?')"
                                >

                                    <input type="hidden" name="event_id" value="<?= (int)$r['event_id'] ?>">
                                    <input type="hidden" name="action" value="reject">

                                    <button type="submit" class="admin-reject-btn">
                                        Reject
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if (empty($rows)): ?>
                    <p>No events have been submitted yet.</p>
                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
