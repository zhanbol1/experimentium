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
	$materials    = get_post_meta($post_id, 'materials', true);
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

		<?php if (is_array($materials) && $materials !== []) : ?>
			<section class="chemlab-about__block">
				<h2><?php esc_html_e('Materials', 'chemlab'); ?></h2>
				<ul class="chemlab-materials">
					<?php foreach ($materials as $item) : ?>
						<?php if (! is_array($item)) { continue; } ?>
						<li>
							<span class="chemlab-materials__type"><?php echo esc_html((string) ($item['type'] ?? '')); ?></span>
							<?php echo esc_html((string) ($item['title'] ?? '')); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
}
