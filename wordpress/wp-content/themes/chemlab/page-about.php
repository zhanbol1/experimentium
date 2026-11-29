<?php
/**
 * Template for the About Us page (slug: about).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();
?>

<main class="chemlab-about-page">
	<section class="chemlab-about-hero">
		<div class="chemlab-wrap">
			<p class="chemlab-about-hero__eyebrow"><?php esc_html_e('About us', 'chemlab'); ?></p>
			<h1><?php esc_html_e('ChemistryLab helps students learn chemistry through real experiments', 'chemlab'); ?></h1>
			<p>
				<?php esc_html_e('We are building a learning platform for grades 9–11: watch experiment videos, practise with short quizzes, and join your teacher’s class group.', 'chemlab'); ?>
			</p>
		</div>
	</section>

	<section class="chemlab-section">
		<div class="chemlab-wrap chemlab-about-grid">
			<article class="chemlab-step">
				<div class="chemlab-step__num">1</div>
				<h2><?php esc_html_e('What this website is', 'chemlab'); ?></h2>
				<p>
					<?php esc_html_e('ChemistryLab is a chemistry learning site for school students preparing for exams like ORT. Lessons combine video, presentations, optional simulators, and exercises in one place.', 'chemlab'); ?>
				</p>
			</article>

			<article class="chemlab-step">
				<div class="chemlab-step__num">2</div>
				<h2><?php esc_html_e('Who it is for', 'chemlab'); ?></h2>
				<p>
					<?php esc_html_e('Students explore the experiment library and take quizzes. Teachers create groups, share invite links, assign lessons, and follow student results. Administrators publish the shared lesson content.', 'chemlab'); ?>
				</p>
			</article>

			<article class="chemlab-step">
				<div class="chemlab-step__num">3</div>
				<h2><?php esc_html_e('How learning works', 'chemlab'); ?></h2>
				<p>
					<?php esc_html_e('Open a lesson, study the materials, then complete the exercise. Guests can practise freely. Logged-in students can save their first quiz attempt and join a teacher’s group.', 'chemlab'); ?>
				</p>
			</article>
		</div>
	</section>

	<section class="chemlab-section" style="padding-top:0">
		<div class="chemlab-wrap">
			<div class="chemlab-promo">
				<div>
					<h2><?php esc_html_e('Ready to explore?', 'chemlab'); ?></h2>
					<p><?php esc_html_e('Browse the experiments library and try a quiz on any lesson.', 'chemlab'); ?></p>
				</div>
				<a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url(get_post_type_archive_link('lesson') ?: home_url('/experiments/')); ?>">
					<?php esc_html_e('Open experiments', 'chemlab'); ?>
				</a>
			</div>

			<div class="chemlab-panel" style="margin-top:1.25rem">
				<h2 style="margin-top:0"><?php esc_html_e('Contact', 'chemlab'); ?></h2>
				<p style="margin-bottom:0">
					<?php esc_html_e('Organization:', 'chemlab'); ?> ChemistryLab<br>
					<?php esc_html_e('Website:', 'chemlab'); ?> chemistrylab.local<br>
					<?php esc_html_e('Email:', 'chemlab'); ?>
					<a href="mailto:info@chemistrylab.local">info@chemistrylab.local</a>
				</p>
			</div>
		</div>
	</section>
</main>

<?php
chemlab_document_end();
