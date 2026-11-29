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
				<button type="button" class="is-active" aria-pressed="true" data-lang="ru">RU</button>
				<button type="button" aria-pressed="false" data-lang="ky">KY</button>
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

/**
 * Breadcrumb above the lesson title: Home / Experiments / Grade N / lesson.
 * The grade crumb opens the library filtered by that grade (/experiments/?grade=N).
 */
function chemlab_render_lesson_breadcrumb(int $post_id): void
{
	$library = (string) (get_post_type_archive_link('lesson') ?: home_url('/experiments/'));
	$terms   = get_the_terms($post_id, 'grade');
	$grade   = is_array($terms) && $terms !== [] ? $terms[0] : null;
	?>
	<nav class="chemlab-breadcrumb" aria-label="<?php esc_attr_e('Breadcrumb', 'chemlab'); ?>">
		<ol>
			<li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'chemlab'); ?></a></li>
			<li><a href="<?php echo esc_url($library); ?>"><?php esc_html_e('Experiments', 'chemlab'); ?></a></li>
			<?php if ($grade) : ?>
				<li>
					<a href="<?php echo esc_url(add_query_arg('grade', $grade->slug, $library)); ?>">
						<?php /* translators: %s: grade number */ echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade->name)); ?>
					</a>
				</li>
			<?php endif; ?>
			<li><span aria-current="page"><?php echo esc_html(get_the_title($post_id)); ?></span></li>
		</ol>
	</nav>
	<?php
}

/**
 * Round previous / next buttons beside the title, moving through lessons of the same grade.
 * Must run inside the loop (uses the global post).
 */
function chemlab_render_lesson_pager(): void
{
	$links = [
		'prev' => get_adjacent_post(true, '', true, 'grade'),
		'next' => get_adjacent_post(true, '', false, 'grade'),
	];
	if (! $links['prev'] && ! $links['next']) {
		return;
	}
	$labels = [
		/* translators: %s: lesson title */
		'prev' => __('Previous lesson: %s', 'chemlab'),
		/* translators: %s: lesson title */
		'next' => __('Next lesson: %s', 'chemlab'),
	];
	$paths = ['prev' => 'M15 6l-6 6 6 6', 'next' => 'M9 6l6 6-6 6'];
	?>
	<nav class="chemlab-pager" aria-label="<?php esc_attr_e('More lessons in this grade', 'chemlab'); ?>">
		<?php foreach ($links as $dir => $post) : ?>
			<?php if ($post instanceof WP_Post) : ?>
				<?php $label = sprintf($labels[$dir], get_the_title($post)); ?>
				<a class="chemlab-pager__btn" href="<?php echo esc_url(get_permalink($post)); ?>" rel="<?php echo esc_attr($dir); ?>" aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr($paths[$dir]); ?>"/></svg>
				</a>
			<?php else : ?>
				<span class="chemlab-pager__btn is-disabled" aria-hidden="true">
					<svg viewBox="0 0 24 24"><path d="<?php echo esc_attr($paths[$dir]); ?>"/></svg>
				</span>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>
	<?php
}

/**
 * The lesson's tabs, in display order. A tab is listed only when the lesson has that content;
 * the video tab is always kept so a lesson without anything still shows its placeholder.
 *
 * @return array<string, array{label: string, icon: string, count: int, items: list<array>}>
 */
function chemlab_lesson_tabs(int $post_id): array
{
	$files = [];
	$sims  = [];
	foreach ((array) get_post_meta($post_id, 'materials', true) as $item) {
		if (! is_array($item)) {
			continue;
		}
		$type = (string) ($item['type'] ?? '');
		if ($type === 'presentation' || $type === 'document') {
			$files[] = $item;
		} elseif ($type === 'simulator' && str_starts_with((string) ($item['url'] ?? ''), 'https://phet.colorado.edu/sims/html/')) {
			// Only PhET simulations are embedded; the plugin accepts no other simulator links.
			$sims[] = $item;
		}
	}
	$has_quiz = class_exists(\ChemLab\Quiz\Quiz::class) && \ChemLab\Quiz\Quiz::forLesson($post_id) > 0;

	$tabs = [
		'video' => [
			'label' => __('Video', 'chemlab'),
			'icon'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3z"/>',
			'count' => 0,
			'items' => [],
		],
	];
	if ($files !== []) {
		$tabs['slides'] = [
			'label' => __('Presentations', 'chemlab'),
			'icon'  => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8M8 12V9M12 12V7M16 12v-2"/>',
			'count' => count($files),
			'items' => $files,
		];
	}
	if ($sims !== []) {
		$tabs['simulators'] = [
			'label' => __('Simulators', 'chemlab'),
			'icon'  => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3"/><path d="M7.5 15h9"/>',
			'count' => count($sims),
			'items' => $sims,
		];
	}
	if ($has_quiz) {
		$tabs['quiz'] = [
			'label' => __('Quiz', 'chemlab'),
			'icon'  => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 3v2h6V3M9 11l1.5 1.5L13 10M9 16h6"/>',
			'count' => 0,
			'items' => [],
		];
	}

	return $tabs;
}

/**
 * Big tab buttons (Video / Presentations / Simulators / Quiz) and their panels.
 * assets/js/lesson-tabs.js switches them; without JS only the first panel is shown.
 */
function chemlab_render_lesson_tabs(int $post_id): void
{
	$tabs  = chemlab_lesson_tabs($post_id);
	$first = array_key_first($tabs);
	?>
	<div class="chemlab-lesson-tabs" data-chemlab-tabs>
		<div class="chemlab-lesson-tabs__list" role="tablist" aria-label="<?php esc_attr_e('Lesson materials', 'chemlab'); ?>">
			<?php foreach ($tabs as $key => $tab) : ?>
				<?php $on = $key === $first; ?>
				<button type="button" role="tab" class="chemlab-lesson-tab<?php echo $on ? ' is-active' : ''; ?>"
					id="chemlab-tab-<?php echo esc_attr($key); ?>"
					aria-controls="chemlab-panel-<?php echo esc_attr($key); ?>"
					aria-selected="<?php echo $on ? 'true' : 'false'; ?>"
					tabindex="<?php echo $on ? '0' : '-1'; ?>"
					data-tab="<?php echo esc_attr($key); ?>">
					<svg class="chemlab-lesson-tab__icon" viewBox="0 0 24 24" aria-hidden="true"><?php echo $tab['icon']; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG markup above. ?></svg>
					<span><?php echo esc_html($tab['label']); ?></span>
					<?php if ($tab['count'] > 1) : ?>
						<span class="chemlab-lesson-tab__count"><?php echo esc_html((string) $tab['count']); ?></span>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>

		<?php foreach ($tabs as $key => $tab) : ?>
			<section class="chemlab-lesson-panel chemlab-lesson-panel--<?php echo esc_attr($key); ?>"
				id="chemlab-panel-<?php echo esc_attr($key); ?>"
				role="tabpanel"
				aria-labelledby="chemlab-tab-<?php echo esc_attr($key); ?>"
				tabindex="0"
				data-panel="<?php echo esc_attr($key); ?>"
				<?php echo $key === $first ? '' : 'hidden'; ?>>
				<?php
				if ($key === 'video') {
					chemlab_render_lesson_video($post_id);
					if (isset($tabs['quiz'])) {
						?>
						<div class="chemlab-lesson-next">
							<p><?php esc_html_e('Watched the experiment? Check what you learned.', 'chemlab'); ?></p>
							<a class="chemlab-btn chemlab-btn--green" href="#quiz" data-goto="quiz"><?php esc_html_e('Take the quiz', 'chemlab'); ?></a>
						</div>
						<?php
					}
				} elseif ($key === 'slides') {
					chemlab_render_lesson_files($tab['items']);
				} elseif ($key === 'simulators') {
					chemlab_render_lesson_simulators($tab['items']);
				} elseif ($key === 'quiz') {
					\ChemLab\Quiz\QuizView::render($post_id);
				}
				?>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Presentations and documents: PDFs open in the slide viewer, anything else is a download link.
 *
 * @param list<array{title?: string, url?: string}> $items
 */
function chemlab_render_lesson_files(array $items): void
{
	foreach ($items as $item) {
		$title = (string) ($item['title'] ?? '');
		$url   = (string) ($item['url'] ?? '');
		?>
		<div class="chemlab-lesson-item">
			<?php if (count($items) > 1 && $title !== '') : ?>
				<h2 class="chemlab-lesson-item__title"><?php echo esc_html($title); ?></h2>
			<?php endif; ?>
			<?php if (chemlab_is_pdf($url)) : ?>
				<?php chemlab_render_pdf_viewer($url, $title); ?>
			<?php elseif ($url !== '') : ?>
				<a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url($url); ?>" download><?php echo esc_html($title !== '' ? $title : __('Download', 'chemlab')); ?></a>
			<?php endif; ?>
		</div>
		<?php
	}
}

/**
 * Embedded PhET simulations with their required credit.
 *
 * @param list<array{title?: string, url?: string}> $items
 */
function chemlab_render_lesson_simulators(array $items): void
{
	foreach ($items as $item) {
		$title = (string) ($item['title'] ?? '');
		?>
		<div class="chemlab-lesson-item">
			<?php if ($title !== '') : ?>
				<h2 class="chemlab-lesson-item__title"><?php echo esc_html($title); ?></h2>
			<?php endif; ?>
			<div class="chemlab-sim">
				<iframe src="<?php echo esc_url((string) ($item['url'] ?? '')); ?>" title="<?php echo esc_attr($title); ?>" loading="lazy" allowfullscreen></iframe>
			</div>
			<p class="chemlab-sim__credit">
				<?php esc_html_e('Simulation:', 'chemlab'); ?>
				<a href="https://phet.colorado.edu" rel="noopener noreferrer" target="_blank">PhET Interactive Simulations</a>, University of Colorado Boulder, CC-BY 4.0
			</p>
		</div>
		<?php
	}
}

/**
 * Home hero: the "Experiment of the week" card (design p.1). The lesson comes from
 * chemlab-core (FeaturedLesson::current(): the admin's pick, else the most-viewed lesson).
 */
function chemlab_render_featured_lesson(int $post_id): void
{
	$preview   = chemlab_lesson_preview($post_id);
	$grade     = chemlab_term_name('grade', $post_id);
	?>
	<a class="chemlab-featured" href="<?php echo esc_url(get_permalink($post_id)); ?>">
		<?php if ($preview !== '') : ?>
			<img class="chemlab-featured__img" src="<?php echo esc_url($preview); ?>" alt="" decoding="async">
		<?php endif; ?>
		<span class="chemlab-featured__badge"><?php esc_html_e('Experiment of the week', 'chemlab'); ?></span>
		<span class="chemlab-featured__bottom">
			<span class="chemlab-featured__text">
				<span class="chemlab-featured__title"><?php echo esc_html(get_the_title($post_id)); ?></span>
				<?php if ($grade !== '') : ?>
					<span class="chemlab-featured__grade"><?php /* translators: %s: grade number */ echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade)); ?></span>
				<?php endif; ?>
			</span>
			<span class="chemlab-featured__play" aria-hidden="true">
				<svg viewBox="0 0 24 24"><path d="M8 5.5v13l10.5-6.5z"/></svg>
			</span>
		</span>
	</a>
	<?php
}

/**
 * Decorative element tiles around the featured card. Colours follow the element type, as in
 * the design: blue non-metals, peach alkali metals, yellow transition metals, pink halogens.
 */
function chemlab_render_hero_tiles(): void
{
	$tiles = [
		['H', 1, __('Hydrogen', 'chemlab'), 'blue'],
		['C', 6, __('Carbon', 'chemlab'), 'blue'],
		['N', 7, __('Nitrogen', 'chemlab'), 'blue'],
		['O', 8, __('Oxygen', 'chemlab'), 'blue'],
		['Na', 11, __('Sodium', 'chemlab'), 'peach'],
		['Cl', 17, __('Chlorine', 'chemlab'), 'pink'],
		['Fe', 26, __('Iron', 'chemlab'), 'yellow'],
		['Ag', 47, __('Silver', 'chemlab'), 'yellow'],
	];
	?>
	<div class="chemlab-hero__tiles" aria-hidden="true">
		<?php foreach ($tiles as [$symbol, $number, $name, $tone]) : ?>
			<?php chemlab_render_element_tile($symbol, $number, $name, $tone); ?>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * One group of library filter checkboxes (Grade / Materials / Topic).
 * Named name[] so the form works without JS; assets/js/library.js shortens it to name=a,b.
 *
 * @param array<string, string> $options Term slug => label.
 * @param list<string>          $checked Slugs that are ticked.
 */
function chemlab_render_filter_group(string $name, string $legend, array $options, array $checked): void
{
	if ($options === []) {
		return;
	}
	?>
	<fieldset class="chemlab-filters__group">
		<legend><?php echo esc_html($legend); ?></legend>
		<?php foreach ($options as $slug => $label) : ?>
			<label class="chemlab-check">
				<input type="checkbox" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr((string) $slug); ?>" <?php checked(in_array((string) $slug, $checked, true)); ?>>
				<span><?php echo esc_html($label); ?></span>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<?php
}
