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
     * @return array{score_percent: int, correct: int, total: int, created_at: string, retake_allowed: bool}|null
     */
    public static function find(int $userId, int $quizId): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            'SELECT score_percent, correct, total, created_at, retake_allowed FROM ' . self::table() . ' WHERE user_id = %d AND quiz_id = %d',
            $userId,
            $quizId
        ), ARRAY_A);

        return $row ? [
            'score_percent'  => (int) $row['score_percent'],
            'correct'        => (int) $row['correct'],
            'total'          => (int) $row['total'],
            'created_at'     => (string) $row['created_at'],
            'retake_allowed' => (bool) $row['retake_allowed'],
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
            'SELECT quiz_id, score_percent, correct, total, created_at, retake_allowed FROM ' . self::table() . ' WHERE user_id = %d ORDER BY created_at DESC, id DESC',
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
                'created_at'     => (string) $row['created_at'],
                'retake_allowed' => (bool) $row['retake_allowed'],
            ];
        }

        return $results;
    }

    /**
     * Saves the attempt when it counts: the user's first one for this quiz, or the next one
     * after a teacher allowed a retake (it replaces the saved result and uses up the permission).
     * Any other attempt is practice and changes nothing.
     *
     * @param array{correct: int, total: int, score_percent: int} $grade
     * @param array<int, int> $answers
     * @return string 'first', 'retake', or '' when nothing was saved.
     */
    public static function save(int $userId, int $quizId, array $grade, array $answers): string
    {
        global $wpdb;
        $now  = current_time('mysql', true);
        $json = (string) wp_json_encode(array_values($answers));

        // INSERT IGNORE + UNIQUE (user_id, quiz_id): two quick submissions can't both be saved.
        $inserted = $wpdb->query($wpdb->prepare(
            'INSERT IGNORE INTO ' . self::table() . ' (user_id, quiz_id, group_id, score_percent, correct, total, answers, created_at) VALUES (%d, %d, NULL, %d, %d, %d, %s, %s)',
            $userId,
            $quizId,
            $grade['score_percent'],
            $grade['correct'],
            $grade['total'],
            $json,
            $now
        ));
        if ($inserted === 1) {
            return 'first';
        }

        // One statement, conditional on the permission: two quick retakes can't both replace it.
        $replaced = $wpdb->query($wpdb->prepare(
            'UPDATE ' . self::table() . ' SET score_percent = %d, correct = %d, total = %d, answers = %s, created_at = %s, retake_allowed = 0 WHERE user_id = %d AND quiz_id = %d AND retake_allowed = 1',
            $grade['score_percent'],
            $grade['correct'],
            $grade['total'],
            $json,
            $now,
            $userId,
            $quizId
        ));

        return $replaced === 1 ? 'retake' : '';
    }

    /**
     * Lets the student's next attempt replace the saved result (or takes that back).
     *
     * @return bool False when the student has no saved attempt at this quiz.
     */
    public static function allowRetake(int $userId, int $quizId, bool $allow): bool
    {
        global $wpdb;
        if (self::find($userId, $quizId) === null) {
            return false;
        }
        $wpdb->update(self::table(), ['retake_allowed' => $allow ? 1 : 0], ['user_id' => $userId, 'quiz_id' => $quizId], ['%d'], ['%d', '%d']);

        return true;
    }
}
