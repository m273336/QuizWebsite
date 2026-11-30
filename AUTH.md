# MID Quiz shared authorization (Issue #36)

The version-controlled `auth.php` file defines:

- `midQuizStartSession()` — configures PHP session cookies and starts a session.
- `midQuizHasRole(["student"])` — checks session ID and exact role.
- `midQuizRequireRole(["teacher"], "text")` — rejects unauthorized form requests with HTTP 403.
- `midQuizRequireRole(["student", "teacher"])` — rejects unauthorized JSON API requests with HTTP 403.

Existing handlers `create-quiz-process.php` and `get-quizzes.php` now use these checks instead of duplicated session code. Temporary test-mode impersonation was removed from both.

## Requirements for the login implementation (#26)

After **verifying the username/password against private password hashes**, login must regenerate the session ID and set:

```php
require_once __DIR__ . "/auth.php";
midQuizStartSession();
session_regenerate_id(true);
$_SESSION["user_id"] = $verifiedUserId;
$_SESSION["role"] = $verifiedUserRole; // exactly student or teacher
```

Never set these values from unverified POST fields, query parameters, or the client-side UI. Restrict the assigned role to `student` or `teacher` based on the server-side account record.

## Test

```sh
php -l auth.php
php -l create-quiz-process.php
php -l get-quizzes.php
php tests/auth-test.php
```

With a PHP server running *without* `MID_QUIZ_TEST_MODE`, verify a guest GET to `get-quizzes.php` returns 403 JSON, and a guest POST to `create-quiz-process.php` returns 403 plain text. An authenticated student should be able to list quizzes but not create them; an authenticated teacher should be able to do both.

Note: `auth.php` protects PHP endpoints that call it, **not static HTML files**. Don't embed protected content or private information directly in static `.html` files. Session management does not replace CSRF defenses for state-changing requests.

The old development authentication bypass is no longer supported. Login functionality from #26 is required for browser testing of protected endpoints.
