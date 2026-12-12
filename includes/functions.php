<?php
/**
 * includes/functions.php - small helpers shared by several pages.
 */

/**
 * Turns minutes into readable text: 45 -> "45m", 180 -> "3h", 870 -> "14h 30m".
 */
function formatMinutes(int $totalMinutes): string
{
    $hours = intdiv($totalMinutes, 60);
    $minutes = $totalMinutes % 60;

    if ($hours === 0) {
        return $minutes . 'm';
    }

    return $minutes === 0 ? $hours . 'h' : $hours . 'h ' . $minutes . 'm';
}

/** 1 -> '1 day', 4 -> '4 days'. */
function formatDays(int $days): string
{
    return $days . ($days === 1 ? ' day' : ' days');
}

/**
 * Returns a greeting that suits the hour (0 to 23).
 */
function getGreeting(int $hour): string
{
    if ($hour < 12) {
        return 'Good morning';
    }

    return $hour < 18 ? 'Good afternoon' : 'Good evening';
}

/** The session types, matching the values allowed by the database. */
const SESSION_LABELS = [
    'pomodoro'   => 'Pomodoro',
    'long_study' => 'Long Study',
    'deep_work'  => 'Deep Work',
    'custom'     => 'Custom',
];

/** Remembers a message to show on the next page. $type is 'success' or 'error'. */
function setFlashMessage(string $type, string $text): void
{
    $_SESSION['flash_message'] = ['type' => $type, 'text' => $text];
}

/** Returns the remembered message and forgets it, so it shows only once. */
function takeFlashMessage(): ?array
{
    $message = $_SESSION['flash_message'] ?? null;
    unset($_SESSION['flash_message']);

    return $message;
}

/** Returns true if this error means "that unique value already exists". */
function isDuplicateError(PDOException $error): bool
{
    return ($error->errorInfo[1] ?? null) === 1062;
}
