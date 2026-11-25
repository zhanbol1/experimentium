<?php

declare(strict_types=1);

namespace ChemLab\Content;

use RuntimeException;

/**
 * Writes a lesson's fields, terms and quiz. Used by both the editor and the importer,
 * so a lesson looks the same no matter how it was created.
 */
final class LessonStore
{
    /** Lesson fields that were removed from the data model; cleared on the next save. */
    private const REMOVED_KEYS = ['goal', 'reagents', 'procedure', 'observations', 'safety', 'element_symbol', 'element_number'];

    /**
     * @param array<string, mixed> $meta      Clean values keyed by meta key (PLAN.md section 4).
     * @param int                  $grade     10, 11 or 12; 0 leaves the lesson without a grade.
     * @param string               $topic     Topic name; '' leaves the lesson without a topic.
     * @param array<int, array>    $questions Quiz questions as {text, options[4], correct}.
     */
    public static function save(int $lessonId, array $meta, int $grade, string $topic, array $questions): void
    {
        foreach ($meta as $key => $value) {
            update_post_meta($lessonId, $key, $value);
        }
        foreach (self::REMOVED_KEYS as $key) {
            delete_post_meta($lessonId, $key);
        }
        // Never reset the view counter when a lesson is saved again.
        add_post_meta($lessonId, 'views', 0, true);

        wp_set_object_terms($lessonId, $grade ? [(string) $grade] : [], 'grade');
        wp_set_object_terms($lessonId, $topic !== '' ? [$topic] : [], 'topic');

        $materials = [];
        if (($meta['youtube_id_ru'] ?? '') !== '' || ($meta['youtube_id_ky'] ?? '') !== '') {
            $materials[] = 'Video';
        }

        if ($questions) {
            $quizId = self::saveQuiz($lessonId, $questions);
            update_post_meta($lessonId, 'quiz_id', $quizId);
            $materials[] = 'Quiz';
        } else {
            delete_post_meta($lessonId, 'quiz_id');
        }

        foreach ($meta['materials'] ?? [] as $item) {
            $materials[] = ucfirst($item['type']);
        }
        wp_set_object_terms($lessonId, array_values(array_unique($materials)), 'material');
    }

    public static function deleteQuiz(int $lessonId): void
    {
        $quizId = (int) get_post_meta($lessonId, 'quiz_id', true);
        if ($quizId && get_post_type($quizId) === 'quiz') {
            wp_delete_post($quizId, true);
        }
    }

    private static function saveQuiz(int $lessonId, array $questions): int
    {
        $lesson = get_post($lessonId);
        $slug   = ($lesson->post_name ?: 'lesson-' . $lessonId) . '-quiz';

        $post = [
            'post_type'   => 'quiz',
            'post_name'   => $slug,
            /* translators: %s: lesson title */
            'post_title'  => sprintf(__('Quiz: %s', 'chemlab'), $lesson->post_title),
            'post_status' => 'publish',
        ];

        $quizId = (int) get_post_meta($lessonId, 'quiz_id', true);
        if ($quizId && get_post_type($quizId) === 'quiz') {
            $post['ID'] = $quizId;
        }

        $id = wp_insert_post(wp_slash($post), true);
        if (is_wp_error($id)) {
            throw new RuntimeException($id->get_error_message());
        }

        update_post_meta($id, 'questions', $questions);
        update_post_meta($id, 'lesson_id', $lessonId);

        return $id;
    }
}
