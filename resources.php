
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Search and category filters
$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

// Get available categories
$categories = $pdo->query("
    SELECT DISTINCT category
    FROM resources
    WHERE status = 'published'
    AND category IS NOT NULL
    AND category != ''
    ORDER BY category ASC
")->fetchAll(PDO::FETCH_COLUMN);

// Build article query
$sql = "
    SELECT *
    FROM resources
    WHERE content_type = 'article'
    AND status = 'published'
";

$params = [];

if ($category !== '') {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if ($search !== '') {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY is_featured DESC, published_at DESC, resource_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$articles = $stmt->fetchAll();

// Featured article appears separately when browsing all
$featuredArticle = null;

if ($category === '' && $search === '') {
    foreach ($articles as $key => $article) {
        if ($article['is_featured']) {
            $featuredArticle = $article;
            unset($articles[$key]);
            break;
        }
    }
}

// Get downloadable guides
$guides = $pdo->query("
    SELECT *
    FROM resources
    WHERE content_type = 'download'
    AND status = 'published'
    ORDER BY is_featured DESC, published_at DESC
")->fetchAll();

$pageTitle = 'Travel Journal | ExploreSL';

require __DIR__ . '/includes/header.php';
?>

<!-- TRAVEL JOURNAL HERO -->

<section class="journal-hero">
    <div class="journal-hero-overlay"></div>

    <div class="journal-hero-content">
        <span class="journal-eyebrow">
            EXPLORESL • THE TRAVEL JOURNAL
        </span>

        <h1>Stories that inspire.<br>
            Journeys that stay.</h1>

        <p>
            Travel stories, local discoveries and inspiration
            for your Sierra Leone adventure.
        </p>

        <span class="journal-hero-decoration">
            ✦ ━━━━━━━━━ ✦
        </span>
    </div>
</section>


<!-- JOURNAL INTRO -->

<section class="journal-intro">
    <span class="journal-small-label">DISCOVER MORE OF SALONE</span>

    <h2>The world is waiting.<br>
        <em>Start with Sierra Leone.</em>
    </h2>

    <p>
        Explore inspiring stories, discover local culture and
        find useful travel guides to help you plan your journey.
    </p>
</section>


<!-- CATEGORY FILTERS -->

<section class="journal-filter-section">

    <form action="resources.php" method="GET" class="journal-search">

        <input
            type="text"
            name="q"
            placeholder="Search travel stories..."
            value="<?= e($search) ?>"
        >

        <button type="submit">Search</button>

    </form>

    <div class="journal-categories">

        <a href="resources.php"
           class="journal-category <?= $category === '' ? 'active' : '' ?>">
            All stories
        </a>

        <?php foreach ($categories as $cat): ?>

            <a
                href="resources.php?category=<?= urlencode($cat) ?>"
                class="journal-category <?= $category === $cat ? 'active' : '' ?>"
            >
                <?= e($cat) ?>
            </a>

        <?php endforeach; ?>

    </div>

</section>


<!-- FEATURED STORY -->

<?php if ($featuredArticle): ?>

<section class="journal-featured-section">

    <div class="journal-section-heading">
        <span>EDITOR'S PICK</span>
        <h2>Featured <em>story.</em></h2>
    </div>

    <div class="journal-featured-card">

        <div class="journal-featured-image">

            <?php if (
                !empty($featuredArticle['cover_image']) &&
                file_exists(__DIR__ . '/' . $featuredArticle['cover_image'])
            ): ?>

                <img
                    src="<?= e($featuredArticle['cover_image']) ?>"
                    alt="<?= e($featuredArticle['title']) ?>"
                >

            <?php else: ?>

                <div class="journal-image-placeholder">
                    <span>EXPLORESL</span>
                </div>

            <?php endif; ?>

        </div>

        <div class="journal-featured-content">

            <span class="journal-card-category">
                <?= e($featuredArticle['category']) ?>
            </span>

            <h3><?= e($featuredArticle['title']) ?></h3>

            <p><?= e($featuredArticle['description']) ?></p>

            <a
                href="resource-details.php?id=<?= (int)$featuredArticle['resource_id'] ?>"
                class="journal-read-link"
            >
                Read the story <span>→</span>
            </a>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- ALL ARTICLES -->

<section class="journal-stories-section" id="stories">

    <div class="journal-section-heading">

        <span>THE TRAVEL JOURNAL</span>

        <h2>
            <?= $category !== '' ? e($category) : 'Stories worth ' ?>
            <?php if ($category === ''): ?>
                <em>discovering.</em>
            <?php endif; ?>
        </h2>

        <p>
            Explore destinations, flavours, traditions and
            experiences from across Sierra Leone.
        </p>

    </div>


    <?php if ($articles): ?>

        <div class="journal-story-grid">

            <?php foreach ($articles as $article): ?>

                <article class="journal-story-card">

                    <a
                        href="resource-details.php?id=<?= (int)$article['resource_id'] ?>"
                        class="journal-story-image"
                    >

                        <?php if (
                            !empty($article['cover_image']) &&
                            file_exists(__DIR__ . '/' . $article['cover_image'])
                        ): ?>

                            <img
                                src="<?= e($article['cover_image']) ?>"
                                alt="<?= e($article['title']) ?>"
                            >

                        <?php else: ?>

                            <div class="journal-image-placeholder">
                                <span>EXPLORESL</span>
                            </div>

                        <?php endif; ?>

                    </a>

                    <div class="journal-story-content">

                        <span class="journal-card-category">
                            <?= e($article['category']) ?>
                        </span>

                        <h3>
                            <a href="resource-details.php?id=<?= (int)$article['resource_id'] ?>">
                                <?= e($article['title']) ?>
                            </a>
                        </h3>

                        <p><?= e($article['description']) ?></p>

                        <a
                            href="resource-details.php?id=<?= (int)$article['resource_id'] ?>"
                            class="journal-read-link"
                        >
                            Read story <span>→</span>
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="journal-empty-state">

            <h3>No stories found.</h3>

            <p>
                Try another search or explore a different category.
            </p>

            <a href="resources.php" class="journal-read-link">
                View all stories →
            </a>

        </div>

    <?php endif; ?>

</section>


<!-- DOWNLOADABLE GUIDES -->

<?php if ($guides): ?>

<section class="journal-download-section">

    <div class="journal-section-heading">

        <span>PLAN YOUR ADVENTURE</span>

        <h2>Take Salone <em>with you.</em></h2>

        <p>
            Download our travel guides and keep useful information
            close wherever your journey takes you.
        </p>

    </div>

    <div class="journal-guide-grid">

        <?php foreach ($guides as $guide): ?>

            <article class="journal-guide-card">

                <div class="journal-guide-icon">
                    <span>PDF</span>
                </div>

                <div class="journal-guide-content">

                    <span class="journal-card-category">
                        <?= e($guide['category']) ?>
                    </span>

                    <h3><?= e($guide['title']) ?></h3>

                    <p><?= e($guide['description']) ?></p>

                    <?php if (
                        !empty($guide['file_path']) &&
                        is_file(__DIR__ . '/' . $guide['file_path'])
                    ): ?>

                        <a
                            href="<?= e($guide['file_path']) ?>"
                            class="journal-download-link"
                            download
                        >
                            ↓ Download PDF
                        </a>

                    <?php else: ?>

                        <span class="journal-unavailable">
                            Guide temporarily unavailable
                        </span>

                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>

<?php endif; ?>


<!-- JOURNAL CALL TO ACTION -->

<section class="journal-bottom-cta">

    <span>YOUR NEXT ADVENTURE STARTS HERE</span>

    <h2>There is more to <em>Salone.</em></h2>

    <p>
        From hidden coastal escapes to unforgettable cultural
        experiences, your next discovery is waiting.
    </p>

    <a href="destinations.php" class="journal-cta-button">
        Explore destinations →
    </a>

</section>


<?php require __DIR__ . '/includes/footer.php'; ?>
