
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$msg = '';

/* HANDLE EVENT ACTIONS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {

        $pdo->prepare("
            INSERT INTO events (title, event_date, location, description, status)
            VALUES (?, ?, ?, ?, 'approved')
        ")->execute([
            trim($_POST['title']),
            $_POST['event_date'],
            trim($_POST['location']),
            trim($_POST['description'])
        ]);

        header('Location: events.php?message=added');
        exit;
    }

    if ($action === 'approve' || $action === 'reject') {

        $eventId = (int)($_POST['event_id'] ?? 0);

        $newStatus = $action === 'approve' ? 'approved' : 'rejected';

        $stmt = $pdo->prepare("
            UPDATE events SET status = ?
            WHERE event_id = ?
        ");

        $stmt->execute([$newStatus, $eventId]);

        header('Location: events.php?message=' . $newStatus);
        exit;
    }
}

/* SUCCESS MESSAGES */
if (isset($_GET['message'])) {

    $messages = [
        'added' => 'New event added successfully.',
        'approved' => 'Event approved successfully.',
        'rejected' => 'Event rejected successfully.'
    ];

    $msg = $messages[$_GET['message']] ?? '';
}

/* EVENT STATISTICS */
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

/* ALL EVENTS */
$rows = $pdo->query("
    SELECT * FROM events
    ORDER BY submitted_at DESC
")->fetchAll();

$pageTitle = 'Manage Events';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <p class="admin-eyebrow">EXPLORESL EVENT MANAGEMENT</p>

            <h1>Manage events.</h1>

            <p>Review community submissions and manage events featured on ExploreSL.</p>

            <?php if ($msg): ?>
                <div class="admin-success-message">
                    <?= e($msg) ?>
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

            <!-- ADD EVENT -->

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">CREATE EVENT</p>
                <h2>Add a new event</h2>
                <p>Administrators can directly publish events on ExploreSL.</p>
            </div>

            <form method="post" class="form-card admin-form admin-event-form">

                <input type="hidden" name="action" value="add">

                <label>Event title</label>
                <input name="title" required>

                <label>Event date</label>
                <input type="date" name="event_date" required>

                <label>Location</label>
                <input name="location" required>

                <label>Description</label>
                <textarea name="description" rows="5"></textarea>

                <button type="submit" class="btn btn-gradient">
                    Add and publish event
                </button>

            </form>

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

                            <span class="admin-event-status status-<?= e($r['status'] ?? 'pending') ?>">
                                <?= e(ucfirst($r['status'] ?? 'Pending')) ?>
                            </span>

                        </div>

                        <?php if (($r['status'] ?? 'pending') === 'pending'): ?>

                            <div class="admin-event-actions">

                                <form method="post">
                                    <input type="hidden" name="event_id" value="<?= (int)$r['event_id'] ?>">
                                    <input type="hidden" name="action" value="approve">

                                    <button type="submit" class="admin-approve-btn">
                                        Approve
                                    </button>
                                </form>

                                <form method="post" onsubmit="return confirm('Are you sure you want to reject this event?')">
                                    <input type="hidden" name="event_id" value="<?= (int)$r['event_id'] ?>">
                                    <input type="hidden" name="action" value="reject">

                                    <button type="submit" class="admin-reject-btn">
                                        Reject
                                    </button>
                                </form>

                            </div>

                        <?php endif; ?>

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
