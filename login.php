<?php
/**
 * login.php - checks the email and password, then starts the login session.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/login_limit.php';

// The hash of a random password nobody knows. See step 2 below.
const UNKNOWN_USER_HASH = '$2y$10$TNIH8eXl5Q/CA12ewKXtV.B2VPhlPMaQeMTHBXTMVpukUmk3Axgt2';

if (getCurrentUser() !== null) {
    header('Location: pages/dashboard.php');
    exit;
}

$email = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidForm();

    $email = trim((string) filter_input(INPUT_POST, 'email'));
    $password = (string) filter_input(INPUT_POST, 'password');

    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $pdo = getDatabaseConnection();

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errorMessage = 'Enter a valid email address.';
    } elseif (isLoginBlocked($pdo, $email, $ipAddress)) {
        $errorMessage = 'Too many wrong attempts. Please wait ' . LOGIN_WAIT_MINUTES . ' minutes and try again.';
    } else {
        // 1. Find the account.
        $statement = $pdo->prepare('SELECT user_id, password FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        // 2. password_verify() compares the typed password with the saved hash. It is slow on
        //    purpose, so we also run it for unknown emails. Otherwise a fast answer would
        //    reveal that an email has no account.
        $passwordHash = $user === false ? UNKNOWN_USER_HASH : $user['password'];
        $isCorrect = password_verify($password, $passwordHash);

        if ($user !== false && $isCorrect) {
            clearFailedLogins($pdo, $email, $ipAddress);
            logInUser($user['user_id']);
            header('Location: pages/dashboard.php');
            exit;
        }

        // 3. Do not say which one was wrong. That would help someone guessing logins.
        recordFailedLogin($pdo, $email, $ipAddress);
        $errorMessage = 'Wrong email or password.';
    }
}

$pageTitle = 'Log in';
$basePath = '';
require __DIR__ . '/includes/head.php';
?>
<body>
    <main class="card auth-card">
        <p class="brand">StudyBloom</p>
        <h1>Welcome back</h1>

        <?php if ($errorMessage !== ''): ?>
            <p class="alert alert-error" role="alert"><?= htmlspecialchars($errorMessage) ?></p>
        <?php endif; ?>

        <form class="form" method="post">
            <?= csrfField() ?>
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" autocomplete="email" required>
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="button button-primary" type="submit">Log in</button>
        </form>

        <p>New here? <a href="register.php">Create an account</a></p>
    </main>
</body>
</html>
