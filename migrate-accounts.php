<?php
// One-time CLI migration from OLD public plaintext TSV to private hashed TSV.
// Run BEFORE merging/pulling the security PR on a working copy with old accounts.
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("CLI only.");
}
require_once __DIR__ . "/accounts.php";
$source = $argv[1] ?? (__DIR__ . "/user_database.txt");
$target = midQuizAccountsPath();
if (!is_file($source)) {
    fwrite(STDERR, "Old user_database.txt not found. No accounts migrated.\n");
    exit(1);
}
if (!is_dir(dirname($target))) {
    fwrite(STDERR, "Create ../quizwebsite-private first (mkdir -p ../quizwebsite-private).\n");
    exit(1);
}
if (file_exists($target)) {
    fwrite(STDERR, "Private account file already exists; refusing to overwrite it.\n");
    exit(1);
}

$old = @fopen($source, "r");
if ($old === false) {
    fwrite(STDERR, "Could not open old accounts file.\n");
    exit(1);
}
$new = null;
$created = false;
$count = 0;
try {
    if (!flock($old, LOCK_SH)) {
        throw new RuntimeException("Could not lock old account file.");
    }
    $new = @fopen($target, "x");
    if ($new === false) {
        throw new RuntimeException("Could not create private account file.");
    }
    $created = true;
    chmod($target, 0600);
    fwrite($new, "Name\tUsername\tEmail\tPassword\tRole\n");
    $seen = [];
    while (($line = fgets($old)) !== false) {
        $fields = explode("\t", rtrim($line, "\r\n"));
        if (count($fields) === 5 && $fields[1] === "Username"
            && $fields[3] === "Password") {
            continue;
        }
        if (count($fields) !== 5) {
            throw new RuntimeException("Invalid legacy row format; migration stopped.");
        }
        [$name, $username, $email, $password, $role] = $fields;
        if (!in_array($role, ["teacher", "student"], true)
            || !preg_match('/\\A[a-zA-Z0-9_.-]{3,32}\\z/D', $username)
            || $password === "") {
            throw new RuntimeException("Invalid account data in old file; migration stopped.");
        }
        $key = strtolower($username);
        if (isset($seen[$key])) {
            throw new RuntimeException("Duplicate username in legacy file; migration stopped.");
        }
        $seen[$key] = true;
        if (preg_match('/[\\x00-\\x1F\\x7F]/', $name . $email . $password)) {
            throw new RuntimeException("Control characters found in legacy account.");
        }
        $info = password_get_info($password);
        $hash = $info["algo"] ? $password : password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === "") {
            throw new RuntimeException("Could not hash a password.");
        }
        $row = implode("\t", [$name, $username, $email, $hash, $role]) . "\n";
        if (fwrite($new, $row) !== strlen($row)) {
            throw new RuntimeException("Could not write migrated record.");
        }
        $count++;
    }
    if (!feof($old) || !fflush($new)) {
        throw new RuntimeException("Unable to finish migration.");
    }
    fclose($new);
    $new = null;
    echo "Migrated $count accounts into private hashed storage.\n";
    echo "Check the new file, then remove the old public file. Do not commit either account file.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Migration failed: " . $error->getMessage() . "\n");
    if (is_resource($new)) fclose($new);
    if ($created) unlink($target);
    exit(1);
} finally {
    flock($old, LOCK_UN);
    fclose($old);
}
