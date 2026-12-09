<?php

declare(strict_types=1);

namespace ChemLab\Groups;

/**
 * Teachers' private comments on a student's quiz (table chemlab_quiz_comments). One comment
 * per teacher, student and quiz; only that student (and the teacher who wrote it) sees it.
 * Permission checks happen in GroupsController.
 */
final class Comments
{
    public const MAX_LENGTH = 1000;

    private static function table(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'chemlab_quiz_comments';
    }

    /**
     * Saves the teacher's comment; an empty comment deletes it.
     */
    public static function set(int $teacherId, int $studentId, int $quizId, string $comment): void
    {
        global $wpdb;
        if ($comment === '') {
            $wpdb->delete(self::table(), ['teacher_id' => $teacherId, 'student_id' => $studentId, 'quiz_id' => $quizId], ['%d', '%d', '%d']);
            return;
        }
        $wpdb->query($wpdb->prepare(
            'INSERT INTO ' . self::table() . ' (quiz_id, student_id, teacher_id, comment, updated_at) VALUES (%d, %d, %d, %s, %s)'
            . ' ON DUPLICATE KEY UPDATE comment = VALUES(comment), updated_at = VALUES(updated_at)',
            $quizId,
            $studentId,
            $teacherId,
            $comment,
            current_time('mysql', true)
        ));
    }

    /**
     * The teacher's own comments to one student, by quiz ID.
     *
     * @return array<int, string>
     */
    public static function byTeacher(int $teacherId, int $studentId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT quiz_id, comment FROM ' . self::table() . ' WHERE teacher_id = %d AND student_id = %d',
            $teacherId,
            $studentId
        ), ARRAY_A);

        return array_column($rows ?: [], 'comment', 'quiz_id');
    }

    /**
     * All comments a student received, by quiz ID, each with the teacher's name.
     *
     * @return array<int, array<int, array{teacher: string, comment: string, updated_at: string}>>
     */
    public static function forStudent(int $studentId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT quiz_id, teacher_id, comment, updated_at FROM ' . self::table() . ' WHERE student_id = %d ORDER BY updated_at',
            $studentId
        ), ARRAY_A);

        $comments = [];
        foreach ($rows ?: [] as $row) {
            $teacher = get_userdata((int) $row['teacher_id']);
            $comments[(int) $row['quiz_id']][] = [
                'teacher'    => $teacher ? $teacher->display_name : '',
                'comment'    => (string) $row['comment'],
                'updated_at' => (string) $row['updated_at'],
            ];
        }

        return $comments;
    }
}
