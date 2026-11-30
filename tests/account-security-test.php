<?php
// Run with: php tests/account-security-test.php
require_once __DIR__ . "/../accounts.php";
require_once __DIR__ . "/../auth.php";

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException("FAILED: " . $message);
    }
}

$hash = password_hash("OnlyForTest123!", PASSWORD_DEFAULT);
check($hash !== "OnlyForTest123!", "Password is not stored raw");
check(password_verify("OnlyForTest123!", $hash), "Valid password verifies");
check(!password_verify("wrongpassword", $hash), "Invalid password rejected");

$record = midQuizAccountFromLine("Test User\tstudent1\tstudent@invalid.test\t$hash\tstudent\n");
check($record !== null, "Account row parses");
check($record["username"] === "student1", "Username parsed");
check($record["role"] === "student", "Role parsed");
check(password_verify("OnlyForTest123!", $record["password_hash"]), "Parsed hash verifies");
check(midQuizAccountFromLine("bad\trow") === null, "Malformed row rejected");
check(midQuizAccountFromLine("Person\tusername\tmail\thash\tadmin") === null, "Unknown role rejected");

$token = midQuizCsrfToken();
check(strlen($token) === 64, "CSRF token length");
check(ctype_xdigit($token), "CSRF token format");
check(midQuizCsrfToken() === $token, "CSRF token stable within session");
check(!hash_equals($token, "wrong"), "Invalid token differs");

echo "Account/security helper checks passed.\n";
