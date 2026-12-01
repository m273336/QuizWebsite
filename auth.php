
<?php
// MID Quiz - shared session, role authorization, and CSRF protection.
// No secrets or credentials belong in this file.

function midQuizStartSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent()) {
        throw new RuntimeException("Cannot start session after sending output.");
    }

    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");

    // Secure cookies over HTTPS, HttpOnly always, and SameSite=Lax.
    $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $https,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    if (!session_start()) {
        throw new RuntimeException("Could not start session.");
    }
}

function midQuizHasRole(array $allowedRoles): bool {
    $userId = $_SESSION["user_id"] ?? null;
    $role = $_SESSION["role"] ?? null;

    return (is_string($userId) && $userId !== "")
        && is_string($role)
        && in_array($role, $allowedRoles, true);
}

/**
 * Require an authenticated user with one of the allowed roles.
 *
 * $response = "json" for AJAX endpoints (403 JSON)
 * $response = "text" for HTML-form handlers (403 plain text)
 * $response = "redirect" for browser page controllers (303 to login)
 */
function midQuizRequireRole(array $allowedRoles, string $response = "json"): void {
    midQuizStartSession();

    if (midQuizHasRole($allowedRoles)) {
        return;
    }

    if ($response === "redirect") {
        header("Location: login.html", true, 303);
        exit;
    }

    http_response_code(403);
    header("Cache-Control: no-store");

    if ($response === "text") {
        header("Content-Type: text/plain; charset=utf-8");
        echo "You do not have permission to access this resource.";
    } else {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Authentication required or insufficient permissions."]);
    }

    exit;
}


//CSRF tokens are straight from chatgpt. Don't remember learning about this in class
// Create or retrieve the CSRF token for the current session.
function midQuizCsrfToken(): string {
    midQuizStartSession();

    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

// Check the submitted CSRF token against the session token.
function midQuizVerifyCsrf(): bool {
    midQuizStartSession();

    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    return is_string($submittedToken)
        && is_string($sessionToken)
        && $sessionToken !== ""
        && hash_equals($sessionToken, $submittedToken);
}