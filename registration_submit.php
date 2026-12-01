
<?php
// MID Quiz - Account Registration

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Get form information.
$name = trim($_POST["name"] ?? "");
$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$role = $_POST["role"] ?? "";

// Help with validation steps from chatgpt, specifically library functions, regex and http responses for error checking
if ($name === "" || $username === "" || $email === ""
    || !is_string($password) || strlen($password) < 8
    || !in_array($role, ["student", "teacher"], true)) {
    http_response_code(400);
    exit("Please provide valid registration information. Passwords must be at least 8 characters.");
}

// Prevent tabs and newlines from breaking the text file.
foreach ([$name, $username, $email] as $value) {
    if (preg_match('/[\t\r\n]/', $value)) {
        http_response_code(400);
        exit("Invalid registration information.");
    }
}

// Teacher verification key (kept in this file).
if ($role === "teacher") {
    if (($_POST["teacher_key"] ?? "") !== "Teacher") {
        http_response_code(400);
        exit("Incorrect teacher verification key.");
    }
}

// Hash password.
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

if ($passwordHash === false) {
    http_response_code(500);
    exit("Could not secure password.");
}

// Open account database.
$file = fopen(__DIR__ . "/user_database.txt", "c+");

if (!$file || !flock($file, LOCK_EX)) {
    http_response_code(500);
    exit("Could not access account database.");
}

// Check for duplicate usernames and emails.
//filelock help from chatgpt
while (($line = fgets($file)) !== false) {
    $fields = explode("\t", trim($line));

    if (count($fields) !== 6 || $fields[0] === "Name") {
        continue;
    }

    if (strcasecmp($fields[1], $username) === 0) {
        flock($file, LOCK_UN);
        fclose($file);
        http_response_code(400);
        exit("Username already exists.");
    }

    if (strcasecmp($fields[2], $email) === 0) {
        flock($file, LOCK_UN);
        fclose($file);
        http_response_code(400);
        exit("Email already registered.");
    }
}

// Add header if database is empty.
if (filesize(__DIR__ . "/user_database.txt") === 0) {
    fwrite($file, "Name\tUsername\tEmail\tPasswordHash\tRole\tStatus\n");
}

// Save new account.
$record = implode("\t", [
    $name,
    $username,
    $email,
    $passwordHash,
    $role,
    "active"
]) . "\n";

//from Chatgpt
fseek($file, 0, SEEK_END);
$saved = fwrite($file, $record) === strlen($record);
fflush($file);

flock($file, LOCK_UN);
fclose($file);

if (!$saved) {
    http_response_code(500);
    exit("Could not save account.");
}

// Registration successful.
header("Location: login.html?registered=1", true, 303);
exit;