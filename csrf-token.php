
<?php
// MID Quiz - provide a CSRF token to HTML pages. from chatgpt, not sure how csrf tokens work
require_once __DIR__ . "/auth.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

echo json_encode([
    "csrf_token" => midQuizCsrfToken()
]);

?>