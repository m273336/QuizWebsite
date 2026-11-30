<?php
// MID Quiz login with hashed passwords in the private tab-separated account file.
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/accounts.php";
header("Cache-Control: no-store");

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");
}
midQuizRequireCsrf();

function loginFailed(): void {
    http_response_code(401);
    header("Content-Type: text/plain; charset=utf-8");
    exit("Invalid username or password.");
}
$username = $_POST["username"] ?? null;
$password = $_POST["password"] ?? null;
if (!is_string($username) || !is_string($password)
    || !preg_match('/\\A[a-zA-Z0-9_.-]{3,32}\\z/D', trim($username))
    || $password === "" || strlen($password) > 4096) {
    loginFailed();
}

try {
    $file = midQuizOpenAccounts("r");
    $matched = null;
    try {
        if (!flock($file, LOCK_SH)) {
            throw new RuntimeException("Unable to lock accounts file.");
        }
        while (($line = fgets($file)) !== false) {
            $account = midQuizAccountFromLine($line);
            if ($account !== null
                && strcasecmp($account["username"], trim($username)) === 0) {
                $matched = $account;
                break;
            }
        }
        if (!feof($file) && $matched === null) {
            throw new RuntimeException("Unable to read accounts file.");
        }
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
} catch (Throwable $error) {
    error_log("Login account read error: " . $error->getMessage());
    http_response_code(503);
    exit("Login is temporarily unavailable.");
}

// Legacy plaintext entries are deliberately NOT accepted.
// Migrate old accounts before enabling this code.
if ($matched === null || !password_verify($password, $matched["password_hash"])) {
    loginFailed();
}

midQuizStartSession();
if (!session_regenerate_id(true)) {
    http_response_code(500);
    exit("Could not establish login session.");
}

// Replace any prior identity and rotate the form token on login.
$_SESSION = [
    "user_id" => $matched["username"],
    "role" => $matched["role"]
];
$destination = $matched["role"] === "teacher"
    ? "teacher_home.html" : "student-dashboard.html";
header("Location: " . $destination, true, 303);
exit;
