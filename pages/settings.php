<?php
/**
 * pages/settings.php - lets the user set or edit their daily goal.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/goals.php';

$user = requireLogin();
$goalHours = getGoalHours(getDatabaseConnection(), $user['user_id'], date('Y-m-d'));

$pageTitle = 'Settings';
$activePage = 'settings';
require __DIR__ . '/../includes/header.php';
?>

<header class="page-header">
    <h1>Settings</h1>
</header>

<section class="card settings-card">
    <h2>Daily goal</h2>
    <p>Your new goal starts today. Past days keep the goal they had.</p>

    <form class="form" method="post" action="../actions/update_goal.php">
        <?= csrfField() ?>
        <label class="field">
            <span>Hours per day</span>
            <input type="number" name="goal_hours" value="<?= $goalHours ?? '' ?>"
                   min="<?= MINIMUM_GOAL_HOURS ?>" max="<?= MAXIMUM_GOAL_HOURS ?>" step="0.25"
                   placeholder="e.g. 2.5" required>
        </label>
        <button class="button button-primary" type="submit">Save goal</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
