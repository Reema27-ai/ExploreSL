
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$rows = $pdo->query("
    SELECT user_id, name, email, role, created_at
    FROM users
    ORDER BY created_at DESC
")->fetchAll();

$totalMembers = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'member'
")->fetchColumn();

$totalAdmins = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'admin'
")->fetchColumn();

$pageTitle = 'Manage Members';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">

    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <main class="admin-main">

        <div class="admin-dashboard">

            <p class="admin-eyebrow">EXPLORESL MANAGEMENT</p>
            <h1>Members directory.</h1>
            <p>View and manage the people who are part of ExploreSL.</p>

            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <span>Total Members</span>
                    <strong><?= number_format($totalMembers) ?></strong>
                    <small>Registered members</small>
                </div>

                <div class="admin-stat-card">
                    <span>Administrators</span>
                    <strong><?= number_format($totalAdmins) ?></strong>
                    <small>Platform administrators</small>
                </div>

            </div>

            <div class="admin-dashboard-intro">
                <p class="admin-eyebrow">COMMUNITY ACCOUNTS</p>
                <h2>All registered users</h2>
            </div>

            <div class="admin-members-table">
                <table>
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Email address</th>
                            <th>Role</th>
                            <th>Date joined</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= e($row['name']) ?></strong>
                                </td>

                                <td><?= e($row['email']) ?></td>

                                <td>
                                    <span class="admin-role <?= $row['role'] === 'admin' ? 'admin-role-admin' : '' ?>">
                                        <?= e(ucfirst($row['role'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="4">No registered users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
