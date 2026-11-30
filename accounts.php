<?php
// Shared account-file path and parsing. Remains tab-separated; no JSON account store.
// IMPORTANT: The account file is outside the publicly served QuizWebsite directory.
function midQuizAccountsPath(): string {
    return __DIR__ . "/../quizwebsite-private/user_database.txt";
}

function midQuizAccountFromLine(string $line): ?array {
    $fields = explode("\t", rtrim($line, "\r\n"));
    if (count($fields) !== 5 || !in_array($fields[4], ["student", "teacher"], true)) {
        return null;
    }
    return [
        "name" => $fields[0],
        "username" => $fields[1],
        "email" => $fields[2],
        "password_hash" => $fields[3],
        "role" => $fields[4]
    ];
}

// Open the file, then use flock() around all reading or writing.
function midQuizOpenAccounts(string $mode) {
    $file = @fopen(midQuizAccountsPath(), $mode);
    if ($file === false) {
        throw new RuntimeException("Account storage is not configured.");
    }
    return $file;
}
