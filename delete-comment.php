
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
        'message' => 'Please log in first.'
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

$commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['user_id'];

if (!$commentId || $commentId < 1) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid comment.'
    ]);
    exit;
}

// Delete only if the comment belongs to the logged-in member
$stmt = $pdo->prepare("
    DELETE FROM post_comments
    WHERE comment_id = ? AND user_id = ?
");

$stmt->execute([$commentId, $userId]);

if ($stmt->rowCount() === 0) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'You cannot delete this comment.'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Comment deleted successfully.'
]);
