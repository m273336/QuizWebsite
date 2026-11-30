<?php
// Teacher-only, read-only quiz preview.
// Separate from quiz.html, which students use to take and submit a quiz.
require_once __DIR__ . "/auth.php";
midQuizRequireRole(["teacher"], "redirect");
header("Cache-Control: no-store");

function previewEscape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

$id = $_GET["id"] ?? null;
$quiz = null;
$error = "";

if (!is_string($id) || $id === "" || strlen($id) > 100) {
    http_response_code(400);
    $error = "Please select a quiz to preview.";
} else {
    try {
        require_once __DIR__ . "/../quizwebsite-private/storage.php";
        $quizzes = readData(QUIZZES_FILE);
        foreach ($quizzes as $entry) {
            if (is_array($entry) && ($entry["id"] ?? null) === $id) {
                $quiz = $entry;
                break;
            }
        }
        if ($quiz === null) {
            http_response_code(404);
            $error = "This quiz could not be found.";
        } elseif (!is_array($quiz["questions"] ?? null)) {
            http_response_code(500);
            $quiz = null;
            $error = "This quiz has invalid question data.";
        }
    } catch (Throwable $exception) {
        error_log("Teacher quiz preview failed: " . $exception->getMessage());
        http_response_code(500);
        $error = "Could not load the quiz preview.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MID Quiz - Teacher Preview</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page">
        <header>
            <h1>MID Quiz</h1>
            <p>Teacher Portal</p>
        </header>
        <main>
            <h2>Quiz Preview</h2>
            <p>This is a read-only preview. Student answers and grades are not changed.</p>

            <?php if ($error !== ""): ?>
                <p role="alert"><?php echo previewEscape($error); ?></p>
            <?php else: ?>
                <h2><?php echo previewEscape($quiz["title"] ?? "Untitled Quiz"); ?></h2>
                <?php if (!empty($quiz["description"])): ?>
                    <p><?php echo previewEscape($quiz["description"]); ?></p>
                <?php endif; ?>

                <?php foreach ($quiz["questions"] as $index => $question): ?>
                    <section>
                        <h3>Question <?php echo $index + 1; ?>:
                            <?php echo previewEscape($question["text"] ?? ""); ?></h3>
                        <?php foreach (["A", "B", "C", "D"] as $letter): ?>
                            <p><?php echo $letter; ?>.
                                <?php echo previewEscape($question["choices"][$letter] ?? ""); ?></p>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>

            <p><a href="teacher_home.html">Back to Teacher Dashboard</a></p>
        </main>
        <footer><p>MID Quiz - Teacher Portal</p></footer>
    </div>
</body>
</html>
