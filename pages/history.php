<?php
/**
 * pages/history.php - lists the user's study sessions, with date filters.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin();

/** Returns true for a real date written as YYYY-MM-DD. February 30 is not one. */
function isValidDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

// ===== 1. Read the filter from the address, such as history.php?range=week =====
$rangeLabels = ['today' => 'Today', 'week' => 'This week', 'month' => 'This month'];
$range = (string) filter_input(INPUT_GET, 'range');
$filterError = '';

$today = date('Y-m-d');
$fromDate = date('Y-m-01');
$toDate = $today;

if ($range === 'custom') {
    $requestedFrom = (string) filter_input(INPUT_GET, 'from');
    $requestedTo = (string) filter_input(INPUT_GET, 'to');

    if (!isValidDate($requestedFrom) || !isValidDate($requestedTo)) {
        $filterError = 'Choose both a start date and an end date.';
    } elseif ($requestedFrom > $requestedTo) {
        $filterError = 'The start date must come before the end date.';
    } else {
        $fromDate = $requestedFrom;
        $toDate = $requestedTo;
    }
} elseif ($range === 'today') {
    $fromDate = $today;
} elseif ($range === 'week') {
    $fromDate = date('Y-m-d', strtotime('monday this week'));
}

// After a mistake or an unknown value, show this month.
if ($filterError !== '' || ($range !== 'custom' && !isset($rangeLabels[$range]))) {
    $range = 'month';
}

// ===== 2. Get the sessions =====
// The end is "before the next day", so sessions late on the last day are included.
$statement = getDatabaseConnection()->prepare(
    "SELECT session_id, session_type, subject, start_time, end_time, duration_minutes
     FROM study_sessions
     WHERE user_id = :user_id
       AND session_status = 'completed'
       AND start_time >= :from_date
       AND start_time < :day_after
     ORDER BY start_time DESC"
);
$statement->execute([
    'user_id' => $user['user_id'],
    'from_date' => $fromDate,
    'day_after' => date('Y-m-d', strtotime($toDate . ' +1 day')),
]);
$sessions = $statement->fetchAll();
$totalMinutes = array_sum(array_column($sessions, 'duration_minutes'));

$pageTitle = 'History';
$activePage = 'history';
$pageScripts = ['history.js'];
require __DIR__ . '/../includes/header.php';
?>

<header class="page-header">
    <h1>History</h1>
</header>

<div class="filters">
    <nav class="filter-links" aria-label="Date filter">
        <?php foreach ($rangeLabels as $value => $label): ?>
            <a class="button" href="?range=<?= $value ?>" <?= $value === $range ? 'aria-current="true"' : '' ?>>
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <form class="filter-dates" method="get">
        <input type="hidden" name="range" value="custom">
        <label class="field">
            <span>From</span>
            <input type="date" name="from" value="<?= $fromDate ?>" max="<?= $today ?>" required>
        </label>
        <label class="field">
            <span>To</span>
            <input type="date" name="to" value="<?= $toDate ?>" max="<?= $today ?>" required>
        </label>
        <button class="button" type="submit">Show dates</button>
    </form>
</div>

<?php if ($filterError !== ''): ?>
    <p class="alert alert-error" role="alert"><?= $filterError ?> Showing this month instead.</p>
<?php endif; ?>

<?php if ($sessions === []): ?>
    <section class="card empty-state">
        <h2>No sessions in this period</h2>
        <p>Finish a study session, or choose different dates.</p>
        <a class="button button-primary" href="timer.php">Open the timer</a>
    </section>
<?php else: ?>
    <section class="card">
        <h2>
            <?= count($sessions) ?> <?= count($sessions) === 1 ? 'session' : 'sessions' ?>,
            <?= formatMinutes($totalMinutes) ?> in total
        </h2>

        <table class="history-table">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Start</th>
                    <th scope="col">End</th>
                    <th scope="col">Studied</th>
                    <th scope="col">Type</th>
                    <th scope="col">Subject</th>
                    <th scope="col"><span class="visually-hidden">Delete</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $session): ?>
                    <?php
                    $start = strtotime($session['start_time']);
                    $end = strtotime($session['end_time']);
                    ?>
                    <!-- On phones, CSS shows each data-label beside its value. -->
                    <tr>
                        <td data-label="Date"><?= date('M j, Y', $start) ?></td>
                        <td data-label="Start"><?= date('g:i A', $start) ?></td>
                        <td data-label="End"><?= date('g:i A', $end) ?></td>
                        <td data-label="Studied"><?= formatMinutes($session['duration_minutes']) ?></td>
                        <td data-label="Type"><?= SESSION_LABELS[$session['session_type']] ?></td>
                        <td data-label="Subject" class="history-subject">
                            <span><?= htmlspecialchars($session['subject'] ?? 'None') ?></span>
                        </td>
                        <td>
                            <form class="delete-form" method="post" action="../actions/delete_session.php">
                                <?= csrfField() ?>
                                <input type="hidden" name="session_id" value="<?= $session['session_id'] ?>">
                                <input type="hidden" name="range" value="<?= $range ?>">
                                <input type="hidden" name="from" value="<?= $fromDate ?>">
                                <input type="hidden" name="to" value="<?= $toDate ?>">
                                <button class="text-button" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
