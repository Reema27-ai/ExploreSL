
<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$adminLinks = [
    [
        'file' => 'dashboard.php',
        'icon' => '⌂',
        'label' => 'Overview'
    ],
    [
        'file' => 'members.php',
        'icon' => '♙',
        'label' => 'Members'
    ],
    [
        'file' => 'destinations.php',
        'icon' => '⌖',
        'label' => 'Destinations'
    ],
    [
        'file' => 'events.php',
        'icon' => '◷',
        'label' => 'Events'
    ],
    [
        'file' => 'resources.php',
        'icon' => '▤',
        'label' => 'Travel Guides'
    ],
    [
        'file' => 'community.php',
        'icon' => '☷',
        'label' => 'Community'
    ]
];
?>

<aside class="admin-sidebar">

    <div class="admin-sidebar-brand">
        <span class="admin-brand-mark">E</span>

        <div>
            <strong>ExploreSL</strong>
            <small>ADMIN CENTRE</small>
        </div>
    </div>

    <div class="admin-sidebar-profile">
        <div class="admin-sidebar-avatar">
            <?= e(strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1))) ?>
        </div>

        <div>
            <strong><?= e($_SESSION['name'] ?? 'Administrator') ?></strong>
            <small>Administrator</small>
        </div>
    </div>

    <p class="admin-sidebar-label">MAIN MENU</p>

    <nav class="admin-sidebar-nav">

        <?php foreach ($adminLinks as $link): ?>

            <a
                href="<?= e($link['file']) ?>"
                class="<?= $currentPage === $link['file'] ? 'active' : '' ?>"
            >
                <span class="admin-nav-icon">
                    <?= e($link['icon']) ?>
                </span>

                <?= e($link['label']) ?>

                <?php if ($currentPage === $link['file']): ?>
                    <span class="admin-nav-indicator"></span>
                <?php endif; ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <div class="admin-sidebar-bottom">
        <a href="../index.php">↗ View Website</a>
    </div>

</aside>
