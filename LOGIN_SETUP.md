# MID Quiz login / logout setup

Account security has been updated. For migration and testing instructions, read **[SECURITY_SETUP.md](SECURITY_SETUP.md)** *before merging or pulling the security PR*.

The website still stores accounts as **tab-separated text**, but now:
- The account file is `../quizwebsite-private/user_database.txt` (outside the web directory).
- The password column contains a `password_hash()` result, checked with `password_verify()`. Plaintext passwords no longer authenticate.
- Registration rejects duplicate usernames, invalid roles, malformed emails and insufficient passwords.
- A CSRF token is required for login, registration, logout, quiz creation, and quiz submission.
- Teacher verification uses the `MID_QUIZ_TEACHER_KEY` environment variable, not the old hardcoded classroom key.

Keep private account data and teacher keys out of Git. Do not use passwords ever exposed through Git history; rotate them.

## Validation

```sh
php -l auth.php
php -l accounts.php
php -l registration_submit.php
php -l login-process.php
php -l logout.php
php -l get-students.php
php tests/account-security-test.php
php tests/auth-test.php
```

See SECURITY_SETUP.md for migration, server startup, and manual tests.
