
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$msg = '';

/* DELETE COMMUNITY POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post'])) {

    $postId = (int)$_POST['post_id'];

    $stmt = $pdo->prepare("
        DELETE FROM posts WHERE post_id = ?
    ");

    $stmt->execute([$postId]);

    header('Location: community.php?message=deleted');
    exit;
}

if (isset($_GET['message']) && $_GET['message'] === 'deleted') {
    $msg = 'Community post removed successfully.';
}

/* COMMUNITY STATISTICS */
$totalPosts = $pdo->query("
    SELECT COUNT(*) FROM posts
")->fetchColumn();

$totalMembers = $pdo->query("
    SELECT COUNT(DISTINCT user_id) FROM posts
")->fetchColumn();

$totalImages = $pdo->query("
    SELECT COUNT(*) FROM posts
    WHERE image_path IS NOT NULL AND image_path != ''
")->fetchColumn();

/* FETCH COMMUNITY POSTS */
$rows = $pdo->query("
    SELECT p.*, u.name
    FROM posts p
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.created_at DESC
")->fetchAll();

$pageTitle = 'Community Moderation';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <p class="admin-eyebrow">EXPLORESL COMMUNITY MANAGEMENT</p>

            <h1>Community moderation.</h1>

            <p>Keep the ExploreSL community safe, respectful and welcoming.</p>

            <?php if ($msg): ?>
                <div class="admin-success-message">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>

            <!-- COMMUNITY STATISTICS -->

            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <span>Total Posts</span>
                    <strong><?= number_format($totalPosts) ?></strong>
                    <small>Community discussions</small>
                </div>

                <div class="admin-stat-card">
                    <span>Active Contributors</span>
                    <strong><?= number_format($totalMembers) ?></strong>
                    <small>People who have posted</small>
                </div>

                <div class="admin-stat-card">
                    <span>Posts with Images</span>
                    <strong><?= number_format($totalImages) ?></strong>
                    <small>Visual contributions</small>
                </div>

            </div>

            <!-- COMMUNITY POSTS -->

            <div class="admin-dashboard-intro">

                <p class="admin-eyebrow">CONTENT REVIEW</p>

                <h2>Community feed</h2>

                <p>Review posts shared by ExploreSL members.</p>

            </div>

            <div class="admin-moderation-list">

                <?php foreach ($rows as $r): ?>

                    <div class="admin-moderation-card">

                        <div class="admin-moderation-author">

                            <div class="admin-moderation-avatar">
                                <?= e(strtoupper(substr($r['name'], 0, 1))) ?>
                            </div>

                            <div>
                                <strong><?= e($r['name']) ?></strong>

                                <small>
                                    <?= !empty($r['created_at']) ? date('d M Y · h:i A', strtotime($r['created_at'])) : '' ?>
                                </small>
                            </div>

                        </div>

                        <div class="admin-moderation-content">

                            <?php if (!empty($r['post_type'])): ?>
                                <span class="admin-post-type">
                                    <?= e(ucfirst($r['post_type'])) ?>
                                </span>
                            <?php endif; ?>

                            <p><?= nl2br(e($r['content'])) ?></p>

                            <?php if (!empty($r['image_path'])): ?>

                                <img
                                    src="../<?= e(ltrim($r['image_path'], '/')) ?>"
                                    alt="Community post image"
                                    class="admin-moderation-image"
                                >

                            <?php endif; ?>

                        </div>

                        <div class="admin-moderation-footer">

                            <span>Post #<?= (int)$r['post_id'] ?></span>

                            <form
                                method="post"
                                onsubmit="return confirm('Are you sure you want to remove this community post?')"
                            >

                                <input
                                    type="hidden"
                                    name="post_id"
                                    value="<?= (int)$r['post_id'] ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_post"
                                    value="1"
                                    class="admin-moderation-delete"
                                >
                                    Remove post
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if (empty($rows)): ?>

                    <div class="admin-empty-state">
                        <h3>No community posts yet.</h3>
                        <p>When members start conversations, they'll appear here.</p>
                    </div>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
