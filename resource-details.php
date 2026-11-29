
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

// Fetch the selected article
$stmt = $pdo->prepare("
    SELECT *
    FROM resources
    WHERE resource_id = ?
    AND content_type = 'article'
    AND status = 'published'
    LIMIT 1
");

$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    http_response_code(404);
    exit('Article not found.');
}

$pageTitle = $article['title'] . ' | ExploreSL';

// Split article into content blocks
$contentBlocks = preg_split(
    '/\R{2,}/',
    trim($article['article_content'] ?? '')
);

// Check cover image
$coverExists = !empty($article['cover_image'])
    && file_exists(__DIR__ . '/' . $article['cover_image']);

// Identify the first paragraph for the introduction
$introText = '';

foreach ($contentBlocks as $block) {
    $block = trim($block);

    if (
        $block !== ''
        && !preg_match("/^[A-Z0-9 ,’'&:—-]+$/u", $block)
    ) {
        $introText = $block;
        break;
    }
}

// Fetch related published articles
$relatedStmt = $pdo->prepare("
    SELECT resource_id, title, description, category, cover_image
    FROM resources
    WHERE content_type = 'article'
    AND status = 'published'
    AND resource_id != ?
    ORDER BY
        (category = ?) DESC,
        published_at DESC,
        resource_id DESC
    LIMIT 3
");

$relatedStmt->execute([
    $id,
    $article['category']
]);

$relatedArticles = $relatedStmt->fetchAll();

// Fetch photographs belonging to this article
$imageStmt = $pdo->prepare("
    SELECT *
    FROM resource_article_images
    WHERE resource_id = ?
    ORDER BY insert_after_block ASC, sort_order ASC
");

$imageStmt->execute([$id]);

$articleImages = $imageStmt->fetchAll();

// Organize photographs by their insertion position
$imagesByPosition = [];

foreach ($articleImages as $image) {
    $position = (int)$image['insert_after_block'];
    $imagesByPosition[$position][] = $image;
}

require __DIR__ . '/includes/header.php';
?>

<!-- Reading progress -->
<div class="article-progress-track">
    <div class="article-progress-bar" id="articleProgress"></div>
</div>

<!-- Article masthead -->
<section class="magazine-article-hero">

    <div class="magazine-hero-inner">

        <a href="resources.php" class="magazine-back-link">
            <span>←</span> Travel Journal
        </a>

        <div class="magazine-article-heading">

            <span class="magazine-category">
                <?= e($article['category'] ?? 'Travel Inspiration') ?>
            </span>

            <h1><?= e($article['title']) ?></h1>

            <p class="magazine-article-description">
                <?= e($article['description']) ?>
            </p>

            <div class="magazine-article-meta">
                <span>EXPLORESL TRAVEL JOURNAL</span>
                <span class="meta-divider">•</span>
                <span>DISCOVER SIERRA LEONE</span>
            </div>

        </div>

    </div>

    <?php if ($coverExists): ?>

        <div class="magazine-cover-wrapper">
            <img
                src="<?= e($article['cover_image']) ?>"
                alt="<?= e($article['title']) ?>"
                class="magazine-cover-image"
            >

            <div class="magazine-cover-caption">
                EXPLORE SIERRA LEONE
            </div>
        </div>

    <?php endif; ?>

</section>


<!-- Article and sidebar -->
<section class="magazine-reading-section">

    <div class="magazine-reading-layout">

        <article class="magazine-article-body" id="articleBody">

            <div class="magazine-article-intro">

                <span class="magazine-intro-label">
                    THE STORY
                </span>

                <?php if ($introText !== ''): ?>

                    <p class="magazine-lead">
                        <?= nl2br(e($introText)) ?>
                    </p>

                <?php endif; ?>

            </div>


            <div class="magazine-article-content">

                <?php
                $introUsed = false;
                ?>

                
<?php foreach ($contentBlocks as $index => $block): ?>

    <?php
    $block = trim($block);

    if ($block === '') {
        continue;
    }

    $isHeading = preg_match(
        "/^[A-Z0-9 ,’'&:—-]+$/u",
        $block
    );

    // Avoid displaying the opening paragraph twice
    if (!$isHeading && !$introUsed) {
        $introUsed = true;
        continue;
    }
    ?>

    <?php if ($isHeading): ?>

        <h2 class="magazine-section-heading">
            <span class="heading-line"></span>
            <?= e($block) ?>
        </h2>

    <?php else: ?>

        <p>
            <?= nl2br(e($block)) ?>
        </p>

    <?php endif; ?>


    <!-- Inline article photographs -->
    <?php
    $position = $index + 1;

    if (!empty($imagesByPosition[$position])):
        foreach ($imagesByPosition[$position] as $inlineImage):

            $imageExists = file_exists(
                __DIR__ . '/' . $inlineImage['image_path']
            );

            if (!$imageExists) {
                continue;
            }
    ?>

        <figure class="magazine-inline-figure">

            <img
                src="<?= e($inlineImage['image_path']) ?>"
                alt="<?= e($inlineImage['caption'] ?? $article['title']) ?>"
                loading="lazy"
            >

            <?php if (!empty($inlineImage['caption'])): ?>

                <figcaption>
                    <?= e($inlineImage['caption']) ?>
                </figcaption>

            <?php endif; ?>

        </figure>

    <?php
        endforeach;
    endif;
    ?>

<?php endforeach; ?>


            </div>


            <div class="magazine-article-ending">

                <span class="ending-decoration">✦</span>

                <p>
                    Every journey has a story.
                    Let yours begin in Sierra Leone.
                </p>

                <a href="destinations.php">
                    Discover your next destination →
                </a>

            </div>

        </article>


        <!-- Article sidebar -->
        <aside class="magazine-article-sidebar">

            <div class="magazine-sidebar-card">

                <span class="sidebar-eyebrow">
                    YOUR NEXT ADVENTURE
                </span>

                <h3>
                    Sierra Leone is waiting to be explored.
                </h3>

                <p>
                    From beautiful beaches to vibrant culture,
                    discover experiences worth travelling for.
                </p>

                <a href="destinations.php" class="magazine-sidebar-button">
                    Explore destinations
                </a>

            </div>


            <div class="magazine-sidebar-links">

                <span>KEEP EXPLORING</span>

                <a href="resources.php">
                    Travel Journal
                    <span>→</span>
                </a>

                <a href="events.php">
                    Events in Sierra Leone
                    <span>→</span>
                </a>

                <a href="destinations.php">
                    Discover destinations
                    <span>→</span>
                </a>

            </div>

        </aside>

    </div>

</section>


<!-- Related articles -->
<?php if (!empty($relatedArticles)): ?>

<section class="magazine-related-section">

    <div class="magazine-related-heading">

        <div>
            <span class="magazine-category">
                MORE INSPIRATION
            </span>

            <h2>Continue exploring.</h2>
        </div>

        <a href="resources.php">
            View all stories →
        </a>

    </div>


    <div class="magazine-related-grid">

        <?php foreach ($relatedArticles as $related): ?>

            <?php
            $relatedImageExists = !empty($related['cover_image'])
                && file_exists(__DIR__ . '/' . $related['cover_image']);
            ?>

            <a
                href="resource-details.php?id=<?= (int)$related['resource_id'] ?>"
                class="magazine-related-card"
            >

                <div class="magazine-related-image">

                    <?php if ($relatedImageExists): ?>

                        <img
                            src="<?= e($related['cover_image']) ?>"
                            alt="<?= e($related['title']) ?>"
                        >

                    <?php else: ?>

                        <div class="magazine-related-placeholder">
                            EXPLORESL
                        </div>

                    <?php endif; ?>

                </div>

                <div class="magazine-related-content">

                    <span>
                        <?= e($related['category'] ?? 'Travel') ?>
                    </span>

                    <h3><?= e($related['title']) ?></h3>

                    <p><?= e($related['description']) ?></p>

                    <span class="related-read-link">
                        Read story →
                    </span>

                </div>

            </a>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const progressBar = document.getElementById('articleProgress');

    function updateArticleProgress() {

        const scrollableHeight =
            document.documentElement.scrollHeight - window.innerHeight;

        if (scrollableHeight <= 0) {
            progressBar.style.width = '0%';
            return;
        }

        const progress =
            (window.scrollY / scrollableHeight) * 100;

        progressBar.style.width =
            Math.min(progress, 100) + '%';
    }

    window.addEventListener('scroll', updateArticleProgress);

    updateArticleProgress();

});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
