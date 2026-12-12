<?php
/**
 * pages/timer.php - the study timer screen.
 * This file builds the page. assets/js/timer.js makes it work.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin();

$pageTitle = 'Timer';
$activePage = 'timer';
$pageScripts = ['timer.js'];

// The keys match the session_type values allowed by the database.
$timerTypes = [
    'pomodoro'   => ['study' => 25, 'break' => 5],
    'long_study' => ['study' => 50, 'break' => 10],
    'deep_work'  => ['study' => 90, 'break' => 20],
];

require __DIR__ . '/../includes/header.php';
?>

<header class="page-header">
    <h1>Study timer</h1>
</header>

<div class="timer-layout">
    <section class="card timer-card" aria-label="Timer">
        <p class="timer-type" id="timer-type">Pomodoro</p>

        <div class="timer-ring">
            <svg viewBox="0 0 280 280" aria-hidden="true">
                <circle class="ring-track" cx="140" cy="140" r="128" />
                <!-- pathLength="100" lets us treat the circle as 100 units long, like a percentage. -->
                <circle class="ring-progress" id="ring-progress" cx="140" cy="140" r="128" pathLength="100" />
            </svg>
            <div class="timer-center">
                <span class="timer-time" id="timer-time" role="timer">25:00</span>
                <span class="muted" id="timer-phase">Study time</span>
            </div>
        </div>

        <!-- role="status" makes screen readers read new messages aloud. -->
        <p class="timer-message" id="timer-message" role="status"></p>
        <p class="muted" id="save-message" role="status"></p>
        <button class="button" type="button" id="retry-button" hidden>Try saving again</button>

        <!-- timer.js shows and hides these buttons as the timer changes state. -->
        <div class="timer-controls">
            <button class="button button-primary" type="button" id="start-button">Start</button>
            <button class="button button-primary" type="button" id="pause-button" hidden>Pause</button>
            <button class="button button-primary" type="button" id="resume-button" hidden>Resume</button>
            <button class="button" type="button" id="reset-button" disabled>Reset</button>
            <button class="button" type="button" id="complete-button" disabled>Complete session</button>
        </div>
    </section>

    <form class="card timer-setup" id="timer-setup">
        <fieldset>
            <legend>Session type</legend>

            <?php foreach ($timerTypes as $value => $type): ?>
                <label class="type-option">
                    <input type="radio" name="session_type" value="<?= $value ?>"
                           data-label="<?= SESSION_LABELS[$value] ?>"
                           data-study="<?= $type['study'] ?>" data-break="<?= $type['break'] ?>"
                           <?= $value === 'pomodoro' ? 'checked' : '' ?>>
                    <span><?= SESSION_LABELS[$value] ?></span>
                    <span class="muted"><?= $type['study'] ?> min study, <?= $type['break'] ?> min break</span>
                </label>
            <?php endforeach; ?>

            <label class="type-option">
                <input type="radio" name="session_type" value="custom">
                <span>Custom</span>
                <span class="muted">Choose your own times</span>
            </label>
        </fieldset>

        <div class="custom-fields">
            <label class="field">
                <span>Study minutes</span>
                <input type="number" id="custom-study" name="study_minutes" min="5" max="180" value="30" required>
            </label>
            <label class="field">
                <span>Break minutes</span>
                <input type="number" id="custom-break" name="break_minutes" min="1" max="60" value="5" required>
            </label>
        </div>

        <label class="field">
            <span>Subject or activity (optional)</span>
            <input type="text" id="subject" name="subject" maxlength="100" placeholder="e.g. JavaScript practice">
        </label>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
