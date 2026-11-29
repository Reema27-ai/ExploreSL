
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$msg = '';
$editing = null;

/* LOAD RESOURCE FOR EDITING */
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("
        SELECT * FROM resources WHERE resource_id = ?
    ");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

/* SAVE RESOURCE */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {

        $stmt = $pdo->prepare("
            DELETE FROM resources WHERE resource_id = ?
        ");
        $stmt->execute([(int)$_POST['resource_id']]);

        header('Location: resources.php?message=deleted');
        exit;
    }

    $data = [
        trim($_POST['title']),
        trim($_POST['description']),
        trim($_POST['category']),
        trim($_POST['cover_image']),
        trim($_POST['file_path']),
        trim($_POST['article_content']),
        $_POST['status']
    ];

    $id = (int)($_POST['resource_id'] ?? 0);

    if ($id) {

        $data[] = $id;

        $stmt = $pdo->prepare("
            UPDATE resources SET
                title = ?,
                description = ?,
                category = ?,
                cover_image = ?,
                file_path = ?,
                article_content = ?,
                status = ?
            WHERE resource_id = ?
        ");

        $stmt->execute($data);

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO resources (
                title, description, category, cover_image,
                file_path, article_content, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute($data);
    }

    header('Location: resources.php?message=saved');
    exit;
}

/* SUCCESS MESSAGES */
if (isset($_GET['message'])) {
    $messages = [
        'saved' => 'Travel guide saved successfully.',
        'deleted' => 'Resource deleted successfully.'
    ];

    $msg = $messages[$_GET['message']] ?? '';
}

/* RESOURCE STATISTICS */
$totalResources = $pdo->query("
    SELECT COUNT(*) FROM resources
")->fetchColumn();

$publishedResources = $pdo->query("
    SELECT COUNT(*) FROM resources WHERE status = 'published'
")->fetchColumn();

$draftResources = $pdo->query("
    SELECT COUNT(*) FROM resources WHERE status = 'draft'
")->fetchColumn();

/* ALL RESOURCES */
$rows = $pdo->query("
    SELECT * FROM resources
    ORDER BY resource_id DESC
")->fetchAll();

$pageTitle = 'Manage Travel Guides';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <p class="admin-eyebrow">EXPLORESL CONTENT MANAGEMENT</p>

            <h1>Travel guides & resources.</h1>

            <p>Create and manage helpful content for people exploring Sierra Leone.</p>

            <?php if ($msg): ?>
                <div class="admin-success-message">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>

            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <span>Total Resources</span>
                    <strong><?= number_format($totalResources) ?></strong>
                    <small>All resources</small>
                </div>

                <div class="admin-stat-card">
                    <span>Published</span>
                    <strong><?= number_format($publishedResources) ?></strong>
                    <small>Visible to visitors</small>
                </div>

                <div class="admin-stat-card">
                    <span>Drafts</span>
                    <strong><?= number_format($draftResources) ?></strong>
                    <small>Not yet published</small>
                </div>

            </div>

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">CONTENT EDITOR</p>

                <h2><?= $editing ? 'Edit resource' : 'Create a new resource' ?></h2>

                <p>Prepare articles, travel guides and useful resources.</p>
            </div>

            <form method="post" class="form-card admin-form admin-resource-form">

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="resource_id"
                    value="<?= (int)($editing['resource_id'] ?? 0) ?>"
                >

                <label>Resource title</label>
                <input
                    name="title"
                    value="<?= e($editing['title'] ?? '') ?>"
                    required
                >

                <label>Category</label>
                <input
                    name="category"
                    value="<?= e($editing['category'] ?? '') ?>"
                    placeholder="Travel Tips, Culture, Food, Accommodation..."
                >

                <label>Short description</label>
                <textarea name="description" rows="3"><?= e($editing['description'] ?? '') ?></textarea>

                <label>Cover image path or URL</label>
                <input
                    name="cover_image"
                    value="<?= e($editing['cover_image'] ?? '') ?>"
                    placeholder="uploads/resources/example.jpg"
                >

                <label>Resource URL or file path</label>
                <input
                    name="file_path"
                    value="<?= e($editing['file_path'] ?? '') ?>"
                    placeholder="Optional"
                >

                <label>Article content</label>
                <textarea
                    name="article_content"
                    rows="10"
                    placeholder="Write your travel guide or article here..."
                ><?= e($editing['article_content'] ?? '') ?></textarea>

                <label>Publishing status</label>
                <select name="status">
                    <option
                        value="draft"
                        <?= ($editing['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>
                    >
                        Draft
                    </option>

                    <option
                        value="published"
                        <?= ($editing['status'] ?? '') === 'published' ? 'selected' : '' ?>
                    >
                        Published
                    </option>
                </select>

                <div class="admin-form-actions">

                    <button type="submit" class="btn btn-gradient">
                        <?= $editing ? 'Update resource' : 'Save resource' ?>
                    </button>

                    <?php if ($editing): ?>
                        <a href="resources.php" class="text-link">
                            Cancel editing
                        </a>
                    <?php endif; ?>

                </div>

            </form>

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">YOUR CONTENT LIBRARY</p>
                <h2>All resources</h2>
            </div>

            <div class="admin-resource-list">

                <?php foreach ($rows as $r): ?>

                    <div class="admin-resource-item">

                        <div>
                            <strong><?= e($r['title']) ?></strong>

                            <p><?= e($r['category'] ?? 'Uncategorised') ?></p>

                            <span class="admin-event-status status-<?= e($r['status']) ?>">
                                <?= e(ucfirst($r['status'])) ?>
                            </span>
                        </div>

                        <div class="admin-item-actions">

                            <a href="?edit=<?= (int)$r['resource_id'] ?>">
                                Edit
                            </a>

                            <form
                                method="post"
                                onsubmit="return confirm('Delete this resource?')"
                            >
                                <input type="hidden" name="action" value="delete">

                                <input
                                    type="hidden"
                                    name="resource_id"
                                    value="<?= (int)$r['resource_id'] ?>"
                                >

                                <button type="submit" class="admin-resource-delete">
                                    Delete
                                </button>
                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if (empty($rows)): ?>
                    <p>No resources have been added yet.</p>
                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
