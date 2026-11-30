<?php
// MID Quiz - results for the currently logged-in student (Issue #33).
require_once __DIR__ . "/auth.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function resultsError(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(["error" => $message]);
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    header("Allow: GET");
    resultsError(405, "Only GET requests are supported.");
}

midQuizRequireRole(["student"]);

// The student's identity comes ONLY from the verified login session.
$id = $_GET["id"] ?? null;
if ($id !== null && (!is_string($id) || $id === "" || strlen($id) > 100)) {
    resultsError(400, "Invalid quiz ID.");
}

try {
    require_once __DIR__ . "/../quizwebsite-private/storage.php";
    $submissions = readData(SUBMISSIONS_FILE);
} catch (Throwable $error) {
    error_log("Results read failed: " . $error->getMessage());
    resultsError(500, "Could not load results.");
}

$latest = [];
foreach ($submissions as $record) {
    if (!is_array($record)
        || ($record["student_id"] ?? null) !== $_SESSION["user_id"]) {
        continue;
    }

    $quizId = $record["quiz_id"] ?? null;
    if (!is_string($quizId) || $quizId === "") {
        continue;
    }

    // Return only fields required to display results, never raw records.
    $latest[$quizId] = [
        "quiz_id" => $quizId,
        "quiz_title" => $record["quiz_title"] ?? "Quiz",
        "correct" => $record["correct"] ?? 0,
        "incorrect" => $record["incorrect"] ?? 0,
        "total" => $record["total"] ?? 0,
        "percentage" => $record["percentage"] ?? 0,
        "submitted_at" => $record["submitted_at"] ?? ""
    ];
}

// Later attempts are appended after earlier ones, so latest wins.
if ($id !== null) {
    if (!isset($latest[$id])) {
        resultsError(404, "No result found for this quiz.");
    }
    echo json_encode($latest[$id]);
    exit;
}

echo json_encode(["results" => array_values($latest)]);
