<?php
// MID Quiz - Login
require_once __DIR__ . "/auth.php";
//CSRF from chatgpt
if (!midQuizVerifyCsrf()) {
    http_response_code(403);
    exit("Invalid CSRF token.");
}

//from chat gpt
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

function loginFailed(): void {
    http_response_code(401);
    exit("Invalid username or password.");
}

$username = $_POST["username"] ?? "";
$password = $_POST["password"] ?? "";

if (!is_string($username) || !is_string($password)
    || trim($username) === "" || $password === "") {
    loginFailed();
}

$username = trim($username);

// Open account database. __Dir__ from chatgpt, was having errors when writing this
$handle = fopen(__DIR__ . "/user_database.txt", "r");

if (!$handle) {
    http_response_code(503);
    exit("Login is temporarily unavailable.");
}

$verifiedRole = null;

//from chatgpt
if (flock($handle, LOCK_SH)) {

    while (($line = fgets($handle)) !== false) {
        $fields = explode("\t", rtrim($line, "\r\n"));

        // Skip header and invalid records.
        if (count($fields) !== 6 || $fields[1] === "Username") {
            continue;
        }

        [$name, $savedUsername, $email, $passwordHash, $role, $status] = $fields;

        // Find the account and verify its password.
        if (strcasecmp($savedUsername, $username) === 0
            && password_verify($password, $passwordHash)
            && $status === "active"
            && in_array($role, ["student", "teacher", "admin"], true)) {

            $verifiedRole = $role;
            break;
        }
    }

    flock($handle, LOCK_UN);
}

fclose($handle);

// Reject invalid, disabled, or unrecognized accounts.
if ($verifiedRole === null) {
    loginFailed();
}

// Start the login session.
midQuizStartSession();

if (!session_regenerate_id(true)) {
    http_response_code(500);
    exit("Could not establish login session.");
}

$_SESSION = [
    "user_id" => $username,
    "role" => $verifiedRole
];

// Redirect based on account role.
if ($verifiedRole === "teacher") {
    $destination = "teacher_home.html";
} elseif ($verifiedRole === "admin") {
    $destination = "admin_dashboard.php";
} else {
    $destination = "student-dashboard.html";
}

header("Location: " . $destination, true, 303);
exit;