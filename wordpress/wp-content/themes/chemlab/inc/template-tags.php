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

	$preview   = chemlab_lesson_preview($post_id);
	$grade     = chemlab_term_name('grade', $post_id);
	$materials = chemlab_lesson_materials_labels($post_id);
	?>
	<article class="chemlab-card">
		<a class="chemlab-card__link" href="<?php echo esc_url(get_permalink($post_id)); ?>">
			<div class="chemlab-card__media">
				<?php if ($preview !== '') : ?>
					<img class="chemlab-card__img" src="<?php echo esc_url($preview); ?>" alt="" loading="lazy" decoding="async">
				<?php endif; ?>
				<?php if ($grade !== '') : ?>
					<span class="chemlab-card__grade"><?php echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade)); ?></span>
				<?php endif; ?>
			</div>
			<div class="chemlab-card__body">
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

function chemlab_is_pdf(string $url): bool
{
	return strtolower((string) pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'pdf';
}

/**
 * Slide viewer for a PDF material; assets/js/pdf-viewer.js turns it into one page at a time.
 */
function chemlab_render_pdf_viewer(string $url, string $title): void
{
	?>
	<div class="chemlab-pdf" data-chemlab-pdf data-src="<?php echo esc_url($url); ?>" data-error="<?php esc_attr_e('The file could not be shown. Use the download button instead.', 'chemlab'); ?>" role="region" aria-label="<?php echo esc_attr($title); ?>" tabindex="0">
		<div class="chemlab-pdf__bar">
			<div class="chemlab-pdf__group">
				<button type="button" class="chemlab-pdf__btn" data-act="fullscreen" aria-label="<?php esc_attr_e('Full screen', 'chemlab'); ?>" title="<?php esc_attr_e('Full screen', 'chemlab'); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/></svg>
				</button>
				<a class="chemlab-pdf__btn" href="<?php echo esc_url($url); ?>" download aria-label="<?php esc_attr_e('Download', 'chemlab'); ?>" title="<?php esc_attr_e('Download', 'chemlab'); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>
				</a>
			</div>
			<div class="chemlab-pdf__group">
				<button type="button" class="chemlab-pdf__btn" data-act="prev" aria-label="<?php esc_attr_e('Previous slide', 'chemlab'); ?>" disabled>
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
				</button>
				<span class="chemlab-pdf__count" aria-live="polite"><span data-page>1</span> / <span data-pages>–</span></span>
				<button type="button" class="chemlab-pdf__btn" data-act="next" aria-label="<?php esc_attr_e('Next slide', 'chemlab'); ?>" disabled>
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
				</button>
			</div>
			<div class="chemlab-pdf__group chemlab-pdf__group--zoom">
				<button type="button" class="chemlab-pdf__btn" data-act="zoom-out" aria-label="<?php esc_attr_e('Zoom out', 'chemlab'); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg>
				</button>
				<span class="chemlab-pdf__zoom" data-zoom>100%</span>
				<button type="button" class="chemlab-pdf__btn" data-act="zoom-in" aria-label="<?php esc_attr_e('Zoom in', 'chemlab'); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6v12M6 12h12"/></svg>
				</button>
			</div>
		</div>
		<div class="chemlab-pdf__stage">
			<canvas aria-hidden="true"></canvas>
			<p class="chemlab-pdf__status"><?php esc_html_e('Loading…', 'chemlab'); ?></p>
		</div>
	</div>
	<?php
}

/**
 * True when the lesson has at least one PDF material, so the viewer script is only loaded where needed.
 */
function chemlab_lesson_has_pdf(int $post_id): bool
{
	foreach ((array) get_post_meta($post_id, 'materials', true) as $item) {
		if (is_array($item) && chemlab_is_pdf((string) ($item['url'] ?? ''))) {
			return true;
		}
	}
	return false;
}

function chemlab_render_lesson_about(?int $post_id = null): void
{
	$post_id   = $post_id ?: get_the_ID();
	$materials = get_post_meta($post_id, 'materials', true);
	?>
	<div class="chemlab-about">
		<?php if (! is_array($materials) || $materials === []) : ?>
			<p><?php esc_html_e('This lesson has no extra materials. Watch the video and take the quiz.', 'chemlab'); ?></p>
		<?php else : ?>
			<section class="chemlab-about__block">
				<h2><?php esc_html_e('Materials', 'chemlab'); ?></h2>
				<ul class="chemlab-materials">
					<?php foreach ($materials as $item) : ?>
						<?php
						if (! is_array($item)) {
							continue;
						}
						$type  = (string) ($item['type'] ?? '');
						$title = (string) ($item['title'] ?? '');
						$url   = (string) ($item['url'] ?? '');
						// Only PhET simulations are embedded; the plugin accepts no other simulator links.
						$is_sim = $type === 'simulator' && str_starts_with($url, 'https://phet.colorado.edu/sims/html/');
						?>
						<li>
							<span class="chemlab-materials__type"><?php echo esc_html($type); ?></span>
							<?php if ($is_sim) : ?>
								<?php echo esc_html($title); ?>
								<div class="chemlab-materials__sim">
									<iframe src="<?php echo esc_url($url); ?>" title="<?php echo esc_attr($title); ?>" loading="lazy" allowfullscreen></iframe>
								</div>
								<small class="chemlab-materials__credit">
									<?php esc_html_e('Simulation:', 'chemlab'); ?>
									<a href="https://phet.colorado.edu" rel="noopener noreferrer" target="_blank">PhET Interactive Simulations</a>, University of Colorado Boulder, CC-BY 4.0
								</small>
							<?php elseif (chemlab_is_pdf($url)) : ?>
								<?php echo esc_html($title); ?>
								<?php chemlab_render_pdf_viewer($url, $title); ?>
							<?php elseif ($url !== '') : ?>
								<a href="<?php echo esc_url($url); ?>" download><?php echo esc_html($title); ?></a>
							<?php else : ?>
								<?php echo esc_html($title); ?>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
}
