<?php
/**
 * actions/save_session.php - saves one finished study session.
 * timer.js sends JSON here, and this file answers with JSON.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

const MINIMUM_STUDY_MINUTES = 5;
const MAXIMUM_STUDY_MINUTES = 180;

/** Sends an answer to the browser and stops. */
function sendJson(int $statusCode, string $message): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode(['message' => $message]);
    exit;
}

try {
    // 1. Who is asking, and did the request come from our own page?
    $user = getCurrentUser();

    if ($user === null) {
        sendJson(401, 'You are logged out, so this session could not be saved.');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isValidCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        sendJson(403, 'This page has expired, so this session could not be saved.');
    }

    // 2. Read and validate the data. Never trust what a browser sends.
    $data = json_decode(file_get_contents('php://input'), true);
    $data = is_array($data) ? $data : [];

    $sessionType = $data['sessionType'] ?? null;
    $subject = $data['subject'] ?? null;
    $startedAt = $data['startedAt'] ?? null; // Seconds since 1970, the same in every time zone.
    $endedAt = $data['endedAt'] ?? null;
    $durationMinutes = $data['durationMinutes'] ?? null;
    $clientToken = $data['clientToken'] ?? null;

    $isValid = is_string($sessionType) && isset(SESSION_LABELS[$sessionType])
        && is_string($subject) && mb_strlen($subject) <= 100
        && is_string($clientToken) && preg_match('/^[a-f0-9]{32}$/D', $clientToken)
        && is_int($startedAt) && $startedAt > 0
        && is_int($endedAt) && $endedAt <= time() + 60 // Allow a slightly fast clock.
        && is_int($durationMinutes)
        && $durationMinutes >= MINIMUM_STUDY_MINUTES && $durationMinutes <= MAXIMUM_STUDY_MINUTES
        // Nobody can study for more minutes than have passed on the clock.
        && $durationMinutes * 60 <= $endedAt - $startedAt;

    if (!$isValid) {
        sendJson(422, 'This session has invalid details, so it was not saved.');
    }

    // 3. Save. The user ID comes from the login session, never from the browser's data.
    $statement = getDatabaseConnection()->prepare(
        'INSERT INTO study_sessions
            (user_id, session_type, subject, start_time, end_time, duration_minutes, client_token)
         VALUES
            (:user_id, :session_type, :subject, :start_time, :end_time, :duration_minutes, :client_token)'
    );
    $statement->execute([
        'user_id' => $user['user_id'],
        'session_type' => $sessionType,
        'subject' => trim($subject) === '' ? null : trim($subject),
        'start_time' => date('Y-m-d H:i:s', $startedAt),
        'end_time' => date('Y-m-d H:i:s', $endedAt),
        'duration_minutes' => $durationMinutes,
        'client_token' => $clientToken,
    ]);

    sendJson(201, 'Session saved.');
} catch (PDOException $error) {
    // The same session arrived twice. It is already saved, so this is not a problem.
    if (isDuplicateError($error)) {
        sendJson(200, 'Session saved.');
    }

    error_log($error->getMessage()); // Details go to the log, not to the visitor.
    sendJson(500, 'The session could not be saved. Please try again.');
}
