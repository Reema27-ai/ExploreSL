
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$cats = $pdo->query('SELECT * FROM categories')->fetchAll();

$msg = '';
$editing = null;

if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM destinations WHERE destination_id = ?');
    $q->execute([(int)$_GET['edit']]);
    $editing = $q->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);

    $data = [
        (int)$_POST['category_id'],
        trim($_POST['name']),
        trim($_POST['district']),
        trim($_POST['description']),
        trim($_POST['image']),
        trim($_POST['youtube_url']),
        trim($_POST['full_address']),
        trim($_POST['contact_name']),
        trim($_POST['phone']),
        trim($_POST['email']),
        trim($_POST['website']),
        trim($_POST['social_media']),
        trim($_POST['map_link'])
    ];

    if ($id) {
        $data[] = $id;

        $pdo->prepare("
            UPDATE destinations SET
                category_id=?, name=?, district=?, description=?,
                image=?, youtube_url=?, full_address=?, contact_name=?,
                phone=?, email=?, website=?, social_media=?, map_link=?
            WHERE destination_id=?
        ")->execute($data);

    } else {

        $pdo->prepare("
            INSERT INTO destinations (
                category_id, name, district, description, image,
                youtube_url, full_address, contact_name, phone,
                email, website, social_media, map_link
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute($data);
    }

    header('Location: destinations.php?saved=1');
    exit;
}

if (isset($_GET['delete'])) {

    $pdo->prepare('DELETE FROM destinations WHERE destination_id = ?')
        ->execute([(int)$_GET['delete']]);

    header('Location: destinations.php?deleted=1');
    exit;
}

if (isset($_GET['saved'])) {
    $msg = 'Destination saved successfully.';
}

if (isset($_GET['deleted'])) {
    $msg = 'Destination deleted successfully.';
}

$rows = $pdo->query('SELECT * FROM destinations ORDER BY name')->fetchAll();

$pageTitle = 'Manage Destinations';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <p class="admin-eyebrow">EXPLORESL CONTENT MANAGEMENT</p>

            <h1>Manage destinations.</h1>

            <p>Add and maintain the destinations featured across ExploreSL.</p>

            <?php if ($msg): ?>
                <div class="admin-success-message">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">DESTINATION EDITOR</p>

                <h2><?= $editing ? 'Edit destination' : 'Add a new destination' ?></h2>

                <p>Keep destination information accurate and useful for visitors.</p>
            </div>

            <form method="post" class="form-card admin-form admin-destination-form">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int)($editing['destination_id'] ?? 0) ?>"
                >

                <label>Destination name</label>
                <input
                    name="name"
                    value="<?= e($editing['name'] ?? '') ?>"
                    required
                >

                <label>Category</label>
                <select name="category_id" required>
                    <?php foreach ($cats as $c): ?>
                        <option
                            value="<?= $c['category_id'] ?>"
                            <?= ((int)($editing['category_id'] ?? 0) === (int)$c['category_id']) ? 'selected' : '' ?>
                        >
                            <?= e($c['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>District / Area</label>
                <input
                    name="district"
                    value="<?= e($editing['district'] ?? '') ?>"
                >

                <label>Full address / Directions</label>
                <input
                    name="full_address"
                    value="<?= e($editing['full_address'] ?? '') ?>"
                    placeholder="Town, chiefdom, district, Sierra Leone"
                >

                <label>Contact person / Operator</label>
                <input
                    name="contact_name"
                    value="<?= e($editing['contact_name'] ?? '') ?>"
                >

                <label>Phone (verified only)</label>
                <input
                    name="phone"
                    value="<?= e($editing['phone'] ?? '') ?>"
                >

                <label>Email (verified only)</label>
                <input
                    type="email"
                    name="email"
                    value="<?= e($editing['email'] ?? '') ?>"
                >

                <label>Official website</label>
                <input
                    name="website"
                    value="<?= e($editing['website'] ?? '') ?>"
                >

                <label>Social media links</label>
                <input
                    name="social_media"
                    value="<?= e($editing['social_media'] ?? '') ?>"
                >

                <label>Google Maps link</label>
                <input
                    name="map_link"
                    value="<?= e($editing['map_link'] ?? '') ?>"
                >

                <label>Image path or URL</label>
                <input
                    name="image"
                    value="<?= e($editing['image'] ?? '') ?>"
                >

                <label>YouTube URL</label>
                <input
                    name="youtube_url"
                    value="<?= e($editing['youtube_url'] ?? '') ?>"
                >

                <label>Description</label>
                <textarea name="description" rows="5"><?= e($editing['description'] ?? '') ?></textarea>

                <div class="admin-form-actions">
                    <button type="submit" class="btn btn-gradient">
                        <?= $editing ? 'Update destination' : 'Save destination' ?>
                    </button>

                    <?php if ($editing): ?>
                        <a href="destinations.php" class="text-link">Cancel editing</a>
                    <?php endif; ?>
                </div>

            </form>

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">YOUR DESTINATION LIBRARY</p>
                <h2>Published destinations</h2>
                <p><?= count($rows) ?> destinations currently listed.</p>
            </div>

            <div class="admin-destination-list">

                <?php foreach ($rows as $r): ?>

                    <div class="admin-destination-item">

                        <div>
                            <strong><?= e($r['name']) ?></strong>

                            <p>
                                <?= e($r['district']) ?>
                                · <?= e($r['phone'] ?: 'No public phone listed') ?>
                                · <?= e($r['email'] ?: 'No public email listed') ?>
                            </p>
                        </div>

                        <div class="admin-item-actions">

                            <a href="?edit=<?= (int)$r['destination_id'] ?>">
                                Edit
                            </a>

                            <a
                                href="?delete=<?= (int)$r['destination_id'] ?>"
                                onclick="return confirm('Delete this destination?')"
                                class="admin-delete-link"
                            >
                                Delete
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

                <?php if (empty($rows)): ?>
                    <p>No destinations have been added yet.</p>
                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
