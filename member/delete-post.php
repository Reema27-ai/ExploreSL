
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../community.php');
}

$userId = (int)$_SESSION['user_id'];
$postId = (int)($_POST['post_id'] ?? 0);

// Find only a post owned by the logged-in member
$stmt = $pdo->prepare("
    SELECT image_path
    FROM posts
    WHERE post_id = ? AND user_id = ?
    LIMIT 1
");
$stmt->execute([$postId, $userId]);

$post = $stmt->fetch();

if (!$post) {
    redirect('../community.php');
}

// Delete the post
$deleteStmt = $pdo->prepare("
    DELETE FROM posts
    WHERE post_id = ? AND user_id = ?
");

$deleteStmt->execute([$postId, $userId]);

// Remove its uploaded image, if it exists
if (!empty($post['image_path'])) {

    $imageFile = realpath(
        __DIR__ . '/../' . $post['image_path']
    );

    $uploadFolder = realpath(
        __DIR__ . '/../uploads/community'
    );

    if (
        $imageFile &&
        $uploadFolder &&
        strpos(
            $imageFile,
            $uploadFolder . DIRECTORY_SEPARATOR
        ) === 0 &&
        is_file($imageFile)
    ) {
        unlink($imageFile);
    }
}

redirect('../community.php');
