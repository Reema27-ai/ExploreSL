
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Explorer';

// Upcoming pickup count for sidebar
$pickupStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM airport_pickup_bookings
    WHERE user_id = ?
    AND booking_status IN ('pending', 'confirmed')
    AND arrival_date >= CURDATE()
");
$pickupStmt->execute([$userId]);
$upcomingPickups = (int) $pickupStmt->fetchColumn();

// Get profile information
$stmt = $pdo->prepare("
    SELECT name, email, profile_image, bio, location,
           profile_completed, created_at
    FROM users
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die('User profile could not be found.');
}

$isProfileComplete = (bool) $user['profile_completed'];
$isEditing = isset($_GET['edit']) && $_GET['edit'] === '1';
$isSetup = !$isProfileComplete;

$message = '';
$messageType = '';

$uploadDirectory = __DIR__ . '/../assets/images/profile-uploads/';
$uploadDatabasePath = 'assets/images/profile-uploads/';

if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

// Handle profile submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['profile_csrf'], $_POST['csrf_token'])
    ) {
        $message = 'Your session could not be verified. Please refresh and try again.';
        $messageType = 'error';

    } else {

        $name = trim($_POST['name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $location = trim($_POST['location'] ?? '');

        if ($name === '') {
            $message = 'Please enter your full name.';
            $messageType = 'error';

        } elseif (mb_strlen($name) > 120) {
            $message = 'Your name must be 120 characters or fewer.';
            $messageType = 'error';

        } elseif (mb_strlen($bio) > 500) {
            $message = 'Your bio must be 500 characters or fewer.';
            $messageType = 'error';

        } elseif (mb_strlen($location) > 150) {
            $message = 'Your location must be 150 characters or fewer.';
            $messageType = 'error';

        } else {

            $newImagePath = $user['profile_image'];
            $uploadValid = true;

            if (
                isset($_FILES['profile_image']) &&
                $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $file = $_FILES['profile_image'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $message = 'The photo could not be uploaded. Please try again.';
                    $messageType = 'error';
                    $uploadValid = false;

                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $message = 'Your photo must be smaller than 5 MB.';
                    $messageType = 'error';
                    $uploadValid = false;

                } else {

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    $imageInfo = @getimagesize($file['tmp_name']);

                    if (
                        !isset($allowedTypes[$mime]) ||
                        $imageInfo === false ||
                        !is_writable($uploadDirectory)
                    ) {
                        $message = 'Choose a valid JPG, PNG or WEBP image. Check that the upload folder is writable.';
                        $messageType = 'error';
                        $uploadValid = false;

                    } else {

                        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                        $destination = $uploadDirectory . $fileName;

                        if (move_uploaded_file($file['tmp_name'], $destination)) {
                            $newImagePath = $uploadDatabasePath . $fileName;
                        } else {
                            $message = 'We could not save your photo. Please try again.';
                            $messageType = 'error';
                            $uploadValid = false;
                        }
                    }
                }
            }

            if ($uploadValid) {

                $update = $pdo->prepare("
                    UPDATE users
                    SET name = ?,
                        bio = ?,
                        location = ?,
                        profile_image = ?,
                        profile_completed = 1
                    WHERE user_id = ?
                ");

                $update->execute([
                    $name,
                    $bio !== '' ? $bio : null,
                    $location !== '' ? $location : null,
                    $newImagePath,
                    $userId
                ]);

                // Remove previous uploaded photo if replaced
                if (
                    $newImagePath !== $user['profile_image'] &&
                    !empty($user['profile_image']) &&
                    str_starts_with($user['profile_image'], $uploadDatabasePath)
                ) {
                    $oldFile = __DIR__ . '/../' . $user['profile_image'];

                    if (is_file($oldFile)) {
                        unlink($oldFile);
                    }
                }

                $_SESSION['name'] = $name;

                // Prevent duplicate form submission
                header('Location: profile.php?saved=1');
                exit;
            }
        }
    }
}

// Refresh profile status after submission
$isProfileComplete = (bool) $user['profile_completed'];

// Show success message after redirect
if (isset($_GET['saved'])) {
    $message = 'Your profile has been saved successfully!';
    $messageType = 'success';
}

// Generate initials
$nameParts = preg_split('/\s+/', trim($user['name']));
$initials = '';

foreach (array_slice($nameParts, 0, 2) as $part) {
    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}

// Profile image URL
$avatarSrc = '';

if (!empty($user['profile_image'])) {
    $storedImage = $user['profile_image'];

    if (preg_match('~^https?://~i', $storedImage)) {
        $avatarSrc = $storedImage;
    } else {
        $avatarSrc = '../' . ltrim($storedImage, '/');
    }
}

$memberSince = '';

if (!empty($user['created_at'])) {
    $memberSince = date('F Y', strtotime($user['created_at']));
}

$pageTitle = 'My Profile';

require __DIR__ . '/../includes/header.php';
?>

<style>
/* ===================================
   EXPLORESL PROFILE EXPERIENCE
=================================== */

.profile-page {
    max-width: 1180px;
    margin: 42px auto 85px;
    padding: 0 28px;
    color: #173846;
}

.profile-hero {
    position: relative;
    min-height: 245px;
    display: flex;
    align-items: flex-end;
    overflow: hidden;
    padding: 38px 42px;
    border-radius: 20px;
    background:
        linear-gradient(90deg, rgba(4,30,42,.94), rgba(4,30,42,.55)),
        url('../assets/images/coastal-1.jpg') center 60% / cover no-repeat;
    color: white;
}

.profile-hero-content {
    position: relative;
    z-index: 1;
    max-width: 580px;
}

.profile-hero-label {
    color: #e1c58b;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 3px;
}

.profile-hero h1 {
    margin: 13px 0 10px;
    color: white;
    font-family: 'Playfair Display', serif;
    font-size: clamp(32px,5vw,46px);
    font-weight: 500;
    line-height: 1.2;
}

.profile-hero h1 em {
    color: #e1c58b;
}

.profile-hero p {
    max-width: 450px;
    margin: 0;
    color: rgba(255,255,255,.78);
    font-size: 12px;
    line-height: 1.9;
}

.profile-message {
    margin: 22px 0;
    padding: 14px 17px;
    border-radius: 9px;
    font-size: 12px;
}

.profile-message.success {
    background: #eff8f2;
    border: 1px solid #d5eadf;
    color: #267449;
}

.profile-message.error {
    background: #fff3f1;
    border: 1px solid #f0d8d5;
    color: #a34338;
}

/* PROFILE FORM */

.profile-form-card {
    max-width: 790px;
    margin: 28px auto 0;
    padding: 35px;
    border: 1px solid #e9ece7;
    border-radius: 18px;
    background: white;
    box-shadow: 0 12px 35px rgba(7,59,80,.055);
}

.profile-section-heading {
    margin-bottom: 28px;
    padding-bottom: 21px;
    border-bottom: 1px solid #edf0ed;
}

.profile-section-heading span {
    display: block;
    margin-bottom: 8px;
    color: #b09359;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 2px;
}

.profile-section-heading h2 {
    margin: 0;
    color: #073B50;
    font-family: 'Playfair Display',serif;
    font-size: 27px;
    font-weight: 500;
}

.profile-section-heading p {
    margin: 9px 0 0;
    color: #89999d;
    font-size: 11px;
    line-height: 1.8;
}

.profile-form-section {
    margin-bottom: 30px;
}

.profile-form-section h3 {
    margin: 0 0 18px;
    color: #234652;
    font-size: 12px;
    font-weight: 800;
}

.profile-field {
    margin-bottom: 20px;
}

.profile-field label {
    display: block;
    margin-bottom: 9px;
    color: #36515a;
    font-size: 11px;
    font-weight: 700;
}

.profile-field input,
.profile-field textarea {
    box-sizing: border-box;
    width: 100%;
    padding: 14px 15px;
    border: 1px solid #e3eae7;
    border-radius: 9px;
    outline: none;
    background: #fbfcfa;
    color: #173846;
    font-family: 'DM Sans',sans-serif;
    font-size: 12px;
    transition: .2s ease;
}

.profile-field input {
    min-height: 48px;
}

.profile-field textarea {
    min-height: 115px;
    resize: vertical;
    line-height: 1.8;
}

.profile-field input:focus,
.profile-field textarea:focus {
    border-color: #b6975c;
    background: white;
    box-shadow: 0 0 0 3px rgba(182,151,92,.10);
}

.profile-field input:disabled {
    background: #f1f4f2;
    color: #87969a;
    cursor: not-allowed;
}

.profile-field small {
    display: block;
    margin-top: 8px;
    color: #9aa7a8;
    font-size: 10px;
}

.profile-photo-box {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 19px;
    border: 1px dashed #d4dfd9;
    border-radius: 12px;
    background: #fafbf8;
}

.profile-photo-preview {
    width: 76px;
    height: 76px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 3px solid white;
    border-radius: 50%;
    background: #073B50;
    color: white;
    font-size: 25px;
    box-shadow: 0 3px 12px rgba(7,59,80,.12);
}

.profile-photo-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-photo-controls {
    min-width: 0;
    flex: 1;
}

.profile-photo-controls input {
    width: 100%;
    font-size: 10px;
}

.profile-photo-controls small {
    display: block;
    margin-top: 8px;
    color: #89999d;
    font-size: 10px;
    line-height: 1.6;
}

.profile-save-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 17px;
    min-height: 49px;
    padding: 0 25px;
    border: 0;
    border-radius: 8px;
    background: #073B50;
    color: white;
    font-family: 'DM Sans',sans-serif;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}

.profile-save-button:hover {
    transform: translateY(-2px);
    background: #087F8C;
    box-shadow: 0 8px 20px rgba(7,59,80,.15);
}

.profile-save-button span {
    color: #e1c58b;
    font-size: 15px;
}

/* PROFILE DISPLAY */

.profile-display {
    margin-top: 28px;
}

.profile-display-card {
    overflow: hidden;
    border: 1px solid #e9e3d5;
    border-radius: 20px;
    background: white;
    box-shadow: 0 14px 38px rgba(7,59,80,.06);
}

.profile-display-cover {
    position: relative;
    min-height: 75px;
    padding: 20px 30px;
    background: #ffffff;
    border-bottom: 1px solid #edf0ed;
}
.profile-display-cover::after {
    display: none;
}

.profile-display-cover span {
    color: #a18a5c;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
}

.profile-display-body {
    padding: 0 38px 35px;
}

.profile-display-identity {
    display: flex;
    align-items: center;
    gap: 22px;
    margin-top: -52px;
    position: relative;
    z-index: 1;
}

.profile-display-avatar {
    width: 112px;
    height: 112px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 5px solid white;
    border-radius: 50%;
    background: linear-gradient(135deg,#073B50,#087F8C);
    color: white;
    font-family: 'Playfair Display',serif;
    font-size: 35px;
    box-shadow: 0 8px 24px rgba(7,59,80,.16);
}

.profile-display-name {
    padding-bottom: 0;
    min-width: 0;
}

.profile-display-avatar {
    width: 125px;
    height: 125px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 5px solid white;
    border-radius: 50%;
    background: linear-gradient(135deg,#073B50,#087F8C);
    color: white;
    font-family: 'Playfair Display',serif;
    font-size: 39px;
    box-shadow: 0 8px 24px rgba(7,59,80,.16);
}

.profile-display-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-display-name {
    flex: 1;
    min-width: 0;
    padding: 0 0 5px;
}

.profile-display-name h2 {
    margin: 0 0 10px;
    color: #073B50;
    font-family: 'Playfair Display', serif;
      font-size: 26px;
    font-weight: 500;
    line-height: 1.25;
    letter-spacing: -0.7px;
    overflow-wrap: anywhere;
}

.profile-display-name p {
    margin: 0;
    color: #829397;
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.profile-member-label {
    display: inline-block;
    margin-top: 14px;
    padding: 7px 13px;
    border: 1px solid #eee5d1;
    border-radius: 30px;
    background: #faf8f2;
    color: #9b7a3d;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.profile-display-bio {
    margin-top: 30px;
    padding: 22px 0;
    border-top: 1px solid #edf0ed;
    border-bottom: 1px solid #edf0ed;
}

.profile-display-bio h3,
.profile-information h3 {
    margin: 0 0 12px;
    color: #073B50;
    font-family: 'Playfair Display',serif;
    font-size: 19px;
    font-weight: 500;
}

.profile-display-bio p {
    margin: 0;
    color: #71868b;
    font-size: 12px;
    line-height: 2;
    overflow-wrap: anywhere;
}

.profile-information {
    margin-top: 27px;
}

.profile-information-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 15px;
    margin-top: 17px;
}

.profile-information-item {
    padding: 18px;
    border: 1px solid #edf0ed;
    border-radius: 11px;
    background: #fafbf9;
}

.profile-information-item span {
    display: block;
    margin-bottom: 8px;
    color: #a18a5c;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
}

.profile-information-item strong {
    color: #34545d;
    font-size: 12px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.profile-display-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 28px;
}

.profile-edit-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 45px;
    padding: 0 20px;
    border: 1px solid #073B50;
    border-radius: 8px;
    background: #073B50;
    color: white;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s ease;
}

.profile-edit-button:hover {
    background: #087F8C;
    border-color: #087F8C;
    transform: translateY(-2px);
}

.profile-display-note {
    color: #9aa7a8;
    font-size: 10px;
}

@media(max-width:760px) {
    .profile-page {
        margin-top: 28px;
        padding: 0 16px;
    }

    .profile-hero {
        min-height: 225px;
        padding: 28px 24px;
    }

    .profile-form-card {
        padding: 25px 20px;
    }

    .profile-display-body {
        padding: 0 22px 25px;
    }

    .profile-display-identity {
        gap: 16px;
    }

    .profile-display-avatar {
        width: 95px;
        height: 95px;
        font-size: 30px;
    }

    .profile-display-name h2 {
        font-size: 22px;
    }
}

@media(max-width:520px) {
    .profile-display-identity {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }

    .profile-display-name {
        padding-bottom: 0;
    }

    .profile-information-grid {
        grid-template-columns: 1fr;
    }

    .profile-display-actions {
        align-items: flex-start;
        flex-direction: column;
    }

    .profile-edit-button {
        width: 100%;
        box-sizing: border-box;
    }

    .profile-photo-box {
        align-items: flex-start;
        flex-direction: column;
    }

    .profile-save-button {
        width: 100%;
    }
}
</style>

<section class="member-dashboard overview-redesign">
    <div class="dashboard-shell">

        <!-- MEMBER SIDEBAR -->

        <aside class="dashboard-sidebar">

            <a href="dashboard.php" class="dashboard-sidebar-brand">
                <span class="dashboard-brand-symbol">✦</span>
                <span>
                    <span class="dashboard-brand-name">
                        Explore<span>SL</span>
                    </span>
                    <small class="dashboard-brand-caption">
                        YOUR TRAVEL COMPANION
                    </small>
                </span>
            </a>

            <p class="dashboard-sidebar-label">MAIN MENU</p>

            <nav class="dashboard-nav">
                <a href="dashboard.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                    </span>
                    Overview
                </a>
            </nav>

            <p class="dashboard-sidebar-label">TRAVEL MANAGEMENT</p>

            <nav class="dashboard-nav">

                <a href="airport-pickup.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 14l8-3V5a2 2 0 0 1 4 0v4l6 3v2l-6-1v3l2 1v2l-4-1-4 1v-2l2-1v-3l-8 1z"/>
                        </svg>
                    </span>
                    Airport Pickup
                </a>

                <a href="my-bookings.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 10h18"/>
                            <path d="m9 15 2 2 2-2"/>
                        </svg>
                    </span>
                    My Bookings

                    <?php if ($upcomingPickups > 0): ?>
                        <span class="dashboard-nav-count">
                            <?= $upcomingPickups ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="my-trips.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 11l9-8 9 8"/>
                            <path d="M5 10v10h14V10"/>
                            <path d="M9 20v-6h6v6"/>
                        </svg>
                    </span>
                    My Trips
                </a>

                <a href="payments.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                            <path d="M2 10h20M6 15h4"/>
                        </svg>
                    </span>
                    Payments
                </a>

            </nav>

            <p class="dashboard-sidebar-label">YOUR DISCOVERIES</p>

            <nav class="dashboard-nav">

                <a href="saved.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M20.8 8.8c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"/>
                        </svg>
                    </span>
                    My Wishlist
                </a>

                <a href="my-events.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 10h18"/>
                            <path d="m9 15 2 2 2-2"/>
                        </svg>
                    </span>
                    Event Interests
                </a>

                <a href="../resources.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>
                            <path d="M8 7h8M8 11h8"/>
                        </svg>
                    </span>
                    Travel Guides
                </a>

            </nav>

            <p class="dashboard-sidebar-label">ACCOUNT</p>

            <nav class="dashboard-nav">

                <a href="profile.php"
                   class="dashboard-nav-link active"
                   aria-current="page">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>
                    </span>
                    My Profile
                </a>

                <a href="../auth/logout.php" class="dashboard-nav-link">
                    <span class="dashboard-nav-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M10 17l5-5-5-5"/>
                            <path d="M15 12H3"/>
                            <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                        </svg>
                    </span>
                    Sign Out
                </a>

            </nav>

        </aside>

        <!-- MAIN CONTENT -->

        <div class="dashboard-main overview-main">

            <div class="dashboard-topbar">

                <div>
                    <span class="dashboard-breadcrumb">
                        EXPLORESL / MY PROFILE
                    </span>
                </div>

                <div class="dashboard-topbar-actions">
                    <a href="profile.php" class="dashboard-profile-link">
                        <span class="dashboard-profile-avatar">
                            <?= e(strtoupper(substr($userName, 0, 1))) ?>
                        </span>
                        <span class="dashboard-profile-name">
                            <?= e($userName) ?>
                        </span>
                    </a>
                </div>

            </div>

            <div class="profile-page">

                <div class="profile-hero">
                    <div class="profile-hero-content">

                        <span class="profile-hero-label">
                            YOUR JOURNEY · YOUR ACCOUNT
                        </span>

                        <?php if ($isSetup): ?>

                            <h1>
                                Let's get to know<br>
                                <em>you better.</em>
                            </h1>

                            <p>
                                Create your ExploreSL profile and tell us
                                a little about yourself before you begin exploring.
                            </p>

                        <?php elseif ($isEditing): ?>

                            <h1>
                                Make it<br>
                                <em>your own.</em>
                            </h1>

                            <p>
                                Update your personal information and keep
                                your ExploreSL profile looking its best.
                            </p>

                        <?php else: ?>

                            <h1>
                                Your journey.<br>
                                <em>Your story.</em>
                            </h1>

                            <p>
                                Your personal ExploreSL space.
                                Keep your details close and your next adventure closer.
                            </p>

                        <?php endif; ?>

                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="profile-message <?= e($messageType) ?>">
                        <?= e($message) ?>
                    </div>
                <?php endif; ?>


                <?php if ($isSetup || $isEditing): ?>

                    <!-- FIRST-TIME SETUP OR EDIT FORM -->

                    <div class="profile-form-card">

                        <div class="profile-section-heading">

                            <span>
                                <?= $isSetup ? 'PROFILE SETUP' : 'ACCOUNT SETTINGS' ?>
                            </span>

                            <h2>
                                <?= $isSetup ? 'Create your profile' : 'Edit your profile' ?>
                            </h2>

                            <p>
                                <?= $isSetup
                                    ? 'Add your details below. You can always update them later.'
                                    : 'Make the changes you need and save your updated profile.' ?>
                            </p>

                        </div>

                        <form method="POST" enctype="multipart/form-data">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['profile_csrf']) ?>"
                            >

                            <div class="profile-form-section">

                                <h3>Profile appearance</h3>

                                <div class="profile-field">

                                    <label for="profile-image">
                                        Profile photo
                                    </label>

                                    <div class="profile-photo-box">

                                        <div class="profile-photo-preview">

                                            <?php if ($avatarSrc): ?>
                                                <img src="<?= e($avatarSrc) ?>" alt="Current profile photo">
                                            <?php else: ?>
                                                <?= e($initials ?: 'E') ?>
                                            <?php endif; ?>

                                        </div>

                                        <div class="profile-photo-controls">

                                            <input
                                                type="file"
                                                id="profile-image"
                                                name="profile_image"
                                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                            >

                                            <small>
                                                JPG, PNG or WEBP. Maximum size: 5 MB.
                                            </small>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            <div class="profile-form-section">

                                <h3>Personal information</h3>

                                <div class="profile-field">

                                    <label for="profile-name">Full name</label>

                                    <input
                                        type="text"
                                        id="profile-name"
                                        name="name"
                                        value="<?= e($user['name']) ?>"
                                        maxlength="120"
                                        required
                                    >

                                </div>

                                <div class="profile-field">

                                    <label for="profile-email">Email address</label>

                                    <input
                                        type="email"
                                        id="profile-email"
                                        value="<?= e($user['email']) ?>"
                                        disabled
                                    >

                                    <small>
                                        Your email address cannot be changed here.
                                    </small>

                                </div>

                                <div class="profile-field">

                                    <label for="profile-location">Where are you based?</label>

                                    <input
                                        type="text"
                                        id="profile-location"
                                        name="location"
                                        value="<?= e($user['location'] ?? '') ?>"
                                        maxlength="150"
                                        placeholder="e.g. Freetown, Sierra Leone"
                                    >

                                </div>

                            </div>

                            <div class="profile-form-section">

                                <h3>Your story</h3>

                                <div class="profile-field">

                                    <label for="profile-bio">About me</label>

                                    <textarea
                                        id="profile-bio"
                                        name="bio"
                                        maxlength="500"
                                        placeholder="Tell us a little about yourself..."
                                    ><?= e($user['bio'] ?? '') ?></textarea>

                                    <small>
                                        Maximum 500 characters.
                                    </small>

                                </div>

                            </div>

                            <div class="profile-display-actions">

                                <button type="submit" class="profile-save-button">
                                    <?= $isSetup ? 'Create my profile' : 'Save changes' ?>
                                    <span>↗</span>
                                </button>

                                <?php if ($isEditing): ?>
                                    <a href="profile.php" class="profile-edit-button">
                                        Cancel
                                    </a>
                                <?php endif; ?>

                            </div>

                        </form>

                    </div>


                <?php else: ?>

                    <!-- COMPLETED PROFILE DISPLAY -->

                    <div class="profile-display">

                        <div class="profile-display-card">

                            <div class="profile-display-cover">
                                <span>EXPLORESL MEMBER</span>
                            </div>

                            <div class="profile-display-body">

                                <div class="profile-display-identity">

                                    <div class="profile-display-avatar">

                                        <?php if ($avatarSrc): ?>
                                            <img src="<?= e($avatarSrc) ?>" alt="Profile photo">
                                        <?php else: ?>
                                            <?= e($initials ?: 'E') ?>
                                        <?php endif; ?>

                                    </div>

                                    <div class="profile-display-name">

                                        <h2><?= e($user['name']) ?></h2>

                                        <p><?= e($user['email']) ?></p>

                                        <span class="profile-member-label">
                                            EXPLORESL MEMBER
                                        </span>

                                    </div>

                                </div>

                                <div class="profile-display-bio">

                                    <h3>About me</h3>

                                    <p>
                                        <?= !empty($user['bio'])
                                            ? nl2br(e($user['bio']))
                                            : 'No introduction added yet.' ?>
                                    </p>

                                </div>

                                <div class="profile-information">

                                    <h3>Personal information</h3>

                                    <div class="profile-information-grid">

                                        <div class="profile-information-item">
                                            <span>Full name</span>
                                            <strong><?= e($user['name']) ?></strong>
                                        </div>

                                        <div class="profile-information-item">
                                            <span>Email address</span>
                                            <strong><?= e($user['email']) ?></strong>
                                        </div>

                                        <div class="profile-information-item">
                                            <span>Location</span>
                                            <strong>
                                                <?= !empty($user['location'])
                                                    ? e($user['location'])
                                                    : 'Not provided' ?>
                                            </strong>
                                        </div>

                                        <div class="profile-information-item">
                                            <span>Member since</span>
                                            <strong>
                                                <?= $memberSince
                                                    ? e($memberSince)
                                                    : 'ExploreSL Member' ?>
                                            </strong>
                                        </div>

                                    </div>

                                </div>

                                <div class="profile-display-actions">

                                    <a href="profile.php?edit=1" class="profile-edit-button">
                                        Edit profile <span>↗</span>
                                    </a>

                                    <span class="profile-display-note">
                                        Your information is visible only within your account.
                                    </span>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
