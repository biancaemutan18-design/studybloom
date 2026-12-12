<?php
/**
 * includes/login_limit.php - slows down people who try to guess passwords.
 *
 * After too many wrong attempts, that visitor must wait before trying again.
 */

const LOGIN_WAIT_MINUTES = 15;
const MAX_ATTEMPTS_PER_ACCOUNT = 5;  // Wrong attempts for one email, from one address
const MAX_ATTEMPTS_PER_ADDRESS = 20; // Wrong attempts for any email, from one address

/** Returns true if this visitor has made too many wrong attempts recently. */
function isLoginBlocked(PDO $pdo, string $email, string $ipAddress): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) AS for_address, COALESCE(SUM(email = :email), 0) AS for_account
         FROM login_attempts
         WHERE ip_address = :ip_address
           AND attempted_at > NOW() - INTERVAL ' . LOGIN_WAIT_MINUTES . ' MINUTE'
    );
    $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
    $attempts = $statement->fetch();

    return $attempts['for_account'] >= MAX_ATTEMPTS_PER_ACCOUNT
        || $attempts['for_address'] >= MAX_ATTEMPTS_PER_ADDRESS;
}

function recordFailedLogin(PDO $pdo, string $email, string $ipAddress): void
{
    // Old attempts no longer matter, so delete them and keep the table small.
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');

    $statement = $pdo->prepare(
        'INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip_address)'
    );
    $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
}

/** Forgets the wrong attempts for one account after a correct login. */
function clearFailedLogins(PDO $pdo, string $email, string $ipAddress): void
{
    $statement = $pdo->prepare(
        'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip_address'
    );
    $statement->execute(['email' => $email, 'ip_address' => $ipAddress]);
}
