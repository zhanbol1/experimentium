<?php

declare(strict_types=1);

namespace ChemLab\Users;

use ChemLab\Content\LessonData;
use ChemLab\Groups\Groups;
use ChemLab\Groups\Join;

/**
 * The sign-in / sign-up card (design p.6). Rendered by the theme's auth.php; Auth handles the forms.
 */
final class AuthView
{
    public static function render(): void
    {
        $page     = Auth::currentPage() ?: 'sign-in';
        $state    = Auth::state();
        $old      = $state['old'];
        $redirect = Auth::redirectTarget();
        $back     = $redirect !== home_url('/') ? $redirect : '';
        ?>
        <div class="chemlab-auth">
            <nav class="chemlab-auth__tabs" aria-label="<?php esc_attr_e('Account', 'chemlab'); ?>">
                <a href="<?php echo esc_url(Auth::url('sign-in', $back)); ?>" <?php echo $page === 'sign-in' ? 'class="is-active" aria-current="page"' : ''; ?>><?php esc_html_e('Sign in', 'chemlab'); ?></a>
                <a href="<?php echo esc_url(Auth::url('sign-up', $back)); ?>" <?php echo $page === 'sign-up' ? 'class="is-active" aria-current="page"' : ''; ?>><?php esc_html_e('Sign up', 'chemlab'); ?></a>
            </nav>

            <?php self::inviteBanner($back); ?>

            <?php if ($state['errors']) : ?>
                <div class="chemlab-auth__errors" role="alert">
                    <ul>
                        <?php foreach ($state['errors'] as $error) : ?>
                            <li><?php echo esc_html($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(Auth::url($page, $back)); ?>" class="chemlab-auth__form" novalidate>
                <?php wp_nonce_field('chemlab_' . $page, 'chemlab_auth_nonce', false); ?>
                <?php $page === 'sign-up' ? self::signUpFields($old) : self::signInFields($old); ?>
            </form>

            <p class="chemlab-auth__hint">
                <?php esc_html_e('Without an account you can still watch lessons and take quizzes; your results just won\'t be saved.', 'chemlab'); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Coming from an invite link (/join/{code}/): name the group, as in the design (p.6).
     */
    private static function inviteBanner(string $back): void
    {
        $code  = $back !== '' ? Join::codeFromUrl($back) : '';
        $group = $code !== '' ? Groups::findByCode($code) : null;
        if (! $group || ! $group['invite_active']) {
            return;
        }
        ?>
        <p class="chemlab-auth__invite">
            <?php /* translators: %s: group name */ echo esc_html(sprintf(__('You\'re invited to the group "%s". Sign in or sign up as a student, then send your request to the teacher.', 'chemlab'), $group['name'])); ?>
        </p>
        <?php
    }

    private static function signInFields(array $old): void
    {
        ?>
        <label class="chemlab-auth__field"><?php esc_html_e('Email', 'chemlab'); ?>
            <input type="email" name="email" value="<?php echo esc_attr((string) ($old['email'] ?? '')); ?>" autocomplete="email" required>
        </label>
        <label class="chemlab-auth__field"><?php esc_html_e('Password', 'chemlab'); ?>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <label class="chemlab-auth__check">
            <input type="checkbox" name="remember" value="1"> <?php esc_html_e('Remember me', 'chemlab'); ?>
        </label>
        <button type="submit" class="chemlab-auth__submit"><?php esc_html_e('Sign in', 'chemlab'); ?></button>
        <?php
    }

    private static function signUpFields(array $old): void
    {
        // A link like /sign-up/?role=teacher (home page teacher card) preselects the role.
        $asked = isset($_GET['role']) ? sanitize_key(wp_unslash($_GET['role'])) : '';
        $role  = (string) ($old['role'] ?? ($asked === 'teacher' ? 'teacher' : 'student'));
        $grade = (int) ($old['grade'] ?? 0);
        ?>
        <fieldset class="chemlab-auth__roles">
            <legend><?php esc_html_e('Who are you?', 'chemlab'); ?></legend>
            <label class="chemlab-auth__role">
                <input type="radio" name="role" value="student" <?php checked($role, 'student'); ?> data-chemlab-role>
                <span><strong><?php esc_html_e('I\'m a student', 'chemlab'); ?></strong>
                    <small><?php esc_html_e('Watch experiments and take quizzes', 'chemlab'); ?></small></span>
            </label>
            <label class="chemlab-auth__role">
                <input type="radio" name="role" value="teacher" <?php checked($role, 'teacher'); ?> data-chemlab-role>
                <span><strong><?php esc_html_e('I\'m a teacher', 'chemlab'); ?></strong>
                    <small><?php esc_html_e('Run groups and follow results', 'chemlab'); ?></small></span>
            </label>
        </fieldset>

        <div class="chemlab-auth__row">
            <label class="chemlab-auth__field"><?php esc_html_e('First name', 'chemlab'); ?>
                <input type="text" name="first_name" value="<?php echo esc_attr((string) ($old['first_name'] ?? '')); ?>" autocomplete="given-name" required>
            </label>
            <label class="chemlab-auth__field"><?php esc_html_e('Last name', 'chemlab'); ?>
                <input type="text" name="last_name" value="<?php echo esc_attr((string) ($old['last_name'] ?? '')); ?>" autocomplete="family-name" required>
            </label>
        </div>
        <label class="chemlab-auth__field"><?php esc_html_e('Email', 'chemlab'); ?>
            <input type="email" name="email" value="<?php echo esc_attr((string) ($old['email'] ?? '')); ?>" autocomplete="email" placeholder="name@mail.kg" required>
        </label>
        <label class="chemlab-auth__field"><?php esc_html_e('Password', 'chemlab'); ?>
            <input type="password" name="password" autocomplete="new-password" minlength="8" placeholder="<?php esc_attr_e('At least 8 characters', 'chemlab'); ?>" required>
        </label>
        <label class="chemlab-auth__field" data-chemlab-grade <?php echo $role === 'teacher' ? 'hidden' : ''; ?>><?php esc_html_e('Grade', 'chemlab'); ?>
            <select name="grade">
                <option value=""><?php esc_html_e('Choose…', 'chemlab'); ?></option>
                <?php foreach (LessonData::GRADES as $g) : ?>
                    <option value="<?php echo (int) $g; ?>" <?php selected($grade, $g); ?>><?php /* translators: %d: grade */ echo esc_html(sprintf(__('Grade %d', 'chemlab'), $g)); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="chemlab-auth__submit"><?php esc_html_e('Create account', 'chemlab'); ?></button>
        <script>
            // Teachers have no grade: hide the field when "I'm a teacher" is chosen.
            document.querySelectorAll('[data-chemlab-role]').forEach((radio) => radio.addEventListener('change', () => {
                document.querySelector('[data-chemlab-grade]').hidden = radio.value === 'teacher';
            }));
        </script>
        <?php
    }
}
