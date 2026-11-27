<?php

declare(strict_types=1);

namespace ChemLab\Content;

use RuntimeException;
use WP_Post;

/**
 * "Export to JSON": writes a published lesson to content/lessons/{slug}.json, in the
 * format the Importer reads, so it can be committed and imported by the rest of the team.
 * Attached files are copied to content/lessons/files/{slug}/.
 */
final class LessonExport
{
    private const ACTION   = 'chemlab_export_lesson';
    private const MAX_FILE = 25 * MB_IN_BYTES; // Keep the Git repository small.

    public static function register(): void
    {
        add_action('add_meta_boxes_lesson', static function (): void {
            add_meta_box('chemlab-export', __('Share with the team', 'chemlab'), [self::class, 'renderBox'], 'lesson', 'side', 'default');
        });
        add_filter('post_row_actions', [self::class, 'rowAction'], 10, 2);
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
        add_action('admin_notices', [self::class, 'notice']);
    }

    public static function dir(): string
    {
        return CHEMLAB_CORE_DIR . 'content/lessons/';
    }

    public static function renderBox(WP_Post $post): void
    {
        if ($post->post_status !== 'publish') {
            echo '<p>' . esc_html__('Publish the lesson first. Then you can export it to a JSON file and commit it, so the team can import it.', 'chemlab') . '</p>';
            return;
        }
        $problems = LessonEditor::storedProblems($post->ID);
        $file     = 'content/lessons/' . $post->post_name . '.json';
        ?>
        <p><?php esc_html_e('Writes this lesson to a JSON file in the repository. Commit it and open a pull request, so teammates get it with Tools → ChemLab import.', 'chemlab'); ?></p>
        <p><code><?php echo esc_html($file); ?></code>
            <?php if (is_file(self::dir() . $post->post_name . '.json')) : ?>
                <br><em><?php esc_html_e('The file exists and will be updated; its RU/KY translations are kept.', 'chemlab'); ?></em>
            <?php endif; ?>
        </p>
        <?php if (! preg_match('/^[a-z0-9-]+$/', $post->post_name)) : ?>
            <p><strong><?php esc_html_e('The address still has non-latin letters. Click Update once and it is converted to latin automatically.', 'chemlab'); ?></strong></p>
        <?php elseif ($problems) : ?>
            <p><strong><?php esc_html_e('Complete the lesson before exporting:', 'chemlab'); ?></strong></p>
            <ul class="ul-disc"><?php foreach ($problems as $line) : ?><li><?php echo esc_html($line); ?></li><?php endforeach; ?></ul>
        <?php else : ?>
            <p><a class="button button-primary" href="<?php echo esc_url(self::url($post->ID)); ?>"><?php esc_html_e('Export to JSON', 'chemlab'); ?></a></p>
        <?php endif; ?>
        <p class="description"><?php esc_html_e('Don\'t change the slug after teammates imported the lesson: their sites would get it twice. Save changes before exporting.', 'chemlab'); ?></p>
        <?php
    }

    public static function rowAction(array $actions, WP_Post $post): array
    {
        if ($post->post_type === 'lesson' && $post->post_status === 'publish' && current_user_can('edit_post', $post->ID)) {
            $actions['chemlab_export'] = '<a href="' . esc_url(self::url($post->ID)) . '">' . esc_html__('Export to JSON', 'chemlab') . '</a>';
        }

        return $actions;
    }

    public static function handle(): void
    {
        $postId = absint($_GET['post'] ?? 0);
        if (! $postId || ! current_user_can('edit_post', $postId)) {
            wp_die(esc_html__('You are not allowed to export this lesson.', 'chemlab'), 403);
        }
        check_admin_referer(self::ACTION . '_' . $postId);

        try {
            $result = self::export($postId);
            $notice = ['type' => 'success', 'lines' => $result];
        } catch (RuntimeException $e) {
            $notice = ['type' => 'error', 'lines' => [$e->getMessage()]];
        }
        set_transient('chemlab_export_notice_' . get_current_user_id(), $notice, MINUTE_IN_SECONDS);

        wp_safe_redirect(wp_get_referer() ?: admin_url('post.php?post=' . $postId . '&action=edit'));
        exit;
    }

    /**
     * @return string[] Lines for the success message.
     */
    public static function export(int $postId): array
    {
        $post = get_post($postId);
        if (! $post instanceof WP_Post || $post->post_type !== 'lesson' || $post->post_status !== 'publish') {
            throw new RuntimeException(__('Only published lessons can be exported.', 'chemlab'));
        }
        $problems = LessonEditor::storedProblems($postId);
        if ($problems) {
            throw new RuntimeException(__('Complete the lesson before exporting: ', 'chemlab') . implode('; ', $problems));
        }
        $slug = $post->post_name;
        if (! preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new RuntimeException(__('The lesson address (slug) must use only latin letters, digits and hyphens, because it becomes the file name. Click Update on the lesson once: Russian and Kyrgyz letters are converted to latin automatically.', 'chemlab'));
        }

        $m     = static fn (string $key) => get_post_meta($postId, $key, true);
        $terms = static function (string $taxonomy) use ($postId): string {
            $names = wp_get_object_terms($postId, $taxonomy, ['fields' => 'names']);
            return is_array($names) && $names ? $names[0] : '';
        };

        $lines     = [];
        $materials = [];
        foreach ((array) $m('materials') as $item) {
            if (($item['type'] ?? '') === 'simulator') {
                $materials[] = ['type' => 'simulator', 'title' => $item['title'], 'url' => $item['url']];
                continue;
            }
            $file = self::copyFile($slug, (int) ($item['attachment_id'] ?? 0), $lines);
            $materials[] = ['type' => $item['type'], 'title' => $item['title'], 'file' => $file];
        }

        $quiz = [];
        $quizId = (int) $m('quiz_id');
        foreach ((array) get_post_meta($quizId, 'questions', true) as $q) {
            $quiz[] = ['en' => $q['text'], 'options' => $q['options'], 'correct' => $q['correct']];
        }

        $credit = (array) $m('video_credit');
        $data   = [
            'slug'    => $slug,
            'grade'   => (int) $terms('grade'),
            'topic'   => $terms('topic'),
            'video'   => [
                'ru'     => $m('youtube_id_ru') ?: null,
                'ky'     => $m('youtube_id_ky') ?: null,
                'credit' => ['channel' => (string) ($credit['channel'] ?? ''), 'url' => (string) ($credit['url'] ?? '')],
            ],
            'materials' => $materials,
            'quiz'      => $quiz,
        ];

        // Keep what teammates added by hand (the ru/ky translations, for now).
        $path     = self::dir() . $slug . '.json';
        $existing = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        unset($existing['en']); // Older files had a separate title; the topic is the name now.
        $data     = is_array($existing) ? array_merge($existing, $data) : $data;

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // PHP indents with 4 spaces; the other lesson files use 2.
        $json = preg_replace_callback('/^( +)/m', static fn (array $s): string => str_repeat(' ', intdiv(strlen($s[1]), 2)), (string) $json);

        if (! wp_mkdir_p(self::dir()) || file_put_contents($path, $json . "\n") === false) {
            throw new RuntimeException(__('Could not write the file. Check that Docker can write to the plugin folder.', 'chemlab'));
        }

        array_unshift($lines, sprintf(
            /* translators: %s: file path */
            __('Exported to %s. Commit it on a content/… branch and open a pull request into test:', 'chemlab'),
            'wordpress/wp-content/plugins/chemlab-core/content/lessons/' . $slug . '.json'
        ));
        $lines[] = 'git checkout -b content/lesson-' . $slug;
        $lines[] = 'git add wordpress/wp-content/plugins/chemlab-core/content/lessons';
        $lines[] = 'git commit -m "Add lesson: ' . $post->post_title . '"';

        return $lines;
    }

    /**
     * Copies an attached file into the repository and returns its path relative to content/lessons/.
     */
    private static function copyFile(string $slug, int $attachmentId, array &$lines): string
    {
        $source = $attachmentId ? get_attached_file($attachmentId) : false;
        if (! $source || ! is_file($source)) {
            throw new RuntimeException(__('An attached file is missing from the media library. Choose it again and update the lesson.', 'chemlab'));
        }
        if (filesize($source) > self::MAX_FILE) {
            /* translators: 1: file name, 2: size limit in MB */
            throw new RuntimeException(sprintf(__('%1$s is larger than %2$d MB. Make it smaller (e.g. export to PDF or compress the images) so the repository stays fast.', 'chemlab'), wp_basename($source), self::MAX_FILE / MB_IN_BYTES));
        }

        $relative = 'files/' . $slug . '/' . sanitize_file_name(wp_basename($source));
        $target   = self::dir() . $relative;
        if (! is_file($target) || sha1_file($target) !== sha1_file($source)) {
            if (! wp_mkdir_p(dirname($target)) || ! copy($source, $target)) {
                throw new RuntimeException(__('Could not copy an attached file into the repository.', 'chemlab'));
            }
            /* translators: %s: file path */
            $lines[] = sprintf(__('Copied file: %s', 'chemlab'), 'content/lessons/' . $relative);
        }

        return $relative;
    }

    public static function notice(): void
    {
        $key    = 'chemlab_export_notice_' . get_current_user_id();
        $notice = get_transient($key);
        if (! is_array($notice)) {
            return;
        }
        delete_transient($key);
        $lines = $notice['lines'];
        ?>
        <div class="notice notice-<?php echo esc_attr($notice['type']); ?> is-dismissible">
            <p><strong><?php echo esc_html(array_shift($lines)); ?></strong></p>
            <?php if ($lines) : ?>
                <pre><?php echo esc_html(implode("\n", $lines)); ?></pre>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function url(int $postId): string
    {
        return wp_nonce_url(admin_url('admin-post.php?action=' . self::ACTION . '&post=' . $postId), self::ACTION . '_' . $postId);
    }
}
