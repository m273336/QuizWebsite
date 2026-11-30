<?php
// MID Quiz: grade a submitted quiz.
// Issue #33: save calculated scores for the student results page.
require_once __DIR__ . "/auth.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function submissionError(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(["error" => $message]);
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    submissionError(405, "Only POST requests are accepted.");
}

// Do not enable MID_QUIZ_TEST_MODE for this endpoint: tests can run the
// pure grading function without weakening authentication.
midQuizRequireRole(["student"]);
midQuizRequireCsrf("json");

$quizId = $_POST["quiz_id"] ?? null;
$answers = $_POST["answers"] ?? null;
if (!is_string($quizId) || $quizId === "" || strlen($quizId) > 100
    || !is_array($answers)) {
    submissionError(400, "Invalid quiz ID or answers.");
}

require_once __DIR__ . "/quiz-grading.php";

// Shared storage.php and config.php are installed in the private sibling
// directory per the project's existing create-quiz/get-quizzes convention.
try {
    require_once __DIR__ . "/../quizwebsite-private/storage.php";
    $quizzes = readData(QUIZZES_FILE);
} catch (Throwable $error) {
    error_log("Submission quiz read failed: " . $error->getMessage());
    submissionError(500, "Could not load quiz data.");
}

$quiz = null;
foreach ($quizzes as $candidate) {
    if (is_array($candidate) && ($candidate["id"] ?? null) === $quizId) {
        $quiz = $candidate;
        break;
    }
}
if ($quiz === null) {
    submissionError(404, "Quiz not found.");
}

try {
    $score = gradeQuiz($quiz, $answers);
} catch (InvalidArgumentException $error) {
    submissionError(400, $error->getMessage());
} catch (Throwable $error) {
    error_log("Quiz grading failed: " . $error->getMessage());
    submissionError(500, "Could not grade quiz.");
}

// Persist only score data in private submissions.txt; never store answer keys.
// This does not enforce a one-attempt limit (that is not in Issue #33).
$record = [
    "quiz_id" => $quizId,
    "quiz_title" => $quiz["title"] ?? "Quiz",
    "student_id" => $_SESSION["user_id"],
    "correct" => $score["correct"],
    "incorrect" => $score["incorrect"],
    "total" => $score["total"],
    "percentage" => $score["percentage"],
    "submitted_at" => date("c")
];

try {
    appendData(SUBMISSIONS_FILE, $record);
} catch (Throwable $error) {
    error_log("Submission save failed: " . $error->getMessage());
    submissionError(500, "Could not save your score. Please try again.");
}

// No answer keys or private data in the response.
echo json_encode([
    "quiz_id" => $quizId,
    "quiz_title" => $record["quiz_title"],
    "correct" => $record["correct"],
    "incorrect" => $record["incorrect"],
    "total" => $record["total"],
    "percentage" => $record["percentage"],
    "submitted_at" => $record["submitted_at"],
    "saved" => true
], JSON_THROW_ON_ERROR);
