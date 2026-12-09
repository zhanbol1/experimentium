<?php

declare(strict_types=1);

namespace ChemLab\Dashboard;

use ChemLab\Groups\Comments;
use ChemLab\Groups\Groups;

/**
 * Teacher dashboard and group page (design p.8). The page is drawn here; the buttons call the
 * groups REST API through assets/js/dashboard.js, which reloads the page after each change.
 * As decided in PLAN.md section 6, teachers don't create or edit lessons or quizzes: they add
 * existing lessons to a group.
 */
final class TeacherView
{
    public static function render(int $groupId): void
    {
        wp_enqueue_script_module('chemlab-dashboard', plugins_url('assets/js/dashboard.js', CHEMLAB_CORE_FILE), [], '0.3.0');

        $teacherId = get_current_user_id();
        $groups    = Groups::forTeacher($teacherId);
        $group     = $groupId ? Groups::find($groupId) : null;
        ?>
        <div class="chemlab-dash" data-chemlab-dashboard
            data-api="<?php echo esc_url(untrailingslashit(rest_url('chemlab/v1'))); ?>"
            data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
            data-group-url="<?php echo esc_url(Dashboard::url(999999)); ?>"
            data-i18n="<?php echo esc_attr((string) wp_json_encode([
                'copied'        => __('Link copied.', 'chemlab'),
                'confirmRemove' => __('Remove this student from the group?', 'chemlab'),
                'confirmItem'   => __('Remove this lesson from the group? Students\' saved results stay.', 'chemlab'),
                'confirmNew'    => __('Make a new invite link? The current link will stop working.', 'chemlab'),
                'confirmDelete' => __('Delete this comment? The student won\'t see it any more.', 'chemlab'),
                'error'         => __('Something went wrong. Please try again.', 'chemlab'),
            ])); ?>">

            <aside class="chemlab-dash__side" aria-label="<?php esc_attr_e('My groups', 'chemlab'); ?>">
                <h2 class="chemlab-dash__side-title"><?php esc_html_e('My groups', 'chemlab'); ?></h2>
                <?php if ($groups) : ?>
                    <ul class="chemlab-dash__groups">
                        <?php foreach ($groups as $g) :
                            $members  = Groups::members($g['id']);
                            $approved = count(array_filter($members, static fn (array $m): bool => $m['status'] === 'approved'));
                            $pending  = count(array_filter($members, static fn (array $m): bool => $m['status'] === 'pending'));
                            ?>
                            <li>
                                <a href="<?php echo esc_url(Dashboard::url($g['id'])); ?>" <?php echo $group && $g['id'] === $group['id'] ? 'class="is-active" aria-current="page"' : ''; ?>>
                                    <strong><?php echo esc_html($g['name']); ?></strong>
                                    <small>
                                        <?php /* translators: %d: number of students */ echo esc_html(sprintf(_n('%d student', '%d students', $approved, 'chemlab'), $approved)); ?>
                                        <?php if ($pending) : ?>
                                            · <span class="chemlab-dash__badge"><?php /* translators: %d: number of join requests */ echo esc_html(sprintf(_n('%d request', '%d requests', $pending, 'chemlab'), $pending)); ?></span>
                                        <?php endif; ?>
                                    </small>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form class="chemlab-dash__create" data-form="create-group">
                    <label for="chemlab-new-group"><?php esc_html_e('New group', 'chemlab'); ?></label>
                    <input id="chemlab-new-group" name="name" type="text" maxlength="100" required placeholder="<?php esc_attr_e('e.g. 11-B Chemistry', 'chemlab'); ?>">
                    <button type="submit" class="chemlab-dash__btn chemlab-dash__btn--green"><?php esc_html_e('Create group', 'chemlab'); ?></button>
                </form>
            </aside>

            <div class="chemlab-dash__main">
                <p class="chemlab-dash__status" role="status" aria-live="polite" hidden></p>
                <?php $group ? self::groupPage($group) : self::welcome(); ?>
            </div>
        </div>
        <?php
    }

    private static function welcome(): void
    {
        ?>
        <section class="chemlab-dash__card chemlab-dash__welcome">
            <h1><?php /* translators: %s: first name */ echo esc_html(sprintf(__('Welcome, %s', 'chemlab'), wp_get_current_user()->first_name ?: wp_get_current_user()->display_name)); ?></h1>
            <p><?php esc_html_e('Create your first group on the left. You\'ll get an invite link to send to your students; they ask to join, and you accept them here.', 'chemlab'); ?></p>
        </section>
        <?php
    }

    private static function groupPage(array $group): void
    {
        $members  = Groups::members($group['id']);
        $pending  = array_values(array_filter($members, static fn (array $m): bool => $m['status'] === 'pending'));
        $results  = Groups::results($group['id']);
        $items    = Groups::items($group['id']);
        $approved = count($results['students']);
        ?>
        <header class="chemlab-dash__head">
            <h1><?php echo esc_html($group['name']); ?></h1>
            <p>
                <?php /* translators: %d: number of students */ echo esc_html(sprintf(_n('%d student', '%d students', $approved, 'chemlab'), $approved)); ?>
                · <?php /* translators: %d: number of lessons */ echo esc_html(sprintf(_n('%d lesson', '%d lessons', count($items), 'chemlab'), count($items))); ?>
            </p>
        </header>

        <section class="chemlab-dash__card" aria-labelledby="chemlab-invite-title">
            <div class="chemlab-dash__card-head">
                <h2 id="chemlab-invite-title"><?php esc_html_e('Invite link', 'chemlab'); ?></h2>
                <label class="chemlab-dash__switch">
                    <input type="checkbox" data-action="toggle-invite" data-group="<?php echo (int) $group['id']; ?>" <?php checked($group['invite_active']); ?>>
                    <span><?php esc_html_e('Link active', 'chemlab'); ?></span>
                </label>
            </div>
            <div class="chemlab-dash__invite">
                <input type="text" readonly value="<?php echo esc_attr($group['invite_url']); ?>" aria-label="<?php esc_attr_e('Invite link', 'chemlab'); ?>" data-invite-url>
                <button type="button" class="chemlab-dash__btn chemlab-dash__btn--dark" data-action="copy-link"><?php esc_html_e('Copy', 'chemlab'); ?></button>
                <button type="button" class="chemlab-dash__btn" data-action="regenerate" data-group="<?php echo (int) $group['id']; ?>"><?php esc_html_e('New link', 'chemlab'); ?></button>
            </div>
            <p class="chemlab-dash__hint">
                <?php echo $group['invite_active']
                    ? esc_html__('Send this link to your students. They sign in and ask to join; you accept them below.', 'chemlab')
                    : esc_html__('The link is turned off: nobody can ask to join until you turn it on.', 'chemlab'); ?>
            </p>
        </section>

        <section class="chemlab-dash__card" aria-labelledby="chemlab-requests-title">
            <h2 id="chemlab-requests-title"><?php esc_html_e('Join requests', 'chemlab'); ?>
                <?php if ($pending) : ?><span class="chemlab-dash__badge"><?php echo count($pending); ?></span><?php endif; ?>
            </h2>
            <?php if (! $pending) : ?>
                <p class="chemlab-dash__empty"><?php esc_html_e('No requests waiting.', 'chemlab'); ?></p>
            <?php else : ?>
                <ul class="chemlab-dash__list">
                    <?php foreach ($pending as $m) : ?>
                        <li>
                            <span class="chemlab-dash__avatar" aria-hidden="true"><?php echo esc_html(self::initials($m['name'])); ?></span>
                            <span class="chemlab-dash__who">
                                <strong><?php echo esc_html($m['name']); ?></strong>
                                <small><?php echo esc_html(self::requestLine($m)); ?></small>
                            </span>
                            <button type="button" class="chemlab-dash__btn chemlab-dash__btn--green" data-action="accept" data-group="<?php echo (int) $group['id']; ?>" data-user="<?php echo (int) $m['user_id']; ?>"><?php esc_html_e('Accept', 'chemlab'); ?></button>
                            <button type="button" class="chemlab-dash__btn" data-action="decline" data-group="<?php echo (int) $group['id']; ?>" data-user="<?php echo (int) $m['user_id']; ?>"><?php esc_html_e('Decline', 'chemlab'); ?></button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="chemlab-dash__card" aria-labelledby="chemlab-results-title">
            <h2 id="chemlab-results-title"><?php esc_html_e('Students and results', 'chemlab'); ?></h2>
            <?php if (! $results['students']) : ?>
                <p class="chemlab-dash__empty"><?php esc_html_e('No students yet. Accepted students appear here with their quiz results.', 'chemlab'); ?></p>
            <?php else : ?>
                <div class="chemlab-dash__table-wrap">
                    <table class="chemlab-dash__table">
                        <thead>
                            <tr>
                                <th scope="col"><?php esc_html_e('Student', 'chemlab'); ?></th>
                                <th scope="col"><?php esc_html_e('Quizzes', 'chemlab'); ?></th>
                                <th scope="col"><?php esc_html_e('Average score', 'chemlab'); ?></th>
                                <th scope="col"><span class="screen-reader-text"><?php esc_html_e('Actions', 'chemlab'); ?></span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results['students'] as $s) :
                                $detailId = 'chemlab-quizzes-' . (int) $s['user_id'];
                                $count    = $s['taken'] . ' / ' . count($results['lessons']);
                                ?>
                                <tr>
                                    <th scope="row">
                                        <span class="chemlab-dash__avatar" aria-hidden="true"><?php echo esc_html(self::initials($s['name'])); ?></span>
                                        <?php echo esc_html($s['name']); ?>
                                    </th>
                                    <td>
                                        <?php if ($s['quizzes']) : ?>
                                            <button type="button" class="chemlab-dash__expand" data-action="toggle-quizzes" aria-expanded="false" aria-controls="<?php echo esc_attr($detailId); ?>"
                                                aria-label="<?php /* translators: 1: student name, 2: e.g. "2 / 3" */ echo esc_attr(sprintf(__('%1$s\'s quizzes: %2$s. Show the list', 'chemlab'), $s['name'], $count)); ?>">
                                                <?php echo esc_html($count); ?>
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                                            </button>
                                        <?php else : ?>
                                            <?php echo esc_html($count); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($s['average'] === null) : ?>
                                            <span class="chemlab-dash__muted">—</span>
                                        <?php else : ?>
                                            <span class="chemlab-dash__score">
                                                <span class="chemlab-dash__bar <?php echo esc_attr(self::tone($s['average'])); ?>" style="--score: <?php echo (int) $s['average']; ?>%"></span>
                                                <?php echo (int) $s['average']; ?>%
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" class="chemlab-dash__icon" data-action="remove-member" data-group="<?php echo (int) $group['id']; ?>" data-user="<?php echo (int) $s['user_id']; ?>"
                                            aria-label="<?php /* translators: %s: student name */ echo esc_attr(sprintf(__('Remove %s from the group', 'chemlab'), $s['name'])); ?>" title="<?php esc_attr_e('Remove from group', 'chemlab'); ?>">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                                        </button>
                                    </td>
                                </tr>
                                <?php if ($s['quizzes']) : ?>
                                    <tr class="chemlab-dash__detail" id="<?php echo esc_attr($detailId); ?>" hidden>
                                        <td colspan="4"><?php self::quizList((int) $group['id'], (int) $s['user_id'], $s['quizzes']); ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="chemlab-dash__card" aria-labelledby="chemlab-lessons-title">
            <h2 id="chemlab-lessons-title"><?php esc_html_e('Group lessons and quizzes', 'chemlab'); ?></h2>
            <?php if (! $items) : ?>
                <p class="chemlab-dash__empty"><?php esc_html_e('No lessons yet. Add lessons from the library below; their quizzes come with them.', 'chemlab'); ?></p>
            <?php else : ?>
                <ul class="chemlab-dash__list">
                    <?php foreach ($items as $item) : ?>
                        <li>
                            <span class="chemlab-dash__who">
                                <a href="<?php echo esc_url($item['url']); ?>"><strong><?php echo esc_html($item['title']); ?></strong></a>
                                <small><?php echo esc_html(self::lessonLine($item['lesson_id'])); ?></small>
                            </span>
                            <button type="button" class="chemlab-dash__btn" data-action="remove-item" data-group="<?php echo (int) $group['id']; ?>" data-item="<?php echo (int) $item['id']; ?>"><?php esc_html_e('Remove from group', 'chemlab'); ?></button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php $choices = self::lessonsToAdd($items); ?>
            <?php if ($choices) : ?>
                <form class="chemlab-dash__add" data-form="add-lesson" data-group="<?php echo (int) $group['id']; ?>">
                    <label for="chemlab-add-lesson"><?php esc_html_e('Add a lesson from the library', 'chemlab'); ?></label>
                    <select id="chemlab-add-lesson" name="lesson_id" required>
                        <option value=""><?php esc_html_e('Choose a lesson…', 'chemlab'); ?></option>
                        <?php foreach ($choices as $id => $label) : ?>
                            <option value="<?php echo (int) $id; ?>"><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="chemlab-dash__btn chemlab-dash__btn--green"><?php esc_html_e('Add lesson', 'chemlab'); ?></button>
                </form>
            <?php endif; ?>
        </section>
        <?php
    }

    /**
     * The quizzes one student took in this group, newest first: lesson, comment and retake
     * buttons, score and date. A saved comment is shown under its quiz.
     *
     * @param array<int, array{quiz_id: int, title: string, url: string, score_percent: int, correct: int, total: int, date: string, retake_allowed: bool, comment: string}> $quizzes
     */
    private static function quizList(int $groupId, int $userId, array $quizzes): void
    {
        ?>
        <ul class="chemlab-dash__quizzes">
            <?php foreach ($quizzes as $q) :
                $formId = 'chemlab-comment-' . $userId . '-' . $q['quiz_id'];
                $ids    = 'data-group="' . $groupId . '" data-user="' . $userId . '" data-quiz="' . (int) $q['quiz_id'] . '"';
                ?>
                <li>
                    <a href="<?php echo esc_url($q['url']); ?>"><?php echo esc_html($q['title']); ?></a>
                    <button type="button" class="chemlab-dash__chip" data-action="toggle-comment" aria-expanded="false" aria-controls="<?php echo esc_attr($formId); ?>">
                        <?php echo $q['comment'] !== '' ? esc_html__('Edit comment', 'chemlab') : esc_html__('Comment', 'chemlab'); ?>
                    </button>
                    <button type="button" class="chemlab-dash__chip <?php echo $q['retake_allowed'] ? 'is-on' : ''; ?>" data-action="retake" <?php echo $ids; // Integers only. ?>
                        data-allow="<?php echo $q['retake_allowed'] ? '0' : '1'; ?>" aria-pressed="<?php echo $q['retake_allowed'] ? 'true' : 'false'; ?>"
                        title="<?php echo $q['retake_allowed'] ? esc_attr__('Click to take the permission back', 'chemlab') : esc_attr__('The student\'s next attempt will replace this result', 'chemlab'); ?>">
                        <?php echo $q['retake_allowed'] ? esc_html__('Retake allowed ✓', 'chemlab') : esc_html__('Allow retake', 'chemlab'); ?>
                    </button>
                    <span class="chemlab-dash__score">
                        <span class="chemlab-dash__bar <?php echo esc_attr(self::tone($q['score_percent'])); ?>" style="--score: <?php echo (int) $q['score_percent']; ?>%"></span>
                        <?php echo (int) $q['score_percent']; ?>%
                    </span>
                    <span class="chemlab-dash__muted">
                        <?php /* translators: 1: correct answers, 2: questions */ echo esc_html(sprintf(__('%1$d of %2$d correct', 'chemlab'), $q['correct'], $q['total'])); ?>
                    </span>
                    <time class="chemlab-dash__muted" datetime="<?php echo esc_attr(gmdate('c', (int) strtotime($q['date'] . ' UTC'))); ?>">
                        <?php echo esc_html(mysql2date(get_option('date_format'), get_date_from_gmt($q['date']))); ?>
                    </time>
                    <?php if ($q['comment'] !== '') : ?>
                        <p class="chemlab-dash__comment">
                            <span class="screen-reader-text"><?php esc_html_e('Your comment:', 'chemlab'); ?></span>
                            <?php echo esc_html($q['comment']); ?>
                        </p>
                    <?php endif; ?>
                    <form class="chemlab-dash__comment-form" id="<?php echo esc_attr($formId); ?>" data-form="comment" <?php echo $ids; // Integers only. ?> hidden>
                        <label for="<?php echo esc_attr($formId); ?>-text"><?php esc_html_e('Comment for the student (only they can see it)', 'chemlab'); ?></label>
                        <textarea id="<?php echo esc_attr($formId); ?>-text" name="comment" rows="2" maxlength="<?php echo (int) Comments::MAX_LENGTH; ?>"><?php echo esc_textarea($q['comment']); ?></textarea>
                        <span>
                            <button type="submit" class="chemlab-dash__btn chemlab-dash__btn--green"><?php esc_html_e('Save comment', 'chemlab'); ?></button>
                            <?php if ($q['comment'] !== '') : ?>
                                <button type="button" class="chemlab-dash__btn" data-action="delete-comment" <?php echo $ids; // Integers only. ?>><?php esc_html_e('Delete', 'chemlab'); ?></button>
                            <?php endif; ?>
                        </span>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
    }

    /**
     * Published lessons that aren't in the group yet, as "Grade 11 · Heat effect".
     *
     * @return array<int, string>
     */
    private static function lessonsToAdd(array $items): array
    {
        $taken   = array_column($items, 'lesson_id');
        $choices = [];
        foreach (get_posts(['post_type' => 'lesson', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']) as $lesson) {
            if (! in_array($lesson->ID, $taken, true)) {
                $choices[$lesson->ID] = self::lessonLine($lesson->ID, $lesson->post_title);
            }
        }

        return $choices;
    }

    private static function lessonLine(int $lessonId, string $title = ''): string
    {
        $grades = wp_get_object_terms($lessonId, 'grade', ['fields' => 'names']);
        /* translators: %s: grade */
        $grade = is_array($grades) && $grades ? sprintf(__('Grade %s', 'chemlab'), $grades[0]) : '';
        $parts = array_filter([$grade, $title, implode(' · ', (array) wp_get_object_terms($lessonId, 'material', ['fields' => 'names']))]);

        return implode(' · ', $parts);
    }

    private static function requestLine(array $member): string
    {
        $when = human_time_diff((int) strtotime($member['requested_at'] . ' UTC'));
        /* translators: 1: grade, 2: time, e.g. "3 hours" */
        return $member['grade'] ? sprintf(__('Grade %1$d · asked %2$s ago', 'chemlab'), $member['grade'], $when)
            /* translators: %s: time, e.g. "3 hours" */
            : sprintf(__('Asked %s ago', 'chemlab'), $when);
    }

    private static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];

        return mb_strtoupper(implode('', array_map(static fn (string $w): string => mb_substr($w, 0, 1), array_slice($words, 0, 2))));
    }

    private static function tone(int $score): string
    {
        return $score >= 80 ? 'is-good' : ($score >= 50 ? 'is-ok' : 'is-low');
    }
}
