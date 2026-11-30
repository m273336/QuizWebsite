# Login and logout integration (Issues #26 and #27)

## Dependencies and storage format

This branch is stacked on Issue #36 (`auth.php`). Merge PR #44 first.

`login-process.php` **only** reads the existing private `USERS_FILE` configured by `../quizwebsite-private/config.php` and `readData()` in private `storage.php`.

The private `users.txt` is expected to be a JSON array like:

```json
[
  {
    "id": "user-123",
    "username": "example-student",
    "password_hash": "$2y$...hash-generated-by-PHP...",
    "role": "student"
  }
]
```

The `password_hash` **must be generated with PHP `password_hash($password, PASSWORD_DEFAULT)`**. Never store actual passwords in `users.txt` or Git.

**Current blocker:** Existing `registration_submit.php` still appends plaintext, tab-separated accounts to tracked `user_database.txt` in the web root. It does *not* create the accounts required by login. Update registration to hash passwords and write private JSON records before expecting a newly registered user to sign in. Do not copy, move, or use the tracked plaintext database for authentication; remove exposed passwords from source history and rotate any real credentials.

For **local demo tests only**, use a throwaway account and create the private JSON fixture:

```sh
cd ~/si350/project/QuizWebsite
mkdir -p ../quizwebsite-private
test -e ../quizwebsite-private/users.txt || printf '[]\n' > ../quizwebsite-private/users.txt
php -r '
$path = "../quizwebsite-private/users.txt";
$users = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($users) || !array_is_list($users)) { throw new RuntimeException("Invalid users file"); }
foreach ($users as $user) {
    if (($user["username"] ?? null) === "demo-student") { exit("Demo account already exists\n"); }
}
$users[] = [
    "id" => bin2hex(random_bytes(16)),
    "username" => "demo-student",
    "password_hash" => password_hash("DemoOnly123!", PASSWORD_DEFAULT),
    "role" => "student"
];
file_put_contents($path, json_encode($users, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n", LOCK_EX);
'
chmod 600 ../quizwebsite-private/users.txt
```

Never use the demo password for an actual user or put it in a deployed environment. The fixture command is for a private local development setup with no concurrent writers.

## Commands for validation

```sh
php -l auth.php
php -l login-process.php
php -l logout.php
php tests/auth-test.php
php -S 127.0.0.1:8000
```

Try these manually in a browser:

1. `login.html` with bad password: HTTP 401 and generic error.
2. `login.html` with the temporary demo student: redirects to `student-dashboard.html`.
3. `get-quizzes.php` after student login: HTTP 200 with private quizzes storage present; `create-quiz-process.php` POST as student: HTTP 403.
4. Log out using the POST button: redirects to `login.html?logged_out=1`; subsequent `get-quizzes.php` returns HTTP 403.
5. Create a separate private teacher fixture account (role `teacher`) and verify teacher login redirects to `teacher_home.html`, and teacher can create/list quizzes. Teacher registration and its secret need separate fixes.
6. A GET request to `logout.php` must return HTTP 405. Confirm no `MID_QUIZ_TEST_MODE` impersonation remains active.

**Scope note:** Authorization only applies to PHP handlers. The student and teacher dashboards are static HTML and can still be opened directly; protected data must always be delivered through server-authenticated PHP endpoints. This code uses SameSite=Lax for session cookies but does not yet add explicit CSRF tokens, login rate limiting, or brute-force lockouts. Add those before public deployment.

## Session expectations

After verification, `login-process.php` calls `session_regenerate_id(true)` and stores:
`$_SESSION["user_id"]` (the private user's stable ID) and `$_SESSION["role"]` (student or teacher). Logout clears session data, expires the cookie, destroys the session, then redirects to login.
