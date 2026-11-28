<?php
/**
 * Print helpers used by PHP pattern files and classic template overrides.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

function chemlab_render_element_tile(
	string $symbol,
	int $number,
	string $name = '',
	string $tone = 'blue'
): void {
	$tones = ['blue', 'peach', 'yellow', 'pink'];
	if (! in_array($tone, $tones, true)) {
		$tone = 'blue';
	}
	?>
	<div class="chemlab-tile chemlab-tile--<?php echo esc_attr($tone); ?>">
		<span class="chemlab-tile__number"><?php echo esc_html((string) $number); ?></span>
		<span class="chemlab-tile__symbol"><?php echo esc_html($symbol); ?></span>
		<?php if ($name !== '') : ?>
			<span class="chemlab-tile__name"><?php echo esc_html($name); ?></span>
		<?php endif; ?>
	</div>
	<?php
}

function chemlab_render_lesson_card(?int $post_id = null): void
{
	$post_id = $post_id ?: get_the_ID();
	if (! $post_id) {
		return;
	}

	$element   = chemlab_lesson_element($post_id);
	$grade     = chemlab_term_name('grade', $post_id);
	$topic     = chemlab_term_name('topic', $post_id);
	$materials = chemlab_lesson_materials_labels($post_id);
	$tones     = ['blue', 'peach', 'yellow', 'pink'];
	$tone      = $tones[$element['number'] % count($tones)];
	?>
	<article class="chemlab-card">
		<a class="chemlab-card__link" href="<?php echo esc_url(get_permalink($post_id)); ?>">
			<div class="chemlab-card__media">
				<?php if ($grade !== '') : ?>
					<span class="chemlab-card__grade"><?php echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade)); ?></span>
				<?php endif; ?>
				<?php
				chemlab_render_element_tile(
					$element['symbol'] !== '' ? $element['symbol'] : '?',
					$element['number'] > 0 ? $element['number'] : 0,
					'',
					$tone
				);
				?>
			</div>
			<div class="chemlab-card__body">
				<?php if ($topic !== '') : ?>
					<p class="chemlab-card__topic"><?php echo esc_html($topic); ?></p>
				<?php endif; ?>
				<h3 class="chemlab-card__title"><?php echo esc_html(get_the_title($post_id)); ?></h3>
				<p class="chemlab-card__materials"><?php echo esc_html(implode(' · ', $materials)); ?></p>
			</div>
		</a>
	</article>
	<?php
}

function chemlab_render_lesson_video(?int $post_id = null): void
{
	$post_id     = $post_id ?: get_the_ID();
	$youtube_ru  = (string) get_post_meta($post_id, 'youtube_id_ru', true);
	$youtube_ky  = (string) get_post_meta($post_id, 'youtube_id_ky', true);
	$credit      = get_post_meta($post_id, 'video_credit', true);
	$channel     = is_array($credit) ? (string) ($credit['channel'] ?? '') : '';
	$channel_url = is_array($credit) ? (string) ($credit['url'] ?? '') : '';
	$active_id   = $youtube_ru !== '' ? $youtube_ru : $youtube_ky;
	?>
	<section class="chemlab-video" data-chemlab-video>
		<div class="chemlab-video__frame">
			<?php if ($active_id !== '') : ?>
				<iframe
					class="chemlab-video__iframe"
					src="<?php echo esc_url('https://www.youtube-nocookie.com/embed/' . rawurlencode($active_id)); ?>"
					title="<?php echo esc_attr(get_the_title($post_id)); ?>"
					allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
					allowfullscreen
					loading="lazy"
					data-ru="<?php echo esc_attr($youtube_ru); ?>"
					data-ky="<?php echo esc_attr($youtube_ky); ?>"
				></iframe>
			<?php else : ?>
				<div class="chemlab-video__placeholder">
					<span class="chemlab-video__play" aria-hidden="true">▶</span>
					<p><?php esc_html_e('Video coming soon', 'chemlab'); ?></p>
				</div>
			<?php endif; ?>
		</div>

		<?php if ($youtube_ru !== '' && $youtube_ky !== '') : ?>
			<div class="chemlab-video__langs" role="group" aria-label="<?php esc_attr_e('Video language', 'chemlab'); ?>">
				<button type="button" class="is-active" data-lang="ru">RU</button>
				<button type="button" data-lang="ky">KY</button>
			</div>
		<?php endif; ?>

		<?php if ($channel !== '') : ?>
			<p class="chemlab-video__credit">
				<?php esc_html_e('Video:', 'chemlab'); ?>
				<?php if ($channel_url !== '') : ?>
					<a href="<?php echo esc_url($channel_url); ?>" rel="noopener noreferrer" target="_blank">
						<?php echo esc_html($channel); ?>
					</a>
				<?php else : ?>
					<?php echo esc_html($channel); ?>
				<?php endif; ?>
				<?php esc_html_e('on YouTube', 'chemlab'); ?>
			</p>
		<?php endif; ?>
	</section>
	<?php
}

function chemlab_render_lesson_about(?int $post_id = null): void
{
	$post_id      = $post_id ?: get_the_ID();
	$goal         = (string) get_post_meta($post_id, 'goal', true);
	$reagents     = get_post_meta($post_id, 'reagents', true);
	$procedure    = get_post_meta($post_id, 'procedure', true);
	$observations = get_post_meta($post_id, 'observations', true);
	$safety       = (string) get_post_meta($post_id, 'safety', true);
	?>
	<div class="chemlab-about">
		<?php if ($goal !== '') : ?>
			<section class="chemlab-about__block">
				<h2><?php esc_html_e('Goal', 'chemlab'); ?></h2>
				<p><?php echo esc_html($goal); ?></p>
			</section>
		<?php endif; ?>

		<?php if (is_array($reagents) && $reagents !== []) : ?>
			<section class="chemlab-about__block">
				<h2><?php esc_html_e('Reagents & equipment', 'chemlab'); ?></h2>
				<ul>
					<?php foreach ($reagents as $item) : ?>
						<li><?php echo esc_html((string) $item); ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if (is_array($procedure) && $procedure !== []) : ?>
			<section class="chemlab-about__block">
				<h2><?php esc_html_e('Procedure', 'chemlab'); ?></h2>
				<ol>
					<?php foreach ($procedure as $step) : ?>
						<li><?php echo esc_html((string) $step); ?></li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endif; ?>

		<?php if (is_array($observations) && $observations !== []) : ?>
			<section class="chemlab-about__block">
				<h2><?php esc_html_e('Observations', 'chemlab'); ?></h2>
				<div class="chemlab-observations">
					<?php foreach ($observations as $obs) : ?>
						<?php
						if (! is_array($obs)) {
							continue;
						}
						$tone = sanitize_html_class((string) ($obs['color'] ?? 'blue'));
						?>
						<article class="chemlab-obs chemlab-obs--<?php echo esc_attr($tone); ?>">
							<h3><?php echo esc_html((string) ($obs['title'] ?? '')); ?></h3>
							<?php if (! empty($obs['equation'])) : ?>
								<p class="chemlab-obs__eq"><code><?php echo esc_html((string) $obs['equation']); ?></code></p>
							<?php endif; ?>
							<?php if (! empty($obs['note'])) : ?>
								<p><?php echo esc_html((string) $obs['note']); ?></p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ($safety !== '') : ?>
			<section class="chemlab-about__block chemlab-about__safety">
				<h2><?php esc_html_e('Safety', 'chemlab'); ?></h2>
				<p><?php echo esc_html($safety); ?></p>
			</section>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * @return array{presentation:list<array>,model:list<array>,simulator:list<array>,document:list<array>}
 */
function chemlab_lesson_materials_grouped(?int $post_id = null): array
{
	$post_id = $post_id ?: get_the_ID();
	$raw     = get_post_meta($post_id, 'materials', true);
	$grouped = [
		'presentation' => [],
		'model'        => [],
		'simulator'    => [],
		'document'     => [],
	];

	if (! is_array($raw)) {
		return $grouped;
	}

	foreach ($raw as $item) {
		if (! is_array($item)) {
			continue;
		}
		$type = (string) ($item['type'] ?? '');
		if (! isset($grouped[$type])) {
			continue;
		}
		$grouped[$type][] = $item;
	}

	return $grouped;
}

function chemlab_render_material_list(array $items, string $empty_message): void
{
	if ($items === []) {
		echo '<p class="chemlab-empty">' . esc_html($empty_message) . '</p>';
		return;
	}
	echo '<ul class="chemlab-resource-list">';
	foreach ($items as $item) {
		$title = (string) ($item['title'] ?? __('Open resource', 'chemlab'));
		$url   = (string) ($item['url'] ?? '');
		echo '<li>';
		if ($url !== '') {
			printf(
				'<a class="chemlab-resource-link" href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
				esc_url($url),
				esc_html($title)
			);
		} else {
			echo esc_html($title);
		}
		echo '</li>';
	}
	echo '</ul>';
}

function chemlab_render_lesson_activity_switcher(?int $post_id = null): void
{
	$post_id  = $post_id ?: (int) get_the_ID();
	$grouped  = chemlab_lesson_materials_grouped($post_id);
	$quiz_id  = 0;
	$questions = [];

	if (class_exists('\\ChemLab\\Quiz\\QuizService')) {
		$quiz_id   = \ChemLab\Quiz\QuizService::quizIdForLesson($post_id);
		$questions = $quiz_id > 0 ? \ChemLab\Quiz\QuizService::publicQuestions($quiz_id) : [];
	}
	?>
	<div class="chemlab-activity" data-chemlab-tabs>
		<div class="chemlab-activity__nav" role="tablist" aria-label="<?php esc_attr_e('Lesson materials', 'chemlab'); ?>">
			<button type="button" class="chemlab-activity__btn is-active" role="tab" aria-selected="true" data-tab="presentation">
				<span class="chemlab-activity__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
				</span>
				<span><?php esc_html_e('Presentations', 'chemlab'); ?></span>
			</button>
			<button type="button" class="chemlab-activity__btn" role="tab" aria-selected="false" data-tab="video">
				<span class="chemlab-activity__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 6 3-6 3V9z"/></svg>
				</span>
				<span><?php esc_html_e('Video', 'chemlab'); ?></span>
			</button>
			<button type="button" class="chemlab-activity__btn" role="tab" aria-selected="false" data-tab="model">
				<span class="chemlab-activity__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 20 7.5v9L12 21 4 16.5v-9L12 3z"/><path d="M12 12 20 7.5M12 12v9M12 12 4 7.5"/></svg>
				</span>
				<span><?php esc_html_e('3D Models', 'chemlab'); ?></span>
			</button>
			<button type="button" class="chemlab-activity__btn" role="tab" aria-selected="false" data-tab="simulator">
				<span class="chemlab-activity__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="6" y="3" width="4" height="10" rx="1"/><path d="M8 13v4M5 21h6M15 8h4v10h-4z"/></svg>
				</span>
				<span><?php esc_html_e('Simulators', 'chemlab'); ?></span>
			</button>
			<button type="button" class="chemlab-activity__btn" role="tab" aria-selected="false" data-tab="quiz">
				<span class="chemlab-activity__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h8l4 4v14H7V3z"/><path d="M15 3v4h4M9 13h6M9 17h4"/></svg>
				</span>
				<span><?php esc_html_e('Exercises', 'chemlab'); ?></span>
			</button>
		</div>

		<div class="chemlab-panel" data-panel="presentation" role="tabpanel">
			<h2 class="chemlab-panel__title"><?php esc_html_e('Presentations', 'chemlab'); ?></h2>
			<?php
			chemlab_render_material_list(
				$grouped['presentation'],
				__('No presentation uploaded for this lesson yet.', 'chemlab')
			);
			?>
			<details class="chemlab-about-details">
				<summary><?php esc_html_e('About this experiment', 'chemlab'); ?></summary>
				<?php chemlab_render_lesson_about($post_id); ?>
			</details>
		</div>

		<div class="chemlab-panel" data-panel="video" role="tabpanel" hidden>
			<h2 class="chemlab-panel__title"><?php esc_html_e('Video', 'chemlab'); ?></h2>
			<?php chemlab_render_lesson_video($post_id); ?>
		</div>

		<div class="chemlab-panel" data-panel="model" role="tabpanel" hidden>
			<h2 class="chemlab-panel__title"><?php esc_html_e('3D Models', 'chemlab'); ?></h2>
			<?php
			chemlab_render_material_list(
				$grouped['model'],
				__('No 3D model linked for this lesson yet.', 'chemlab')
			);
			?>
		</div>

		<div class="chemlab-panel" data-panel="simulator" role="tabpanel" hidden>
			<h2 class="chemlab-panel__title"><?php esc_html_e('Simulators', 'chemlab'); ?></h2>
			<?php
			chemlab_render_material_list(
				$grouped['simulator'],
				__('No simulator linked for this lesson yet.', 'chemlab')
			);
			?>
		</div>

		<div class="chemlab-panel" data-panel="quiz" role="tabpanel" hidden>
			<h2 class="chemlab-panel__title"><?php esc_html_e('Exercises', 'chemlab'); ?></h2>
			<?php chemlab_render_lesson_quiz($quiz_id, $questions); ?>
		</div>
	</div>
	<?php
}

/**
 * @param list<array{text:string,options:list<string>}> $questions
 */
function chemlab_render_lesson_quiz(int $quiz_id, array $questions): void
{
	if ($quiz_id <= 0 || $questions === []) {
		echo '<p class="chemlab-empty">' . esc_html__('No quiz is available for this lesson yet.', 'chemlab') . '</p>';
		return;
	}
	?>
	<div
		class="chemlab-quiz"
		data-chemlab-quiz
		data-quiz-id="<?php echo esc_attr((string) $quiz_id); ?>"
		data-rest-url="<?php echo esc_url(rest_url('chemlab/v1/quizzes/' . $quiz_id . '/check')); ?>"
		data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
	>
		<form class="chemlab-quiz__form">
			<?php foreach ($questions as $index => $question) : ?>
				<fieldset class="chemlab-quiz__question" data-question-index="<?php echo esc_attr((string) $index); ?>">
					<legend>
						<span class="chemlab-quiz__qnum"><?php echo esc_html(sprintf(__('Question %d', 'chemlab'), $index + 1)); ?></span>
						<?php echo esc_html((string) ($question['text'] ?? '')); ?>
					</legend>
					<div class="chemlab-quiz__options">
						<?php foreach (($question['options'] ?? []) as $optIndex => $option) : ?>
							<label class="chemlab-quiz__option">
								<input
									type="radio"
									name="q<?php echo esc_attr((string) $index); ?>"
									value="<?php echo esc_attr((string) $optIndex); ?>"
									required
								>
								<span><?php echo esc_html((string) $option); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>

			<button type="submit" class="chemlab-btn chemlab-btn--green chemlab-quiz__submit">
				<?php esc_html_e('Check answers', 'chemlab'); ?>
			</button>
		</form>

		<div class="chemlab-quiz__result" data-quiz-result hidden>
			<p class="chemlab-quiz__score" data-quiz-score></p>
			<p class="chemlab-quiz__detail" data-quiz-detail></p>
			<p class="chemlab-quiz__note">
				<?php if (is_user_logged_in()) : ?>
					<?php esc_html_e('Your first attempt can be saved to your dashboard (coming next).', 'chemlab'); ?>
				<?php else : ?>
					<?php esc_html_e('Log in to save your result. Guests can practise, but scores are not stored.', 'chemlab'); ?>
				<?php endif; ?>
			</p>
			<button type="button" class="chemlab-btn chemlab-btn--yellow" data-quiz-retry>
				<?php esc_html_e('Try again', 'chemlab'); ?>
			</button>
		</div>
	</div>
	<?php
}
