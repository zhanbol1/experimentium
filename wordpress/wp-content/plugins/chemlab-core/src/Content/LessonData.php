<?php

declare(strict_types=1);

namespace ChemLab\Content;

use RuntimeException;

/**
 * Field rules shared by the lesson editor and the JSON importer.
 */
final class LessonData
{
    public const GRADES         = [10, 11, 12];
    public const MATERIAL_TYPES = ['presentation', 'document', 'simulator'];
    public const FILE_TYPES     = ['presentation', 'document'];
    public const MAX_QUESTIONS  = 30;
    public const OPTIONS        = 4;

    /**
     * Files an administrator may attach to a lesson, by extension. Only PDF: the theme shows
     * it inside the lesson page as slides. PowerPoint and Word files are saved as PDF first.
     */
    public const FILE_MIMES = [
        'pdf' => 'application/pdf',
    ];

    /**
     * Accepts a bare 11-character ID or any common YouTube link and returns the ID.
     */
    public static function youtubeId(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return $value;
        }
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $value, $m)) {
            return $m[1];
        }

        /* translators: %s: the value that was entered */
        throw new RuntimeException(sprintf(__('"%s" is not a YouTube link or video ID.', 'chemlab'), $value));
    }

    /**
     * Credit for an embedded YouTube video: channel name and link, looked up from
     * YouTube's public oEmbed endpoint (no API key). Cached for a day.
     *
     * @return array{channel: string, url: string}
     * @throws RuntimeException When YouTube says the video doesn't exist or can't be embedded.
     */
    public static function videoCredit(string $youtubeId): array
    {
        $empty = ['channel' => '', 'url' => ''];
        if ($youtubeId === '') {
            return $empty;
        }

        $key    = 'chemlab_oembed_' . $youtubeId;
        $cached = get_transient($key);
        if (is_array($cached)) {
            return $cached;
        }

        $response = wp_remote_get(add_query_arg([
            'url'    => 'https://www.youtube.com/watch?v=' . $youtubeId,
            'format' => 'json',
        ], 'https://www.youtube.com/oembed'), ['timeout' => 8]);

        if (is_wp_error($response)) {
            return $empty; // Offline: keep going, the credit can be filled on a later save.
        }

        $code = wp_remote_retrieve_response_code($response);
        if (in_array($code, [401, 403], true)) {
            /* translators: %s: YouTube video ID */
            throw new RuntimeException(sprintf(__('The owner of video %s does not allow embedding it on other sites. Choose another video.', 'chemlab'), $youtubeId));
        }
        if (in_array($code, [400, 404], true)) {
            /* translators: %s: YouTube video ID */
            throw new RuntimeException(sprintf(__('Video %s was not found on YouTube (deleted, private or a typo).', 'chemlab'), $youtubeId));
        }

        $data   = json_decode(wp_remote_retrieve_body($response), true);
        $credit = [
            'channel' => sanitize_text_field($data['author_name'] ?? ''),
            'url'     => esc_url_raw($data['author_url'] ?? ''),
        ];
        if ($code === 200 && $credit['channel'] !== '') {
            set_transient($key, $credit, DAY_IN_SECONDS);
        }

        return $credit;
    }

    /**
     * PhET HTML5 simulations can be embedded. Accepts the simulation page
     * (phet.colorado.edu/en/simulations/build-an-atom) or the direct link to the
     * simulation file, and returns the embeddable address.
     */
    public static function simulatorUrl(string $value): string
    {
        $value = trim($value);
        if (preg_match('~^https?://phet\.colorado\.edu/(?:[a-z_-]+/)?simulations?/([a-z0-9-]+)/?(?:[?#].*)?$~i', $value, $m)) {
            $sim = strtolower($m[1]);
            return "https://phet.colorado.edu/sims/html/$sim/latest/{$sim}_all.html";
        }
        if (preg_match('~^https://phet\.colorado\.edu/sims/html/[a-z0-9-]+/[a-z0-9.-]+/[a-z0-9-]+_all\.html(?:\?[a-z0-9=&_-]*)?$~i', $value)) {
            return $value;
        }

        /* translators: %s: the value that was entered */
        throw new RuntimeException(sprintf(__('"%s" is not a PhET HTML5 simulation link. Open the simulation on phet.colorado.edu and copy the page address.', 'chemlab'), $value));
    }

    /**
     * Documents and presentations point at a file in the media library;
     * simulators at a PhET simulation.
     *
     * @return array{type: string, title: string, url: string, attachment_id?: int}
     */
    public static function material(array $m): array
    {
        $type = sanitize_key($m['type'] ?? '');
        if (! in_array($type, self::MATERIAL_TYPES, true)) {
            /* translators: %s: material type */
            throw new RuntimeException(sprintf(__('Material type "%s" must be presentation, document or simulator.', 'chemlab'), $type));
        }
        $title = sanitize_text_field($m['title'] ?? '');

        if ($type === 'simulator') {
            return ['type' => $type, 'title' => $title, 'url' => self::simulatorUrl((string) ($m['url'] ?? ''))];
        }

        $attachmentId = absint($m['attachment_id'] ?? 0);
        $file         = $attachmentId ? get_attached_file($attachmentId) : false;
        if (! $file || get_post_type($attachmentId) !== 'attachment') {
            /* translators: %s: material title */
            throw new RuntimeException(sprintf(__('Choose a file for "%s".', 'chemlab'), $title !== '' ? $title : ucfirst($type)));
        }
        if (! array_key_exists(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::FILE_MIMES)) {
            /* translators: %s: file name */
            throw new RuntimeException(sprintf(__('%s is not a PDF. Open it in PowerPoint or Word, choose File → Save as → PDF, and attach the PDF.', 'chemlab'), wp_basename($file)));
        }

        return [
            'type'          => $type,
            'title'         => $title !== '' ? $title : get_the_title($attachmentId),
            'url'           => (string) wp_get_attachment_url($attachmentId),
            'attachment_id' => $attachmentId,
        ];
    }

    /**
     * A question is complete when it has text, four filled options and a chosen answer.
     *
     * @param array{text: string, options: string[], correct: int} $q
     */
    public static function questionIsComplete(array $q): bool
    {
        return $q['text'] !== ''
            && count(array_filter($q['options'], static fn (string $o): bool => $o !== '')) === self::OPTIONS
            && $q['correct'] >= 0 && $q['correct'] < self::OPTIONS;
    }
}
