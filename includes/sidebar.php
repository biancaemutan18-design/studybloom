<?php
/**
 * includes/sidebar.php - the main navigation.
 * On desktop it is a sidebar. On phones, CSS turns the same links into a bottom bar.
 */

// The key matches both the file name (timer.php) and the icon name.
$navigationLinks = [
    'dashboard' => 'Dashboard',
    'timer'     => 'Timer',
    'history'   => 'History',
    'analytics' => 'Analytics',
    'settings'  => 'Settings',
];
?>
<aside class="sidebar">
    <a class="brand" href="dashboard.php">StudyBloom</a>

    <nav aria-label="Main">
        <ul class="nav-list">
            <?php foreach ($navigationLinks as $page => $label): ?>
                <li>
                    <a class="nav-link" href="<?= $page ?>.php"
                        <?= $page === $activePage ? 'aria-current="page"' : '' ?>>
                        <?= icon($page) ?>
                        <span><?= $label ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <form class="account" method="post" action="../logout.php">
        <?= csrfField() ?>
        <span class="account-name"><?= htmlspecialchars($user['username']) ?></span>
        <button class="text-button" type="submit">Log out</button>
    </form>
</aside>
