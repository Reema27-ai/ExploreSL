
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
        'message' => 'Please log in to comment.'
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
$commentText = trim($_POST['comment_text'] ?? '');
$userId = (int) $_SESSION['user_id'];

if (!$postId || $postId < 1 || $commentText === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please write a comment first.'
    ]);
    exit;
}

if (mb_strlen($commentText) > 1000) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Your comment cannot exceed 1,000 characters.'
    ]);
    exit;
}

// Check that the post exists
$checkPost = $pdo->prepare("
    SELECT post_id
    FROM posts
    WHERE post_id = ?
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

// Save the comment
$stmt = $pdo->prepare("
    INSERT INTO post_comments (post_id, user_id, comment_text)
    VALUES (?, ?, ?)
");

$stmt->execute([
    $postId,
    $userId,
    $commentText
]);

$commentId = (int) $pdo->lastInsertId();

// Get the comment author's name
$userStmt = $pdo->prepare("
    SELECT name
    FROM users
    WHERE user_id = ?
");
$userStmt->execute([$userId]);

$user = $userStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'comment' => [
        'comment_id' => $commentId,
        'user_id' => $userId,
        'name' => $user['name'],
        'comment_text' => $commentText,
        'created_at' => date('d M Y')
    ]
]);
