<?php
/**
 * Home page — hero (element tiles + experiment of the week), popular lessons, how-to, teacher promo.
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

// Most-viewed first (chemlab-core counts views); newest first if the plugin is off.
$popular = new WP_Query(
	class_exists(\ChemLab\Content\Views::class)
		? \ChemLab\Content\Views::popularQueryArgs(6)
		: ['post_type' => 'lesson', 'posts_per_page' => 6, 'orderby' => 'date', 'order' => 'DESC']
);

$featured = class_exists(\ChemLab\Content\FeaturedLesson::class) ? \ChemLab\Content\FeaturedLesson::current() : 0;
?>

<main>
	<section class="chemlab-hero">
		<div class="chemlab-wrap chemlab-hero__inner">
			<div>
				<h1><?php esc_html_e('Learn chemistry with real experiments', 'chemlab'); ?></h1>
				<p><?php esc_html_e('Watch lab videos, take short quizzes, and join your teacher’s group. Built for grades 10–12.', 'chemlab'); ?></p>
				<div class="chemlab-hero__actions">
					<a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url(get_post_type_archive_link('lesson') ?: home_url('/experiments/')); ?>">
						<?php esc_html_e('Watch experiments', 'chemlab'); ?>
					</a>
					<?php if (! is_user_logged_in()) : ?>
						<a class="chemlab-btn chemlab-btn--ghost" href="<?php echo esc_url(class_exists(\ChemLab\Users\Auth::class) ? \ChemLab\Users\Auth::url('sign-in') : wp_login_url()); ?>">
							<?php esc_html_e('Sign in', 'chemlab'); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
			<div class="chemlab-hero__board<?php echo $featured ? ' has-featured' : ''; ?>">
				<?php if ($featured) : ?>
					<?php chemlab_render_featured_lesson($featured); ?>
				<?php endif; ?>
				<?php chemlab_render_hero_tiles(); ?>
			</div>
		</div>
	</section>

	<section class="chemlab-section">
		<div class="chemlab-wrap">
			<div class="chemlab-section__head">
				<div>
					<h2><?php esc_html_e('Popular experiments', 'chemlab'); ?></h2>
					<p><?php esc_html_e('Start with the lessons students open most.', 'chemlab'); ?></p>
				</div>
				<a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url(get_post_type_archive_link('lesson') ?: home_url('/experiments/')); ?>">
					<?php esc_html_e('Open library', 'chemlab'); ?>
				</a>
			</div>

			<?php if ($popular->have_posts()) : ?>
				<div class="chemlab-card-grid">
					<?php
					while ($popular->have_posts()) {
						$popular->the_post();
						chemlab_render_lesson_card(get_the_ID());
					}
					wp_reset_postdata();
					?>
				</div>
			<?php else : ?>
				<div class="chemlab-panel">
					<p><?php esc_html_e('No lessons yet. Activate ChemLab Core and run Tools → ChemLab import.', 'chemlab'); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="chemlab-section">
		<div class="chemlab-wrap">
			<div class="chemlab-section__head">
				<div>
					<h2><?php esc_html_e('How to learn here', 'chemlab'); ?></h2>
					<p><?php esc_html_e('Three simple steps from video to result.', 'chemlab'); ?></p>
				</div>
			</div>
			<div class="chemlab-steps">
				<article class="chemlab-step">
					<div class="chemlab-step__num">1</div>
					<h3><?php esc_html_e('Watch', 'chemlab'); ?></h3>
					<p><?php esc_html_e('Open a lesson and watch the experiment video.', 'chemlab'); ?></p>
				</article>
				<article class="chemlab-step">
					<div class="chemlab-step__num">2</div>
					<h3><?php esc_html_e('Practise', 'chemlab'); ?></h3>
					<p><?php esc_html_e('Take the 5-question quiz. Guests can try; accounts save the first score.', 'chemlab'); ?></p>
				</article>
				<article class="chemlab-step">
					<div class="chemlab-step__num">3</div>
					<h3><?php esc_html_e('Join a group', 'chemlab'); ?></h3>
					<p><?php esc_html_e('Use your teacher’s invite link so your results appear in class.', 'chemlab'); ?></p>
				</article>
			</div>

			<?php if (! is_user_logged_in()) : // Signed-in users already have an account. ?>
				<?php $sign_up = class_exists(\ChemLab\Users\Auth::class) ? \ChemLab\Users\Auth::url('sign-up') : wp_registration_url(); ?>
				<div class="chemlab-promo">
					<div>
						<h2><?php esc_html_e('Are you a teacher?', 'chemlab'); ?></h2>
						<p><?php esc_html_e('Create a group, share an invite link, add lessons from the library, and see student results.', 'chemlab'); ?></p>
					</div>
					<a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url(add_query_arg('role', 'teacher', $sign_up)); ?>">
						<?php esc_html_e('Sign up', 'chemlab'); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
chemlab_document_end();
