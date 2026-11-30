<?php

declare(strict_types=1);

namespace ChemLab\Dashboard;

use ChemLab\Groups\Groups;
use ChemLab\Quiz\Attempts;

/**
 * Student dashboard (design p.7): counters, saved quiz results and groups. The page is drawn
 * here from the same data as GET /me/results and GET /me/groups; the invite-link form calls
 * POST /join/{code} through assets/js/dashboard.js, which reloads the page afterwards.
 */
final class StudentView
{
    public static function render(): void
    {
        wp_enqueue_script_module('chemlab-dashboard', plugins_url('assets/js/dashboard.js', CHEMLAB_CORE_FILE), [], '0.2.0');

        $user     = wp_get_current_user();
        $results  = Attempts::forUser($user->ID);
        $groups   = Groups::forStudent($user->ID);
        $approved = array_values(array_filter($groups, static fn (array $g): bool => $g['status'] === 'approved'));
        $average  = $results ? (int) round(array_sum(array_column($results, 'score_percent')) / count($results)) : null;
        $grade    = (int) get_user_meta($user->ID, 'grade', true);
        ?>
        <div class="chemlab-dash chemlab-dash--student" data-chemlab-dashboard
            data-api="<?php echo esc_url(untrailingslashit(rest_url('chemlab/v1'))); ?>"
            data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
            data-i18n="<?php echo esc_attr((string) wp_json_encode([
                'badLink' => __('That doesn\'t look like an invite link. Paste the whole link your teacher sent, e.g. …/join/7KQ2-XM/', 'chemlab'),
                'error'   => __('Something went wrong. Please try again.', 'chemlab'),
            ])); ?>">

            <div class="chemlab-dash__main">
                <header class="chemlab-dash__head">
                    <h1><?php /* translators: %s: first name */ echo esc_html(sprintf(__('Hello, %s', 'chemlab'), $user->first_name ?: $user->display_name)); ?></h1>
                    <?php if ($grade) : ?>
                        <p><?php /* translators: %d: grade (10, 11 or 12) */ echo esc_html(sprintf(__('Student · Grade %d', 'chemlab'), $grade)); ?></p>
                    <?php endif; ?>
                </header>

                <p class="chemlab-dash__status" role="status" aria-live="polite" hidden></p>

                <ul class="chemlab-dash__stats" aria-label="<?php esc_attr_e('My progress', 'chemlab'); ?>">
                    <li>
                        <strong><?php echo (int) count($results); ?></strong>
                        <span><?php esc_html_e('Quizzes completed', 'chemlab'); ?></span>
                    </li>
                    <li>
                        <strong><?php echo $average === null ? '—' : esc_html($average . '%'); ?></strong>
                        <span><?php esc_html_e('Average score', 'chemlab'); ?></span>
                    </li>
                    <li>
                        <strong><?php echo (int) count($approved); ?></strong>
                        <span><?php esc_html_e('My groups', 'chemlab'); ?></span>
                    </li>
                </ul>

                <section class="chemlab-dash__card" aria-labelledby="chemlab-my-results-title">
                    <h2 id="chemlab-my-results-title"><?php esc_html_e('My results', 'chemlab'); ?></h2>
                    <?php if (! $results) : ?>
                        <p class="chemlab-dash__empty"><?php esc_html_e('No saved results yet. Watch an experiment and take its quiz: your first attempt is saved here.', 'chemlab'); ?></p>
                        <p><a class="chemlab-dash__btn chemlab-dash__btn--green" href="<?php echo esc_url((string) get_post_type_archive_link('lesson')); ?>"><?php esc_html_e('Watch experiments', 'chemlab'); ?></a></p>
                    <?php else : ?>
                        <div class="chemlab-dash__table-wrap">
                            <table class="chemlab-dash__table">
                                <thead>
                                    <tr>
                                        <th scope="col"><?php esc_html_e('Quiz', 'chemlab'); ?></th>
                                        <th scope="col"><?php esc_html_e('Where', 'chemlab'); ?></th>
                                        <th scope="col"><?php esc_html_e('Date', 'chemlab'); ?></th>
                                        <th scope="col"><?php esc_html_e('Score', 'chemlab'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $r) : ?>
                                        <tr>
                                            <th scope="row"><a href="<?php echo esc_url($r['url']); ?>"><?php echo esc_html($r['title']); ?></a></th>
                                            <td><?php echo $r['groups'] ? esc_html(implode(', ', $r['groups'])) : esc_html__('Shared lesson', 'chemlab'); ?></td>
                                            <td><?php echo esc_html(mysql2date(get_option('date_format'), get_date_from_gmt($r['created_at']))); ?></td>
                                            <td>
                                                <span class="chemlab-dash__score">
                                                    <span class="chemlab-dash__bar <?php echo esc_attr(self::tone($r['score_percent'])); ?>" style="--score: <?php echo (int) $r['score_percent']; ?>%" aria-hidden="true"></span>
                                                    <?php echo (int) $r['score_percent']; ?>%
                                                    <small class="chemlab-dash__muted">(<?php echo (int) $r['correct'] . '/' . (int) $r['total']; ?>)</small>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="chemlab-dash__hint"><?php esc_html_e('Only your first attempt at each quiz is saved. Retakes are checked but don\'t change these scores.', 'chemlab'); ?></p>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="chemlab-dash__side" aria-label="<?php esc_attr_e('My groups', 'chemlab'); ?>">
                <section class="chemlab-dash__card" aria-labelledby="chemlab-my-groups-title">
                    <h2 id="chemlab-my-groups-title"><?php esc_html_e('My groups', 'chemlab'); ?></h2>
                    <?php if (! $groups) : ?>
                        <p class="chemlab-dash__empty"><?php esc_html_e('You are not in any group yet. Ask your teacher for an invite link.', 'chemlab'); ?></p>
                    <?php else : ?>
                        <ul class="chemlab-dash__mygroups">
                            <?php foreach ($groups as $g) : ?>
                                <li>
                                    <div class="chemlab-dash__mygroup-head">
                                        <span class="chemlab-dash__who">
                                            <strong><?php echo esc_html($g['name']); ?></strong>
                                            <?php if ($g['teacher'] !== '') : ?>
                                                <small><?php /* translators: %s: teacher's name */ echo esc_html(sprintf(__('Teacher: %s', 'chemlab'), $g['teacher'])); ?></small>
                                            <?php endif; ?>
                                        </span>
                                        <span class="chemlab-dash__pill is-<?php echo esc_attr($g['status']); ?>"><?php echo esc_html(self::statusLabel($g['status'])); ?></span>
                                    </div>
                                    <?php if ($g['status'] === 'approved') : ?>
                                        <?php self::groupLessons($g['lessons'], $results); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <form class="chemlab-dash__create" data-form="join-group" novalidate>
                    <label for="chemlab-join-link"><?php esc_html_e('Have an invite link?', 'chemlab'); ?></label>
                    <input id="chemlab-join-link" name="link" type="text" required autocomplete="off" spellcheck="false"
                        placeholder="<?php echo esc_attr(home_url('/join/…')); ?>" aria-describedby="chemlab-join-help">
                    <small id="chemlab-join-help" class="chemlab-dash__muted"><?php esc_html_e('Paste the link from your teacher. The teacher approves your request.', 'chemlab'); ?></small>
                    <button type="submit" class="chemlab-dash__btn chemlab-dash__btn--green"><?php esc_html_e('Send request', 'chemlab'); ?></button>
                </form>
            </aside>
        </div>
        <?php
    }

    /**
     * An approved group's lessons, each with the student's saved score or a link to take the quiz.
     */
    private static function groupLessons(array $lessons, array $results): void
    {
        if (! $lessons) {
            echo '<p class="chemlab-dash__hint">' . esc_html__('No lessons in this group yet.', 'chemlab') . '</p>';
            return;
        }
        $scores = array_column($results, 'score_percent', 'lesson_id');
        ?>
        <ul class="chemlab-dash__list chemlab-dash__list--compact">
            <?php foreach ($lessons as $lesson) : ?>
                <li>
                    <a href="<?php echo esc_url($lesson['url']); ?>"><?php echo esc_html($lesson['title']); ?></a>
                    <?php if (isset($scores[$lesson['lesson_id']])) : ?>
                        <span class="chemlab-dash__done"><?php echo (int) $scores[$lesson['lesson_id']]; ?>%</span>
                    <?php elseif ($lesson['quiz_id']) : ?>
                        <span class="chemlab-dash__muted"><?php esc_html_e('Quiz not taken', 'chemlab'); ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            'approved' => __('Approved', 'chemlab'),
            'pending'  => __('Request sent', 'chemlab'),
            'declined' => __('Declined', 'chemlab'),
            default    => $status,
        };
    }

    private static function tone(int $score): string
    {
        return $score >= 80 ? 'is-good' : ($score >= 50 ? 'is-ok' : 'is-low');
    }
}
