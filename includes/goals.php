<?php
/**
 * includes/goals.php - reading and saving daily goals.
 */

const MINIMUM_GOAL_HOURS = 0.25;
const MAXIMUM_GOAL_HOURS = 24;

/**
 * Returns the goal that applies on a date, or null if none was set by then.
 * A goal stays active until a newer one replaces it.
 */
function getGoalHours(PDO $pdo, int $userId, string $date): ?float
{
    $statement = $pdo->prepare(
        'SELECT goal_hours
         FROM daily_goals
         WHERE user_id = :user_id AND goal_date <= :goal_date
         ORDER BY goal_date DESC
         LIMIT 1'
    );
    $statement->execute(['user_id' => $userId, 'goal_date' => $date]);
    $goalHours = $statement->fetchColumn();

    return $goalHours === false ? null : (float) $goalHours;
}

/** Saves the goal for a date. If that date already has one, it is replaced. */
function saveGoalHours(PDO $pdo, int $userId, string $date, float $goalHours): void
{
    $statement = $pdo->prepare(
        'INSERT INTO daily_goals (user_id, goal_hours, goal_date)
         VALUES (:user_id, :goal_hours, :goal_date)
         ON DUPLICATE KEY UPDATE goal_hours = VALUES(goal_hours)'
    );
    $statement->execute(['user_id' => $userId, 'goal_hours' => $goalHours, 'goal_date' => $date]);
}

/** Returns every goal the user has set, oldest first: ['2026-12-01' => 2.5]. */
function getGoalsByDate(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT goal_date, goal_hours FROM daily_goals WHERE user_id = :user_id ORDER BY goal_date'
    );
    $statement->execute(['user_id' => $userId]);

    return array_map('floatval', $statement->fetchAll(PDO::FETCH_KEY_PAIR));
}
