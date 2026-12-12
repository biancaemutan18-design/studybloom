<?php
/**
 * register.php - creates a new account.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (getCurrentUser() !== null) {
    header('Location: pages/dashboard.php');
    exit;
}

$username = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidForm();

    $username = trim((string) filter_input(INPUT_POST, 'username'));
    $email = trim((string) filter_input(INPUT_POST, 'email'));
    $password = (string) filter_input(INPUT_POST, 'password');
    $passwordConfirmation = (string) filter_input(INPUT_POST, 'password_confirmation');

    // 1. Validate. The browser checks these too, but browser checks can be bypassed.
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/D', $username)) {
        $errors[] = 'Username must be 3 to 50 letters, numbers or underscores.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password must have at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password is too long.'; // The hashing method ignores anything after 72 bytes.
    } elseif ($password !== $passwordConfirmation) {
        $errors[] = 'The two passwords do not match.';
    }

    // 2. Save. The database's unique rules make the final decision about duplicates.
    if ($errors === []) {
        try {
            $pdo = getDatabaseConnection();
            $statement = $pdo->prepare(
                'INSERT INTO users (username, email, password) VALUES (:username, :email, :password)'
            );
            $statement->execute([
                'username' => $username,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            logInUser((int) $pdo->lastInsertId());
            header('Location: pages/dashboard.php');
            exit;
        } catch (PDOException $error) {
            if (!isDuplicateError($error)) {
                throw $error; // A different problem, so do not hide it.
            }
            $errors[] = 'That username or email is already in use.';
        }
    }
}

$pageTitle = 'Create account';
$basePath = '';
require __DIR__ . '/includes/head.php';
?>
<body>
    <main class="card auth-card">
        <p class="brand">StudyBloom</p>
        <h1>Create your account</h1>

        <?php if ($errors !== []): ?>
            <ul class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="form" method="post">
            <?= csrfField() ?>
            <label class="field">
                <span>Username</span>
                <input type="text" name="username" value="<?= htmlspecialchars($username) ?>"
                       minlength="3" maxlength="50" pattern="[A-Za-z0-9_]+"
                       title="Letters, numbers and underscores" autocomplete="username" required>
            </label>
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= htmlspecialchars($email) ?>"
                       maxlength="255" autocomplete="email" required>
            </label>
            <label class="field">
                <span>Password (at least 8 characters)</span>
                <input type="password" name="password" minlength="8" autocomplete="new-password" required>
            </label>
            <label class="field">
                <span>Repeat password</span>
                <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
            </label>
            <button class="button button-primary" type="submit">Create account</button>
        </form>

        <p>Already have an account? <a href="login.php">Log in</a></p>
    </main>
</body>
</html>
