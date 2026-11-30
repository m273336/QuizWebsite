<?php
// MID Quiz account registration: private tab-separated file and password hashes.
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/accounts.php";
header("Cache-Control: no-store");
header("Content-Type: text/html; charset=utf-8");

function registrationMessage(string $message, int $status): void {
    http_response_code($status);
    echo "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\"><title>Registration</title>";
    echo "<link rel=\"stylesheet\" href=\"style.css\"></head><body><main class=\"page\">";
    echo "<h1>MID Quiz Registration</h1><p>" . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . "</p>";
    echo "<p><a href=\"register.html\">Back to registration</a></p></main></body></html>";
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    registrationMessage("Method not allowed.", 405);
}
midQuizRequireCsrf();

$name = $_POST["name"] ?? null;
$username = $_POST["username"] ?? null;
$email = $_POST["email"] ?? null;
$password = $_POST["password"] ?? null;
$role = $_POST["role"] ?? null;

if (!is_string($name) || !is_string($username) || !is_string($email)
    || !is_string($password) || !is_string($role)) {
    registrationMessage("Invalid registration information.", 400);
}

$name = trim($name);
$username = trim($username);
$email = trim($email);
if (strlen($name) < 1 || strlen($name) > 100
    || preg_match('/[\\x00-\\x1F\\x7F]/', $name)
    || !preg_match('/\\A[a-zA-Z0-9_.-]{3,32}\\z/D', $username)
    || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || preg_match('/[\\x00-\\x1F\\x7F]/', $email)
    || strlen($password) < 8 || strlen($password) > 4096
    || preg_match('/[\\x00-\\x1F\\x7F]/', $password)
    || !in_array($role, ["student", "teacher"], true)) {
    registrationMessage("Check your name, username (3-32 letters/numbers), email, password (at least 8 characters), and account type.", 400);
}

// Teacher registration requires a server environment variable, not a code in Git.
if ($role === "teacher") {
    $provided = $_POST["teacher_key"] ?? null;
    $configured = getenv("MID_QUIZ_TEACHER_KEY");
    if (!is_string($provided) || !is_string($configured)
        || strlen($configured) < 12 || !hash_equals($configured, $provided)) {
        registrationMessage("Teacher registration key is invalid or not configured.", 403);
    }
}

try {
    // Create if missing, then hold an exclusive lock for duplicate-check + append.
    $file = midQuizOpenAccounts("c+");
    try {
        @chmod(midQuizAccountsPath(), 0600);
        if (!flock($file, LOCK_EX)) {
            throw new RuntimeException("Unable to lock accounts file.");
        }
        rewind($file);
        while (($line = fgets($file)) !== false) {
            $existing = midQuizAccountFromLine($line);
            if ($existing !== null
                && strcasecmp($existing["username"], $username) === 0) {
                registrationMessage("That username is already taken.", 409);
            }
        }
        if (!feof($file)) {
            throw new RuntimeException("Unable to read accounts file.");
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new RuntimeException("Could not hash password.");
        }
        fseek($file, 0, SEEK_END);
        $record = implode("\t", [$name, $username, $email, $hash, $role]) . "\n";
        if (fwrite($file, $record) !== strlen($record) || !fflush($file)) {
            throw new RuntimeException("Unable to write account.");
        }
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
} catch (Throwable $error) {
    error_log("Registration error: " . $error->getMessage());
    registrationMessage("Registration storage unavailable. Check your server setup.", 503);
}

registrationMessage("Registration successful. You can now log in.", 200);
