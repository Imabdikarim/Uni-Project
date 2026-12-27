# OS Security Demo: Authentication, Access Control and Permissions

Group 10, Operating Systems. Language: **PHP** (PDO + SQLite).

A small web app that shows:

1. **Authentication**: register and login with hashed passwords and sessions.
2. **Authorization (RBAC)**: three roles (`admin`, `staff`, `student`), checked on the server for every page.
3. **Linux file permissions (DAC)**: a terminal demo with `chmod` and `chown`.

## What you need

- PHP 8.0 or newer with the `pdo_sqlite` extension (turned on by default in XAMPP; on Ubuntu: `sudo apt install php-cli php-sqlite3`).
- Check with: `php -v` and `php -m | grep -i sqlite`
- No database server needed. The database file is created on the first run.

## How to run

```bash
cd os_security_php
php -S localhost:8000 -t public
```

Open http://localhost:8000 in the browser.

**XAMPP / Apache instead?** Copy the whole project folder into `htdocs`, then open `http://localhost/os_security_php/public/`. The `data/` folder must be writable by the web server user.

## Demo accounts

| Username | Password   | Role    |
|----------|------------|---------|
| admin    | admin123   | admin   |
| staff    | staff123   | staff   |
| student  | student123 | student |

These are for the demo only. Anyone who registers becomes a `student`; only an admin can change roles (Admin page).

## Who can open what

| Page           | Allowed roles                    | Everyone else |
|----------------|----------------------------------|---------------|
| register, login| not logged in                    |               |
| dashboard      | any logged-in user               | redirect to login |
| staff          | staff, admin                     | 403 Access denied |
| admin          | admin                            | 403 Access denied |

## Run the tests

With the server running, open a second terminal:

```bash
bash scripts/test_access.sh
```

It needs `curl` and `php`. It checks 16 things: redirects, wrong password, SQL injection text, each role against each page, session ID change after login, CSRF token, database not reachable by URL, and hashed passwords. Expected result: `Passed: 16   Failed: 0`.
A saved run is in `sample_output/test_results.txt`.

## Run the Linux permissions demo

```bash
bash scripts/permissions_demo.sh
```

It works in a temporary folder and shows `ls -l`, `chmod` in number and letter form, `chown`, a "permission denied" for another user, and how to check for SELinux/AppArmor (MAC).
Step 10 sets the project's `data/` folder to `750` and `app.db` to `640`. If you use Apache, make sure the web server user can still read and write `data/`.
A saved run is in `sample_output/permissions_demo.txt`.

## Project layout

```
public/        pages the browser can open (this is the web root)
  index.php, register.php, login.php, logout.php,
  dashboard.php, staff.php, admin.php, style.css
src/
  db.php       opens SQLite, creates the users table, adds demo users
  auth.php     login, logout, role checks, CSRF, HTML helpers
data/          the database file (outside the web root, not downloadable)
scripts/       test_access.sh, permissions_demo.sh
schema.sql     reference copy of the table
sample_output/ saved results for the report
```

## Security features (for the report)

| Feature | Where | Why |
|---|---|---|
| `password_hash()` / `password_verify()` | register.php, login.php, db.php | Passwords never stored as plain text |
| `session_regenerate_id(true)` after login | src/auth.php | Stops session fixation |
| HttpOnly + SameSite session cookie | src/auth.php | JavaScript cannot read the cookie |
| `require_role()` at the top of each page | staff.php, admin.php | Server-side authorization |
| Prepared statements (PDO) | everywhere | Stops SQL injection |
| `htmlspecialchars()` through `e()` | all output | Stops XSS |
| CSRF token in every form | src/auth.php | Stops forged form posts |
| Same error for bad user and bad password | login.php | Hides which usernames exist |
| Database outside the web root | data/ | Cannot be downloaded |
| Admin cannot change their own role | admin.php | Avoids locking out the last admin |

## DAC, MAC and RBAC in this project

- **DAC**: Linux file permissions in the demo script. The owner picks who gets access.
- **MAC**: not built here. Explained in the report with SELinux/AppArmor, where system policy overrides the owner.
- **RBAC**: the PHP app. Permissions come from the role, and the admin assigns roles.

## Known limits (be honest about these in the report)

- No lockout after many wrong passwords.
- No HTTPS in this local demo. A real site must use HTTPS and set the cookie `secure` flag.
- No password reset or email checks.
- Demo passwords are weak on purpose.
# Uni-Project
