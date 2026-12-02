<?php
// MID Quiz - teacher gradebook (AI-assisted).
require_once __DIR__ . "/auth.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    header("Allow: GET");
    http_response_code(405);
    echo json_encode(["error" => "Only GET requests are supported."]);
    exit;
}

midQuizRequireRole(["teacher"]);

// Confirm the teacher account is still active before exposing grades.
try {
    $file = fopen(__DIR__ . "/user_database.txt", "r");
    if (!$file) {
        throw new RuntimeException("Could not open account storage.");
    }
    $activeTeacher = false;
    $names = [];
    try {
        if (!flock($file, LOCK_SH)) {
            throw new RuntimeException("Could not lock account storage.");
        }
        while (($line = fgets($file)) !== false) {
            $fields = explode("\t", rtrim($line, "\r\n"));
            if (count($fields) !== 6) {
                continue;
            }
            if ($fields[4] === "teacher" && $fields[5] === "active"
                && strcasecmp($fields[1], $_SESSION["user_id"]) === 0) {
                $activeTeacher = true;
            }
            if ($fields[4] === "student") {
                $names[strtolower($fields[1])] = $fields[0];
            }
        }
        if (!feof($file)) {
            throw new RuntimeException("Could not finish reading accounts.");
        }
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }

    if (!$activeTeacher) {
        http_response_code(403);
        echo json_encode(["error" => "Active teacher account required."]);
        exit;
    }

    require_once __DIR__ . "/../quizwebsite-private/storage.php";
    $submissions = readData(SUBMISSIONS_FILE);

    // Return every saved attempt, with only the fields needed for the gradebook.
    $grades = [];
    foreach (array_reverse($submissions) as $record) {
        if (!is_array($record) || !is_string($record["student_id"] ?? null)
            || !is_string($record["quiz_title"] ?? null)
            || !is_numeric($record["correct"] ?? null)
            || !is_numeric($record["total"] ?? null)
            || !is_numeric($record["percentage"] ?? null)
            || !is_string($record["submitted_at"] ?? null)) {
            throw new RuntimeException("Invalid submission record.");
        }
        $username = $record["student_id"];
        $grades[] = [
            "name" => $names[strtolower($username)] ?? $username,
            "username" => $username,
            "quiz_title" => $record["quiz_title"],
            "correct" => $record["correct"],
            "total" => $record["total"],
            "percentage" => $record["percentage"],
            "submitted_at" => $record["submitted_at"]
        ];
    }
    echo json_encode(["grades" => $grades], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log("Teacher gradebook: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Could not load student grades."]);
}
