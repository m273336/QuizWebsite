<?php
require_once __DIR__ . "/auth.php";
header("Cache-Control: no-store");
header("Content-Type: application/json; charset=utf-8");
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    header("Allow: GET");
    http_response_code(405);
    echo json_encode(["error" => "Only GET is supported."]);
    exit;
}
echo json_encode(["csrf_token" => midQuizCsrfToken()]);
