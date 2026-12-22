<?php

/**
 * Helpers for the theme's blocks (app/Blocks) and the block editor.
 */

namespace App;

/** Background colours that take white text and a white menu icon. */
const DARK_THEMES = ['blue', 'slate'];

/**
 * The block's background colour slug (Gutenberg colour support), e.g. "blue".
 */
function block_theme(object $block, string $default = 'white'): string
{
    $slug = $block->backgroundColor ?? $block->background_color ?? '';

    return $slug !== '' ? sanitize_key($slug) : $default;
}

/**
 * "dark" or "light": tells the fixed menu icon which colour to use over a section.
 */
function theme_surface(string $theme): string
{
    return in_array($theme, DARK_THEMES, true) ? 'dark' : 'light';
}

/**
 * A chapter's id: its HTML anchor if set, otherwise the slug of its (short) title.
 */
function chapter_id(?string $anchor, string $title): string
{
    return $anchor ?: (sanitize_title($title) ?: 'chapter');
}

/**
 * The page's Chapter blocks, in order: id, label (short title or title) and "Highlight in Contents" image.
 *
 * @return array<int, array{id: string, label: string, highlight: int}>
 */
function chapters(int $post_id): array
{
    return array_values(array_filter(page_nav($post_id), fn ($item) => $item['type'] === 'chapter'));
}

/**
 * Entries for the chapter bars' "+" menu, in page order: Sections that have a menu name, and every Chapter.
 *
 * @return array<int, array{id: string, label: string}>
 */
function section_nav(int $post_id): array
{
    return page_nav($post_id);
}

/**
 * Sections with a menu name and Chapters of a post, in page order (read from the saved content).
 *
 * @return array<int, array{type: string, id: string, label: string, highlight: int}>
 */
function page_nav(int $post_id): array
{
    static $cache = [];

    if (isset($cache[$post_id])) {
        return $cache[$post_id];
    }

    $nav = [];

    foreach (parse_blocks((string) get_post_field('post_content', $post_id)) as $block) {
        $name = $block['blockName'] ?? '';
        $attrs = $block['attrs'] ?? [];
        $data = $attrs['data'] ?? [];

        if ($name === 'acf/section' && ! empty($data['nav_label'])) {
            $nav[] = [
                'type' => 'section',
                'id' => ($attrs['anchor'] ?? '') ?: sanitize_title($data['nav_label']),
                'label' => $data['nav_label'],
                'highlight' => 0,
            ];
        }

        if ($name === 'acf/chapter') {
            $title = ($data['short_title'] ?? '') ?: ($data['title'] ?? '');

            if ($title !== '') {
                $nav[] = [
                    'type' => 'chapter',
                    'id' => chapter_id($attrs['anchor'] ?? '', $title),
                    'label' => $title,
                    'highlight' => (int) ($data['highlight'] ?? 0),
                ];
            }
        }
    }

    return $cache[$post_id] = $nav;
}

/**
 * The post being edited, also inside ACF's block requests (sidebar fields, previews).
 */
function editing_post_id(): int
{
    $candidates = [
        function_exists('acf_get_form_data') ? acf_get_form_data('post_id') : null,
        $_REQUEST['post_id'] ?? null,
        $_GET['post'] ?? null,
        get_the_ID(),
    ];

    foreach ($candidates as $id) {
        if (is_numeric($id) && (int) $id > 0) {
            return (int) $id;
        }
    }

    return 0;
}

/**
 * Contents block, "Replace a highlight" → Chapter: a drop-down of this page's chapters.
 * A replacement whose chapter has gone (renamed or deleted) is kept, marked as missing.
 */
add_filter('acf/prepare_field/name=contents_chapter', function ($field) {
    $choices = [];

    foreach (chapters(editing_post_id()) as $chapter) {
        $choices[$chapter['id']] = $chapter['label'];
    }

    $value = is_string($field['value'] ?? null) ? $field['value'] : '';
    if ($value !== '' && ! isset($choices[$value])) {
        $choices[$value] = sprintf(__('%s (chapter not found)', 'sage'), $value);
    }

    $field['choices'] = $choices;

    if (! $choices) {
        $field['instructions'] = __('Save the page after adding chapters to see them here.', 'sage');
    }

    return $field;
});

/**
 * "Skelly + Couch" block category, first in the inserter.
 */
add_filter('block_categories_all', function (array $categories) {
    return array_merge(
        [['slug' => 'skelly-couch', 'title' => 'Skelly + Couch', 'icon' => null]],
        $categories
    );
});

/*
|--------------------------------------------------------------------------
| core/image + aperture "+" and comment "+" markers
|--------------------------------------------------------------------------
|
| Attributes and editor panels: resources/js/filters/image.extras.*.js.
| Here: the front-end markup. When an image has an aperture or comments, its <img> is wrapped in
| .figure__media with the extra layers (resources/views/partials/image-extras.blade.php), and
| resources/js/components/aperture.js / comments.js bring them to life.
|
*/

/**
 * A click aperture and the "Expand on click" lightbox would react to the same click: no lightbox then.
 */
add_filter('render_block_data', function (array $block) {
    if (($block['blockName'] ?? '') !== 'core/image') {
        return $block;
    }

    $aperture = $block['attrs']['aperture'] ?? [];

    if (! empty($aperture['enabled']) && ($aperture['trigger'] ?? 'click') === 'click') {
        $block['attrs']['lightbox'] = ['enabled' => false];
    }

    return $block;
});

add_filter('render_block_core/image', function (string $html, array $block) {
    $attrs = $block['attrs'] ?? [];
    $aperture = $attrs['aperture'] ?? [];
    $hasAperture = ! empty($aperture['enabled']) && ! empty($aperture['id']);
    $comments = array_values(array_filter(
        (array) ($attrs['comments'] ?? []),
        fn ($c) => is_array($c) && trim($c['text'] ?? '') !== ''
    ));

    if (! $hasAperture && ! $comments) {
        return $html;
    }

    // The block's own <img>: mark it, and read its sizes/size for the extra copies
    $tags = new \WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag('img')) {
        return $html;
    }
    $tags->add_class('figure__img');
    $sizes = $tags->get_attribute('sizes') ?: '100vw';
    $html = $tags->get_updated_html();

    $extras = view('partials.image-extras', [
        'image' => (int) ($attrs['id'] ?? 0),
        'size' => $attrs['sizeSlug'] ?? 'full',
        'sizes' => is_string($sizes) ? $sizes : '100vw',
        'aperture' => $hasAperture ? $aperture : null,
        'comments' => $comments,
        'uid' => wp_unique_id('img-'),
    ])->render();

    $config = $hasAperture ? esc_attr(wp_json_encode([
        'x' => (float) ($aperture['x'] ?? 40),
        'y' => (float) ($aperture['y'] ?? 40),
        'size' => (float) ($aperture['size'] ?? 10),
        'trigger' => ($aperture['trigger'] ?? 'click') === 'hover' ? 'hover' : 'click',
    ])) : '';

    // "Darken the image" (%), comments only; empty = the CSS default (18%)
    $darken = $comments && isset($attrs['commentsDarken']) && is_numeric($attrs['commentsDarken'])
        ? ' style="--darken: '.(max(0, min(100, (float) $attrs['commentsDarken'])) / 100).'"'
        : '';

    $open = sprintf(
        '<div class="figure__media%s%s"%s%s%s>',
        $hasAperture ? ' has-aperture' : '',
        $comments ? ' has-comments' : '',
        $hasAperture ? " data-aperture=\"{$config}\"" : '',
        $comments ? ' data-comments' : '',
        $darken
    );

    // Wrap the <img> (only the first one: the block's image)
    return preg_replace('#<img\b[^>]*>#', $open.'$0'.str_replace(['\\', '$'], ['\\\\', '\\$'], $extras).'</div>', $html, 1);
}, 10, 2);

/**
 * Black or white text for a background colour (hex), whichever reads better.
 */
function contrast_text(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
        return '';
    }

    // WCAG relative luminance
    $channel = function (string $c) {
        $v = hexdec($c) / 255;

        return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    };
    $l = 0.2126 * $channel(substr($hex, 0, 2)) + 0.7152 * $channel(substr($hex, 2, 2)) + 0.0722 * $channel(substr($hex, 4, 2));

    // contrast with black (l + .05) / .05 vs with white 1.05 / (l + .05)
    return ($l + 0.05) / 0.05 >= 1.05 / ($l + 0.05) ? '#000000' : '#ffffff';
}

/**
 * A colour saved by the editor's colour pickers: a hex value, or null.
 */
function hex_color(mixed $value): ?string
{
    return is_string($value) && preg_match('/^#[0-9a-f]{3}([0-9a-f]{3})?$/i', $value) ? $value : null;
}

/**
 * Inline CSS for the aperture "+": its colour (palette hex; 'white' / 'blue' were saved before the colour picker).
 */
function aperture_plus_style(array $aperture): string
{
    $plus = $aperture['plus'] ?? null;
    $plus = ['white' => '#ffffff', 'blue' => '#233f7c'][$plus] ?? hex_color($plus);

    return $plus ? "--plus-color: {$plus}" : '';
}

/**
 * Inline CSS variables for one comment "+": position, "+" padding and colours.
 */
function comment_style(array $comment): string
{
    $pct = fn ($v) => max(0, min(100, (float) $v)).'%';
    $color = fn ($v) => hex_color($v);

    $vars = [
        '--x' => $pct($comment['x'] ?? 50),
        '--y' => $pct($comment['y'] ?? 50),
        '--plus-inset' => (string) max(0, min(200, (float) ($comment['plusInset'] ?? 0))),
    ];
    if ($plus = $color($comment['plusColor'] ?? null)) {
        $vars['--plus-color'] = $plus;
    }
    if ($hover = $color($comment['plusHover'] ?? null)) {
        $vars['--plus-hover'] = $hover;
    }
    // Sizes in px at 1920 (the CSS multiplies by --u); empty = the effect's default
    $size = fn ($v, $min, $max) => is_numeric($v) ? (string) max($min, min($max, (float) $v)) : null;
    foreach (['plusSize' => ['--plus-size', 8, 80], 'fontSize' => ['--note-font', 10, 60], 'imageSize' => ['--square', 60, 800], 'textSize' => ['--panel-text', 100, 600]] as $key => [$var, $min, $max]) {
        if (($v = $size($comment[$key] ?? null, $min, $max)) !== null) {
            $vars[$var] = "calc({$v} * var(--u))";
        }
    }
    if ($bg = $color($comment['noteColor'] ?? null)) {
        $vars['--note-bg'] = $bg;
        $vars['--note-fg'] = contrast_text($bg);
    }

    return implode('; ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($vars), $vars));
}

/**
 * Contents block: the "List background" colour (`panelColor`, a palette slug) is a block attribute set from
 * the Color panel (resources/js/filters/contents.colors.*.js). Registered here so WordPress keeps it.
 */
add_filter('register_block_type_args', function (array $args, string $name) {
    if ($name === 'acf/contents') {
        $args['attributes'] = ($args['attributes'] ?? []) + ['panelColor' => ['type' => 'string']];
    }

    return $args;
}, 10, 2);

/*
|--------------------------------------------------------------------------
| core/button styles that are text links (resources/js/styles/button.*.style.js, pcss/blocks/links.pcss)
|--------------------------------------------------------------------------
|
| "Find out more": the link gets the .more markup (drawn "+", line under the words: <a class="more"><span>…</span></a>).
| "Project link":  the button's text is the project name; a second line "+ Find out more" is added (its words are a
|                  theme setting), so the whole thing is one link.
|
*/
add_filter('render_block_core/button', function (string $html, array $block) {
    if (! preg_match('/\bis-style-(more|project)\b/', $block['attrs']['className'] ?? '', $style)) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag(['class_name' => 'wp-block-button__link'])) {
        return $html;
    }
    if ($style[1] === 'more') {
        $tags->add_class('more');
    }
    $html = $tags->get_updated_html();

    $wrap = $style[1] === 'more'
        ? fn (string $text) => '<span>'.$text.'</span>'
        : fn (string $text) => '<span class="caption">'.$text.'</span>'
            .'<span class="more"><span>'.esc_html(setting('more_label')).'</span></span>';

    // The link's text, wrapped (the first link only: the button's own)
    return preg_replace_callback(
        '#(<(a|button)\b[^>]*\bwp-block-button__link\b[^>]*>)(.*?)(</\2>)#s',
        fn ($m) => $m[1].$wrap($m[3]).$m[4],
        $html,
        1
    );
}, 10, 2);

/*
|--------------------------------------------------------------------------
| core/cover: Reveal, "Home hero", and the menu icon colour
|--------------------------------------------------------------------------
|
| Attributes and editor panel: resources/js/filters/cover.reveal.*.js (attribute `reveal`).
| Here, the front-end markup:
| - every Cover tells the fixed menu icon whether it is dark or light (data-surface, from core's is-light class);
| - "Home hero" style: sits above the fixed header (data-covers-header) and prints the wordmark + menu icon on the
|   image (partials/hero-head);
| - Reveal on: the Cover's content moves into .reveal__layer, with the "before" image and the S, + and C in front
|   of it (resources/js/components/reveal.js, pcss/blocks/reveal.pcss). Headings get data-reveal-lift.
|
*/

/**
 * A Cover's Reveal settings, or null when it is off or has no "before" image.
 */
function cover_reveal(array $attrs): ?array
{
    $reveal = $attrs['reveal'] ?? [];

    if (empty($reveal['enabled']) || empty($reveal['id'])) {
        return null;
    }

    $num = fn ($v, $default, $min, $max) => is_numeric($v) ? max($min, min($max, (float) $v)) : $default;
    $trigger = in_array($reveal['trigger'] ?? '', ['load', 'inview'], true) ? $reveal['trigger'] : 'load';

    return [
        'id' => (int) $reveal['id'],
        'x' => $num($reveal['x'] ?? null, 40, 0, 100),
        'y' => $num($reveal['y'] ?? null, 40, 0, 100),
        'size' => $num($reveal['size'] ?? null, 10, 1, 100),
        'mark' => (bool) ($reveal['mark'] ?? true),
        'trigger' => $trigger,
        'intro' => $trigger === 'load' && ! empty($reveal['intro']),
        'lift' => $num($reveal['lift'] ?? null, 4, 0, 20),
    ];
}

add_filter('render_block_core/cover', function (string $html, array $block) {
    $attrs = $block['attrs'] ?? [];
    $isHero = (bool) preg_match('/\bis-style-home-hero\b/', $attrs['className'] ?? '');
    $reveal = cover_reveal($attrs);
    $focal = [
        (float) ($attrs['focalPoint']['x'] ?? 0.5),
        (float) ($attrs['focalPoint']['y'] ?? 0.5),
    ];

    $tags = new \WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag()) {
        return $html;
    }
    if ($tags->get_attribute('data-surface') === null) {
        $tags->set_attribute('data-surface', $tags->has_class('is-light') ? 'light' : 'dark');
    }
    if ($isHero) {
        $tags->set_attribute('data-covers-header', true);
    }
    if ($reveal) {
        $tags->add_class('reveal');
        $tags->set_attribute('data-reveal', wp_json_encode([
            'x' => $reveal['x'],
            'y' => $reveal['y'],
            'size' => $reveal['size'],
            'focal' => $focal,
            'mark' => $reveal['mark'],
            'trigger' => $reveal['trigger'],
            'intro' => $reveal['intro'],
            'replay' => setting('intro_replay') === 'always' ? 'always' : 'visit',
        ]));
        if ($reveal['intro']) {
            $tags->set_attribute('data-reveal-intro', true);
        }
        // Headings rise into place while the window grows
        if ($reveal['lift'] > 0) {
            while ($tags->next_tag()) {
                if (preg_match('/^H[1-6]$/', $tags->get_tag())) {
                    $tags->set_attribute('data-reveal-lift', (string) $reveal['lift']);
                }
            }
        }
    }
    $html = $tags->get_updated_html();

    if (! $isHero && ! $reveal) {
        return $html;
    }

    // Split the Cover into its opening tag, its inside and its closing tag
    if (! preg_match('#^\s*<(div|section|header|main|article|aside)\b[^>]*>#', $html, $open)
        || ($end = strrpos($html, '</'.$open[1].'>')) === false) {
        return $html;
    }
    $inner = substr($html, strlen($open[0]), $end - strlen($open[0]));
    $close = substr($html, $end);

    if ($isHero) {
        $head = view('partials.hero-head')->render();
        $at = strpos($inner, '<div class="wp-block-cover__inner-container');
        $inner = $at === false ? $inner.$head : substr_replace($inner, $head, $at, 0);
    }

    if ($reveal) {
        $base = wp_get_attachment_image($reveal['id'], 'full', false, [
            'alt' => '',
            'sizes' => '100vw',
            'loading' => 'eager',
            'decoding' => 'async',
            'fetchpriority' => $reveal['intro'] ? 'high' : 'auto',
            'style' => sprintf('object-position: %s%% %s%%', $focal[0] * 100, $focal[1] * 100),
        ]);
        $frame = $reveal['mark']
            ? '<div class="reveal__frame" aria-hidden="true">'.view('partials.reveal-mark')->render().'</div>'
            : '';
        $inner = '<div class="reveal__base" aria-hidden="true">'.$base.'</div>'.$frame
            .'<div class="reveal__layer">'.$inner.'</div>';
    }

    return $open[0].$inner.$close;
}, 10, 2);

/**
 * The intro reveal on this page (a Cover with Reveal + Intro on, at any depth): its Reveal settings, or null.
 */
function intro_reveal(int $post_id): ?array
{
    static $cache = [];
    if (array_key_exists($post_id, $cache)) {
        return $cache[$post_id];
    }

    $find = function (array $blocks) use (&$find): ?array {
        foreach ($blocks as $block) {
            if (($block['blockName'] ?? '') === 'core/cover' && ($reveal = cover_reveal($block['attrs'] ?? [])) && $reveal['intro']) {
                return $reveal;
            }
            if (! empty($block['innerBlocks']) && ($found = $find($block['innerBlocks']))) {
                return $found;
            }
        }

        return null;
    };

    return $cache[$post_id] = $post_id > 0 ? $find(parse_blocks((string) get_post_field('post_content', $post_id))) : null;
}

/**
 * Does this page open with an intro reveal?
 */
function has_intro_reveal(int $post_id): bool
{
    return intro_reveal($post_id) !== null;
}

add_action('wp_head', function () {
    $reveal = is_singular() ? intro_reveal((int) get_queried_object_id()) : null;
    if (! $reveal) {
        return;
    }

    $replay = setting('intro_replay') === 'always' ? 'always' : 'visit';

    // The intro's background colour (shown until the first photo arrives), and that photo, fetched straight away
    $background = hex_color(setting('intro_background')) ?? '#233F7C';
    echo "<style>:root{--intro-bg:{$background}}</style>\n";
    $src = wp_get_attachment_image_url($reveal['id'], 'full');
    $srcset = wp_get_attachment_image_srcset($reveal['id'], 'full');
    if ($src) {
        printf(
            '<link rel="preload" as="image" href="%s"%s imagesizes="100vw" fetchpriority="high">'."\n",
            esc_url($src),
            $srcset ? ' imagesrcset="'.esc_attr($srcset).'"' : ''
        );
    }

    echo "<script>(function(){var d=document.documentElement,k='sc-intro:'+location.pathname;"
        ."try{if('{$replay}'!=='always'&&sessionStorage.getItem(k))return;}catch(e){}"
        ."if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;"
        ."d.classList.add('is-intro');"
        ."setTimeout(function(){if(!document.querySelector('.reveal[data-state]'))d.classList.remove('is-intro');},10000);"
        ."})();</script>\n";
}, 2);

/*
|--------------------------------------------------------------------------
| core/cover "Panel" → "Panel link" (resources/js/editor/panel-link.js, pcss/blocks/statements.pcss)
|--------------------------------------------------------------------------
|
| The photo and the phrase of a panel link to a page, and optionally to one item of an Accordion on it. The phrase holds
| the real link; a second one over the photo repeats it for the mouse only (hidden from keyboards and screen readers).
| The Project link inside stays a link of its own (links can't be nested).
|
*/

/** The address of a panel's link ('' = none): the page's current address, so it survives a change of slug or domain. */
function panel_link(array $attrs): string
{
    $link = $attrs['panelLink'] ?? [];
    $id = (int) ($link['id'] ?? 0);
    $url = $id && get_post_status($id) === 'publish' ? (string) get_permalink($id) : (string) ($link['url'] ?? '');
    $item = sanitize_title((string) ($link['item'] ?? ''));

    return $url !== '' && $item !== '' ? strtok($url, '#').'#'.$item : $url;
}

add_filter('render_block_core/cover', function (string $html, array $block) {
    $attrs = $block['attrs'] ?? [];
    $url = preg_match('/\bis-style-panel\b/', $attrs['className'] ?? '') ? esc_url(panel_link($attrs)) : '';
    if ($url === '') {
        return $html;
    }

    // The phrase: the first heading (a link typed inside it is left as it is)
    $html = preg_replace_callback('#(<h([1-6])\b[^>]*>)(.*?)(</h\2>)#s', fn ($m) => stripos($m[3], '<a ') === false
        ? $m[1].'<a class="panel-link" href="'.$url.'">'.$m[3].'</a>'.$m[4]
        : $m[0], $html, 1);

    // The photo: last in the panel, under the text box (z-index). Not before the text box: core's CSS needs it right
    // after the Cover's background
    $at = strrpos($html, '</div>');
    if ($at === false) {
        return $html;
    }
    $html = substr_replace($html, '<a class="panel-link__photo" href="'.$url.'" tabindex="-1" aria-hidden="true"></a>', $at, 0);

    $tags = new \WP_HTML_Tag_Processor($html);
    if ($tags->next_tag()) {
        $tags->add_class('has-panel-link');
    }

    return $tags->get_updated_html();
}, 10, 2);

/*
|--------------------------------------------------------------------------
| core/accordion-item: an address for each item (resources/js/components/accordion-link.js)
|--------------------------------------------------------------------------
|
| data-item = its title as in addresses ("United in curiosity" → united-in-curiosity), so /practice/#united-in-curiosity
| scrolls to the Accordion and opens that item. Not an id: the browser would jump there before the page can scroll.
|
*/
add_filter('render_block_core/accordion-item', function (string $html) {
    if (! preg_match('#wp-block-accordion-heading__toggle-title[^>]*>(.*?)</span>#s', $html, $title)) {
        return $html;
    }
    $tags = new \WP_HTML_Tag_Processor($html);
    if ($tags->next_tag(['class_name' => 'wp-block-accordion-item'])) {
        $tags->set_attribute('data-item', sanitize_title(html_entity_decode(wp_strip_all_tags($title[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    return $tags->get_updated_html();
}, 10, 1);

/*
|--------------------------------------------------------------------------
| core/group "Statements" (resources/js/variations/group.statements.variation.js, pcss/blocks/statements.pcss)
|--------------------------------------------------------------------------
|
| The group's first block (a Paragraph or Heading: "Skelly + Couch are") becomes the opening line pinned at the top:
| it moves into .statements__track (hidden from screen readers), and each panel's phrase gets it as hidden text, so a
| screen reader hears "Skelly + Couch are harmonising people with nature".
|
*/
add_filter('render_block_core/group', function (string $html, array $block) {
    if (! preg_match('/\bis-statements\b/', $block['attrs']['className'] ?? '')) {
        return $html;
    }

    $first = $block['innerBlocks'][0] ?? null;
    if (! $first || ! in_array($first['blockName'] ?? '', ['core/paragraph', 'core/heading'], true)) {
        return $html;
    }

    // Take the opening line out of the flow (it is rendered exactly as it appears in the group)
    $line = render_block($first);
    $at = strpos($html, $line);
    if ($at === false) {
        return $html;
    }
    $html = substr_replace($html, '', $at, strlen($line));
    $text = trim(wp_strip_all_tags($line));

    // Its classes (font size, colour…) go with it
    $tags = new \WP_HTML_Tag_Processor($line);
    $classes = $tags->next_tag() ? (string) $tags->get_attribute('class') : '';

    $track = sprintf(
        '<div class="statements__track" aria-hidden="true"><div class="statements__prefix %s"><span>%s</span></div></div>',
        esc_attr($classes),
        esc_html($text)
    );
    $hidden = '<span class="sr-only">'.esc_html($text).' </span>';

    // Each panel's phrase (the first heading in a Cover) gets the opening line as hidden text
    $html = preg_replace_callback(
        '#(<div class="wp-block-cover__inner-container[^"]*"[^>]*>\s*)(<h[1-6]\b[^>]*>)#',
        fn ($m) => $m[1].$m[2].$hidden,
        $html
    );

    // The track goes first inside the group
    return preg_replace('#^(\s*<[a-z]+\b[^>]*>)#', '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $track), $html, 1);
}, 10, 2);

/*
|--------------------------------------------------------------------------
| core/query "Choose posts" → "Only the posts I pick" (resources/js/editor/query-posts.js)
|--------------------------------------------------------------------------
|
| The picked posts are saved in the block's query as `include` (post ids, in order). Core doesn't know that key on
| the front end, so it becomes post__in here, in the picked order. ("Latest posts" with some hidden uses core's own
| `exclude`, which needs nothing here.)
|
*/
add_filter('query_loop_block_query_vars', function (array $query, $block) {
    $context = $block instanceof \WP_Block ? ($block->context['query'] ?? []) : [];

    if (! is_array($context['include'] ?? null)) {
        return $query;
    }

    $ids = array_values(array_filter(array_map('intval', $context['include'])));
    if (! $ids) {
        return $query;   // nothing picked yet: the latest posts, as in the editor
    }

    unset($query['post__not_in']);

    return array_merge($query, [
        'post__in' => $ids,
        'orderby' => 'post__in',
        'posts_per_page' => count($ids),
        'offset' => 0,
        'ignore_sticky_posts' => true,
    ]);
}, 10, 2);

/*
|--------------------------------------------------------------------------
| core/group "Post header" (resources/js/variations/group.post-header.variation.js, pcss/blocks/post-header.pcss)
|--------------------------------------------------------------------------
|
| The band tells the fixed menu icon whether it is dark or light; the image counts as dark, so the header's S+C mark on
| it is white (components/header-surface.js).
|
*/
add_filter('render_block_core/group', function (string $html, array $block) {
    if (! preg_match('/\bis-post-header\b/', $block['attrs']['className'] ?? '')) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag()) {
        return $html;
    }
    $theme = sanitize_key($block['attrs']['backgroundColor'] ?? 'slate');
    $tags->set_attribute('data-surface', theme_surface($theme));
    while ($tags->next_tag(['class_name' => 'wp-block-post-featured-image'])) {
        $tags->set_attribute('data-surface', 'dark');
    }

    return $tags->get_updated_html();
}, 10, 2);

/*
|--------------------------------------------------------------------------
| Project Hero image (0.11.1)
|--------------------------------------------------------------------------
| The block's "Hero image" choice (post meta `hero_source`): 'image' = its "Image" field (`hero_image`, empty = no
| image; posts saved before 0.11.1 have no choice and mean this), 'featured' = the post's own featured image.
*/

/** A valid hero image choice ('image' when empty or unknown). */
function hero_source(?string $source): string
{
    return $source === 'featured' ? 'featured' : 'image';
}

/**
 * The image a post's Project Hero shows (0 = none). From the post meta, or from the given block values (the block
 * itself, so its preview follows the fields being edited). The featured image is the one stored on the post, not
 * a fallback (careers and projects fall back to the hero image, which must not loop back here).
 *
 * @param  array{source?: string, image?: int}|null  $values
 */
function hero_image(int $post_id, ?array $values = null): int
{
    $source = hero_source($values['source'] ?? (string) get_post_meta($post_id, 'hero_source', true));
    $id = $source === 'featured'
        ? (int) get_post_meta($post_id, '_thumbnail_id', true)
        : (int) ($values['image'] ?? get_post_meta($post_id, 'hero_image', true));

    return $id && wp_attachment_is_image($id) ? $id : 0;
}
