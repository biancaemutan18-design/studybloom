<?php
/**
 * actions/update_goal.php - saves the goal form from the Settings page.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/goals.php';

$user = requireLogin();
requireValidForm();

// filter_input() returns false if the value is not a number.
$goalHours = filter_input(INPUT_POST, 'goal_hours', FILTER_VALIDATE_FLOAT);

if (!is_float($goalHours) || $goalHours < MINIMUM_GOAL_HOURS || $goalHours > MAXIMUM_GOAL_HOURS) {
    setFlashMessage('error', 'Enter a goal between 0.25 and 24 hours.');
} else {
    saveGoalHours(getDatabaseConnection(), $user['user_id'], date('Y-m-d'), $goalHours);
    setFlashMessage('success', 'Daily goal saved.');
}

header('Location: ../pages/settings.php');
exit;
