<?php
/**
 * index.php - the front door: sends people to the right page.
 */
require_once __DIR__ . '/includes/auth.php';

header('Location: ' . (getCurrentUser() === null ? 'login.php' : 'pages/dashboard.php'));
exit;
