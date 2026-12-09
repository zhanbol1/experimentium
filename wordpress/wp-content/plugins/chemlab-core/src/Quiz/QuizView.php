<?php

declare(strict_types=1);

namespace ChemLab\Quiz;

/**
 * The quiz on a lesson page. The theme calls QuizView::render() in its Quiz tab;
 * assets/js/quiz.js sends the answers to the REST endpoint and shows the result.
 */
final class QuizView
{
    public static function render(int $lessonId): void
    {
        $quizId    = Quiz::forLesson($lessonId);
        $questions = $quizId ? Quiz::publicQuestions($quizId) : [];
        if (! $questions) {
            echo '<p class="chemlab-quiz__empty">' . esc_html__('This lesson has no quiz yet.', 'chemlab') . '</p>';
            return;
        }

        wp_enqueue_script_module('chemlab-quiz', plugins_url('assets/js/quiz.js', CHEMLAB_CORE_FILE), [], '0.2.0');

        $userId = get_current_user_id();
        $first  = $userId ? Attempts::find($userId, $quizId) : null;
        ?>
        <form class="chemlab-quiz" data-chemlab-quiz
            data-endpoint="<?php echo esc_url(rest_url('chemlab/v1/quizzes/' . $quizId . '/check')); ?>"
            data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
            data-i18n="<?php echo esc_attr((string) wp_json_encode([
                /* translators: 1: correct answers, 2: questions, 3: percent */
                'score'      => __('%1$d of %2$d correct (%3$d%%)', 'chemlab'),
                'saved'      => __('Your result is saved. This first attempt is the one your teacher sees.', 'chemlab'),
                'retaken'    => __('Your new result is saved and replaces the old one.', 'chemlab'),
                /* translators: %d: percent */
                'practice'   => __('Practice attempt: your saved score stays %d%%.', 'chemlab'),
                'guest'      => __('Sign in to save your result.', 'chemlab'),
                'unanswered' => __('Answer every question first.', 'chemlab'),
                'error'      => __('The answers could not be checked. Please try again.', 'chemlab'),
                'right'      => __('Correct', 'chemlab'),
                'wrong'      => __('Incorrect', 'chemlab'),
            ])); ?>">

            <?php if (! $userId) : ?>
                <p class="chemlab-quiz__note">
                    <?php esc_html_e('You can take the quiz as a guest, but your result won\'t be saved.', 'chemlab'); ?>
                    <a href="<?php echo esc_url(\ChemLab\Users\Auth::url('sign-in', (string) get_permalink($lessonId))); ?>"><?php esc_html_e('Sign in', 'chemlab'); ?></a>
                </p>
            <?php elseif ($first && $first['retake_allowed']) : ?>
                <p class="chemlab-quiz__note is-retake">
                    <?php /* translators: %d: percent */ echo esc_html(sprintf(__('Your teacher allowed a retake. Your next attempt replaces your saved score of %d%%.', 'chemlab'), $first['score_percent'])); ?>
                </p>
            <?php elseif ($first) : ?>
                <p class="chemlab-quiz__note">
                    <?php /* translators: %d: percent */ echo esc_html(sprintf(__('You already took this quiz. Your saved score is %d%%. You can practise again; it won\'t change your score.', 'chemlab'), $first['score_percent'])); ?>
                </p>
            <?php endif; ?>

            <ol class="chemlab-quiz__list">
                <?php foreach ($questions as $i => $q) : ?>
                    <li class="chemlab-quiz__question" data-question>
                        <fieldset>
                            <legend><?php echo esc_html($q['text']); ?></legend>
                            <?php foreach ($q['options'] as $j => $option) : ?>
                                <label class="chemlab-quiz__option">
                                    <input type="radio" name="q<?php echo (int) $i; ?>" value="<?php echo (int) $j; ?>">
                                    <span><?php echo esc_html($option); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="chemlab-quiz__mark" aria-live="polite"></p>
                    </li>
                <?php endforeach; ?>
            </ol>

            <div class="chemlab-quiz__actions">
                <button type="submit" class="chemlab-quiz__check"><?php esc_html_e('Check answers', 'chemlab'); ?></button>
                <button type="reset" class="chemlab-quiz__retry" hidden><?php esc_html_e('Try again', 'chemlab'); ?></button>
            </div>
            <div class="chemlab-quiz__result" role="status" aria-live="polite" hidden></div>
        </form>
        <?php
    }
}
