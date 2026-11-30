<?php

declare(strict_types=1);

namespace ChemLab\Quiz;

/**
 * Reads and grades a lesson's quiz. The correct answers stay on the server:
 * publicQuestions() is the only thing the page gets, and grade() returns only
 * whether each answer was right.
 */
final class Quiz
{
    /**
     * A quiz can be taken when it belongs to a published lesson.
     */
    public static function isOpen(int $quizId): bool
    {
        if (get_post_type($quizId) !== 'quiz') {
            return false;
        }
        $lessonId = (int) get_post_meta($quizId, 'lesson_id', true);

        return $lessonId && get_post_type($lessonId) === 'lesson' && get_post_status($lessonId) === 'publish';
    }

    public static function forLesson(int $lessonId): int
    {
        $quizId = (int) get_post_meta($lessonId, 'quiz_id', true);

        return $quizId && self::isOpen($quizId) ? $quizId : 0;
    }

    /**
     * @return array<int, array{text: string, options: string[], correct: int}>
     */
    public static function questions(int $quizId): array
    {
        $questions = get_post_meta($quizId, 'questions', true);

        return is_array($questions) ? array_values($questions) : [];
    }

    /**
     * What the browser may see: question text and options, no answers.
     *
     * @return array<int, array{text: string, options: string[]}>
     */
    public static function publicQuestions(int $quizId): array
    {
        return array_map(
            static fn (array $q): array => ['text' => (string) $q['text'], 'options' => array_map('strval', (array) $q['options'])],
            self::questions($quizId)
        );
    }

    /**
     * @param array<int, int> $answers Chosen option index per question (0–3), -1 when unanswered.
     * @return array{results: bool[], correct: int, total: int, score_percent: int}
     */
    public static function grade(int $quizId, array $answers): array
    {
        $results = [];
        foreach (self::questions($quizId) as $i => $q) {
            $results[] = isset($answers[$i]) && $answers[$i] === (int) $q['correct'];
        }
        $total   = count($results);
        $correct = count(array_filter($results));

        return [
            'results'       => $results,
            'correct'       => $correct,
            'total'         => $total,
            'score_percent' => $total ? (int) round($correct * 100 / $total) : 0,
        ];
    }
}
