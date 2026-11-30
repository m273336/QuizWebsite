# Issue #33: student quiz results

The student results feature uses the **existing private quiz storage**:
- `../quizwebsite-private/config.php` must define `SUBMISSIONS_FILE`.
- `../quizwebsite-private/storage.php` must provide `readData()` and `appendData()`.
- The configured submissions file must contain a JSON array, initially `[]`.

Account registration/login now use a **private, tab-separated, hashed** `../quizwebsite-private/user_database.txt` (see `SECURITY_SETUP.md`). Saved quizzes and results continue to use the existing private JSON file helpers.

## One-time local setup

Run in the QuizWebsite repository:

```sh
mkdir -p ../quizwebsite-private
if [ ! -e ../quizwebsite-private/submissions.txt ]; then
    printf '[]\n' > ../quizwebsite-private/submissions.txt
fi
chmod 600 ../quizwebsite-private/submissions.txt
```

Do not put submissions in the public web root or commit the contents to Git.

## Manual verification

```sh
php -l get-results.php
php -l submit-quiz.php
MID_QUIZ_TEACHER_KEY='replace-with-a-long-random-demo-secret' php -S 127.0.0.1:8000
```

1. Register/log in as a student with a **throwaway account**; visit `student-dashboard.html`. Completed Quizzes should say “No completed quizzes yet.”
2. Open an available quiz, answer its questions, and click **Submit Quiz**.
3. Confirm redirect to `quiz_result.html?id=...` with score, percentage, and date. Go back to the student dashboard; the completed quiz should appear with a View Results link.
4. Log out and sign in as a different student. The first student's results must **not** appear, and the first student's result URL should display “No result found for this quiz.”
5. Log in as a teacher or log out; `get-results.php` should return 403.
6. Try `get-results.php?id=not-a-quiz` as a student and confirm 404; empty storage should return `{"results":[]}`.
7. Verify results responses contain no other student's ID, answer key, or raw storage paths.
8. Confirm the private file contains a new score record after submit.

### Important limits

Issue #33 requires stored grades, so this feature adds **score persistence as part of the results flow**. It does not implement Issue #31's one-attempt restriction: students can retake a quiz, and the results page shows the latest saved attempt for each quiz. It is not a replacement for audit-quality submission tracking.

Only PHP endpoints check user permissions; directly opening an HTML page does not authenticate someone. The account upgrade adds password hashing, private account storage, and CSRF tokens; verify them using `SECURITY_SETUP.md` before treating the deployment as secure. Rate limiting and production security review remain outstanding.
