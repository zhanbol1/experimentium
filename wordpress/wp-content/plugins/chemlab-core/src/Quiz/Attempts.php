<?php

declare(strict_types=1);

namespace ChemLab\Quiz;

use ChemLab\Groups\Groups;

/**
 * Saved quiz results (table chemlab_quiz_attempts). Only a user's first attempt at a quiz
 * is stored; later attempts are graded and shown but never change the saved score.
 */
final class Attempts
{
    private static function table(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'chemlab_quiz_attempts';
    }

    /**
     * @return array{score_percent: int, correct: int, total: int, created_at: string}|null
     */
    public static function find(int $userId, int $quizId): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            'SELECT score_percent, correct, total, created_at FROM ' . self::table() . ' WHERE user_id = %d AND quiz_id = %d',
            $userId,
            $quizId
        ), ARRAY_A);

        return $row ? [
            'score_percent' => (int) $row['score_percent'],
            'correct'       => (int) $row['correct'],
            'total'         => (int) $row['total'],
            'created_at'    => (string) $row['created_at'],
        ] : null;
    }

    /**
     * A user's saved results, newest first, for the student dashboard and GET /me/results.
     * "groups" names the user's approved groups that include the lesson; an empty list means
     * the quiz was taken from the shared library. Lessons that were deleted or unpublished
     * are left out.
     *
     * @return array<int, array{quiz_id: int, lesson_id: int, title: string, url: string, groups: string[], score_percent: int, correct: int, total: int, created_at: string}>
     */
    public static function forUser(int $userId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT quiz_id, score_percent, correct, total, created_at FROM ' . self::table() . ' WHERE user_id = %d ORDER BY created_at DESC, id DESC',
            $userId
        ), ARRAY_A);
        if (! $rows) {
            return [];
        }

        $groupsByLesson = [];
        foreach (Groups::forStudent($userId) as $group) {
            foreach ($group['lessons'] as $lesson) {
                $groupsByLesson[$lesson['lesson_id']][] = $group['name'];
            }
        }

        $results = [];
        foreach ($rows as $row) {
            $quizId   = (int) $row['quiz_id'];
            $lessonId = (int) get_post_meta($quizId, 'lesson_id', true);
            if (! $lessonId || get_post_status($lessonId) !== 'publish') {
                continue;
            }
            $results[] = [
                'quiz_id'       => $quizId,
                'lesson_id'     => $lessonId,
                'title'         => get_the_title($lessonId),
                'url'           => (string) get_permalink($lessonId),
                'groups'        => $groupsByLesson[$lessonId] ?? [],
                'score_percent' => (int) $row['score_percent'],
                'correct'       => (int) $row['correct'],
                'total'         => (int) $row['total'],
                'created_at'    => (string) $row['created_at'],
            ];
        }

        return $results;
    }

    /**
     * Stores the attempt if it is the user's first for this quiz.
     *
     * @param array{correct: int, total: int, score_percent: int} $grade
     * @param array<int, int> $answers
     * @return bool True when this attempt was saved, false when an earlier one already exists.
     */
    public static function saveFirst(int $userId, int $quizId, array $grade, array $answers): bool
    {
        global $wpdb;

        // INSERT IGNORE + UNIQUE (user_id, quiz_id): two quick submissions can't both be saved.
        $inserted = $wpdb->query($wpdb->prepare(
            'INSERT IGNORE INTO ' . self::table() . ' (user_id, quiz_id, group_id, score_percent, correct, total, answers, created_at) VALUES (%d, %d, NULL, %d, %d, %d, %s, %s)',
            $userId,
            $quizId,
            $grade['score_percent'],
            $grade['correct'],
            $grade['total'],
            wp_json_encode(array_values($answers)),
            current_time('mysql', true)
        ));

        return $inserted === 1;
    }
}
