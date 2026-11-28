<?php

declare(strict_types=1);

namespace ChemLab\Quiz;

/**
 * Quiz helpers: public questions (no answers), ensure demo quiz, grade attempts.
 */
final class QuizService
{
    /**
     * @return list<array{text:string,options:list<string>,correct:int}>
     */
    public static function demoQuestions(): array
    {
        return [
            [
                'text'    => 'What happens to the water temperature when NH₄NO₃ dissolves?',
                'options' => ['It rises', 'It drops', 'It stays the same', 'It rises, then drops'],
                'correct' => 1,
            ],
            [
                'text'    => 'How is the dissolution of NaOH in water classified?',
                'options' => ['Endothermic', 'Neither endothermic nor exothermic', 'Exothermic', 'It depends on the beaker'],
                'correct' => 2,
            ],
            [
                'text'    => 'What is the sign of ΔH for an endothermic process?',
                'options' => ['Positive', 'Negative', 'Zero', 'It cannot be determined'],
                'correct' => 0,
            ],
            [
                'text'    => 'Which substance is used in instant cold packs?',
                'options' => ['NaOH', 'H₂SO₄', 'NaCl', 'NH₄NO₃'],
                'correct' => 3,
            ],
            [
                'text'    => 'Why must you wear gloves and goggles when working with NaOH?',
                'options' => ['It is flammable', 'It is corrosive', 'It is radioactive', 'It smells strongly'],
                'correct' => 1,
            ],
        ];
    }

    public static function quizIdForLesson(int $lessonId): int
    {
        $quizId = (int) get_post_meta($lessonId, 'quiz_id', true);
        if ($quizId > 0 && get_post_type($quizId) === 'quiz') {
            $questions = get_post_meta($quizId, 'questions', true);
            if (is_array($questions) && $questions !== []) {
                return $quizId;
            }
        }

        return self::createDemoQuiz($lessonId);
    }

    private static function createDemoQuiz(int $lessonId): int
    {
        $slug  = get_post_field('post_name', $lessonId) ?: ('lesson-' . $lessonId);
        $title = get_the_title($lessonId) ?: __('Lesson', 'chemlab');

        $existing = get_posts([
            'post_type'        => 'quiz',
            'name'             => $slug . '-quiz',
            'post_status'      => 'any',
            'numberposts'      => 1,
            'fields'           => 'ids',
            'suppress_filters' => true,
        ]);

        if ($existing) {
            $quizId = (int) $existing[0];
        } else {
            $quizId = (int) wp_insert_post([
                'post_type'   => 'quiz',
                'post_name'   => $slug . '-quiz',
                'post_title'  => sprintf(
                    /* translators: %s: lesson title */
                    __('Quiz: %s', 'chemlab'),
                    $title
                ),
                'post_status' => 'publish',
            ], true);

            if (is_wp_error($quizId) || $quizId <= 0) {
                return 0;
            }
        }

        update_post_meta($quizId, 'questions', self::demoQuestions());
        update_post_meta($quizId, 'lesson_id', $lessonId);
        update_post_meta($lessonId, 'quiz_id', $quizId);

        return $quizId;
    }

    /**
     * Questions safe for the browser (no correct answers).
     *
     * @return list<array{text:string,options:list<string>}>
     */
    public static function publicQuestions(int $quizId): array
    {
        $questions = get_post_meta($quizId, 'questions', true);
        if (! is_array($questions) || $questions === []) {
            return [];
        }

        $public = [];
        foreach ($questions as $q) {
            if (! is_array($q)) {
                continue;
            }
            $options = $q['options'] ?? [];
            if (! is_array($options) || count($options) !== 4) {
                continue;
            }
            $public[] = [
                'text'    => (string) ($q['text'] ?? ''),
                'options' => array_values(array_map('strval', $options)),
            ];
        }

        return $public;
    }

    /**
     * @param list<int|null> $answers
     * @return array{correct:int,total:int,score_percent:int,results:list<bool>}
     */
    public static function grade(int $quizId, array $answers): array
    {
        $questions = get_post_meta($quizId, 'questions', true);
        if (! is_array($questions) || $questions === []) {
            return [
                'correct'        => 0,
                'total'          => 0,
                'score_percent'  => 0,
                'results'        => [],
            ];
        }

        $correct = 0;
        $total   = count($questions);
        $results = [];

        foreach ($questions as $i => $q) {
            $expected = is_array($q) ? ($q['correct'] ?? null) : null;
            $given    = array_key_exists($i, $answers) ? $answers[$i] : null;
            $ok       = is_int($expected) && is_int($given) && $given === $expected;
            $results[] = $ok;
            if ($ok) {
                $correct++;
            }
        }

        $percent = $total > 0 ? (int) round(($correct / $total) * 100) : 0;

        return [
            'correct'       => $correct,
            'total'         => $total,
            'score_percent' => $percent,
            'results'       => $results,
        ];
    }
}
