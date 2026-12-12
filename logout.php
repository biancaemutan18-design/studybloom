<?php
/**
 * logout.php - ends the login session.
 * It only accepts our own form, so a link on another website cannot log the user out.
 */
require_once __DIR__ . '/includes/auth.php';

requireValidForm();
logOutUser();

header('Location: login.php');
exit;
