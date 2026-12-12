<?php
/**
 * includes/auth.php - everything about who is logged in.
 *
 * Every private page starts with:
 *     require_once __DIR__ . '/../includes/auth.php';
 *     $user = requireLogin();
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/errors.php';

// ===== 0. Security headers: extra rules for the browser =====

// Only run scripts from our own files and from jsDelivr (Chart.js). If someone ever
// manages to insert a <script> into a page, the browser refuses to run it.
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
    . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff'); // Do not guess file types.
header('Referrer-Policy: same-origin');    // Do not tell other websites which page we came from.
header_remove('X-Powered-By');             // Do not advertise the PHP version.

// ===== 1. Start the PHP session =====

// PHP may forget a login after 24 minutes without a click. A Deep Work session
// lasts 90 minutes, so we keep logins for 12 hours.
ini_set('session.gc_maxlifetime', (string) (12 * 60 * 60));
ini_set('session.use_strict_mode', '1');

session_name('studybloom_session');
session_set_cookie_params([
    'httponly' => true,                   // JavaScript cannot read the cookie.
    'samesite' => 'Lax',                  // Other websites cannot use it to send forms.
    'secure' => isset($_SERVER['HTTPS']), // On a live HTTPS site, never send it unencrypted.
]);
session_start();

// ===== 2. Login state =====

/** Returns the logged-in user's row, or null for a visitor. */
function getCurrentUser(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $statement = getDatabaseConnection()->prepare(
        'SELECT user_id, username, email FROM users WHERE user_id = :user_id'
    );
    $statement->execute(['user_id' => $_SESSION['user_id']]);

    return $statement->fetch() ?: null;
}

/** Returns the logged-in user, or sends visitors to the login page. */
function requireLogin(): array
{
    $user = getCurrentUser();

    if ($user === null) {
        header('Location: ../login.php');
        exit; // Without exit, PHP would keep running the private page.
    }

    return $user;
}

function logInUser(int $userId): void
{
    // A new session ID after login makes any older, possibly stolen ID useless.
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function logOutUser(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

// ===== 3. CSRF protection =====
// Each session has a secret token. Our own forms include it, but another
// website cannot know it, so it cannot send forms in the user's name.

function getCsrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function isValidCsrfToken(mixed $token): bool
{
    return is_string($token) && hash_equals(getCsrfToken(), $token);
}

/** Returns the hidden field that every POST form needs. */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . getCsrfToken() . '">';
}

/** Stops the request unless it is a POST form that came from our own website. */
function requireValidForm(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        showErrorPage(403, 'This form has expired', 'Please go back, refresh the page, and try again.');
    }
}
