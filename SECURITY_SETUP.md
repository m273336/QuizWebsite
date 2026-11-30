# MID Quiz account protection setup

**Important: follow the migration steps BEFORE merging/pulling this PR.**
This branch changes the live account location. If the old data is not migrated first, existing accounts cannot log in after the update.

## What's changed

- Accounts remain **tab-separated text** with five columns: `Name\tUsername\tEmail\tPassword\tRole`. The fourth column now contains a PHP password **hash**, not plaintext. This keeps the same classroom-friendly text-file format; it does not move accounts to JSON.
- The account file moves from the web directory to `../quizwebsite-private/user_database.txt` and is ignored by Git. `login-process.php`, `registration_submit.php`, and `get-students.php` use the same shared `accounts.php` helper.
- Registration validates roles, email/username/lengths, blocks control characters, rejects duplicate usernames and writes under a file lock.
- Login uses `password_verify()` and regenerates the PHP session ID.
- POST forms use CSRF tokens from `csrf-token.php` and `csrf.js`; the server checks tokens for registration, login, quiz creation, submission, and logout.
- Teacher registration needs a configurable environment variable `MID_QUIZ_TEACHER_KEY` (12+ characters). The old hardcoded `Teacher` key no longer works.
- The tracked `user_database.txt` is removed from the repository. Removing a tracked file **does not erase old Git history**. If any real credentials were committed in the past, rotate those passwords and do not reuse them.

## Migrate existing accounts (BEFORE merging)

On your USNA computer, while still on `main`, copy the old file to a **private directory** first:

```sh
cd ~/si350/project/QuizWebsite
git switch main
git pull --ff-only origin main
mkdir -p ../quizwebsite-private
cp user_database.txt ../quizwebsite-private/legacy-users-backup.txt
chmod 600 ../quizwebsite-private/legacy-users-backup.txt
git fetch origin
git switch --track origin/feature/account-protection-hashing
```

If the feature branch already exists locally, use `git switch feature/account-protection-hashing` instead of `--track`.

Now **do not create an empty private `user_database.txt` first**; the migrator refuses to overwrite an existing file:

```sh
php migrate-accounts.php ../quizwebsite-private/legacy-users-backup.txt
php -l accounts.php
php -l registration_submit.php
php -l login-process.php
php -l get-students.php
php -l csrf-token.php
php -l auth.php
```

The migration keeps all usernames/roles and hashes passwords. It **refuses duplicate usernames** or malformed old rows instead of silently choosing an account; correct those in the *private backup* (not a public file) and try again.

Verify test logins on the branch, then remove the legacy plaintext backup **only after** confirming the new private file works:

```sh
rm ../quizwebsite-private/legacy-users-backup.txt
```

If you have no existing accounts, create the directory and let registration create the new private account file. The old public file is no longer used.

If you already have `../quizwebsite-private/user_database.txt`, inspect whether it contains hashed accounts before deciding what to do. **Do not overwrite it**, and do not publish it or its contents.

## Start the local server

Teacher registration uses a secret supplied by your environment (choose your own random, unique value, at least 12 characters):

```sh
MID_QUIZ_TEACHER_KEY='replace-with-a-long-random-demo-secret' php -S 127.0.0.1:8000
```

Use that value only in the teacher verification field. Never commit the key. For a deployed server, use the equivalent server environment configuration. The PHP built-in server is for local development only.

## Manual test checklist

1. New student registration should succeed with a password of 8+ characters; the private file must contain a hash, not the password.
2. Registering a duplicate username should be rejected, and changing the role in the browser to an unexpected value should be rejected.
3. The old teacher key `Teacher` must fail; the configured environment key must work.
4. Login with the correct password should redirect to the correct dashboard, and an incorrect password should fail. Existing accounts should work after migration.
5. Open teacher quiz creation, student quiz submission, and logout; all should work through the normal pages.
6. Manually POST one of these handlers **without a `csrf_token`** and confirm HTTP 403; direct GET `csrf-token.php` should issue a session-bound token.
7. Teacher-only `get-students.php` still works; logged-out/student access remains forbidden.
8. Opening `http://127.0.0.1:8000/user_database.txt` must not reveal accounts. With this branch the file no longer exists in the served directory. Also check source-code/hosting configuration so the sibling private directory cannot be reached via another web-root mapping.

## Limitations

This is not a complete production security audit. Existing static HTML files remain directly accessible, though their private APIs require login. There is no brute-force login rate limiting; CSRF protection assumes trusted, uncompromised JavaScript on the same origin. The teacher secret must be restricted to approved teachers. HTTPS is required on a public deployment, and legacy credentials exposed through Git history should be rotated.
