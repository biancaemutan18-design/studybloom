# Testing StudyBloom

## Automatic tests

Run these after changing `includes/stats.php` or `includes/functions.php`:

    C:\xampp\php\php.exe tests\run_tests.php

## Manual checklist

Use two test accounts, A and B.

### Accounts

- [ ] Registering with a used email or username shows an error.
- [ ] Registering with a short password, or two different passwords, shows an error.
- [ ] A wrong password and an unknown email show the same message.
- [ ] After 5 wrong passwords, login is blocked for 15 minutes.
- [ ] After logging out, opening `pages/dashboard.php` shows the login page.

### Timer

- [ ] Pausing and resuming continues from the same time.
- [ ] Completing before 5 minutes does not save a session.
- [ ] A finished session appears once in History.
- [ ] Break time is not added to study time.
- [ ] Stopping Apache before a session ends shows "Try saving again". After starting Apache, the button saves it.
- [ ] Leaving the page during a session asks for confirmation.

### Data

- [ ] Account B cannot see account A's sessions, goal, or streak.
- [ ] Deleting a session updates the totals and the streak.
- [ ] A start date after the end date in History shows an error.
- [ ] A subject of `<b>test</b>` appears as plain text, not bold.

### Private files

These addresses must show "Forbidden":

- [ ] `/database/studybloom.sql`
- [ ] `/config/database.php`
- [ ] `/docs/PLAN.md`
