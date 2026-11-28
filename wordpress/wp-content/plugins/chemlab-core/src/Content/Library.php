<?php

declare(strict_types=1);

namespace ChemLab\Content;

use WP_Query;

/**
 * Experiments library (/experiments/, design p.3): filters, search and sort.
 *
 * Everything is in the URL, so a filtered page can be shared and works without JS:
 *   ?grade=10,11&topic=heat-effect&material=video&s=copper&sort=popular
 * Several values of one filter match any of them; different filters must all match.
 * Checkbox forms without JS send grade[]=10&grade[]=11, which is read the same way.
 */
final class Library
{
    /** Filters, each a taxonomy on `lesson` (PLAN.md section 4). */
    public const FILTERS = ['grade', 'topic', 'material'];

    public const SORTS = ['newest', 'popular'];

    private const PER_PAGE = 12;

    public static function register(): void
    {
        add_filter('query_vars', static function (array $vars): array {
            $vars[] = 'sort';
            return $vars;
        });
        add_action('pre_get_posts', [self::class, 'filter']);
    }

    public static function filter(WP_Query $query): void
    {
        if (is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive('lesson')) {
            return;
        }

        $selection = self::selection();

        $query->set('post_type', 'lesson');
        $query->set('posts_per_page', self::PER_PAGE);

        // WordPress reads ?grade=… itself as a taxonomy query var; replace that with our own tax_query.
        $taxQuery = [];
        foreach (self::FILTERS as $taxonomy) {
            $query->set($taxonomy, '');
            if ($selection[$taxonomy]) {
                $taxQuery[] = ['taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $selection[$taxonomy]];
            }
        }
        if ($taxQuery) {
            $query->set('tax_query', ['relation' => 'AND'] + $taxQuery);
        }

        $query->set('s', $selection['s']);

        if ($selection['sort'] === 'popular') {
            $args = Views::popularQueryArgs(self::PER_PAGE);
            $query->set('meta_query', $args['meta_query']);
            $query->set('orderby', $args['orderby']);
        } else {
            $query->set('orderby', ['date' => 'DESC', 'ID' => 'DESC']);
        }
    }

    /**
     * The visitor's current choices, cleaned.
     *
     * @return array{grade: list<string>, topic: list<string>, material: list<string>, s: string, sort: string}
     */
    public static function selection(): array
    {
        $selection = [];
        foreach (self::FILTERS as $taxonomy) {
            $selection[$taxonomy] = self::slugs(wp_unslash($_GET[$taxonomy] ?? []));
        }
        $selection['s'] = sanitize_text_field(wp_unslash((string) ($_GET['s'] ?? '')));

        $sort              = sanitize_key((string) ($_GET['sort'] ?? ''));
        $selection['sort'] = in_array($sort, self::SORTS, true) ? $sort : 'newest';

        return $selection;
    }

    /**
     * URL of the library with these choices; empty filters and the default sort are left out.
     *
     * @param array<string, mixed> $selection Same shape as selection().
     */
    public static function url(array $selection): string
    {
        $args = [];
        foreach (self::FILTERS as $taxonomy) {
            if (! empty($selection[$taxonomy])) {
                $args[$taxonomy] = implode(',', $selection[$taxonomy]);
            }
        }
        if (($selection['s'] ?? '') !== '') {
            $args['s'] = $selection['s'];
        }
        if (($selection['sort'] ?? 'newest') !== 'newest') {
            $args['sort'] = $selection['sort'];
        }

        $base = (string) (get_post_type_archive_link('lesson') ?: home_url('/experiments/'));

        return $args ? add_query_arg(array_map('rawurlencode', $args), $base) : $base;
    }

    /**
     * Accepts "10,11", ["10", "11"] or a mix, and returns unique term slugs.
     *
     * @param mixed $raw
     * @return list<string>
     */
    private static function slugs($raw): array
    {
        $values = is_array($raw) ? $raw : explode(',', (string) $raw);
        $slugs  = [];
        foreach ($values as $value) {
            if (! is_scalar($value)) {
                continue;
            }
            foreach (explode(',', (string) $value) as $part) {
                $slug = sanitize_title($part);
                if ($slug !== '') {
                    $slugs[] = $slug;
                }
            }
        }

        return array_values(array_unique(array_slice($slugs, 0, 30)));
    }
}
