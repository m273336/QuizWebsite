<?php
// CLI tests, run with: php tests/quiz-grading-test.php
require_once dirname(__DIR__) . "/quiz-grading.php";

function check(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException("FAIL: " . $message);
    }
}
function rejects(callable $fn, string $message): void {
    try {
        $fn();
    } catch (InvalidArgumentException $error) {
        return;
    }
    throw new RuntimeException("FAIL: " . $message);
}

$quiz = [
    "questions" => [
        ["text" => "Q1", "correct" => "A"],
        ["text" => "Q2", "correct" => "C"],
        ["text" => "Q3", "correct" => "B"]
    ]
];

$perfect = gradeQuiz($quiz, ["q1" => "A", "q2" => "C", "q3" => "B"]);
check($perfect["correct"] === 3 && $perfect["percentage"] === 100.0, "all correct");

$partial = gradeQuiz($quiz, ["q1" => "A", "q2" => "D", "q3" => "B"]);
check($partial["correct"] === 2 && $partial["incorrect"] === 1
    && $partial["percentage"] === 66.67, "partially correct");

$zero = gradeQuiz($quiz, ["q1" => "B", "q2" => "A", "q3" => "D"]);
check($zero["correct"] === 0 && $zero["percentage"] === 0.0, "zero correct");

rejects(fn() => gradeQuiz($quiz, ["q1" => "A", "q2" => "C"]), "missing question");
rejects(fn() => gradeQuiz($quiz, ["q1" => "A", "q2" => "C", "q3" => "B", "q4" => "A"]), "extra question");
rejects(fn() => gradeQuiz($quiz, ["q1" => "Z", "q2" => "C", "q3" => "B"]), "invalid answer");
rejects(fn() => gradeQuiz($quiz, ["q1" => ["A"], "q2" => "C", "q3" => "B"]), "array answer");

echo "All quiz grading tests passed.\n";
