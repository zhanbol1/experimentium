<?php

declare(strict_types=1);

namespace ChemLab\Content;

use RuntimeException;
use TypeError;

/**
 * Imports demo lessons and their quizzes from content/lessons/*.json.
 *
 * Lessons are matched by slug and keep their quiz, so running the
 * import again updates existing posts instead of creating duplicates.
 * File format: content/README.md.
 */
final class Importer
{
    private const LANG = 'en';

    /**
     * @return array{created: string[], updated: string[], errors: string[]}
     */
    public function run(): array
    {
        $report = ['created' => [], 'updated' => [], 'errors' => []];
        $files  = glob(CHEMLAB_CORE_DIR . 'content/lessons/*.json') ?: [];

        foreach ($files as $file) {
            $name = basename($file);
            try {
                $data   = $this->read($file);
                $exists = $this->find('lesson', $data['slug']) !== null;
                $this->importLesson($data);
                $report[$exists ? 'updated' : 'created'][] = $name;
            } catch (RuntimeException | TypeError $e) {
                // TypeError: a field has the wrong JSON type (e.g. a string where a list is expected).
                $report['errors'][] = $name . ': ' . $e->getMessage();
            }
        }

        return $report;
    }

    private function read(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data)) {
            throw new RuntimeException('invalid JSON (' . json_last_error_msg() . ')');
        }
        if (empty($data['slug']) || sanitize_title($data['slug']) !== $data['slug']) {
            throw new RuntimeException('"slug" is missing or is not a valid slug');
        }
        return $data;
    }

    private function importLesson(array $data): void
    {
        // Validate everything before writing, so a bad file never leaves a half-imported lesson.
        // (Attached files are the exception: they are added to the media library while checking.)
        $questions = $this->cleanQuiz($data['quiz'] ?? []);
        $ru        = LessonData::youtubeId($data['video']['ru'] ?? null);
        $ky        = LessonData::youtubeId($data['video']['ky'] ?? null);
        $credit    = [
            'channel' => sanitize_text_field($data['video']['credit']['channel'] ?? ''),
            'url'     => esc_url_raw($data['video']['credit']['url'] ?? ''),
        ];
        if ($credit['channel'] === '') {
            $credit = LessonData::videoCredit($ru !== '' ? $ru : $ky);
        }
        $meta = [
            'youtube_id_ru'  => $ru,
            'youtube_id_ky'  => $ky,
            'video_credit'   => $credit,
            'materials'      => array_map(fn (array $m): array => LessonData::material($this->withAttachment($m)), $data['materials'] ?? []),
        ];
        $grade = absint($data['grade'] ?? 0);
        if (! in_array($grade, LessonData::GRADES, true)) {
            throw new RuntimeException('"grade" must be 10, 11 or 12');
        }
        $topic = sanitize_text_field($data['topic'] ?? '');
        if ($topic === '') {
            throw new RuntimeException('"topic" is missing');
        }

        // The topic is also the lesson's name.
        $lessonId = $this->upsert('lesson', $data['slug'], $topic);
        LessonStore::save($lessonId, $meta, $grade, $topic, $questions);
    }

    /**
     * A material with "file": "files/{slug}/name.pptx" is added to the media library
     * (once: the same file is reused on the next import) and gets its attachment_id.
     */
    private function withAttachment(array $m): array
    {
        if (empty($m['file'])) {
            return $m;
        }

        $base = realpath(CHEMLAB_CORE_DIR . 'content/lessons');
        $path = realpath(CHEMLAB_CORE_DIR . 'content/lessons/' . $m['file']);
        if ($path === false || $base === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('file "' . $m['file'] . '" was not found in content/lessons/files/');
        }

        $source   = $m['file'] . ':' . sha1_file($path);
        $existing = get_posts([
            'post_type'   => 'attachment',
            'post_status' => 'inherit',
            'meta_key'    => '_chemlab_source',
            'meta_value'  => $source,
            'numberposts' => 1,
            'fields'      => 'ids',
        ]);

        if ($existing) {
            $m['attachment_id'] = (int) $existing[0];
            return $m;
        }

        $upload = wp_upload_bits(wp_basename($path), null, (string) file_get_contents($path));
        if (! empty($upload['error'])) {
            throw new RuntimeException('file "' . $m['file'] . '": ' . $upload['error']);
        }
        $type = wp_check_filetype($upload['file']);
        $id   = wp_insert_attachment([
            'post_title'     => sanitize_text_field($m['title'] ?? pathinfo($path, PATHINFO_FILENAME)),
            'post_mime_type' => $type['type'] ?: 'application/octet-stream',
            'post_status'    => 'inherit',
        ], $upload['file'], 0, true);
        if (is_wp_error($id)) {
            throw new RuntimeException($id->get_error_message());
        }
        update_post_meta($id, '_chemlab_source', $source);

        $m['attachment_id'] = $id;
        return $m;
    }

    private function cleanQuiz(array $questions): array
    {
        if (count($questions) > LessonData::MAX_QUESTIONS) {
            throw new RuntimeException('a quiz can have at most ' . LessonData::MAX_QUESTIONS . ' questions');
        }
        $clean = [];
        foreach (array_values($questions) as $i => $q) {
            $n       = $i + 1;
            $options = $q['options'] ?? [];
            $correct = $q['correct'] ?? null;

            if (empty($q[self::LANG])) {
                throw new RuntimeException("quiz question $n has no \"" . self::LANG . '" text');
            }
            if (! is_array($options) || count($options) !== 4) {
                throw new RuntimeException("quiz question $n must have exactly 4 options");
            }
            if (! is_int($correct) || $correct < 0 || $correct > 3) {
                throw new RuntimeException("quiz question $n: \"correct\" must be 0, 1, 2 or 3");
            }

            $clean[] = [
                'text'    => sanitize_text_field($q[self::LANG]),
                'options' => array_map('sanitize_text_field', $options),
                'correct' => $correct,
            ];
        }

        return $clean;
    }

    private function upsert(string $postType, string $slug, string $title): int
    {
        $post = [
            'post_type'   => $postType,
            'post_name'   => $slug,
            'post_title'  => $title,
            'post_status' => 'publish',
        ];

        $existing = $this->find($postType, $slug);
        if ($existing !== null) {
            $post['ID'] = $existing;
        }

        $id = wp_insert_post(wp_slash($post), true);
        if (is_wp_error($id)) {
            throw new RuntimeException($id->get_error_message());
        }

        return $id;
    }

    private function find(string $postType, string $slug): ?int
    {
        $ids = get_posts([
            'post_type'        => $postType,
            'name'             => $slug,
            'post_status'      => 'any',
            'numberposts'      => 1,
            'fields'           => 'ids',
            'suppress_filters' => true,
        ]);

        return $ids ? (int) $ids[0] : null;
    }
}
