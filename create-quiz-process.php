<?php
// MID Quiz: create a quiz using JSON text-file storage.
require_once __DIR__ . "/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}


// Only authenticated teachers can create quizzes.
midQuizRequireRole(["teacher"], "text");
midQuizRequireCsrf("text");

function invalidQuiz($message) {
    http_response_code(400);
    exit(htmlspecialchars($message, ENT_QUOTES, "UTF-8"));
}

$title = $_POST["quiz_title"] ?? "";
$description = $_POST["quiz_description"] ?? "";
$questions = $_POST["questions"] ?? null;

if (!is_string($title) || trim($title) === "" || strlen($title) > 200) {
    invalidQuiz("Please enter a quiz title (up to 200 characters).");
}
if (!is_string($description) || strlen($description) > 2000) {
    invalidQuiz("Invalid quiz description.");
}
if (!is_array($questions) || count($questions) < 1 || count($questions) > 50) {
    invalidQuiz("A quiz needs between 1 and 50 questions.");
}

$cleanQuestions = [];
foreach ($questions as $question) {
    if (!is_array($question) || !is_string($question["text"] ?? null)
        || !is_array($question["choices"] ?? null)
        || !is_string($question["correct"] ?? null)) {
        invalidQuiz("Invalid question.");
    }

    $text = trim($question["text"]);
    if ($text === "" || strlen($text) > 1000) {
        invalidQuiz("Each question needs text (up to 1000 characters).");
    }
    $choices = [];
    foreach (["A", "B", "C", "D"] as $letter) {
        $choice = $question["choices"][$letter] ?? null;
        if (!is_string($choice) || trim($choice) === "" || strlen($choice) > 500) {
            invalidQuiz("Each question needs all four choices.");
        }
        $choices[$letter] = trim($choice);
    }

    if (!in_array($question["correct"], ["A", "B", "C", "D"], true)) {
        invalidQuiz("Choose a correct answer for each question.");
    }
    $cleanQuestions[] = [
        "text" => $text,
        "choices" => $choices,
        "correct" => $question["correct"]
    ];
}

$quiz = [
    "id" => bin2hex(random_bytes(16)),
    "title" => trim($title),
    "description" => trim($description),
    "created_by" => $_SESSION["user_id"],
    "created_at" => date("c"),
    "questions" => $cleanQuestions
];

// Load shared private storage functions.
require_once __DIR__ . "/../quizwebsite-private/storage.php";

// Save the new quiz using shared storage.
try {
    appendData(QUIZZES_FILE, $quiz);
} catch (Throwable $error) {
    error_log("Quiz save failed: " . $error->getMessage());

    http_response_code(500);
    exit("Could not save quiz.");
}

// Redirect teacher after successful save.
header("Location: teacher_home.html?created=1", true, 303);
exit;
