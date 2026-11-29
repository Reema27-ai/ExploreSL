<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$featured = $pdo->query("
    SELECT d.*, c.category_name
    FROM destinations d
    LEFT JOIN categories c
    ON d.category_id = c.category_id
    ORDER BY d.destination_id DESC
    LIMIT 8
")->fetchAll();

// Get the featured destination image
$hero = $pdo->prepare("
    SELECT image
    FROM destinations
    WHERE name = ?
    LIMIT 1
");

$hero->execute(['River Number Two Beach']);

$heroImage = $hero->fetchColumn() ?: 'assets/images/coast.svg';

// Determine the page language before loading the header
$requestedLanguage = $_GET['lang'] ?? $_SESSION['site_language'] ?? 'en';

$pageTitle = $requestedLanguage === 'fr'
    ? 'Découvrez la Sierra Leone'
    : 'Discover Sierra Leone';

require __DIR__ . '/includes/header.php';

$isFrench = $currentLanguage === 'fr';
?>

<section class="hero hero-home"
    style="background-image:url('<?= e($heroImage) ?>')">

    <div class="hero-shade"></div>

    <div class="hero-content">

        <span class="eyebrow hero-eyebrow">
            <i></i>
            <?= $isFrench ? 'LA BEAUTÉ DE LA SIERRA LEONE' : 'THE BEAUTY OF SIERRA LEONE' ?>
        </span>

        <h2>
            <?php if ($isFrench): ?>
                Tout un monde<br>
                <em>à découvrir vous attend.</em>
            <?php else: ?>
                There's a whole world<br>
                <em>waiting to be explored.</em>
            <?php endif; ?>
        </h2>

        <p>
            <?= $isFrench
                ? 'Découvrez des côtes magnifiques, des îles cachées, une faune exceptionnelle et des histoires inoubliables.'
                : 'Discover breathtaking coastlines, hidden islands, extraordinary wildlife and stories that stay with you.' ?>
        </p>

        <form class="hero-search" action="destinations.php" method="get">
            <span class="search-symbol">⌕</span>
            <input type="search" name="q"
                placeholder="<?= $isFrench ? 'Où aimeriez-vous aller ?' : 'Where would you love to go?' ?>"
                aria-label="<?= $isFrench ? 'Rechercher des destinations' : 'Search destinations' ?>">
            <button type="submit">
                <?= $isFrench ? 'Découvrir' : 'Discover' ?>
                <span>↗</span>
            </button>
        </form>

        <div class="hero-highlights">
            <span>✦ <?= $isFrench ? 'Magnifiques côtes' : 'Beautiful coastlines' ?></span>
            <span>✦ <?= $isFrench ? 'Histoires inédites' : 'Untold stories' ?></span>
            <span>✦ <?= $isFrench ? 'Voyages inoubliables' : 'Unforgettable journeys' ?></span>
        </div>

        <a href="destinations.php" class="hero-explore-link">
            <?= $isFrench ? 'Explorer la Sierra Leone' : 'Explore Sierra Leone' ?>
            <span>↗</span>
        </a>

    </div>

    <div class="hero-location-card">
        <span class="location-dot"></span>
        <div>
            <small><?= $isFrench ? 'LIEU À LA UNE' : 'FEATURED LOCATION' ?></small>
            <strong>River Number Two</strong>
            <span><?= $isFrench ? 'Zone rurale de l’Ouest · Sierra Leone' : 'Western Area Rural · Sierra Leone' ?></span>
        </div>
        <span class="location-arrow">↗</span>
    </div>

    <div class="hero-caption">
        <span>08° 29′ N · 13° 14′ W</span>
        <span>WEST AFRICA</span>
    </div>

    <a class="scroll-cue" href="#discover">
        <span></span>
        <?= $isFrench ? 'DÉFILER POUR DÉCOUVRIR' : 'SCROLL TO DISCOVER' ?>
    </a>

</section>

<section class="welcome-strip">
    <span><?= $isFrench ? 'POUR LES CURIEUX' : 'CURATED FOR THE CURIOUS' ?></span>
    <span class="strip-line"></span>
    <span><?= $isFrench ? 'HISTOIRES LOCALES · LIEUX REMARQUABLES · EXPÉRIENCES AUTHENTIQUES' : 'LOCAL STORIES · REMARKABLE PLACES · REAL EXPERIENCES' ?></span>
</section>

<section class="section discover-section" id="discover">

    <div class="section-heading">

        <div>
            <span class="eyebrow blue">
                <?= $isFrench ? 'VOTRE VOYAGE COMMENCE ICI' : 'YOUR JOURNEY BEGINS HERE' ?>
            </span>

            <h2>
                <?php if ($isFrench): ?>
                    Trouvez votre<br>
                    <em>coin de paradis.</em>
                <?php else: ?>
                    Find your own<br>
                    <em>piece of paradise.</em>
                <?php endif; ?>
            </h2>
        </div>

        <div class="heading-aside">
            <p>
                <?= $isFrench
                    ? 'Des îles paisibles à la vie animée de la ville, découvrez les lieux qui rendent la Sierra Leone si spéciale.'
                    : 'From peaceful islands to vibrant city life, discover the places that make Sierra Leone special.' ?>
            </p>

            <a class="text-link" href="destinations.php">
                <?= $isFrench ? 'Voir toutes les destinations' : 'Explore all destinations' ?>
                <span>↗</span>
            </a>
        </div>

    </div>

    <?php if ($featured): ?>

        <div class="destination-grid home-destination-grid">

            <?php foreach ($featured as $index => $d): ?>

                <a class="destination-card"
                   href="destination-details.php?id=<?= (int)$d['destination_id'] ?>">

                    <div class="destination-image"
                         style="background-image:url('<?= e($d['image'] ?: 'assets/images/coast.svg') ?>')">

                        <span class="card-number">0<?= $index+1 ?></span>
                        <span class="card-arrow">↗</span>

                    </div>

                    <div class="destination-info">

                        <span>
                            <?= e($d['category_name'] ?? ($isFrench ? 'DESTINATION' : 'DESTINATION')) ?>
                            <?= !empty($d['district']) ? ' · '.e($d['district']) : '' ?>
                        </span>

                        <h3><?= e($d['name']) ?></h3>

                        <b>
                            <?= $isFrench ? 'Découvrir ce lieu' : 'Discover this place' ?>
                            <span>→</span>
                        </b>

                    </div>

                </a>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-feature">
            <p>
                <?= $isFrench
                    ? 'Notre collection de destinations est en préparation. Revenez bientôt pour découvrir de nouveaux lieux.'
                    : 'Our destination collection is being prepared. Check back soon for places to explore.' ?>
            </p>

            <a class="text-link" href="destinations.php">
                <?= $isFrench ? 'Parcourir les destinations' : 'Browse destinations' ?> ↗
            </a>
        </div>

    <?php endif; ?>

</section>

<section class="experience-band">

    <div class="experience-image"></div>

    <div class="experience-copy">

        <span class="eyebrow">
            <?= $isFrench ? 'BIEN PLUS QU’UNE DESTINATION' : 'MORE THAN A DESTINATION' ?>
        </span>

        <h2>
            <?php if ($isFrench): ?>
                Venez pour les paysages.<br>
                <em>Restez pour les histoires.</em>
            <?php else: ?>
                Come for the views.<br>
                <em>Stay for the stories.</em>
            <?php endif; ?>
        </h2>

        <p>
            <?= $isFrench
                ? 'Consultez nos guides de voyage, découvrez les prochains événements culturels et échangez avec ceux qui connaissent et aiment la Sierra Leone.'
                : 'Find useful travel guides, discover upcoming cultural events and connect with people who know and love Sierra Leone.' ?>
        </p>

        <a class="btn btn-gold" href="about.php">
            <?= $isFrench ? 'Découvrez ExploreSL' : 'Get to know ExploreSL' ?>
            <span>↗</span>
        </a>

    </div>

</section>

<section class="section journey-section">

    <div class="section-heading centered-heading">

        <div>
            <span class="eyebrow blue">
                <?= $isFrench ? 'EXPLOREZ À VOTRE FAÇON' : 'EXPLORE YOUR WAY' ?>
            </span>

            <h2>
                <?= $isFrench ? 'Faites de chaque instant' : 'Make every moment' ?>
                <em><?= $isFrench ? 'un souvenir.' : 'count.' ?></em>
            </h2>
        </div>

    </div>

    <div class="journey-grid">

        <a href="events.php">
            <span class="journey-icon">✧</span>
            <h3><?= $isFrench ? 'Événements et culture' : 'Events & culture' ?></h3>
            <p>
                <?= $isFrench
                    ? 'Découvrez des rencontres, des célébrations et des expériences mémorables.'
                    : 'Find gatherings, celebrations and experiences worth remembering.' ?>
            </p>
            <b><?= $isFrench ? 'Voir les événements' : "See what's on" ?> ↗</b>
        </a>

        <a href="resources.php">
            <span class="journey-icon">⌘</span>
            <h3><?= $isFrench ? 'Voyagez mieux' : 'Travel smarter' ?></h3>
            <p>
                <?= $isFrench
                    ? 'Accédez à des informations pratiques et à des guides utiles avant votre départ.'
                    : 'Get practical information and helpful guides before you go.' ?>
            </p>
            <b><?= $isFrench ? 'Voir les guides de voyage' : 'Browse travel guides' ?> ↗</b>
        </a>

        <a href="community.php">
            <span class="journey-icon">◎</span>
            <h3><?= $isFrench ? 'Partagez votre voyage' : 'Share the journey' ?></h3>
            <p>
                <?= $isFrench
                    ? 'Échangez avec les habitants et les autres voyageurs, et partagez vos conseils.'
                    : 'Connect with locals and fellow explorers, and swap useful tips.' ?>
            </p>
            <b><?= $isFrench ? 'Rejoindre la communauté' : 'Meet the community' ?> ↗</b>
        </a>

    </div>

</section>

<section class="cta section">

    <span class="eyebrow">
        <?= $isFrench ? 'VOTRE HISTOIRE EN SIERRA LEONE COMMENCE ICI' : 'YOUR SIERRA LEONE STORY STARTS HERE' ?>
    </span>

    <h2>
        <?php if ($isFrench): ?>
            Tout un monde<br>
            <em>à découvrir vous attend.</em>
        <?php else: ?>
            There's a whole world<br>
            <em>waiting to be explored.</em>
        <?php endif; ?>
    </h2>

    <p>
        <?= $isFrench
            ? 'Créez un compte pour enregistrer vos lieux préférés et rester connecté à la communauté ExploreSL.'
            : 'Create an account to save places and stay connected to the ExploreSL community.' ?>
    </p>

    <a class="btn btn-light" href="auth/register.php">
        <?= $isFrench ? 'Devenez explorateur' : 'Become an explorer' ?>
        <span>↗</span>
    </a>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
