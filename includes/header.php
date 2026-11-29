<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'ExploreSL';

$base = (
    str_contains($_SERVER['PHP_SELF'], '/admin/') ||
    str_contains($_SERVER['PHP_SELF'], '/member/') ||
    str_contains($_SERVER['PHP_SELF'], '/auth/')
) ? '../' : '';

$isLoggedIn = !empty($_SESSION['user_id']);
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';

// Handle language selection
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'fr'], true)) {
    $_SESSION['site_language'] = $_GET['lang'];
    echo '<!-- REQUESTED LANGUAGE: ' . htmlspecialchars($_GET['lang'] ?? 'none') . ' -->';
echo '<!-- SESSION LANGUAGE: ' . htmlspecialchars($_SESSION['site_language'] ?? 'none') . ' -->';
}

// Remember selected language
$currentLanguage = $_SESSION['site_language'] ?? 'en';
echo '<!-- SAVED LANGUAGE: ' . htmlspecialchars($currentLanguage) . ' -->';

// Keep the visitor on the same page when switching
$languageUrlEn = htmlspecialchars(
    $_SERVER['PHP_SELF'] . '?' .
    http_build_query(array_merge($_GET, ['lang' => 'en']))
);

$languageUrlFr = htmlspecialchars(
    $_SERVER['PHP_SELF'] . '?' .
    http_build_query(array_merge($_GET, ['lang' => 'fr']))
);
?>
<!doctype html>
<html lang="<?= htmlspecialchars($currentLanguage) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#071b35">
  <meta name="description" content="Discover Sierra Leone with ExploreSL — destinations, culture, travel guides and community.">
  <title><?= htmlspecialchars($pageTitle) ?> | ExploreSL</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
  <?php if (str_contains($_SERVER['PHP_SELF'], '/member/airport-pickup.php')): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/airport-pickup.css">
<?php endif; ?>

<?php if (str_contains($_SERVER['PHP_SELF'], '/member/pickup-confirmation.php')): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/pickup-confirmation.css">
<?php endif; ?>

<?php if (str_contains($_SERVER['PHP_SELF'], '/member/')): ?>
    <link rel="stylesheet" href="<?= $base ?>assets/css/member-dashboard.css">
<?php endif; ?>
</head>
<body>
<header class="site-header">
  
<a class="brand" href="<?= $base ?>index.php" aria-label="ExploreSL home">
    <img
        src="<?= $base ?>assets/images/exploresl-logo.png"
        alt="ExploreSL - Discover Sierra Leone"
        class="brand-logo"
    >
</a>

  <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="primary-nav"><span></span><span></span><span></span></button>
  <nav id="primary-nav" class="primary-nav">
    <a href="<?= $base ?>index.php">
    <?= $currentLanguage === 'fr' ? 'Accueil' : 'Home' ?>
</a>

<a href="<?= $base ?>destinations.php">
    <?= $currentLanguage === 'fr' ? 'Explorer' : 'Explore' ?>
</a>

<a href="<?= $base ?>events.php">
    <?= $currentLanguage === 'fr' ? 'Événements' : 'Events' ?>
</a>

<a href="<?= $base ?>resources.php">
    <?= $currentLanguage === 'fr' ? 'Guides de voyage' : 'Travel guides' ?>
</a>

<a href="<?= $base ?>community.php">
    <?= $currentLanguage === 'fr' ? 'Communauté' : 'Community' ?>
</a>

<a href="<?= $base ?>about.php">
    <?= $currentLanguage === 'fr' ? 'Notre histoire' : 'Our story' ?>
</a>
    
<?php if ($isLoggedIn): ?>

    <?php if ($isAdmin): ?>
        <a class="nav-quiet" href="<?= $base ?>admin/dashboard.php">
            Admin Dashboard
        </a>
    <?php else: ?>
        <a class="nav-quiet" href="<?= $base ?>member/dashboard.php">
            <?= $currentLanguage === 'fr' ? 'Mon espace' : 'My dashboard' ?>
        </a>
    <?php endif; ?>

    <a class="nav-cta" href="<?= $base ?>auth/logout.php">
        <?= $currentLanguage === 'fr' ? 'Déconnexion' : 'Log out' ?>
        <span>↗</span>
    </a>

<?php else: ?>

    <a class="nav-quiet" href="<?= $base ?>auth/login.php">
        <?= $currentLanguage === 'fr' ? 'Connexion' : 'Log in' ?>
    </a>

    <a class="nav-cta" href="<?= $base ?>auth/register.php">
        <?= $currentLanguage === 'fr' ? 'Rejoindre ExploreSL' : 'Join ExploreSL' ?>
        <span>↗</span>
    </a>

<?php endif; ?>


    <!-- ExploreSL Language Switcher -->
    <div class="language-switcher">
        <a
            href="<?= $languageUrlEn ?>"
            class="language-option <?= $currentLanguage === 'en' ? 'active' : '' ?>"
            aria-label="Switch to English"
        >
            EN
        </a>

        <a
            href="<?= $languageUrlFr ?>"
            class="language-option <?= $currentLanguage === 'fr' ? 'active' : '' ?>"
            aria-label="Passer en français"
        >
            FR
        </a>
    </div>

  </nav>
</header>
<main>
