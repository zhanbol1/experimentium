<?php

declare(strict_types=1);

namespace ChemLab\Content;

/**
 * Turns Russian and Kyrgyz letters (and subscript digits in formulas) in slugs into latin ones, so a lesson titled
 * "Тепло поглощается" gets the address and export file name "teplo-pogloshchaetsya"
 * instead of WordPress's percent-encoded "%d1%82%d0%b5…".
 *
 * Slugs that were already saved percent-encoded are fixed the next time the post is saved.
 */
final class Slugs
{
    private const MAP = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh',
        'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
        'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts',
        'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu',
        'я' => 'ya',
        // Kyrgyz
        'ң' => 'ng', 'ө' => 'o', 'ү' => 'u',
        // Chemical formulas in titles: NH₄NO₃ → nh4no3, SO₄²⁻ → so42
        '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4', '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9',
        '⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4', '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9',
        '⁺' => '', '⁻' => '', '→' => '-', '⇌' => '-', '↔' => '-',
    ];

    public static function register(): void
    {
        // Before WordPress's own sanitize_title_with_dashes (priority 10), and only when saving:
        // looking up existing addresses must keep working with whatever is stored.
        add_filter('sanitize_title', [self::class, 'transliterate'], 9, 3);
    }

    /**
     * @param mixed $title WordPress and other plugins sometimes pass numbers or null through this filter.
     * @return mixed
     */
    public static function transliterate($title, $rawTitle = '', $context = 'save')
    {
        if ($context !== 'save' || ! is_string($title)) {
            return $title;
        }
        // A slug that WordPress already stored percent-encoded: decode it back to Cyrillic first.
        if (preg_match('/%[0-9a-f]{2}/i', $title)) {
            $decoded = rawurldecode($title);
            if (seems_utf8($decoded)) {
                $title = $decoded;
            }
        }
        if (! preg_match('/[^\x00-\x7F]/', $title)) {
            return $title; // Plain latin: nothing to convert.
        }

        return strtr(mb_strtolower($title, 'UTF-8'), self::MAP);
    }
}
