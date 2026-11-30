<?php
// MID Quiz - login using the same tab-separated text file as registration.
// Classroom demonstration only: plaintext passwords are not safe for deployment.
require_once __DIR__ . "/auth.php";

header("Cache-Control: no-store");

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");
}

function loginFailed(): void {
    http_response_code(401);
    header("Content-Type: text/plain; charset=utf-8");
    exit("Invalid username or password.");
}

$username = $_POST["username"] ?? null;
$password = $_POST["password"] ?? null;

if (!is_string($username) || !is_string($password)
    || trim($username) === "" || strlen($username) > 100
    || $password === "" || strlen($password) > 4096
    || strpbrk($username, "\r\n\t") !== false) {
    loginFailed();
}

// Match registration_submit.php's current format:
// Name <TAB> Username <TAB> Email <TAB> Password <TAB> Role
$file = __DIR__ . "/user_database.txt";
$handle = @fopen($file, "r");
if ($handle === false) {
    http_response_code(503);
    exit("Login is temporarily unavailable.");
}

$verifiedRole = null;
try {
    if (!flock($handle, LOCK_SH)) {
        throw new RuntimeException("Could not lock user file.");
    }

    while (($line = fgets($handle)) !== false) {
        $fields = explode("\t", rtrim($line, "\r\n"));
        if (count($fields) !== 5 || $fields[1] === "Username") {
            continue;
        }

        [$name, $savedUsername, $email, $savedPassword, $savedRole] = $fields;
        if ($savedUsername !== trim($username)) {
            continue;
        }

        if ($savedPassword === $password
            && in_array($savedRole, ["student", "teacher"], true)) {
            $verifiedRole = $savedRole;
        }
        break;
    }

    if (!feof($handle)) {
        throw new RuntimeException("Could not read complete user file.");
    }
} catch (Throwable $error) {
    error_log("Login file read failed: " . $error->getMessage());
    http_response_code(503);
    exit("Login is temporarily unavailable.");
} finally {
    flock($handle, LOCK_UN);
    fclose($handle);
}

if ($verifiedRole === null) {
    loginFailed();
}

midQuizStartSession();
if (!session_regenerate_id(true)) {
    http_response_code(500);
    exit("Could not establish login session.");
}

$_SESSION = [
    "user_id" => trim($username),
    "role" => $verifiedRole
];

$destination = $verifiedRole === "teacher"
    ? "teacher_home.html"
    : "student-dashboard.html";

header("Location: " . $destination, true, 303);
exit;
