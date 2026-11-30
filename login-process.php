<?php
// MID Quiz - secure login handler (Issue #26).
require_once __DIR__ . "/auth.php";

header("Cache-Control: no-store");

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");
}

$username = $_POST["username"] ?? null;
$password = $_POST["password"] ?? null;

// Do not reveal whether a username exists.
function loginFailed(): void {
    http_response_code(401);
    header("Content-Type: text/plain; charset=utf-8");
    exit("Invalid username or password.");
}

if (!is_string($username) || !is_string($password)
    || trim($username) === "" || strlen($username) > 100
    || $password === "" || strlen($password) > 4096) {
    loginFailed();
}

// Only private JSON user accounts with password hashes are supported.
// The legacy user_database.txt (plaintext in the public repo) is NEVER read.
try {
    require_once __DIR__ . "/../quizwebsite-private/storage.php";
    $users = readData(USERS_FILE);
} catch (Throwable $error) {
    error_log("Login storage unavailable: " . $error->getMessage());
    http_response_code(503);
    exit("Login is temporarily unavailable.");
}

$verified = null;
foreach ($users as $user) {
    if (!is_array($user) || ($user["username"] ?? null) !== trim($username)) {
        continue;
    }
    $hash = $user["password_hash"] ?? null;
    $role = $user["role"] ?? null;
    $id = $user["id"] ?? null;

    if (is_string($hash) && is_string($role)
        && in_array($role, ["student", "teacher"], true)
        && is_string($id) && $id !== ""
        && password_verify($password, $hash)) {
        $verified = ["id" => $id, "role" => $role];
    }
    break;
}
if ($verified === null) {
    loginFailed();
}

midQuizStartSession();
if (!session_regenerate_id(true)) {
    http_response_code(500);
    exit("Could not establish a secure session.");
}

// Clear any stale session data before assigning the verified identity.
$_SESSION = [
    "user_id" => $verified["id"],
    "role" => $verified["role"]
];

$destination = $verified["role"] === "teacher"
    ? "teacher_home.html"
    : "student-dashboard.html";
header("Location: " . $destination, true, 303);
exit;
