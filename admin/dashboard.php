
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$members = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
$destinations = $pdo->query("SELECT COUNT(*) FROM destinations")->fetchColumn();
$events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$pendingEvents = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn();
$resources = $pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn();
$posts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();

$pageTitle = 'Admin Centre';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <div class="admin-welcome">
                <div>
                    <p class="admin-eyebrow">EXPLORESL MANAGEMENT</p>
                    <h1>Good day, <?= e($_SESSION['name'] ?? 'Administrator') ?>.</h1>
                    <p>Here's what's happening across your ExploreSL platform.</p>
                </div>
            </div>

            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <span>Total Members</span>
                    <strong><?= number_format($members) ?></strong>
                    <small>Registered accounts</small>
                </div>

                <div class="admin-stat-card">
                    <span>Destinations</span>
                    <strong><?= number_format($destinations) ?></strong>
                    <small>Listed destinations</small>
                </div>

                <div class="admin-stat-card">
                    <span>Total Events</span>
                    <strong><?= number_format($events) ?></strong>
                    <small>Submitted events</small>
                </div>

                <div class="admin-stat-card">
                    <span>Pending Events</span>
                    <strong><?= number_format($pendingEvents) ?></strong>
                    <small>Awaiting review</small>
                </div>

                <div class="admin-stat-card">
                    <span>Travel Guides</span>
                    <strong><?= number_format($resources) ?></strong>
                    <small>Platform resources</small>
                </div>

                <div class="admin-stat-card">
                    <span>Community Posts</span>
                    <strong><?= number_format($posts) ?></strong>
                    <small>Member discussions</small>
                </div>

            </div>

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">YOUR WORKSPACE</p>
                <h2>Manage ExploreSL</h2>
                <p>Choose a section from the sidebar to manage your platform.</p>
            </div>

        </div>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
