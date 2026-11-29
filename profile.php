
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$userId = (int)($_GET['id'] ?? 0);

// Get member details
$stmt = $pdo->prepare("
    SELECT user_id, name, bio, location, profile_image, created_at
    FROM users
    WHERE user_id = ?
    AND role = 'member'
    LIMIT 1
");
$stmt->execute([$userId]);

$member = $stmt->fetch();

if (!$member) {
    http_response_code(404);
    exit('Member profile not found.');
}

// Get member's community posts
$postStmt = $pdo->prepare("
    SELECT *
    FROM posts
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$postStmt->execute([$userId]);

$memberPosts = $postStmt->fetchAll();

$pageTitle = $member['name'] . ' | Community Profile';

require __DIR__ . '/includes/header.php';

$profileImage = !empty($member['profile_image'])
    ? $member['profile_image']
    : null;

$initial = strtoupper(substr($member['name'], 0, 1));
?>

<section class="member-profile-page">

    <div class="profile-hero">

        <div class="profile-avatar">
            <?php if ($profileImage): ?>
                <img
                    src="<?= e($profileImage) ?>"
                    alt="<?= e($member['name']) ?>"
                >
            <?php else: ?>
                <span><?= e($initial) ?></span>
            <?php endif; ?>
        </div>

        <div class="profile-information">

            <span class="eyebrow">EXPLORESL COMMUNITY MEMBER</span>

            <h1><?= e($member['name']) ?></h1>

            <?php if (!empty($member['location'])): ?>
                <p class="profile-location">
                    <?= e($member['location']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($member['bio'])): ?>
                <p class="profile-bio">
                    <?= nl2br(e($member['bio'])) ?>
                </p>
            <?php else: ?>
                <p class="profile-bio">
                    This member hasn't added a bio yet.
                </p>
            <?php endif; ?>

            <span class="profile-joined">
                Member since <?= date('F Y', strtotime($member['created_at'])) ?>
            </span>

        </div>

    </div>

    <div class="profile-post-section">

        <div class="profile-post-heading">
            <div>
                <span class="eyebrow blue">MEMBER ACTIVITY</span>
                <h2>Community posts</h2>
            </div>

            <span><?= count($memberPosts) ?> posts</span>
        </div>

        <?php if ($memberPosts): ?>

            <div class="community-post-list">

                <?php foreach ($memberPosts as $post): ?>

                    <article class="community-post">

                        <div class="post-content">
                            <?= nl2br(e($post['content'])) ?>
                        </div>

                        <?php if (!empty($post['image_path'])): ?>

                            <div class="community-post-image">

                                <img
                                    src="<?= e($post['image_path']) ?>"
                                    alt="Photo shared by <?= e($member['name']) ?>"
                                    loading="lazy"
                                >

                            </div>

                        <?php endif; ?>

                        <div class="post-footer">

                            <span>
                                <?= date('d M Y', strtotime($post['created_at'])) ?>
                            </span>

                            <span>✦ ExploreSL Community</span>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="community-empty">
                <span>✧</span>
                <h3>No posts just yet.</h3>
                <p>This member hasn't shared anything with the community.</p>
            </div>

        <?php endif; ?>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
