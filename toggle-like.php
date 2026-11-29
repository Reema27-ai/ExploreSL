
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to like a post.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}

$postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['user_id'];

if (!$postId || $postId < 1) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid post.'
    ]);
    exit;
}

// Make sure the post exists
$checkPost = $pdo->prepare("
    SELECT post_id FROM posts WHERE post_id = ?
");
$checkPost->execute([$postId]);

if (!$checkPost->fetch()) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Post not found.'
    ]);
    exit;
}

// Check whether this member already liked the post
$checkLike = $pdo->prepare("
    SELECT like_id
    FROM post_likes
    WHERE post_id = ? AND user_id = ?
");
$checkLike->execute([$postId, $userId]);

if ($checkLike->fetch()) {
    $stmt = $pdo->prepare("
        DELETE FROM post_likes
        WHERE post_id = ? AND user_id = ?
    ");
    $stmt->execute([$postId, $userId]);
    $liked = false;
} else {
    $stmt = $pdo->prepare("
        INSERT INTO post_likes (post_id, user_id)
        VALUES (?, ?)
    ");
    $stmt->execute([$postId, $userId]);
    $liked = true;
}

// Get updated like count
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM post_likes
    WHERE post_id = ?
");
$countStmt->execute([$postId]);

echo json_encode([
    'success' => true,
    'liked' => $liked,
    'count' => (int) $countStmt->fetchColumn()
]);
