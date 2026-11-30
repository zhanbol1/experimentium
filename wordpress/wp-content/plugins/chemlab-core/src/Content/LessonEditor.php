<?php

declare(strict_types=1);

namespace ChemLab\Content;

use RuntimeException;
use WP_Post;

/**
 * The lesson form in wp-admin (Lessons → Add new / Edit).
 *
 * A lesson can be saved as a draft at any time. It can only be published once
 * every required field and the quiz are complete; otherwise it is kept as a
 * draft and the screen lists what is missing.
 */
final class LessonEditor
{
    private const NONCE  = 'chemlab_lesson_nonce';
    private const ACTION = 'chemlab_lesson_save';

    /** Parsed form of the current request, so both save hooks see the same values. */
    private static ?array $form = null;
    private static bool $unpublished = false;

    public static function register(): void
    {
        add_action('add_meta_boxes_lesson', [self::class, 'addBoxes']);
        add_filter('wp_insert_post_data', [self::class, 'keepIncompleteAsDraft'], 10, 2);
        add_action('save_post_lesson', [self::class, 'save'], 10, 2);
        add_filter('redirect_post_location', [self::class, 'redirectMessage'], 10, 2);
        add_action('admin_notices', [self::class, 'notice']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        add_action('before_delete_post', static function (int $postId): void {
            if (get_post_type($postId) === 'lesson') {
                LessonStore::deleteQuiz($postId);
            }
        });
    }

    public static function addBoxes(): void
    {
        add_meta_box('chemlab-lesson', __('Lesson', 'chemlab'), [self::class, 'renderLesson'], 'lesson', 'normal', 'high');
        /* translators: %d: maximum number of questions */
        add_meta_box('chemlab-quiz', sprintf(__('Quiz (up to %d questions)', 'chemlab'), LessonData::MAX_QUESTIONS), [self::class, 'renderQuiz'], 'lesson', 'normal', 'default');
    }

    public static function assets(string $hook): void
    {
        $screen = get_current_screen();
        if (! in_array($hook, ['post.php', 'post-new.php'], true) || $screen === null || $screen->post_type !== 'lesson') {
            return;
        }
        wp_enqueue_media();
        $url = plugins_url('assets/', CHEMLAB_CORE_FILE);
        wp_enqueue_style('chemlab-lesson-editor', $url . 'css/lesson-editor.css', [], '0.3.0');
        wp_enqueue_script('chemlab-lesson-editor', $url . 'js/lesson-editor.js', ['media-editor'], '0.3.0', true);
        wp_localize_script('chemlab-lesson-editor', 'chemlabLessonEditor', [
            'maxQuestions' => LessonData::MAX_QUESTIONS,
            'fileMimes'    => array_values(LessonData::FILE_MIMES),
            'chooseFile'   => __('Choose a PDF', 'chemlab'),
            'useFile'      => __('Use this PDF', 'chemlab'),
            /* translators: %d: maximum number of questions */
            'maxReached'   => sprintf(__('A quiz can have at most %d questions.', 'chemlab'), LessonData::MAX_QUESTIONS),
            /* translators: %d: question number */
            'question'     => __('Question %d', 'chemlab'),
        ]);
    }

    // ------------------------------------------------------------------ form

    public static function renderLesson(WP_Post $post): void
    {
        wp_nonce_field(self::ACTION, self::NONCE);

        $m = static fn (string $key) => get_post_meta($post->ID, $key, true);

        $grades = wp_get_object_terms($post->ID, 'grade', ['fields' => 'names']);
        $topics = wp_get_object_terms($post->ID, 'topic', ['fields' => 'names']);
        $grade  = is_array($grades) && $grades ? (int) $grades[0] : 0;
        $topic  = is_array($topics) && $topics ? $topics[0] : '';
        $credit = (array) $m('video_credit');
        $allTopics = get_terms(['taxonomy' => 'topic', 'hide_empty' => false, 'fields' => 'names']);
        ?>
        <div class="chemlab-form">
            <fieldset class="chemlab-form__row">
                <legend><?php esc_html_e('Catalogue', 'chemlab'); ?></legend>
                <label><?php esc_html_e('Grade', 'chemlab'); ?> *
                    <select name="chemlab[grade]">
                        <option value=""><?php esc_html_e('Choose…', 'chemlab'); ?></option>
                        <?php foreach (LessonData::GRADES as $g) : ?>
                            <option value="<?php echo esc_attr((string) $g); ?>" <?php selected($grade, $g); ?>><?php echo esc_html((string) $g); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="chemlab-form__grow"><?php esc_html_e('Topic (also the lesson\'s name)', 'chemlab'); ?> *
                    <input type="text" name="chemlab[topic]" value="<?php echo esc_attr($topic); ?>" list="chemlab-topics" placeholder="<?php esc_attr_e('e.g. Heat effect', 'chemlab'); ?>">
                    <datalist id="chemlab-topics">
                        <?php foreach (is_array($allTopics) ? $allTopics : [] as $name) : ?>
                            <option value="<?php echo esc_attr($name); ?>">
                        <?php endforeach; ?>
                    </datalist>
                </label>
            </fieldset>

            <fieldset class="chemlab-form__row">
                <legend><?php esc_html_e('Video (YouTube link or video ID; at least one language)', 'chemlab'); ?></legend>
                <label class="chemlab-form__grow"><?php esc_html_e('Russian', 'chemlab'); ?>
                    <input type="text" name="chemlab[youtube_ru]" value="<?php echo esc_attr((string) $m('youtube_id_ru')); ?>" placeholder="https://www.youtube.com/watch?v=…">
                </label>
                <label class="chemlab-form__grow"><?php esc_html_e('Kyrgyz', 'chemlab'); ?>
                    <input type="text" name="chemlab[youtube_ky]" value="<?php echo esc_attr((string) $m('youtube_id_ky')); ?>" placeholder="https://www.youtube.com/watch?v=…">
                </label>
                <p class="description chemlab-form__full">
                    <?php if (! empty($credit['channel'])) : ?>
                        <?php /* translators: %s: YouTube channel name */ echo esc_html(sprintf(__('Credit shown under the video: %s on YouTube (filled in automatically).', 'chemlab'), $credit['channel'])); ?>
                    <?php else : ?>
                        <?php esc_html_e('The channel is credited under the video automatically after you save.', 'chemlab'); ?>
                    <?php endif; ?>
                </p>
            </fieldset>

            <?php self::renderRows('materials', __('Extra materials (optional)', 'chemlab'), (array) $m('materials'), [self::class, 'materialRow']); ?>
            <p class="description">
                <?php esc_html_e('Presentation / Document: choose a PDF from your computer; it is shown inside the lesson page as slides. For PowerPoint or Word, use File → Save as → PDF first. Simulator: open a PhET HTML5 simulation on phet.colorado.edu and paste the page address; it is shown inside the lesson page too.', 'chemlab'); ?>
            </p>

            <p class="description"><?php esc_html_e('* Required to publish. You can save a draft at any time.', 'chemlab'); ?></p>
        </div>
        <?php
    }

    public static function renderQuiz(WP_Post $post): void
    {
        $quizId    = (int) get_post_meta($post->ID, 'quiz_id', true);
        $questions = $quizId ? array_values((array) get_post_meta($quizId, 'questions', true)) : [];
        if (! $questions) {
            $questions = [[]]; // A new lesson starts with one empty question.
        }
        ?>
        <div class="chemlab-form chemlab-quiz" data-chemlab-quiz>
            <p class="description"><?php esc_html_e('Each question needs its text, 4 answer options and the correct option (the round button). Correct answers are never sent to the browser.', 'chemlab'); ?></p>
            <div class="chemlab-quiz__list">
                <?php foreach ($questions as $i => $q) : ?>
                    <?php self::questionRow((string) $i, $i + 1, is_array($q) ? $q : []); ?>
                <?php endforeach; ?>
            </div>
            <template><?php self::questionRow('__i__', 0, []); ?></template>
            <button type="button" class="button" data-chemlab-add-question><?php esc_html_e('Add question', 'chemlab'); ?></button>
            <span class="chemlab-quiz__count" aria-live="polite"></span>
        </div>
        <?php
    }

    private static function questionRow(string $i, int $number, array $q): void
    {
        $options = (array) ($q['options'] ?? []);
        $correct = isset($q['correct']) ? (int) $q['correct'] : -1;
        $name    = 'chemlab[quiz][' . $i . ']';
        ?>
        <fieldset class="chemlab-question">
            <legend><?php /* translators: %d: question number */ echo esc_html(sprintf(__('Question %d', 'chemlab'), $number)); ?></legend>
            <input type="text" class="widefat" name="<?php echo esc_attr($name . '[text]'); ?>" value="<?php echo esc_attr((string) ($q['text'] ?? '')); ?>" placeholder="<?php esc_attr_e('Question text', 'chemlab'); ?>">
            <?php for ($j = 0; $j < LessonData::OPTIONS; $j++) : $letter = chr(65 + $j); ?>
                <label class="chemlab-question__option">
                    <input type="radio" name="<?php echo esc_attr($name . '[correct]'); ?>" value="<?php echo esc_attr((string) $j); ?>" <?php checked($correct, $j); ?>>
                    <span class="screen-reader-text"><?php /* translators: %s: option letter */ echo esc_html(sprintf(__('Option %s is correct', 'chemlab'), $letter)); ?></span>
                    <span class="chemlab-question__letter" aria-hidden="true"><?php echo esc_html($letter); ?></span>
                    <input type="text" name="<?php echo esc_attr($name . '[options][' . $j . ']'); ?>" value="<?php echo esc_attr((string) ($options[$j] ?? '')); ?>" aria-label="<?php /* translators: %s: option letter */ echo esc_attr(sprintf(__('Option %s', 'chemlab'), $letter)); ?>">
                </label>
            <?php endfor; ?>
            <button type="button" class="button-link chemlab-row__remove" data-chemlab-remove-question><?php esc_html_e('Remove question', 'chemlab'); ?></button>
        </fieldset>
        <?php
    }

    /**
     * A repeatable list of rows. New rows are cloned from a <template> by lesson-editor.js.
     */
    private static function renderRows(string $name, string $label, array $items, callable $row): void
    {
        ?>
        <fieldset class="chemlab-form__block chemlab-rows" data-chemlab-rows="<?php echo esc_attr($name); ?>">
            <legend><?php echo esc_html($label); ?></legend>
            <div class="chemlab-rows__list">
                <?php foreach (array_values($items) as $i => $item) : ?>
                    <?php $row((string) $i, is_array($item) ? $item : []); ?>
                <?php endforeach; ?>
            </div>
            <template><?php $row('__i__', []); ?></template>
            <button type="button" class="button" data-chemlab-add><?php esc_html_e('Add row', 'chemlab'); ?></button>
        </fieldset>
        <?php
    }

    private static function materialRow(string $i, array $item): void
    {
        $field        = static fn (string $key): string => 'chemlab[materials][' . $i . '][' . $key . ']';
        $type         = (string) ($item['type'] ?? 'presentation');
        $attachmentId = (int) ($item['attachment_id'] ?? 0);
        $fileName     = $attachmentId ? wp_basename((string) get_attached_file($attachmentId)) : '';
        ?>
        <div class="chemlab-row" data-chemlab-material="<?php echo esc_attr($type); ?>">
            <select name="<?php echo esc_attr($field('type')); ?>" aria-label="<?php esc_attr_e('Material type', 'chemlab'); ?>" data-chemlab-material-type>
                <?php foreach (LessonData::MATERIAL_TYPES as $t) : ?>
                    <option value="<?php echo esc_attr($t); ?>" <?php selected($type, $t); ?>><?php echo esc_html(ucfirst($t)); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="<?php echo esc_attr($field('title')); ?>" value="<?php echo esc_attr((string) ($item['title'] ?? '')); ?>" placeholder="<?php esc_attr_e('Title shown to students', 'chemlab'); ?>">
            <span class="chemlab-row__file chemlab-row__wide">
                <input type="hidden" name="<?php echo esc_attr($field('attachment_id')); ?>" value="<?php echo esc_attr($attachmentId ? (string) $attachmentId : ''); ?>" data-chemlab-file-id>
                <button type="button" class="button" data-chemlab-choose-file><?php esc_html_e('Choose PDF…', 'chemlab'); ?></button>
                <span class="chemlab-row__filename" data-chemlab-file-name><?php echo esc_html($fileName); ?></span>
            </span>
            <input type="url" class="chemlab-row__wide chemlab-row__sim" name="<?php echo esc_attr($field('url')); ?>" value="<?php echo esc_attr($type === 'simulator' ? (string) ($item['url'] ?? '') : ''); ?>" placeholder="https://phet.colorado.edu/en/simulations/…" aria-label="<?php esc_attr_e('PhET simulation link', 'chemlab'); ?>">
            <button type="button" class="button-link chemlab-row__remove" data-chemlab-remove><?php esc_html_e('Remove', 'chemlab'); ?></button>
        </div>
        <?php
    }

    // ------------------------------------------------------------------ saving

    /**
     * Runs before the post is written: an incomplete lesson can't be published, it stays a draft.
     */
    public static function keepIncompleteAsDraft(array $data, array $postarr): array
    {
        if ($data['post_type'] !== 'lesson' || ! self::isFormSubmit()) {
            return $data;
        }
        // The topic is the lesson's name; on the first publish it also gives the address.
        $topic = self::form()['topic'];
        if ($topic !== '') {
            $data['post_title'] = wp_slash($topic);
            if ($data['post_name'] === '' && ! in_array($data['post_status'], ['draft', 'pending', 'auto-draft'], true)) {
                $data['post_name'] = sanitize_title($topic);
            }
        }

        if (in_array($data['post_status'], ['publish', 'future'], true)) {
            if (self::problems(self::form())) {
                $data['post_status'] = 'draft';
                self::$unpublished   = true;
            }
        }

        return self::uniqueSlug($data, (int) ($postarr['ID'] ?? 0));
    }

    /**
     * The slug is the export file name and the key the importer matches lessons by, so two
     * teammates who both create "Реагенты" must not both get "reagenty": that would make one
     * lesson overwrite the other. When a lesson first gets its slug (its first publish), a short
     * random part is added: "reagenty-k7q2". After that the slug never changes, so exported
     * files and shared links stay valid.
     */
    private static function uniqueSlug(array $data, int $postId): array
    {
        $stored = $postId ? (string) get_post_field('post_name', $postId) : '';
        if ($data['post_name'] === '' || $stored !== '') {
            return $data;
        }

        $suffix            = strtolower(wp_generate_password(4, false, false));
        $data['post_name'] = wp_unique_post_slug($data['post_name'] . '-' . $suffix, $postId, $data['post_status'], 'lesson', 0);

        return $data;
    }

    public static function save(int $postId, WP_Post $post): void
    {
        if (! self::isFormSubmit() || wp_is_post_revision($postId) || wp_is_post_autosave($postId)) {
            return;
        }
        if (! current_user_can('edit_post', $postId)) {
            return;
        }

        $form = self::form();
        LessonStore::save($postId, $form['meta'], $form['grade'], $form['topic'], $form['questions']);

        $problems = self::problems($form);
        if ($form['errors'] || ($problems && self::$unpublished)) {
            set_transient(self::noticeKey(), [
                'post'        => $postId,
                'errors'      => $form['errors'],
                'problems'    => self::$unpublished ? $problems : [],
                'unpublished' => self::$unpublished,
            ], MINUTE_IN_SECONDS);
        }
    }

    /**
     * What is still missing in a saved lesson before it can be published or exported.
     *
     * @return string[]
     */
    public static function storedProblems(int $postId): array
    {
        $post = get_post($postId);
        if (! $post instanceof WP_Post) {
            return [__('Lesson not found', 'chemlab')];
        }
        $meta = [];
        foreach (['youtube_id_ru', 'youtube_id_ky'] as $key) {
            $meta[$key] = get_post_meta($postId, $key, true);
        }

        $grades = wp_get_object_terms($postId, 'grade', ['fields' => 'names']);
        $topics = wp_get_object_terms($postId, 'topic', ['fields' => 'names']);
        $quizId = (int) get_post_meta($postId, 'quiz_id', true);

        return self::problems([
            'meta'      => $meta,
            'grade'     => is_array($grades) && $grades ? (int) $grades[0] : 0,
            'topic'     => is_array($topics) && $topics ? $topics[0] : '',
            'questions' => $quizId ? array_values((array) get_post_meta($quizId, 'questions', true)) : [],
            'errors'    => [],
        ]);
    }

    /**
     * WordPress says "Post published" when Publish was clicked; correct it when we kept a draft.
     */
    public static function redirectMessage(string $location, int $postId): string
    {
        if (self::$unpublished && get_post_type($postId) === 'lesson') {
            $location = add_query_arg('message', 10, $location); // "Draft updated."
        }

        return $location;
    }

    public static function notice(): void
    {
        $screen = get_current_screen();
        if ($screen === null || $screen->id !== 'lesson') {
            return;
        }
        $notice = get_transient(self::noticeKey());
        if (! is_array($notice) || (int) ($_GET['post'] ?? 0) !== $notice['post']) {
            return;
        }
        delete_transient(self::noticeKey());
        ?>
        <div class="notice notice-error">
            <?php if ($notice['unpublished']) : ?>
                <p><strong><?php esc_html_e('The lesson was saved as a draft, not published. Fix the following and publish again:', 'chemlab'); ?></strong></p>
            <?php else : ?>
                <p><strong><?php esc_html_e('Some values were not saved:', 'chemlab'); ?></strong></p>
            <?php endif; ?>
            <ul class="ul-disc">
                <?php foreach (array_unique(array_merge($notice['errors'], $notice['problems'])) as $line) : ?>
                    <li><?php echo esc_html($line); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }

    private static function isFormSubmit(): bool
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return false;
        }
        $nonce = isset($_POST[self::NONCE]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE])) : '';

        return $nonce !== '' && wp_verify_nonce($nonce, self::ACTION) !== false;
    }

    /**
     * Reads and cleans the submitted form once per request.
     *
     * @return array{meta: array, grade: int, topic: string, questions: array, errors: string[]}
     */
    private static function form(): array
    {
        if (self::$form !== null) {
            return self::$form;
        }

        $in     = isset($_POST['chemlab']) && is_array($_POST['chemlab']) ? wp_unslash($_POST['chemlab']) : [];
        $text   = static fn (string $key): string => sanitize_text_field((string) ($in[$key] ?? ''));
        // Rows whose text fields are all empty are dropped (the type select always has a value).
        $rows   = static fn (string $key): array => array_values(array_filter(
            is_array($in[$key] ?? null) ? $in[$key] : [],
            static fn ($row): bool => is_array($row) && implode('', array_map(
                static fn ($v): string => is_scalar($v) ? trim((string) $v) : '',
                array_diff_key($row, ['type' => 1])
            )) !== ''
        ));
        $errors = [];

        $video = static function (string $key, string $language) use ($in, &$errors): string {
            try {
                return LessonData::youtubeId((string) ($in[$key] ?? ''));
            } catch (RuntimeException $e) {
                /* translators: 1: language, 2: error message */
                $errors[] = sprintf(__('%1$s video: %2$s', 'chemlab'), $language, $e->getMessage());
                return '';
            }
        };
        $ru = $video('youtube_ru', __('Russian', 'chemlab'));
        $ky = $video('youtube_ky', __('Kyrgyz', 'chemlab'));

        // Check every video with YouTube; the first one that works provides the credit.
        $credit = ['channel' => '', 'url' => ''];
        foreach (['youtube_id_ru' => $ru, 'youtube_id_ky' => $ky] as $key => $id) {
            try {
                $found = LessonData::videoCredit($id);
                if ($credit['channel'] === '') {
                    $credit = $found;
                }
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
                if ($key === 'youtube_id_ru') {
                    $ru = '';
                } else {
                    $ky = '';
                }
            }
        }

        $materials = [];
        foreach ($rows('materials') as $row) {
            if (($row['type'] ?? '') !== 'simulator') {
                unset($row['url']);
            }
            try {
                $materials[] = LessonData::material($row);
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $grade     = absint($in['grade'] ?? 0);
        $questions = self::questions(is_array($in['quiz'] ?? null) ? $in['quiz'] : []);
        if (count($questions) > LessonData::MAX_QUESTIONS) {
            /* translators: %d: maximum number of questions */
            $errors[]  = sprintf(__('Only the first %d quiz questions were saved.', 'chemlab'), LessonData::MAX_QUESTIONS);
            $questions = array_slice($questions, 0, LessonData::MAX_QUESTIONS);
        }

        self::$form = [
            'meta' => [
                'youtube_id_ru'  => $ru,
                'youtube_id_ky'  => $ky,
                'video_credit'   => $credit,
                'materials'      => $materials,
            ],
            'grade'     => in_array($grade, LessonData::GRADES, true) ? $grade : 0,
            'topic'     => $text('topic'),
            'questions' => $questions,
            'errors'    => $errors,
        ];

        return self::$form;
    }

    /**
     * Keeps every question that has any text, even unfinished, so a draft never loses work.
     * An unanswered question is stored with correct = -1.
     */
    private static function questions(array $in): array
    {
        $questions = [];
        foreach (array_values($in) as $q) {
            if (! is_array($q)) {
                continue;
            }
            $options = [];
            for ($j = 0; $j < LessonData::OPTIONS; $j++) {
                $options[] = sanitize_text_field((string) ($q['options'][$j] ?? ''));
            }
            $text    = sanitize_text_field((string) ($q['text'] ?? ''));
            $correct = isset($q['correct']) && $q['correct'] !== '' ? (int) $q['correct'] : -1;

            if ($text === '' && implode('', $options) === '') {
                continue;
            }
            $questions[] = [
                'text'    => $text,
                'options' => $options,
                'correct' => $correct >= 0 && $correct < LessonData::OPTIONS ? $correct : -1,
            ];
        }

        return $questions;
    }

    /**
     * What is still missing before the lesson may be published.
     *
     * @return string[]
     */
    private static function problems(array $form): array
    {
        $meta     = $form['meta'];
        $problems = [];

        if (! $form['grade']) {
            $problems[] = __('Grade', 'chemlab');
        }
        if ($form['topic'] === '') {
            $problems[] = __('Topic', 'chemlab');
        }
        if ($meta['youtube_id_ru'] === '' && $meta['youtube_id_ky'] === '') {
            $problems[] = __('A working video in Russian or Kyrgyz', 'chemlab');
        }

        $questions  = $form['questions'];
        $incomplete = [];
        foreach ($questions as $i => $q) {
            if (! LessonData::questionIsComplete($q)) {
                $incomplete[] = $i + 1;
            }
        }
        if (! $questions) {
            $problems[] = __('At least one quiz question', 'chemlab');
        } elseif ($incomplete) {
            /* translators: %s: question numbers, e.g. "2, 5" */
            $problems[] = sprintf(__('Quiz questions %s need text, 4 options and the correct answer', 'chemlab'), implode(', ', $incomplete));
        }

        return $problems;
    }

    private static function noticeKey(): string
    {
        return 'chemlab_lesson_notice_' . get_current_user_id();
    }
}
