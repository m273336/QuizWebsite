<?php
// MID Quiz - teacher-only student directory (Issue #34).
// Accounts use the same tab-separated text format as registration/login.
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/accounts.php";

header("Cache-Control: no-store");
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    header("Allow: GET");
    http_response_code(405);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["error" => "Only GET is supported."]);
    exit;
}

midQuizRequireRole(["teacher"]);
header("Content-Type: application/json; charset=utf-8");

$query = $_GET["q"] ?? "";
if (!is_string($query) || strlen($query) > 100) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid search term."]);
    exit;
}
$query = trim($query);

// Read only student names and usernames. Never put passwords into responses.
$path = midQuizAccountsPath();
$file = @fopen($path, "r");
if ($file === false) {
    http_response_code(500);
    echo json_encode(["error" => "Student list is unavailable."]);
    exit;
}

$students = [];
$total = 0;
try {
    if (!flock($file, LOCK_SH)) {
        throw new RuntimeException("Could not lock account file.");
    }

    while (($line = fgets($file)) !== false) {
        // Expected columns: Name, Username, Email, Password, Role
        $account = midQuizAccountFromLine($line);
        if ($account === null || $account["role"] !== "student") {
            continue;
        }

        $name = trim($account["name"]);
        $username = trim($account["username"]);
        if ($name === "" || $username === "") {
            continue;
        }

        $total++;
        if ($query !== ""
            && stripos($name, $query) === false
            && stripos($username, $query) === false) {
            continue;
        }

        $students[] = [
            "name" => $name,
            "username" => $username
        ];
    }

    if (!feof($file)) {
        throw new RuntimeException("Account file read stopped early.");
    }
} catch (Throwable $error) {
    error_log("Student list read failed: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Could not read students."]);
    exit;
} finally {
    flock($file, LOCK_UN);
    fclose($file);
}

echo json_encode([
    "total" => $total,
    "students" => $students
], JSON_THROW_ON_ERROR);
