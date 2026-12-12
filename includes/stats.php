<?php
/**
 * includes/stats.php - calculates study statistics from saved sessions.
 * Used by the dashboard and analytics pages.
 */

/** Returns one user's study minutes for today, this week and this month, plus all sessions. */
function getStudyTotals(PDO $pdo, int $userId): array
{
    // Each SUM adds a session's minutes only if it started on or after the given date.
    $statement = $pdo->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN start_time >= :today THEN duration_minutes END), 0) AS minutes_today,
            COALESCE(SUM(CASE WHEN start_time >= :week_start THEN duration_minutes END), 0) AS minutes_this_week,
            COALESCE(SUM(CASE WHEN start_time >= :month_start THEN duration_minutes END), 0) AS minutes_this_month,
            COUNT(*) AS completed_sessions
         FROM study_sessions
         WHERE user_id = :user_id AND session_status = 'completed'"
    );
    $statement->execute([
        'user_id' => $userId,
        'today' => date('Y-m-d'),
        'week_start' => date('Y-m-d', strtotime('monday this week')),
        'month_start' => date('Y-m-01'),
    ]);

    // MySQL returns sums as text, so turn every value into a whole number.
    return array_map('intval', $statement->fetch());
}

// ===== Daily totals =====
// Streaks, charts and the calendar all start from this one list. The functions after it
// do not use the database, which makes them easy to understand and test.

/**
 * Returns the minutes studied on each study day, oldest first:
 *     ['2026-12-11' => 50, '2026-12-12' => 25]
 * Days without study are not in the list.
 */
function getMinutesByDate(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        "SELECT DATE(start_time) AS study_date, SUM(duration_minutes) AS minutes
         FROM study_sessions
         WHERE user_id = :user_id AND session_status = 'completed'
         GROUP BY DATE(start_time)
         ORDER BY study_date"
    );
    $statement->execute(['user_id' => $userId]);

    // FETCH_KEY_PAIR uses the first column as the key and the second as the value.
    return array_map('intval', $statement->fetchAll(PDO::FETCH_KEY_PAIR));
}

/** Moves a date by a number of days: addDays('2026-12-31', 1) -> '2027-01-01'. */
function addDays(string $date, int $days): string
{
    return date('Y-m-d', strtotime(sprintf('%s %+d days', $date, $days)));
}

// ===== Streaks =====

/**
 * Counts consecutive study days, going backward from today.
 * If today has no study yet, it starts from yesterday, because today is not over.
 */
function calculateCurrentStreak(array $minutesByDate, string $today): int
{
    $date = isset($minutesByDate[$today]) ? $today : addDays($today, -1);
    $streak = 0;

    while (isset($minutesByDate[$date])) {
        $streak++;
        $date = addDays($date, -1);
    }

    return $streak;
}

/** Finds the longest run of consecutive study days. */
function calculateLongestStreak(array $minutesByDate): int
{
    $longest = 0;
    $current = 0;
    $previousDate = null;

    foreach (array_keys($minutesByDate) as $date) {
        $isNextDay = $previousDate !== null && addDays($previousDate, 1) === $date;
        $current = $isNextDay ? $current + 1 : 1;
        $longest = max($longest, $current);
        $previousDate = $date;
    }

    return $longest;
}

/** Returns a sentence that tells the user what their streak needs. */
function getStreakMessage(int $currentStreak, bool $studiedToday): string
{
    if ($studiedToday) {
        return 'You studied today, so your streak is safe.';
    }

    return $currentStreak > 0
        ? 'Finish a session today to keep your streak.'
        : 'Finish a session today to start a streak.';
}

// ===== Analytics =====

/** Returns the minutes for each day of the week that contains $today, Monday first. */
function getWeekMinutes(array $minutesByDate, string $today): array
{
    $monday = date('Y-m-d', strtotime('monday this week', strtotime($today)));
    $week = [];

    for ($day = 0; $day < 7; $day++) {
        $date = addDays($monday, $day);
        $week[date('D', strtotime($date))] = $minutesByDate[$date] ?? 0;
    }

    return $week;
}

/** Returns the total minutes for each of the last months, oldest first. Use 12 months at most. */
function getMonthlyMinutes(array $minutesByDate, string $today, int $numberOfMonths): array
{
    $firstOfThisMonth = date('Y-m-01', strtotime($today));
    $months = [];

    // First give every month a zero, so months without study still appear.
    for ($i = $numberOfMonths - 1; $i >= 0; $i--) {
        $months[date('Y-m', strtotime("$firstOfThisMonth -$i months"))] = 0;
    }

    foreach ($minutesByDate as $date => $minutes) {
        $month = substr($date, 0, 7); // '2026-12-31' -> '2026-12'

        if (isset($months[$month])) {
            $months[$month] += $minutes;
        }
    }

    // Show short names on the chart: '2026-12' -> 'Dec'.
    $names = array_map(fn (string $month): string => date('M', strtotime("$month-01")), array_keys($months));

    return array_combine($names, $months);
}

/** Returns the weekday with the most study time, such as 'Saturday', or null without data. */
function getMostProductiveDay(array $minutesByDate): ?string
{
    $minutesByWeekday = [];

    foreach ($minutesByDate as $date => $minutes) {
        $weekday = date('l', strtotime($date));
        $minutesByWeekday[$weekday] = ($minutesByWeekday[$weekday] ?? 0) + $minutes;
    }

    if ($minutesByWeekday === []) {
        return null;
    }

    return array_search(max($minutesByWeekday), $minutesByWeekday, true);
}

/**
 * Counts how often the daily goal was reached.
 * Days before the first goal are skipped. Today counts only once its goal is reached,
 * because there is still time left.
 *
 * $goalsByDate comes from getGoalsByDate() in goals.php.
 */
function calculateGoalCompletion(array $minutesByDate, array $goalsByDate, string $today, int $numberOfDays): array
{
    $daysWithGoal = 0;
    $daysReached = 0;

    for ($i = $numberOfDays - 1; $i >= 0; $i--) {
        $date = addDays($today, -$i);
        $goalHours = null;

        // Goals are sorted by date, so the last match is the newest one.
        foreach ($goalsByDate as $goalDate => $hours) {
            if ($goalDate <= $date) {
                $goalHours = $hours;
            }
        }

        if ($goalHours === null) {
            continue;
        }

        $isReached = ($minutesByDate[$date] ?? 0) >= $goalHours * 60;

        if ($isReached) {
            $daysReached++;
        }
        if ($isReached || $date !== $today) {
            $daysWithGoal++;
        }
    }

    return ['days_with_goal' => $daysWithGoal, 'days_reached' => $daysReached];
}

/** Chooses the calendar color for a day: 0 (no study) to 4 (four hours or more). */
function getActivityLevel(int $minutes): int
{
    return match (true) {
        $minutes >= 240 => 4,
        $minutes >= 120 => 3,
        $minutes >= 60 => 2,
        $minutes > 0 => 1,
        default => 0,
    };
}
