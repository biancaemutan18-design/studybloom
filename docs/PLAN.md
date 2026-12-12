# StudyBloom: Project Plan

## 1. Architecture

| Layer | Runs where | Job | Our files |
|---|---|---|---|
| Frontend | Browser | Show the page, react to clicks, run the countdown | `assets/css`, `assets/js`, HTML output |
| Backend | Apache + PHP | Check login, validate input, apply rules, build pages | `pages`, `actions`, `includes` |
| Database | MySQL/MariaDB | Store data permanently | `database/studybloom.sql` |

JavaScript never talks to MySQL directly. Anyone can read or change code in
their own browser, so PHP stands between them and checks every request.

### Example: saving a finished session

1. The countdown ends and `timer.js` sends the session to `actions/save_session.php`.
2. PHP reads the logged-in user's ID from the PHP session, never from the browser's data.
3. PHP validates the session type, times, and duration.
4. PHP inserts the row using a prepared statement.
5. PHP replies with JSON, such as `{"success": true}`.
6. JavaScript shows a success or error message.

### How this relates to MVC

- Model (data): query functions in `includes/`
- View (what users see): the HTML in `pages/`, plus header, sidebar, and footer
- Controller (handles requests): `actions/`, and the PHP at the top of each page

## 2. Features

| Feature | Main files | Phase |
|---|---|---|
| Database | `database/studybloom.sql`, `config/database.php` | 2 |
| Layout, dashboard, and timer design | `includes/*`, `pages/*`, `style.css` | 3 |
| Working timer | `timer.js` | 4 |
| Register, login, logout | `register.php`, `login.php`, `logout.php`, `includes/auth.php` | 5 |
| Save and delete sessions, history, filters | `save_session.php`, `delete_session.php`, `history.php` | 5 |
| Daily goals | `update_goal.php`, `settings.php` | 5 |
| Streaks, heatmap, charts | `analytics.php`, `charts.js` | 6 |
| Testing and security review | all | 7 |
| README, GitHub, deployment | `README.md`, `.gitignore` | 8 |

Security is built in from Phase 5. Phase 7 checks it; it is not added at the end.

## 3. Database design

One user has many study sessions, and one user has many daily goals.

### users

| Column | Type | Notes |
|---|---|---|
| user_id | INT UNSIGNED | Primary key, auto increment |
| username | VARCHAR(50) | Unique |
| email | VARCHAR(255) | Unique |
| password | VARCHAR(255) | Stores a hash, never the real password |
| created_at | TIMESTAMP | Filled in automatically |

### study_sessions

| Column | Type | Notes |
|---|---|---|
| session_id | INT UNSIGNED | Primary key, auto increment |
| user_id | INT UNSIGNED | Foreign key to users |
| session_type | ENUM | pomodoro, long_study, deep_work, custom |
| subject | VARCHAR(100) | Optional |
| start_time | DATETIME | |
| end_time | DATETIME | |
| duration_minutes | SMALLINT UNSIGNED | Study time only, without pauses or breaks |
| session_status | ENUM | completed, cancelled |
| client_token | CHAR(36) | Added to the original design; see rule 1 |
| created_at | TIMESTAMP | Filled in automatically |

Index: `(user_id, start_time)`, because most queries ask for one user's
sessions within a date range. Unique: `(user_id, client_token)`.

### daily_goals

| Column | Type | Notes |
|---|---|---|
| goal_id | INT UNSIGNED | Primary key, auto increment |
| user_id | INT UNSIGNED | Foreign key to users |
| goal_hours | DECIMAL(4,2) | Allows 2.5 hours |
| goal_date | DATE | The day this goal starts to apply |
| created_at, updated_at | TIMESTAMP | Filled in automatically |

Unique: `(user_id, goal_date)`, so there is at most one goal change per day.

## 4. Rules

1. **No duplicates.** The browser creates a random `client_token` for each
   session. If the same session is sent twice, the unique constraint rejects the copy.
2. **Duration excludes pauses.** It can be shorter than `end_time - start_time`.
3. **Valid session.** Status is `completed` and it has at least 5 study minutes.
   Finishing early saves only the minutes actually studied.
4. **Midnight.** A session belongs to the day it started.
5. **Streak.** Calculated from valid sessions, never stored. If the user has not
   studied yet today, yesterday's streak still shows; it resets only after a
   full day is missed. The longest streak is also calculated, so it cannot
   become out of date.
6. **Goals carry forward.** A day uses the latest goal set on or before that
   day, so changing today's goal does not rewrite past results.
7. **Accurate timer.** The timer compares clock times instead of counting
   ticks, because browsers slow down timers in background tabs.

## 5. Changes to the original folder structure

| Addition | Reason | Phase |
|---|---|---|
| `docs/PLAN.md` | Keeps design decisions with the code | 1 |
| `includes/functions.php` | Shared helpers, so code is not copied between pages | 3 |
| `includes/icons.php` | Each icon is drawn once and reused | 3 |
| `includes/head.php` | One `<head>` for the app pages and the login pages | 5 |
| `includes/goals.php` | Goal queries, used by dashboard, settings, and analytics | 5 |
| `includes/stats.php` | Totals and streaks, used by both dashboard and analytics | 5, 6 |
| `assets/js/history.js` | Asks before deleting a session | 5 |
| `config/settings.php`, `config/settings.example.php` | Private settings stay out of Git; the example shows what is needed | 8 |
| `docs/DEPLOYMENT.md` | How to put the website online | 8 |
| `.htaccess` | Stops browsers from opening private folders such as `database` | 7 |
| `includes/errors.php` | Friendly error pages | 7 |
| `includes/login_limit.php` | Slows down password guessing | 7 |
| `tests/run_tests.php`, `docs/TESTING.md` | Automatic tests and a manual checklist | 7 |

Files are created in the phase that needs them, so there are no empty files.

## 6. Decisions added in Phase 2

- **Strict mode.** XAMPP's MySQL replaces some invalid values without an error.
  `config/database.php` turns on strict mode so bad data is rejected.
- **One clock.** `TIME_ZONE` in `config/settings.php` sets one time zone for both PHP and MySQL,
  so they agree on when "today" starts.
- **Deleting a user** also deletes their sessions and goals (`ON DELETE CASCADE`).

## 7. Decisions added in Phase 4

- **Breaks start when the user is ready.** After a study session, the break waits for a click on Start break.
- **Completing early** needs at least 5 study minutes. The timer keeps running if there are fewer.
- **Leaving the timer page** stops the timer, so the browser asks for confirmation during a study session.

## 8. Decisions added in Phase 5

- **CSRF tokens.** Every form that changes data carries a secret token, so other websites cannot submit it.
- **Logins last about 12 hours** without activity, because PHP's default of 24 minutes is shorter than a study session.
- **Weeks start on Monday.**
- **A failed save is kept** on the timer page with a button to try again. The client token makes retrying safe.

## 9. Decisions added in Phase 6

- **One list of daily totals** feeds the streaks, calendar, and charts, so they always agree.
- **Most productive day** is the weekday with the most study time overall.
- **Goal completion** covers the last 30 days. Days before the first goal are skipped, and today counts only once its goal is reached.
- **Chart.js** loads from a public server (jsDelivr). Without internet, the page shows tables instead.
- **No `dashboard.js`.** PHP builds the whole dashboard, so it needs no JavaScript.

## 10. Decisions added in Phase 7

- **Private folders** return "Forbidden" because of `.htaccess`. This only works on Apache servers that allow it.
- **Login limit.** Five wrong passwords for one email, or 20 wrong attempts in total, block that address for 15 minutes. The new `login_attempts` table records them.
- **Error details** are shown only while `SHOW_ERROR_DETAILS` is true. It must be false on a live website.
- **Known limit:** registration says when an email is already used, so it can reveal who has an account. Fixing that needs confirmation emails.
