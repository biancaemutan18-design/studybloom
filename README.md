# StudyBloom

A personal study tracker with a focus timer, streaks, daily goals, and progress charts.
Built with plain PHP, MySQL, and JavaScript, without frameworks, to learn how web applications work.

![The StudyBloom dashboard, showing today's goal and the current streak](docs/images/dashboard.jpg)

## Features

- **Study timer** with Pomodoro, Long Study, Deep Work, and custom sessions
- **Streaks** calculated from completed sessions
- **Daily goals** with a progress bar
- **History** with date filters
- **Analytics** with charts and a 26-week activity calendar
- **Accounts**, where each user sees only their own data
- **Responsive design** for desktop and mobile

![The analytics page, with an activity calendar and charts](docs/images/analytics.jpg)

## Built with

HTML, CSS, JavaScript, PHP 8, MySQL/MariaDB, and [Chart.js](https://www.chartjs.org/)

## Run it on your computer

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.1 or newer.

1. Put this project in XAMPP's `htdocs` folder, in a folder named `studybloom`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, click **Import**, and choose `database/studybloom.sql`.
4. Copy `config/settings.example.php` to `config/settings.php`. Change the values if your MySQL has a password.
5. Open `http://localhost/studybloom/` and create an account.

## Run the tests

    php tests/run_tests.php

In XAMPP on Windows, use `C:\xampp\php\php.exe` instead of `php`.

## Project structure

| Folder | Contents |
|---|---|
| `pages/` | The screens: dashboard, timer, history, analytics, settings |
| `actions/` | Handles requests that change data |
| `includes/` | Shared layout, login, and calculations |
| `assets/` | CSS and JavaScript |
| `config/` | Settings and the database connection |
| `database/` | The SQL file that creates the tables |
| `tests/` | Automatic tests |
| `docs/` | Design decisions, testing checklist, and deployment guide |

## Security

- Passwords are hashed with `password_hash()`.
- Database queries with user input use prepared statements.
- Forms are protected with CSRF tokens.
- Repeated wrong logins are blocked for 15 minutes.
- A Content Security Policy limits which scripts can run.

## What I learned

I'm happy that StudyBloom is finally on GitHub! I learned a lot while building it, especially about PHP, JavaScript, databases, and how everything works together. I know I still have a lot to learn, but I'm proud of how far I've come. This is just the beginning! 🌱

## Credits

Built with guidance from Claude, an AI assistant, as a learning project.
