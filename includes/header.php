<?php
/**
 * includes/header.php - the top of every page inside the app.
 *
 * Set these variables BEFORE including this file:
 *     $user       - the logged-in user, from requireLogin()
 *     $pageTitle  - text for the browser tab, such as 'Dashboard'
 *     $activePage - which sidebar link to highlight, such as 'dashboard'
 */
require_once __DIR__ . '/icons.php';

$basePath = '../';
require __DIR__ . '/head.php';

$flashMessage = takeFlashMessage();
?>
<body>
    <div class="app">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <main class="content">
            <?php if ($flashMessage !== null): ?>
                <p class="alert alert-<?= $flashMessage['type'] ?>" role="status">
                    <?= htmlspecialchars($flashMessage['text']) ?>
                </p>
            <?php endif; ?>
