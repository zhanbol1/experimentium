<?php

declare(strict_types=1);

namespace ChemLab\Content;

use RuntimeException;
use TypeError;

/**
 * Imports demo lessons and their quizzes from content/lessons/*.json.
 *
 * Lessons are matched by slug, quizzes by "{slug}-quiz", so running the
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
        if (empty($data[self::LANG]['title'])) {
            throw new RuntimeException('"' . self::LANG . '.title" is missing');
        }

        return $data;
    }

    private function importLesson(array $data): void
    {
        $text = $data[self::LANG];

        // Validate everything before writing, so a bad file never leaves a half-imported lesson.
        $questions = $this->cleanQuiz($data['quiz'] ?? []);
        $meta = [
            'element_symbol' => sanitize_text_field($data['element']['symbol'] ?? ''),
            'element_number' => absint($data['element']['number'] ?? 0),
            'youtube_id_ru'  => $this->youtubeId($data['video']['ru'] ?? null),
            'youtube_id_ky'  => $this->youtubeId($data['video']['ky'] ?? null),
            'video_credit'   => [
                'channel' => sanitize_text_field($data['video']['credit']['channel'] ?? ''),
                'url'     => esc_url_raw($data['video']['credit']['url'] ?? ''),
            ],
            'goal'         => sanitize_textarea_field($text['goal'] ?? ''),
            'reagents'     => array_map('sanitize_text_field', $text['reagents'] ?? []),
            'procedure'    => array_map('sanitize_textarea_field', $text['procedure'] ?? []),
            'observations' => array_map([$this, 'observation'], $text['observations'] ?? []),
            'safety'       => sanitize_textarea_field($text['safety'] ?? ''),
            'materials'    => array_map([$this, 'material'], $data['materials'] ?? []),
        ];
        $grade = absint($data['grade'] ?? 0);
        if (! in_array($grade, [9, 10, 11], true)) {
            throw new RuntimeException('"grade" must be 9, 10 or 11');
        }
        $topic = sanitize_text_field($data['topic'] ?? '');
        if ($topic === '') {
            throw new RuntimeException('"topic" is missing');
        }

        $title    = sanitize_text_field($text['title']);
        $lessonId = $this->upsert('lesson', $data['slug'], $title);

        foreach ($meta as $key => $value) {
            update_post_meta($lessonId, $key, $value);
        }
        // Never reset the view counter on re-import.
        add_post_meta($lessonId, 'views', 0, true);

        wp_set_object_terms($lessonId, (string) $grade, 'grade');
        wp_set_object_terms($lessonId, $topic, 'topic');

        $materials = [];
        if ($meta['youtube_id_ru'] !== '' || $meta['youtube_id_ky'] !== '') {
            $materials[] = 'Video';
        }

        if ($questions) {
            /* translators: %s: lesson title */
            $quizId = $this->upsert('quiz', $data['slug'] . '-quiz', sprintf(__('Quiz: %s', 'chemlab'), $title));
            update_post_meta($quizId, 'questions', $questions);
            update_post_meta($quizId, 'lesson_id', $lessonId);
            update_post_meta($lessonId, 'quiz_id', $quizId);
            $materials[] = 'Quiz';
        } else {
            delete_post_meta($lessonId, 'quiz_id');
        }

        foreach ($meta['materials'] as $item) {
            $materials[] = ucfirst($item['type']);
        }
        wp_set_object_terms($lessonId, array_values(array_unique($materials)), 'material');
    }

    private function cleanQuiz(array $questions): array
    {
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

    private function youtubeId(?string $id): string
    {
        if ($id === null || $id === '') {
            return '';
        }
        if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            throw new RuntimeException("\"$id\" is not a YouTube video ID (11 characters, not a full link)");
        }

        return $id;
    }

    private function observation(array $o): array
    {
        return [
            'title'    => sanitize_text_field($o['title'] ?? ''),
            'equation' => sanitize_text_field($o['equation'] ?? ''),
            'note'     => sanitize_text_field($o['note'] ?? ''),
            'color'    => sanitize_key($o['color'] ?? ''),
        ];
    }

    private function material(array $m): array
    {
        $type = sanitize_key($m['type'] ?? '');
        if (! in_array($type, ['presentation', 'document', 'simulator', 'model'], true)) {
            throw new RuntimeException("material type \"$type\" must be presentation, document, simulator or model");
        }

        return [
            'type'  => $type,
            'title' => sanitize_text_field($m['title'] ?? ''),
            'url'   => esc_url_raw($m['url'] ?? ''),
        ];
    }
}
