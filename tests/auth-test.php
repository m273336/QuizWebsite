<?php
// Run: php tests/auth-test.php
require_once dirname(__DIR__) . "/auth.php";

function checkAuth(bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException("FAIL: " . $message);
    }
}

midQuizStartSession();
checkAuth(session_status() === PHP_SESSION_ACTIVE, "starts session");

$_SESSION = [];
checkAuth(!midQuizHasRole(["student", "teacher"]), "rejects guest");

$_SESSION["user_id"] = "student-123";
$_SESSION["role"] = "student";
checkAuth(midQuizHasRole(["student"]), "allows student");
checkAuth(midQuizHasRole(["teacher", "student"]), "allows either role");
checkAuth(!midQuizHasRole(["teacher"]), "rejects student as teacher");

$_SESSION["role"] = "teacher";
checkAuth(midQuizHasRole(["teacher"]), "allows teacher");
checkAuth(!midQuizHasRole(["student"]), "rejects teacher as student");

$_SESSION["role"] = "admin";
checkAuth(!midQuizHasRole(["teacher", "student"]), "rejects unknown role");

$_SESSION["role"] = "teacher";
$_SESSION["user_id"] = "";
checkAuth(!midQuizHasRole(["teacher"]), "rejects empty user ID");

$_SESSION["user_id"] = ["invalid"];
checkAuth(!midQuizHasRole(["teacher"]), "rejects malformed ID");

$_SESSION = [];
session_destroy();
echo "All auth helper tests passed.\n";
