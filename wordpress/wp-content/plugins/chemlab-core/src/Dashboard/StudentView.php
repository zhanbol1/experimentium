<?php

declare(strict_types=1);

namespace ChemLab\Dashboard;

use ChemLab\Groups\Comments;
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
        wp_enqueue_script_module('chemlab-dashboard', plugins_url('assets/js/dashboard.js', CHEMLAB_CORE_FILE), [], '0.3.0');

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
                    <h1><?php /* translators: %s: first name and surname */ echo esc_html(sprintf(__('Hello, %s', 'chemlab'), self::fullName($user))); ?></h1>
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

                <?php $rows = self::resultRows($results, $approved, Comments::forStudent($user->ID)); ?>
                <section class="chemlab-dash__card" aria-labelledby="chemlab-my-results-title">
                    <div class="chemlab-dash__card-head">
                        <h2 id="chemlab-my-results-title"><?php esc_html_e('My results', 'chemlab'); ?></h2>
                        <?php if ($rows && $approved) : ?>
                            <label class="chemlab-dash__filter">
                                <span><?php esc_html_e('Show', 'chemlab'); ?></span>
                                <select data-filter="results">
                                    <option value="all"><?php esc_html_e('All', 'chemlab'); ?></option>
                                    <?php foreach ($approved as $g) : ?>
                                        <option value="<?php echo (int) $g['id']; ?>"><?php echo esc_html($g['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                    </div>
                    <?php if (! $rows) : ?>
                        <p class="chemlab-dash__empty"><?php esc_html_e('No saved results yet. Watch an experiment and take its quiz: your first attempt is saved here.', 'chemlab'); ?></p>
                        <p><a class="chemlab-dash__btn chemlab-dash__btn--green" href="<?php echo esc_url((string) get_post_type_archive_link('lesson')); ?>"><?php esc_html_e('Watch experiments', 'chemlab'); ?></a></p>
                    <?php else : ?>
                        <div class="chemlab-dash__table-wrap">
                            <table class="chemlab-dash__table" data-results>
                                <thead>
                                    <tr>
                                        <th scope="col"><?php esc_html_e('Quiz', 'chemlab'); ?></th>
                                        <th scope="col"><?php esc_html_e('Where', 'chemlab'); ?></th>
                                        <th scope="col"><?php esc_html_e('Date', 'chemlab'); ?></th>
                                        <th scope="col"><?php esc_html_e('Score', 'chemlab'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $r) : ?>
                                        <tr data-groups="<?php echo esc_attr(implode(' ', $r['group_ids'])); ?>">
                                            <th scope="row">
                                                <a href="<?php echo esc_url($r['url']); ?>"><?php echo esc_html($r['title']); ?></a>
                                                <?php foreach ($r['comments'] as $c) : ?>
                                                    <p class="chemlab-dash__comment">
                                                        <strong><?php /* translators: %s: teacher's name */ echo esc_html(sprintf(__('%s:', 'chemlab'), $c['teacher'])); ?></strong>
                                                        <?php echo esc_html($c['comment']); ?>
                                                    </p>
                                                <?php endforeach; ?>
                                            </th>
                                            <td><?php echo $r['group_names'] ? esc_html(implode(', ', $r['group_names'])) : esc_html__('Shared lesson', 'chemlab'); ?></td>
                                            <td><?php echo $r['taken'] ? esc_html(mysql2date(get_option('date_format'), get_date_from_gmt($r['date']))) : '<span class="chemlab-dash__muted">—</span>'; ?></td>
                                            <td>
                                                <?php if ($r['taken']) : ?>
                                                    <span class="chemlab-dash__score">
                                                        <span class="chemlab-dash__bar <?php echo esc_attr(self::tone($r['score_percent'])); ?>" style="--score: <?php echo (int) $r['score_percent']; ?>%" aria-hidden="true"></span>
                                                        <?php echo (int) $r['score_percent']; ?>%
                                                        <small class="chemlab-dash__muted">(<?php echo (int) $r['correct'] . '/' . (int) $r['total']; ?>)</small>
                                                    </span>
                                                    <?php if ($r['retake_allowed']) : ?>
                                                        <a class="chemlab-dash__pill is-retake" href="<?php echo esc_url($r['url']); ?>"><?php esc_html_e('Retake allowed', 'chemlab'); ?></a>
                                                    <?php endif; ?>
                                                <?php else : ?>
                                                    <span class="chemlab-dash__muted"><?php esc_html_e('Not taken', 'chemlab'); ?></span>
                                                    · <a href="<?php echo esc_url($r['url']); ?>"><?php esc_html_e('Take the quiz', 'chemlab'); ?></a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="chemlab-dash__empty" data-results-empty hidden><?php esc_html_e('This group has no quizzes yet.', 'chemlab'); ?></p>
                        <p class="chemlab-dash__hint"><?php esc_html_e('Only your first attempt at each quiz is saved. If your teacher allows a retake, your next attempt replaces it.', 'chemlab'); ?></p>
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
                                        <?php self::groupProgress($g['lessons'], $results); ?>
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
     * One row per quiz for "My results": every quiz the student took (newest first), then the
     * group quizzes not taken yet. Quizzes of shared lessons appear only once taken. Each row
     * knows its groups (for the filter), the teachers' comments and whether a retake is allowed.
     */
    private static function resultRows(array $results, array $approved, array $comments): array
    {
        $rows = [];
        foreach ($results as $r) {
            $rows[$r['lesson_id']] = [
                'title' => $r['title'], 'url' => $r['url'], 'taken' => true, 'date' => $r['created_at'],
                'score_percent' => $r['score_percent'], 'correct' => $r['correct'], 'total' => $r['total'],
                'retake_allowed' => $r['retake_allowed'], 'comments' => $comments[$r['quiz_id']] ?? [],
                'group_ids' => [], 'group_names' => [],
            ];
        }
        foreach ($approved as $g) {
            foreach ($g['lessons'] as $lesson) {
                if (! $lesson['quiz_id']) {
                    continue;
                }
                $rows[$lesson['lesson_id']] ??= [
                    'title' => $lesson['title'], 'url' => $lesson['url'], 'taken' => false, 'date' => '',
                    'score_percent' => 0, 'correct' => 0, 'total' => 0, 'retake_allowed' => false,
                    'comments' => $comments[$lesson['quiz_id']] ?? [], 'group_ids' => [], 'group_names' => [],
                ];
                $rows[$lesson['lesson_id']]['group_ids'][]   = (int) $g['id'];
                $rows[$lesson['lesson_id']]['group_names'][] = $g['name'];
            }
        }

        return array_values($rows);
    }

    /**
     * An approved group's progress: how many of its quizzes the student completed, e.g. "2 / 3 completed".
     */
    private static function groupProgress(array $lessons, array $results): void
    {
        $quizzes = array_filter($lessons, static fn (array $l): bool => (bool) $l['quiz_id']);
        if (! $quizzes) {
            echo '<p class="chemlab-dash__hint">' . esc_html__('No lessons in this group yet.', 'chemlab') . '</p>';
            return;
        }
        $taken = array_column($results, 'lesson_id');
        $done  = count(array_filter($quizzes, static fn (array $l): bool => in_array($l['lesson_id'], $taken, true)));
        ?>
        <p class="chemlab-dash__progress">
            <?php /* translators: 1: completed quizzes, 2: quizzes in the group */ echo esc_html(sprintf(__('%1$d / %2$d completed', 'chemlab'), $done, count($quizzes))); ?>
        </p>
        <?php
    }

    /**
     * "First Last" from the sign-up fields; the display name when they're empty.
     */
    public static function fullName(\WP_User $user): string
    {
        $name = trim($user->first_name . ' ' . $user->last_name);

        return $name !== '' ? $name : $user->display_name;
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
