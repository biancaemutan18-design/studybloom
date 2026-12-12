<?php
/**
 * pages/analytics.php - streaks, the activity calendar and charts.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/goals.php';
require_once __DIR__ . '/../includes/stats.php';

const CALENDAR_WEEKS = 26;
const CHART_MONTHS = 6;
const GOAL_DAYS = 30;
const CALENDAR_LEVELS = ['No study', 'Under 1h', '1h or more', '2h or more', '4h or more'];

$user = requireLogin();
$pdo = getDatabaseConnection();
$today = date('Y-m-d');

$minutesByDate = getMinutesByDate($pdo, $user['user_id']);
$totals = getStudyTotals($pdo, $user['user_id']);
$goal = calculateGoalCompletion($minutesByDate, getGoalsByDate($pdo, $user['user_id']), $today, GOAL_DAYS);

// Both charts use the same HTML, so describe them once and loop over them.
$charts = [
    ['title' => 'This week', 'column' => 'Day', 'minutes' => getWeekMinutes($minutesByDate, $today)],
    ['title' => 'Last ' . CHART_MONTHS . ' months', 'column' => 'Month',
     'minutes' => getMonthlyMinutes($minutesByDate, $today, CHART_MONTHS)],
];

// The calendar starts on a Monday, so that each column is one full week.
$thisMonday = date('Y-m-d', strtotime('monday this week'));
$calendarStart = addDays($thisMonday, -7 * (CALENDAR_WEEKS - 1));
$calendarMinutes = array_filter(
    $minutesByDate,
    fn (string $date): bool => $date >= $calendarStart,
    ARRAY_FILTER_USE_KEY
);

$pageTitle = 'Analytics';
$activePage = 'analytics';
$pageScripts = ['charts.js'];
require __DIR__ . '/../includes/header.php';
?>

<header class="page-header">
    <h1>Analytics</h1>
</header>

<?php if ($minutesByDate === []): ?>
    <section class="card empty-state">
        <h2>Nothing to show yet</h2>
        <p>Finish your first study session to see your streak, calendar and charts.</p>
        <a class="button button-primary" href="timer.php">Open the timer</a>
    </section>
<?php else: ?>
    <div class="analytics-grid">
        <section class="card card-wide">
            <h2>Overview</h2>
            <dl class="stats">
                <div>
                    <dt>Current streak</dt>
                    <dd><?= formatDays(calculateCurrentStreak($minutesByDate, $today)) ?></dd>
                </div>
                <div>
                    <dt>Most productive day</dt>
                    <dd><?= getMostProductiveDay($minutesByDate) ?></dd>
                </div>
                <div>
                    <dt>Sessions completed</dt>
                    <dd><?= $totals['completed_sessions'] ?></dd>
                </div>
                <div>
                    <dt>Daily goal reached</dt>
                    <?php if ($goal['days_with_goal'] === 0): ?>
                        <dd>No data yet</dd>
                    <?php else: ?>
                        <dd><?= round($goal['days_reached'] / $goal['days_with_goal'] * 100) ?>%</dd>
                        <dd class="stats-note">
                            <?= $goal['days_reached'] ?> of <?= formatDays($goal['days_with_goal']) ?>,
                            last <?= GOAL_DAYS ?> days
                        </dd>
                    <?php endif; ?>
                </div>
            </dl>
        </section>

        <section class="card card-wide">
            <h2>Activity calendar</h2>

            <div class="calendar" role="img"
                 aria-label="You studied on <?= formatDays(count($calendarMinutes)) ?> in the last <?= CALENDAR_WEEKS ?> weeks.">
                <!-- CSS fills this grid column by column: one label, then seven days. -->
                <span></span>
                <?php foreach (['Mon', '', 'Wed', '', 'Fri', '', ''] as $weekday): ?>
                    <span class="calendar-weekday"><?= $weekday ?></span>
                <?php endforeach; ?>

                <?php for ($week = 0; $week < CALENDAR_WEEKS; $week++): ?>
                    <?php
                    $monday = addDays($calendarStart, $week * 7);
                    $sunday = addDays($monday, 6);
                    $startsMonth = (int) date('j', strtotime($sunday)) <= 7;
                    ?>
                    <span class="calendar-month"><?= $startsMonth ? date('M', strtotime($sunday)) : '' ?></span>

                    <?php for ($day = 0; $day < 7; $day++): ?>
                        <?php
                        $date = addDays($monday, $day);
                        $minutes = $minutesByDate[$date] ?? 0;
                        ?>
                        <?php if ($date <= $today): ?>
                            <span class="calendar-day level-<?= getActivityLevel($minutes) ?>"
                                  data-details="<?= date('D, M j', strtotime($date)) ?>: <?= $minutes > 0 ? formatMinutes($minutes) : 'no study' ?>"></span>
                        <?php endif; ?>
                    <?php endfor; ?>
                <?php endfor; ?>
            </div>

            <!-- charts.js shows the details of the day under the mouse or finger here. -->
            <p class="calendar-details" id="calendar-details">Point at or tap a day to see its study time.</p>

            <ul class="calendar-legend">
                <?php foreach (CALENDAR_LEVELS as $level => $label): ?>
                    <li><span class="calendar-day level-<?= $level ?>"></span> <?= $label ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <?php foreach ($charts as $chart): ?>
            <section class="card">
                <h2><?= $chart['title'] ?></h2>
                <p class="muted"><?= formatMinutes(array_sum($chart['minutes'])) ?> in total</p>

                <div class="chart">
                    <!-- json_encode() turns PHP arrays into text that JavaScript can read. -->
                    <canvas role="img" aria-label="Bar chart of study time. The table below has the same numbers."
                            data-labels="<?= htmlspecialchars(json_encode(array_keys($chart['minutes']))) ?>"
                            data-minutes="<?= htmlspecialchars(json_encode(array_values($chart['minutes']))) ?>"></canvas>
                </div>

                <details>
                    <summary>View as table</summary>
                    <table class="chart-table">
                        <thead>
                            <tr>
                                <th scope="col"><?= $chart['column'] ?></th>
                                <th scope="col">Studied</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($chart['minutes'] as $label => $minutes): ?>
                                <tr>
                                    <td><?= $label ?></td>
                                    <td><?= formatMinutes($minutes) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            </section>
        <?php endforeach; ?>
    </div>

    <!-- Chart.js from a public server. "integrity" blocks the file if anyone changes it. -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.js"
            integrity="sha384-4W8gMhOYqk0FPg9sAMkb3g/P2fXtzbUyDUUgMlA1EEig8z/U/13EYUjErc1H382b"
            crossorigin="anonymous"></script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
