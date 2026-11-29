
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int)$_SESSION['user_id'];
$postId = (int)($_GET['id'] ?? $_POST['post_id'] ?? 0);

$allowedTypes = [
    'travel_story' => 'Travel Story',
    'question' => 'Question',
    'recommendation' => 'Recommendation',
    'local_discovery' => 'Local Discovery',
    'discussion' => 'Discussion'
];

// Retrieve only the logged-in member's post
$stmt = $pdo->prepare("
    SELECT *
    FROM posts
    WHERE post_id = ? AND user_id = ?
    LIMIT 1
");
$stmt->execute([$postId, $userId]);

$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    exit('Post not found or you do not have permission to edit it.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $content = trim($_POST['content'] ?? '');
    $postType = $_POST['post_type'] ?? 'discussion';

    if (!array_key_exists($postType, $allowedTypes)) {
        $postType = 'discussion';
    }

    $imagePath = $post['image_path'];

    // Remove existing image if requested
    if (isset($_POST['remove_image'])) {
        $imagePath = null;
    }

    // Handle a replacement image
    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = 'There was a problem uploading your image.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = 'Your image must be smaller than 5 MB.';
        } else {

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file(
                $finfo,
                $_FILES['image']['tmp_name']
            );
            finfo_close($finfo);

            $allowedImages = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedImages[$mimeType])) {
                $error = 'Please upload a JPEG, PNG or WebP image.';
            } else {

                $uploadDirectory = __DIR__ . '/../uploads/community/';

                if (!is_dir($uploadDirectory)) {
                    $error = 'The community upload folder could not be found.';
                } else {

                    $fileName = bin2hex(random_bytes(16))
                        . '.' . $allowedImages[$mimeType];

                    $destination = $uploadDirectory . $fileName;

                    if (move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $destination
                    )) {
                        $imagePath = 'uploads/community/' . $fileName;
                    } else {
                        $error = 'Could not save the uploaded image.';
                    }
                }
            }
        }
    }

    if (!$error) {

        if ($content === '' && $imagePath === null) {
            $error = 'Your post must contain text or an image.';
        } else {

            $updateStmt = $pdo->prepare("
                UPDATE posts
                SET content = ?, post_type = ?, image_path = ?
                WHERE post_id = ? AND user_id = ?
            ");

            $updateStmt->execute([
                $content,
                $postType,
                $imagePath,
                $postId,
                $userId
            ]);

            // Remove the previous uploaded image after a successful update
            if (
                $post['image_path'] &&
                $post['image_path'] !== $imagePath
            ) {
                $oldFile = realpath(
                    __DIR__ . '/../' . $post['image_path']
                );

                $uploadFolder = realpath(
                    __DIR__ . '/../uploads/community'
                );

                if (
                    $oldFile &&
                    $uploadFolder &&
                    strpos(
                        $oldFile,
                        $uploadFolder . DIRECTORY_SEPARATOR
                    ) === 0 &&
                    is_file($oldFile)
                ) {
                    unlink($oldFile);
                }
            }

            redirect('../community.php');
        }
    }

    // Keep submitted values visible if validation fails
    $post['content'] = $content;
    $post['post_type'] = $postType;
    $post['image_path'] = $imagePath;
}

$pageTitle = 'Edit Community Post';

require __DIR__ . '/../includes/header.php';
?>

<section class="community-page">

    <div class="community-composer">

        <span class="eyebrow blue">YOUR COMMUNITY CONTRIBUTION</span>

        <h2>Edit your post</h2>

        <p>Make changes to your story, recommendation or discussion.</p>

        <?php if ($error): ?>
            <p class="form-error"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post"
              action="edit-post.php?id=<?= $postId ?>"
              enctype="multipart/form-data">

            <input
                type="hidden"
                name="post_id"
                value="<?= $postId ?>"
            >

            <label for="post_type">Post category</label>

            <select name="post_type" id="post_type" required>
                <?php foreach ($allowedTypes as $value => $label): ?>
                    <option
                        value="<?= e($value) ?>"
                        <?= $post['post_type'] === $value ? 'selected' : '' ?>
                    >
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="content">Your post</label>

            <textarea
                name="content"
                id="content"
                maxlength="1500"
                rows="7"
                placeholder="Write something..."
            ><?= e($post['content']) ?></textarea>

            <?php if (!empty($post['image_path'])): ?>

                <div class="community-image-upload">

                    <p>Current photo</p>

                    <img
                        src="<?= e('../' . $post['image_path']) ?>"
                        alt="Current post photo"
                        style="max-width:100%;max-height:250px;border-radius:14px;"
                    >

                    <label>
                        <input type="checkbox" name="remove_image" value="1">
                        Remove current photo
                    </label>

                </div>

            <?php endif; ?>

            <div class="community-image-upload">

                <label for="image">Upload a new photo</label>

                <input
                    type="file"
                    name="image"
                    id="image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small>JPEG, PNG or WebP · Maximum 5 MB</small>

            </div>

            <div class="composer-footer">

                <a href="../community.php">Cancel</a>

                <button type="submit" class="btn btn-gradient">
                    Save changes ↗
                </button>

            </div>

        </form>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
