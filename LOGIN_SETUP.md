# MID Quiz login / logout — class text-file version

The website's **account storage is plain tab-separated text**, not JSON. This matches the current `registration_submit.php`.

The `user_database.txt` file uses the columns:

```text
Name    Username    Email    Password    Role
```

Columns are separated by tabs (not spaces). Example, **dummy data only**:

```text
Name\tUsername\tEmail\tPassword\tRole
Test Student\tteststudent\tstudent@example.invalid\tTest1234\tstudent
Test Teacher\ttestteacher\tteacher@example.invalid\tTest5678\tteacher
```

The existing registration form appends this format, and `login-process.php` reads it with `fopen()`, `fgets()` and `explode("\\t", ...)` to compare usernames and passwords. It checks the stored role (`student` or `teacher`) and sets the PHP session. This change does not use `users.txt`, `json_decode()`, or `password_verify()`.

**Classroom demonstration only:** plaintext passwords and storing the account file in the web root are unsafe. Do not use real or reused passwords or expose this site to the public internet. Never commit real account credentials. If the project is deployed, move the file outside the public directory and switch to hashed passwords. The existing public `user_database.txt` may also already contain credentials; rotate any real credentials that were exposed.

## Test

```sh
php -l auth.php
php -l login-process.php
php -l logout.php
php tests/auth-test.php
php -S 127.0.0.1:8000
```

Visit `http://127.0.0.1:8000/register.html` to create a **dummy student account**, then use `login.html` to log in. Because the registration page has a known teacher-field JavaScript bug, for teacher testing you may fix its input ID locally or append a dummy tab-separated teacher row to the development-only account file.

- A student login goes to `student-dashboard.html` and can retrieve quiz lists but cannot create quizzes (HTTP 403).
- A teacher login goes to `teacher_home.html` and may create and retrieve quizzes.
- Wrong username or password gets the generic HTTP 401 message.
- The Log out POST button destroys the session; a subsequent request to `get-quizzes.php` returns 403.
- Direct GET requests to `logout.php` return 405.

The `auth.php` helper is inherited from PR #44. **Merge PR #44 first**, then retarget PR #45 to `main`.

Caution: Static HTML dashboard pages are not protected by PHP sessions, and state-changing form requests have no CSRF token yet. Only PHP endpoints invoking the shared auth helper enforce authorization. `session_regenerate_id(true)` remains enabled on login.
