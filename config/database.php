<?php
/**
 * config/database.php - the only file that knows how to reach MySQL.
 *
 * Other files use it like this:
 *     require_once __DIR__ . '/../config/database.php';
 *     $pdo = getDatabaseConnection();
 */

// The passwords and other private settings live in their own file, which Git ignores.
if (!is_file(__DIR__ . '/settings.php')) {
    http_response_code(500);
    exit('Setup needed: copy config/settings.example.php to config/settings.php.');
}
require_once __DIR__ . '/settings.php';

ini_set('display_errors', SHOW_ERROR_DETAILS ? '1' : '0');
date_default_timezone_set(TIME_ZONE);

/**
 * Returns the database connection.
 * The first call connects; later calls on the same page reuse that connection.
 *
 * @throws PDOException if the connection fails
 */
function getDatabaseConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $newConnection = new PDO($dsn, DB_USER, DB_PASSWORD, [
            // Report every database error as an exception, so none go unnoticed.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Return rows as $row['username'] instead of $row[0].
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use MySQL's real prepared statements.
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        // Strict mode: reject invalid data instead of silently changing it.
        $newConnection->exec("SET SESSION sql_mode = CONCAT(@@sql_mode, ',STRICT_TRANS_TABLES')");

        // Give MySQL the same clock as PHP. date('P') returns an offset such as +08:00.
        $newConnection->exec("SET time_zone = '" . date('P') . "'");

        $pdo = $newConnection;
    }

    return $pdo;
}
