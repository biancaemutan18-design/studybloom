<?php
/**
 * pages/dashboard.php - today's progress at a glance.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/goals.php';
require_once __DIR__ . '/../includes/stats.php';

$user = requireLogin();
$pdo = getDatabaseConnection();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$totals = getStudyTotals($pdo, $user['user_id']);
$minutesToday = $totals['minutes_today'];
$goalHours = getGoalHours($pdo, $user['user_id'], date('Y-m-d')); // null until a goal is set

$today = date('Y-m-d');
$minutesByDate = getMinutesByDate($pdo, $user['user_id']);
$currentStreak = calculateCurrentStreak($minutesByDate, $today);
$longestStreak = calculateLongestStreak($minutesByDate);

if ($goalHours !== null) {
    $goalMinutes = (int) round($goalHours * 60);
    $minutesLeft = max(0, $goalMinutes - $minutesToday);

    // min() stops the bar at 100% when the user studies more than their goal.
    // floor() rounds down, so it only says 100% once the goal is really reached.
    $goalPercent = min(100, (int) floor($minutesToday / $goalMinutes * 100));
}

require __DIR__ . '/../includes/header.php';
?>

<header class="page-header">
    <div>
        <p class="muted"><?= date('l, F j') ?></p>
        <h1><?= getGreeting((int) date('G')) ?>, <?= htmlspecialchars($user['username']) ?></h1>
        <p><?= getStreakMessage($currentStreak, isset($minutesByDate[$today])) ?></p>
    </div>
    <a class="button button-primary" href="timer.php">Start studying</a>
</header>

<div class="dashboard-grid">
    <section class="card">
        <h2>Today's goal</h2>
        <p class="goal-figures">
            <strong class="figure-large"><?= formatMinutes($minutesToday) ?></strong>
            <span class="muted">
                <?= $goalHours === null ? 'studied' : 'of ' . formatMinutes($goalMinutes) ?>
            </span>
        </p>

        <?php if ($goalHours === null): ?>
            <a class="button" href="settings.php">Set a daily goal</a>
        <?php else: ?>
            <div class="progress" role="progressbar" aria-label="Daily goal"
                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $goalPercent ?>">
                <div class="progress-fill" style="width: <?= $goalPercent ?>%"></div>
            </div>

            <p class="goal-summary">
                <span><?= $goalPercent ?>% complete</span>
                <span class="muted">
                    <?= $minutesLeft > 0 ? formatMinutes($minutesLeft) . ' to go' : 'Goal reached' ?>
                </span>
            </p>
        <?php endif; ?>
    </section>

    <section class="card card-tinted">
        <h2>Study streak</h2>
        <p class="streak-figure">
            <?= icon('flame') ?>
            <strong class="figure-large"><?= $currentStreak ?></strong>
            <span><?= $currentStreak === 1 ? 'day' : 'days' ?></span>
        </p>

        <ol class="week-dots">
            <?php for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--): ?>
                <?php
                $date = addDays($today, -$daysAgo);
                $timestamp = strtotime($date);
                $studied = isset($minutesByDate[$date]);
                ?>
                <li>
                    <span class="week-dot <?= $studied ? 'is-studied' : '' ?>"></span>
                    <span aria-hidden="true"><?= substr(date('D', $timestamp), 0, 2) ?></span>
                    <span class="visually-hidden">
                        <?= date('l', $timestamp) ?>: <?= $studied ? 'studied' : 'no study' ?>
                    </span>
                </li>
            <?php endfor; ?>
        </ol>

        <p>Longest streak: <?= formatDays($longestStreak) ?></p>
    </section>

    <section class="card card-wide">
        <h2>Study time</h2>
        <dl class="stats">
            <div>
                <dt>Today</dt>
                <dd><?= formatMinutes($minutesToday) ?></dd>
            </div>
            <div>
                <dt>This week</dt>
                <dd><?= formatMinutes($totals['minutes_this_week']) ?></dd>
            </div>
            <div>
                <dt>This month</dt>
                <dd><?= formatMinutes($totals['minutes_this_month']) ?></dd>
            </div>
            <div>
                <dt>Sessions</dt>
                <dd><?= $totals['completed_sessions'] ?></dd>
            </div>
        </dl>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
