<?php
/**
 * includes/head.php - the <head> section, shared by every page.
 *
 * $pageTitle - text for the browser tab
 * $basePath  - the way back to the project folder: '../' from pages/, '' from login.php
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= getCsrfToken() ?>">
    <title><?= htmlspecialchars($pageTitle) ?> - StudyBloom</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
</head>
