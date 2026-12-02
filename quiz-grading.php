<?php
// MID Quiz: pure server-side grading logic.
// The caller must load the quiz (with answer keys) from private storage.

function gradeQuiz(array $quiz, array $answers): array {
    $questions = $quiz["questions"] ?? null;
    if (!is_array($questions) || !array_is_list($questions)
        || count($questions) < 1 || count($questions) > 50) {
        throw new RuntimeException("Invalid saved quiz questions.");
    }

    $count = count($questions);
    if (count($answers) !== $count) {
        throw new InvalidArgumentException("Please answer every question.");
    }

    $correct = 0;
    foreach ($questions as $index => $question) {
        $key = "q" . ($index + 1);
        if (!array_key_exists($key, $answers)
            || !is_string($answers[$key])
            || !in_array($answers[$key], ["A", "B", "C", "D"], true)) {
            throw new InvalidArgumentException("Answers must use A, B, C, or D for every question.");
        }
        if (!is_array($question)
            || !isset($question["correct"])
            || !is_string($question["correct"])
            || !in_array($question["correct"], ["A", "B", "C", "D"], true)) {
            throw new RuntimeException("Invalid saved quiz answer key.");
        }
        if ($answers[$key] === $question["correct"]) {
            $correct++;
        }
    }

    return [
        "correct" => $correct,
        "incorrect" => $count - $correct,
        "total" => $count,
        "percentage" => round(100 * $correct / $count, 2)
    ];
}
