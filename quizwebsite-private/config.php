
<?php
// MID Quiz - Shared Backend Configuration

// Location of the private storage directory.
define("DATA_DIR", __DIR__);

// Private text files used by the website.
define("QUIZZES_FILE", DATA_DIR . "/quizzes.txt");
define("USERS_FILE", DATA_DIR . "/users.txt");
define("SUBMISSIONS_FILE", DATA_DIR . "/submissions.txt");

// Application settings.
define("MAX_QUIZ_QUESTIONS", 50);
define("MIN_PASSWORD_LENGTH", 6);

// Teacher registration key.
// Configure this in the server environment, not in GitHub.
define("TEACHER_KEY", getenv("MID_QUIZ_TEACHER_KEY") ?: "");

// Display detailed PHP errors only in development.
define("DEBUG_MODE", getenv("MID_QUIZ_DEBUG") === "1");