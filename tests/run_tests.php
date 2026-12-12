<?php
/**
 * tests/run_tests.php - checks the calculations automatically.
 *
 * Run it in a terminal from the project folder:
 *     C:\xampp\php\php.exe tests\run_tests.php
 *
 * It does not use the database, so it can never change real data.
 */
date_default_timezone_set('Asia/Singapore');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/stats.php';

$failedTests = 0;

/** Compares what a function returned with what we expected. */
function check(string $description, mixed $actual, mixed $expected): void
{
    global $failedTests;

    if ($actual === $expected) {
        echo "PASS  $description\n";
        return;
    }

    $failedTests++;
    echo "FAIL  $description\n";
    echo '      expected ' . json_encode($expected) . ', got ' . json_encode($actual) . "\n";
}

/** Makes test data: 30 minutes of study on each date. */
function studiedOn(string ...$dates): array
{
    return array_fill_keys($dates, 30);
}

$today = '2026-12-12'; // A fixed date, so the results never depend on the real day.

echo "Formatting\n";
check('45 minutes', formatMinutes(45), '45m');
check('exactly 3 hours', formatMinutes(180), '3h');
check('hours and minutes', formatMinutes(870), '14h 30m');
check('zero', formatMinutes(0), '0m');
check('one day', formatDays(1), '1 day');
check('noon is afternoon', getGreeting(12), 'Good afternoon');

echo "\nCurrent streak\n";
check('no sessions', calculateCurrentStreak([], $today), 0);
check('studied today only', calculateCurrentStreak(studiedOn('2026-12-12'), $today), 1);
check('not studied yet today', calculateCurrentStreak(studiedOn('2026-12-10', '2026-12-11'), $today), 2);
check('missed a full day', calculateCurrentStreak(studiedOn('2026-12-09', '2026-12-10'), $today), 0);
check('stops at a gap', calculateCurrentStreak(studiedOn('2026-12-08', '2026-12-11', '2026-12-12'), $today), 2);
check('continues into a new year', calculateCurrentStreak(studiedOn('2026-12-31', '2027-01-01'), '2027-01-01'), 2);

echo "\nLongest streak\n";
check('no sessions', calculateLongestStreak([]), 0);
check('an older streak was longer', calculateLongestStreak(
    studiedOn('2026-11-01', '2026-11-02', '2026-11-03', '2026-12-11', '2026-12-12')
), 3);
check('includes February 29', calculateLongestStreak(studiedOn('2028-02-28', '2028-02-29', '2028-03-01')), 3);

echo "\nWeeks and months\n";
check('last Sunday is not this week', getWeekMinutes(['2026-12-06' => 99, '2026-12-07' => 10], $today)['Sun'], 0);
check('Sunday ends the week', getWeekMinutes(['2026-12-07' => 10], '2026-12-13')['Mon'], 10);
check('works on the 31st', getMonthlyMinutes(['2026-02-10' => 5, '2026-03-31' => 7], '2026-03-31', 3),
    ['Jan' => 0, 'Feb' => 5, 'Mar' => 7]);
check('most productive day', getMostProductiveDay(['2026-12-05' => 60, '2026-12-11' => 100, '2026-12-12' => 60]), 'Saturday');
check('no productive day yet', getMostProductiveDay([]), null);

echo "\nGoals\n";
$goals = ['2026-12-09' => 1.0, '2026-12-10' => 2.0]; // The goal changes from 1 to 2 hours.
$minutes = ['2026-12-09' => 60, '2026-12-10' => 119, '2026-12-11' => 120];
check('today is not counted until it is reached', calculateGoalCompletion($minutes, $goals, $today, 30),
    ['days_with_goal' => 3, 'days_reached' => 2]);
check('today counts once it is reached', calculateGoalCompletion($minutes + [$today => 120], $goals, $today, 30),
    ['days_with_goal' => 4, 'days_reached' => 3]);
check('no goal set', calculateGoalCompletion($minutes, [], $today, 30),
    ['days_with_goal' => 0, 'days_reached' => 0]);

echo "\nCalendar colors\n";
check('level limits', array_map('getActivityLevel', [0, 5, 59, 60, 120, 240]), [0, 1, 1, 2, 3, 4]);

echo $failedTests === 0 ? "\nAll tests passed.\n" : "\n$failedTests failed.\n";
exit($failedTests === 0 ? 0 : 1);
