<?php
/**
 * actions/delete_session.php - deletes one session from the History page.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin();
requireValidForm();

$sessionId = filter_input(INPUT_POST, 'session_id', FILTER_VALIDATE_INT);

// "AND user_id" is essential: without it, anyone could delete other people's sessions.
$statement = getDatabaseConnection()->prepare(
    'DELETE FROM study_sessions WHERE session_id = :session_id AND user_id = :user_id'
);
$statement->execute(['session_id' => (int) $sessionId, 'user_id' => $user['user_id']]);

if ($statement->rowCount() === 1) {
    setFlashMessage('success', 'Session deleted.');
} else {
    setFlashMessage('error', 'That session could not be found.');
}

// Return to the same filter the user was looking at.
$filter = [
    'range' => (string) filter_input(INPUT_POST, 'range'),
    'from' => (string) filter_input(INPUT_POST, 'from'),
    'to' => (string) filter_input(INPUT_POST, 'to'),
];
header('Location: ../pages/history.php?' . http_build_query($filter));
exit;
