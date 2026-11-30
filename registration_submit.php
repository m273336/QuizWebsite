<?php
// Process the registration form before any HTML is sent to the browser.
$errors = [];

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    http_response_code(405);
    $errors[] = "Please use the registration form to create an account.";
} else {
    $name = $_POST["name"] ?? "";
    $username = $_POST["username"] ?? "";
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if (!is_string($name) || trim($name) === "") {
        $errors[] = "Name is required.";
    }
    if (!is_string($username) || trim($username) === "") {
        $errors[] = "Username is required.";
    }
    if (!is_string($email) || trim($email) === "") {
        $errors[] = "Email is required.";
    }
    if (!is_string($password) || strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    if (!in_array($role, ["student", "teacher"], true)) {
        $errors[] = "Select a valid account type.";
    }

    if ($role === "teacher") {
        $teacherKey = $_POST["teacher_key"] ?? "";
        if (!is_string($teacherKey) || $teacherKey !== "Teacher") {
            $errors[] = "Teacher validation key is incorrect.";
        }
    }

    if (empty($errors)) {
        $file = @fopen(__DIR__ . "/user_database.txt", "a");
        if ($file === false) {
            $errors[] = "Unable to save registration data.";
        } else {
            if (flock($file, LOCK_EX)) {
                $record = implode("\t", [
                    trim($name), trim($username), trim($email), $password, $role
                ]) . "\n";
                // Preserve the existing tab-separated file header for a new file.
                $header = "Name\tUsername\tEmail\tPassword\tRole\n";
                $saved = true;
                if (fstat($file)["size"] === 0) {
                    $saved = fwrite($file, $header) === strlen($header);
                }
                $saved = $saved && fwrite($file, $record) === strlen($record);
                $saved = fflush($file) && $saved;
                flock($file, LOCK_UN);
                fclose($file);

                if ($saved) {
                    // Redirect after POST, so refreshing the page does not resubmit.
                    header("Location: login.html?registered=1", true, 303);
                    exit;
                }
                $errors[] = "Unable to save registration data.";
            } else {
                fclose($file);
                $errors[] = "Unable to save registration data.";
            }
        }
    }
}

http_response_code(http_response_code() === 405 ? 405 : 400);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MID Quiz - Registration</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page">
        <header><h1>MID Quiz</h1></header>
        <main>
            <h2>Registration could not be completed</h2>
            <p>Please correct the following and try again:</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></li>
                <?php endforeach; ?>
            </ul>
            <p><a href="register.html">Return to Registration</a></p>
            <p>Already registered? <a href="login.html">Log in</a>.</p>
        </main>
    </div>
</body>
</html>
