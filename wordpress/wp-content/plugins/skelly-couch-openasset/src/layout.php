<?php

/**
 * Fills the layout of a new project (the theme's "Project layout" pattern) with OpenAsset's texts and photos, once, when
 * its draft is created. After that the page is the editors'.
 *
 * Blocks are found by their name in the List View: "Introduction", "Context", "Passive design", "Active design",
 * "Conclusion", "Quote 1" / "Quote 1: who said it" (and 2) and "Photo 1", "Photo 2"… A block with that name and
 * something in it already is left alone, and a name that isn't there is skipped, so editors can change the pattern. The
 * rest of the content stays letter by letter.
 */

namespace SkellyCouch\OpenAsset;

/** Texts: the block's name = the name in FIELDS */
const LAYOUT_TEXTS = ['Introduction', 'Context', 'Passive design', 'Active design', 'Conclusion'];

function filled_layout(string $layout, int $record): string
{
    foreach (LAYOUT_TEXTS as $name) {
        $text = record_value('project', $record, FIELDS['project'][$name]);
        if ($text) {
            $layout = fill_block($layout, 'paragraph', $name, fn ($block) => filled_paragraph($block, explode("\n", $text)));
        }
    }

    foreach (quotes_in((string) record_value('project', $record, FIELDS['project']['Quote'])) as $i => $quote) {
        $name = 'Quote '.($i + 1);
        $layout = fill_block($layout, 'quote', $name, fn ($block) => fill_first_paragraph($block, $quote['text']));
        if ($quote['who']) {
            $layout = fill_block($layout, 'paragraph', "{$name}: who said it", fn ($block) => filled_paragraph($block, [implode("\n", $quote['who'])]));
        }
    }

    foreach (record_photos($record) as $i => $photo) {
        $layout = fill_block($layout, 'image', 'Photo '.($i + 1), fn ($block) => filled_image($block, $photo));
    }

    return $layout;
}

/**
 * Changes the block with a name. Only for blocks that never hold another of their kind (Paragraph, Image, Quote), so
 * the first closing comment is theirs.
 *
 * @param  callable(string): string  $fill  gets the whole block, comments included
 */
function fill_block(string $content, string $type, string $name, callable $fill): string
{
    $done = false;

    return (string) preg_replace_callback(
        '/<!-- wp:'.$type.' (?<attrs>{(?:(?!-->).)*}) -->.*?<!-- \/wp:'.$type.' -->/s',
        function (array $match) use ($name, $fill, &$done): string {
            $settings = json_decode($match['attrs']);
            if ($done || simple((string) ($settings->metadata->name ?? '')) !== simple($name)) {
                return $match[0];
            }
            $done = true;

            return $fill($match[0]);
        },
        $content,
    );
}

/** An empty Paragraph with the first text; the others follow in paragraphs like it (without its name and prompt). */
function filled_paragraph(string $block, array $texts): string
{
    if (! preg_match('/^(<!-- wp:paragraph)( {.*})?( -->\s*<p[^>]*>)\s*(<\/p>\s*<!-- \/wp:paragraph -->)$/s', $block, $match)) {
        return $block;   // it has a text already
    }
    $settings = json_decode($match[2] ?: '{}');
    unset($settings->metadata, $settings->placeholder);
    $plain = get_object_vars($settings) ? ' '.serialize_block_attributes($settings) : '';

    return implode("\n\n", array_map(
        fn ($i, $text) => $match[1].($i ? $plain : $match[2]).$match[3].html_text($text).$match[4],
        array_keys($texts),
        $texts,
    ));
}

/** The first Paragraph inside a block. */
function fill_first_paragraph(string $block, array $texts): string
{
    return (string) preg_replace_callback(
        '/<!-- wp:paragraph.*?<!-- \/wp:paragraph -->/s',
        fn ($match) => filled_paragraph($match[0], $texts),
        $block,
        1,
    );
}

/** An empty Image with a photo, as the editor saves it. */
function filled_image(string $block, int $photo): string
{
    $url = (string) wp_get_attachment_image_url($photo, 'full');
    if ($url === '' || preg_match('/<img[^>]*\ssrc=/', $block) || ! preg_match('/^<!-- wp:image ({.*?}) -->/s', $block, $match)) {
        return $block;
    }
    $settings = (object) (['id' => $photo] + get_object_vars(json_decode($match[1])));
    $alt = esc_attr((string) get_post_meta($photo, '_wp_attachment_image_alt', true));
    $block = '<!-- wp:image '.serialize_block_attributes($settings).' -->'.substr($block, strlen($match[0]));

    return (string) preg_replace_callback(
        '/<img alt=""/',
        fn () => '<img src="'.esc_url($url).'" alt="'.$alt.'" class="wp-image-'.$photo.'"',
        $block,
        1,
    );
}

/** Text for a block: line breaks inside it as <br>. */
function html_text(string $text): string
{
    return str_replace("\n", '<br>', htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8'));
}

/**
 * "Press Quotes": the quote and, on its last line, who said it. Several quotes: each starts with a quote mark.
 *
 * @return array<int, array{text: string[], who: string[]}>
 */
function quotes_in(string $text): array
{
    $marks = '“”"‘’\'„«»';
    $quotes = [];
    foreach (array_filter(explode("\n", $text)) as $line) {
        if (! $quotes || (preg_match('/^['.$marks.']/u', $line) && $quotes[array_key_last($quotes)]['closed'])) {
            $quotes[] = ['lines' => [], 'closed' => false];
        }
        $last = array_key_last($quotes);
        $quotes[$last]['lines'][] = $line;
        $quotes[$last]['closed'] = $quotes[$last]['closed'] || preg_match('/['.$marks.'][.,]?$/u', $line) === 1;
    }

    return array_map(function (array $quote) use ($marks): array {
        $lines = $quote['lines'];
        $who = count($lines) > 1 ? [array_pop($lines)] : [];
        // The name and the role on two lines, after the closing quote mark
        while (count($lines) > 1 && $quote['closed'] && ! preg_match('/['.$marks.'][.,]?$/u', end($lines))) {
            array_unshift($who, array_pop($lines));
        }
        // The website adds the quote marks
        $lines[0] = preg_replace('/^['.$marks.']\s*/u', '', $lines[0]);
        $end = array_key_last($lines);
        $lines[$end] = preg_replace('/\s*['.$marks.']([.,]?)$/u', '$1', $lines[$end]);

        return ['text' => $lines, 'who' => array_map(fn ($line) => preg_replace('/^[–—-]\s*/u', '', $line), $who)];
    }, $quotes);
}

/**
 * A downloaded project's photos without its main one, in the order chosen in the official plugin.
 *
 * @return int[]
 */
function record_photos(int $record): array
{
    $hero = (string) get_post_meta((int) get_post_meta($record, '_thumbnail_id', true), 'openasset_file_id', true);
    $by = (string) (connector_setting('data-options', 'project-images-sort-by') ?: 'rank');
    $down = strtolower((string) connector_setting('data-options', 'project-images-order-by')) === 'desc';

    $photos = [];
    foreach (get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'post_mime_type' => 'image', 'post_parent' => $record, 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true]) as $photo) {
        $file = (string) get_post_meta($photo, 'openasset_file_id', true);
        // Not the main one, a video's poster or an old version kept for another page
        if ($file !== '' && $file !== $hero && ! get_post_meta($photo, '_is_video_poster', true) && ! get_post_meta($photo, KEPT, true)) {
            $photos[$photo] = (string) get_post_meta($photo, $by, true);
        }
    }
    uasort($photos, fn ($a, $b) => $down ? strnatcmp($b, $a) : strnatcmp($a, $b));

    return array_keys($photos);
}
