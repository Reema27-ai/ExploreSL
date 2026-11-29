
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!is_logged_in()) {
    header('Location: auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: destinations.php');
    exit;
}

$destinationId = (int)($_POST['destination_id'] ?? 0);

if ($destinationId <= 0) {
    header('Location: destinations.php');
    exit;
}

// Confirm the destination exists.
$check = $pdo->prepare(
    'SELECT destination_id FROM destinations WHERE destination_id = ?'
);
$check->execute([$destinationId]);

if (!$check->fetch()) {
    header('Location: destinations.php');
    exit;
}

// Save only if it has not already been saved.
$save = $pdo->prepare(
    'INSERT INTO saved_destinations (user_id, destination_id)
     SELECT ?, ?
     WHERE NOT EXISTS (
         SELECT 1 FROM saved_destinations
         WHERE user_id = ? AND destination_id = ?
     )'
);

$save->execute([
    $_SESSION['user_id'],
    $destinationId,
    $_SESSION['user_id'],
    $destinationId
]);

header('Location: destination-details.php?id=' . $destinationId);
exit;
