# Putting StudyBloom online

GitHub stores the code, but it cannot run PHP or MySQL. GitHub Pages will not work either.
You need a web host.

## What the host must support

- PHP 8.1 or newer, with the `pdo_mysql` and `mbstring` extensions
- MySQL 8.0.16 or newer, or MariaDB 10.2 or newer
- Apache with `.htaccess` files (without this, private folders are open to everyone)
- HTTPS

## Steps

1. **Create a database** in the host's control panel, with its own user and a strong password.
   Write down the host name, database name, user, and password.

2. **Import the tables.** Many hosts do not allow `CREATE DATABASE`. Make a copy of
   `database/studybloom.sql`, delete the `CREATE DATABASE` statement and the `USE` line,
   then import the copy into your new database with phpMyAdmin.

3. **Upload the project** to the host's public folder, often named `htdocs` or `public_html`.
   Do not upload `.git`, `tests`, or your own `config/settings.php`.
   Make sure `.htaccess` is uploaded. Some programs hide files that start with a dot.

4. **Create `config/settings.php` on the server** from `config/settings.example.php`:
   - Enter the host's database details.
   - Set `SHOW_ERROR_DETAILS` to `false`.

5. **Turn on HTTPS** and make `http://` addresses redirect to `https://`.
   Without HTTPS, passwords travel unprotected.

## Check before sharing the link

- [ ] `/config/settings.php`, `/database/studybloom.sql`, and `/docs/PLAN.md` show "Forbidden".
- [ ] Registering, logging in, and saving a session work.
- [ ] The address starts with `https://`.
- [ ] `SHOW_ERROR_DETAILS` is `false`.
- [ ] The times in History are correct.

## Updating the website later

Test the change on your computer, commit it, then upload the changed files.
Back up the live database first by exporting it in phpMyAdmin. Never commit that export.
