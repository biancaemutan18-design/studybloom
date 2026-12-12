<?php
/**
 * includes/errors.php - shows a friendly page when something goes wrong.
 */

/** Shows a simple error page and stops. It needs no other file, in case those are broken. */
function showErrorPage(int $statusCode, string $title, string $message): never
{
    // Remove any half-finished page that has not been sent yet.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($statusCode);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - StudyBloom</title>
    <style>
        body { max-width: 480px; margin: 64px auto; padding: 0 16px; background: #FAF9F6;
               color: #454545; font-family: "Segoe UI", system-ui, sans-serif; line-height: 1.6; }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($title) ?></h1>
    <p><?= htmlspecialchars($message) ?></p>
</body>
</html>
    <?php
    exit;
}

// PHP calls this function for any error that no try/catch has handled.
set_exception_handler(function (Throwable $error): void {
    error_log((string) $error); // The full details always go to the log file.

    $message = 'Please go back and try again in a moment.';

    if (SHOW_ERROR_DETAILS) {
        $message = $error->getMessage() . ' (' . basename($error->getFile()) . ', line ' . $error->getLine() . ')';
    }

    showErrorPage(500, 'Something went wrong', $message);
});
