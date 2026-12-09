<?php

declare(strict_types=1);

namespace ChemLab\Groups;

use ChemLab\Quiz\Quiz;
use RuntimeException;

/**
 * Teachers' groups (PLAN.md section 4): the group, its members and its lessons.
 * Permission checks happen in the callers (GroupsController, Join); this class only
 * keeps the data consistent.
 */
final class Groups
{
    public const STATUSES = ['pending', 'approved', 'declined'];

    // No 0/O or 1/I/L, so a code read aloud or copied by hand can't be mistaken.
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private static function table(string $name): string
    {
        global $wpdb;

        return $wpdb->prefix . 'chemlab_' . $name;
    }

    private static function now(): string
    {
        return current_time('mysql', true);
    }

    // ------------------------------------------------------------------ groups

    public static function create(int $teacherId, string $name): array
    {
        global $wpdb;
        $wpdb->insert(self::table('groups'), [
            'teacher_id'    => $teacherId,
            'name'          => $name,
            'invite_code'   => self::newCode(),
            'invite_active' => 1,
            'created_at'    => self::now(),
        ], ['%d', '%s', '%s', '%d', '%s']);

        return self::find((int) $wpdb->insert_id);
    }

    public static function find(int $groupId): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table('groups') . ' WHERE id = %d', $groupId), ARRAY_A);

        return $row ? self::shape($row) : null;
    }

    public static function findByCode(string $code): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table('groups') . ' WHERE invite_code = %s', strtoupper($code)), ARRAY_A);

        return $row ? self::shape($row) : null;
    }

    public static function forTeacher(int $teacherId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table('groups') . ' WHERE teacher_id = %d ORDER BY created_at DESC', $teacherId), ARRAY_A);

        return array_map([self::class, 'shape'], $rows ?: []);
    }

    /**
     * @param array{name?: string, invite_active?: bool} $fields
     */
    public static function update(int $groupId, array $fields): array
    {
        global $wpdb;
        $data = [];
        if (isset($fields['name'])) {
            $data['name'] = $fields['name'];
        }
        if (isset($fields['invite_active'])) {
            $data['invite_active'] = $fields['invite_active'] ? 1 : 0;
        }
        if ($data) {
            $wpdb->update(self::table('groups'), $data, ['id' => $groupId]);
        }

        return self::find($groupId);
    }

    /**
     * A new invite code makes the old link stop working (e.g. after it was shared too widely).
     */
    public static function regenerateCode(int $groupId): array
    {
        global $wpdb;
        $wpdb->update(self::table('groups'), ['invite_code' => self::newCode()], ['id' => $groupId]);

        return self::find($groupId);
    }

    /**
     * Codes look like 7KQ2-XM.
     */
    private static function newCode(): string
    {
        global $wpdb;
        do {
            $chars = '';
            for ($i = 0; $i < 6; $i++) {
                $chars .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
            $code   = substr($chars, 0, 4) . '-' . substr($chars, 4);
            $exists = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::table('groups') . ' WHERE invite_code = %s', $code));
        } while ($exists);

        return $code;
    }

    private static function shape(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'teacher_id'    => (int) $row['teacher_id'],
            'name'          => (string) $row['name'],
            'invite_code'   => (string) $row['invite_code'],
            'invite_active' => (bool) $row['invite_active'],
            'invite_url'    => Join::url((string) $row['invite_code']),
            'created_at'    => (string) $row['created_at'],
        ];
    }

    // ------------------------------------------------------------------ members

    public static function status(int $groupId, int $userId): ?string
    {
        global $wpdb;
        $status = $wpdb->get_var($wpdb->prepare('SELECT status FROM ' . self::table('group_members') . ' WHERE group_id = %d AND user_id = %d', $groupId, $userId));

        return $status !== null ? (string) $status : null;
    }

    /**
     * Sends a join request. An approved or pending member stays as they are;
     * a declined one may ask again.
     *
     * @return string The member's status after the request.
     */
    public static function requestJoin(int $groupId, int $userId): string
    {
        global $wpdb;
        $status = self::status($groupId, $userId);
        if ($status === null) {
            $wpdb->insert(self::table('group_members'), [
                'group_id'     => $groupId,
                'user_id'      => $userId,
                'status'       => 'pending',
                'requested_at' => self::now(),
            ], ['%d', '%d', '%s', '%s']);
            return 'pending';
        }
        if ($status === 'declined') {
            $wpdb->update(self::table('group_members'), ['status' => 'pending', 'requested_at' => self::now(), 'decided_at' => null], ['group_id' => $groupId, 'user_id' => $userId]);
            return 'pending';
        }

        return $status;
    }

    public static function decide(int $groupId, int $userId, string $status): void
    {
        global $wpdb;
        if (! in_array($status, ['approved', 'declined'], true) || self::status($groupId, $userId) === null) {
            throw new RuntimeException(__('There is no request from this student.', 'chemlab'));
        }
        $wpdb->update(self::table('group_members'), ['status' => $status, 'decided_at' => self::now()], ['group_id' => $groupId, 'user_id' => $userId]);
    }

    public static function removeMember(int $groupId, int $userId): bool
    {
        global $wpdb;

        return (bool) $wpdb->delete(self::table('group_members'), ['group_id' => $groupId, 'user_id' => $userId], ['%d', '%d']);
    }

    /**
     * @return array<int, array{user_id: int, name: string, email: string, grade: int, status: string, requested_at: string}>
     */
    public static function members(int $groupId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT user_id, status, requested_at FROM ' . self::table('group_members') . ' WHERE group_id = %d ORDER BY status, requested_at', $groupId), ARRAY_A);

        $members = [];
        foreach ($rows ?: [] as $row) {
            $user = get_userdata((int) $row['user_id']);
            if (! $user) {
                continue;
            }
            $members[] = [
                'user_id'      => (int) $row['user_id'],
                'name'         => $user->display_name,
                'email'        => $user->user_email,
                'grade'        => (int) get_user_meta($user->ID, 'grade', true),
                'status'       => (string) $row['status'],
                'requested_at' => (string) $row['requested_at'],
            ];
        }

        return $members;
    }

    /**
     * Groups a student asked to join, with the request's status.
     */
    public static function forStudent(int $userId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT g.id, g.name, g.teacher_id, m.status, m.requested_at FROM ' . self::table('group_members') . ' m JOIN ' . self::table('groups') . ' g ON g.id = m.group_id WHERE m.user_id = %d ORDER BY m.requested_at DESC',
            $userId
        ), ARRAY_A);

        return array_map(static function (array $row): array {
            $teacher = get_userdata((int) $row['teacher_id']);
            return [
                'id'           => (int) $row['id'],
                'name'         => (string) $row['name'],
                'teacher'      => $teacher ? $teacher->display_name : '',
                'status'       => (string) $row['status'],
                'requested_at' => (string) $row['requested_at'],
                'lessons'      => $row['status'] === 'approved' ? self::items((int) $row['id']) : [],
            ];
        }, $rows ?: []);
    }

    // ------------------------------------------------------------------ lessons in a group

    /**
     * Adds an existing, published lesson to the group (teachers can't create lessons).
     */
    public static function addItem(int $groupId, int $lessonId, int $addedBy): array
    {
        global $wpdb;
        if (get_post_type($lessonId) !== 'lesson' || get_post_status($lessonId) !== 'publish') {
            throw new RuntimeException(__('Only published lessons can be added to a group.', 'chemlab'));
        }
        $position = (int) $wpdb->get_var($wpdb->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM ' . self::table('group_items') . ' WHERE group_id = %d', $groupId));
        $added    = $wpdb->query($wpdb->prepare(
            'INSERT IGNORE INTO ' . self::table('group_items') . ' (group_id, lesson_id, added_by, position, added_at) VALUES (%d, %d, %d, %d, %s)',
            $groupId,
            $lessonId,
            $addedBy,
            $position,
            self::now()
        ));
        if ($added !== 1) {
            throw new RuntimeException(__('This lesson is already in the group.', 'chemlab'));
        }

        return self::items($groupId);
    }

    public static function removeItem(int $groupId, int $itemId): bool
    {
        global $wpdb;

        return (bool) $wpdb->delete(self::table('group_items'), ['id' => $itemId, 'group_id' => $groupId], ['%d', '%d']);
    }

    /**
     * @return array<int, array{id: int, lesson_id: int, title: string, url: string, quiz_id: int, position: int}>
     */
    public static function items(int $groupId): array
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, lesson_id, position FROM ' . self::table('group_items') . ' WHERE group_id = %d ORDER BY position', $groupId), ARRAY_A);

        $items = [];
        foreach ($rows ?: [] as $row) {
            $lessonId = (int) $row['lesson_id'];
            if (get_post_status($lessonId) !== 'publish') {
                continue; // A lesson the admin unpublished or deleted disappears from the group.
            }
            $items[] = [
                'id'        => (int) $row['id'],
                'lesson_id' => $lessonId,
                'title'     => get_the_title($lessonId),
                'url'       => (string) get_permalink($lessonId),
                'quiz_id'   => Quiz::forLesson($lessonId),
                'position'  => (int) $row['position'],
            ];
        }

        return $items;
    }

    // ------------------------------------------------------------------ results

    /**
     * Each approved student's saved (first-attempt) score for every quiz in the group,
     * their average over the quizzes they took, and the list of those quizzes (newest first).
     * Only the group's lessons count: a teacher doesn't see what a student did elsewhere.
     */
    public static function results(int $groupId): array
    {
        global $wpdb;
        $items   = array_values(array_filter(self::items($groupId), static fn (array $i): bool => $i['quiz_id'] > 0));
        $quizIds = array_column($items, 'quiz_id');
        $members = array_values(array_filter(self::members($groupId), static fn (array $m): bool => $m['status'] === 'approved'));

        $scores  = [];
        $quizzes = [];
        if ($quizIds && $members) {
            $userIds = array_column($members, 'user_id');
            $rows    = $wpdb->get_results($wpdb->prepare(
                'SELECT user_id, quiz_id, score_percent, correct, total, created_at, retake_allowed FROM ' . self::table('quiz_attempts')
                . ' WHERE quiz_id IN (' . implode(',', array_fill(0, count($quizIds), '%d')) . ')'
                . ' AND user_id IN (' . implode(',', array_fill(0, count($userIds), '%d')) . ')'
                . ' ORDER BY created_at DESC, id DESC',
                ...$quizIds,
                ...$userIds
            ), ARRAY_A);
            $byQuiz    = array_column($items, null, 'quiz_id');
            $teacherId = (int) (self::find($groupId)['teacher_id'] ?? 0);
            $comments  = [];
            foreach ($rows ?: [] as $row) {
                $user   = (int) $row['user_id'];
                $quizId = (int) $row['quiz_id'];
                $item   = $byQuiz[$quizId];
                $comments[$user] ??= Comments::byTeacher($teacherId, $user);
                $scores[$user][$quizId] = (int) $row['score_percent'];
                $quizzes[$user][] = [
                    'quiz_id'        => $quizId,
                    'lesson_id'      => $item['lesson_id'],
                    'title'          => $item['title'],
                    'url'            => $item['url'],
                    'score_percent'  => (int) $row['score_percent'],
                    'correct'        => (int) $row['correct'],
                    'total'          => (int) $row['total'],
                    'date'           => (string) $row['created_at'],
                    'retake_allowed' => (bool) $row['retake_allowed'],
                    'comment'        => (string) ($comments[$user][$quizId] ?? ''),
                ];
            }
        }

        $students = [];
        foreach ($members as $member) {
            $byLesson = [];
            foreach ($items as $item) {
                $byLesson[$item['lesson_id']] = $scores[$member['user_id']][$item['quiz_id']] ?? null;
            }
            $taken      = array_filter($byLesson, static fn ($s): bool => $s !== null);
            $students[] = [
                'user_id' => $member['user_id'],
                'name'    => $member['name'],
                'scores'  => $byLesson,
                'taken'   => count($taken),
                'average' => $taken ? (int) round(array_sum($taken) / count($taken)) : null,
                'quizzes' => $quizzes[$member['user_id']] ?? [],
            ];
        }

        return [
            'lessons'  => array_map(static fn (array $i): array => ['lesson_id' => $i['lesson_id'], 'title' => $i['title']], $items),
            'students' => $students,
        ];
    }
}
