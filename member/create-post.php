
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $content = trim($_POST['content'] ?? '');
    $postType = $_POST['post_type'] ?? 'discussion';

    // Allowed post categories
    $allowedTypes = [
        'travel_story',
        'question',
        'recommendation',
        'local_discovery',
        'discussion'
    ];

    // Validate the selected category
    if (!in_array($postType, $allowedTypes, true)) {
        $postType = 'discussion';
    }

    // Optional image upload
    $imagePath = null;

    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        // Check for upload errors
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            redirect('../community.php');
            exit;
        }

        // Maximum image size: 5 MB
        $maxSize = 5 * 1024 * 1024;

        if ($_FILES['image']['size'] > $maxSize) {
            redirect('../community.php');
            exit;
        }

        // Check the actual image type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);

        $allowedImages = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!array_key_exists($mimeType, $allowedImages)) {
            redirect('../community.php');
            exit;
        }

        // Generate a unique filename
        $extension = $allowedImages[$mimeType];

        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        $uploadDirectory = __DIR__ . '/../uploads/community/';

        $destination = $uploadDirectory . $fileName;

        // Save the uploaded image
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
            redirect('../community.php');
            exit;
        }

        $imagePath = 'uploads/community/' . $fileName;
    }

    // Save the post if it contains text or an image
    if ($content !== '' || $imagePath !== null) {

        $stmt = $pdo->prepare("
            INSERT INTO posts (user_id, content, post_type, image_path)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $_SESSION['user_id'],
            $content,
            $postType,
            $imagePath
        ]);
    }
}

redirect('../community.php');
