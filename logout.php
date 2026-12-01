
<?php
// MID Quiz - logout handler (Issue #27).
// Logout is a state-changing operation: require POST.
require_once __DIR__ . "/auth.php";

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token before logging out.
if (!midQuizVerifyCsrf()) {
    http_response_code(403);
    exit("Invalid CSRF token.");
}

midQuizStartSession();
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $params["path"],
        "domain" => $params["domain"],
        "secure" => $params["secure"],
        "httponly" => $params["httponly"],
        "samesite" => $params["samesite"] ?? "Lax"
    ]);
}

session_destroy();

header("Cache-Control: no-store");
header("Location: login.html?logged_out=1", true, 303);
exit;