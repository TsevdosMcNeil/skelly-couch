<?php

/**
 * Map (0.13.0; Figma: Site Page, "Brighton MAP V2"): an Image block used as the map of a site, with its buildings on
 * top. Hovering a building fades the others and shows a "+" at its corner; a click grows a panel (photo, title, text,
 * "+ Find out more", ×) out of that corner while the map slides to make room.
 *
 * Block attributes (resources/js/filters/image.map.attributes.js): `siteMap` and `buildings`, one item per building, so
 * new ones are added over the years. Editor: resources/js/editor/site-map.js. Here: the front-end markup
 * (resources/views/partials/site-map.blade.php). Behaviour: components/site-map.js; CSS: pcss/blocks/site-map.pcss.
 *
 * A building linked to a project shows only while the project is published, so it can be prepared ahead. Its title,
 * photo (featured image, else hero image), text (excerpt, else subtitle) and link are the project's, unless the
 * building has its own. Without a project: its own title, text and photo, and no link. With neither a project nor a
 * title it is only drawn.
 */

namespace App;

/** The site a project is on, for the Map's "Project" list in the editor (app/sites.php). */
add_action('rest_api_init', function () {
    register_rest_field('project', 'sc_site', [
        'get_callback' => fn (array $post) => project_site((int) $post['id']),
        'schema' => ['type' => 'integer', 'context' => ['edit'], 'readonly' => true],
    ]);
});

/** Is this Image block a Map? */
function is_site_map(array $block): bool
{
    return ($block['blockName'] ?? '') === 'core/image'
        && ! empty($block['attrs']['siteMap']['enabled'])
        && ! empty($block['attrs']['id']);
}

/** An outline saved by the editor: absolute M, L, C and Z commands only ('' = not valid). */
function site_map_path(mixed $path): string
{
    return is_string($path) && strlen($path) < 50000 && preg_match('/^M[MLCZ0-9.,\s\-]+$/', $path) ? $path : '';
}

/**
 * The buildings to show, with the texts of their panels.
 *
 * @return array<int, array{path: string, corner: string, title: string, text: string, url: string, photo: int}>
 */
function site_map_buildings(array $buildings): array
{
    $shown = [];
    foreach ($buildings as $building) {
        $path = is_array($building) && empty($building['hidden']) ? site_map_path($building['d'] ?? '') : '';
        $project = (int) ($building['project'] ?? 0);
        if ($path === '' || ($project && (get_post_type($project) !== 'project' || get_post_status($project) !== 'publish'))) {
            continue;
        }

        $own = fn (string $key) => is_string($building[$key] ?? null) ? trim($building[$key]) : '';
        $photo = (int) ($building['photo']['id'] ?? 0);
        $text = $own('text');
        if ($text === '' && $project) {
            $text = trim((string) get_post_field('post_excerpt', $project)) ?: trim((string) get_post_meta($project, 'subtitle', true));
        }
        $corner = $building['corner'] ?? 'auto';

        $shown[] = [
            'path' => $path,
            'corner' => in_array($corner, ['top-right', 'top-left', 'bottom-right', 'bottom-left'], true) ? $corner : 'auto',
            // get_the_title() returns HTML (& → &#038;); decode it, Blade escapes it again
            'title' => $own('title') ?: ($project ? html_entity_decode(get_the_title($project), ENT_QUOTES | ENT_HTML5, 'UTF-8') : ''),
            'text' => wp_trim_words($text, 30, '…'),   // as in the Sites rows of the Work page
            'url' => $project ? (string) get_permalink($project) : '',
            'photo' => $photo ?: ($project ? (int) get_post_thumbnail_id($project) : 0),
        ];
    }

    return $shown;
}

/** "3/2", "1.5" or "1" → 1.5 (null = the picture's own proportions). */
function site_map_ratio(mixed $ratio): ?float
{
    if (! is_string($ratio) || ! preg_match('#^\s*([\d.]+)\s*(?:/\s*([\d.]+))?\s*$#', $ratio, $m)) {
        return null;
    }
    $value = (float) $m[1] / ((float) ($m[2] ?? 1) ?: 1);

    return $value > 0 ? $value : null;
}

// A click belongs to the buildings: no "Expand on click" on a Map
add_filter('render_block_data', function (array $block) {
    if (is_site_map($block)) {
        $block['attrs']['lightbox'] = ['enabled' => false];
        unset($block['attrs']['aperture'], $block['attrs']['comments']);   // a Map has its own layers
    }

    return $block;
});

add_filter('render_block_core/image', function (string $html, array $block) {
    if (! is_site_map($block)) {
        return $html;
    }
    $attrs = $block['attrs'];
    $map = $attrs['siteMap'];
    [, $width, $height] = wp_get_attachment_image_src((int) $attrs['id'], 'full') ?: [null, 0, 0];
    if (! $width || ! $height) {
        return $html;
    }

    // The picture covers the block like object-fit: cover: its size (% of the block) and what shows of it at rest
    $picture = $width / $height;
    $window = site_map_ratio($attrs['aspectRatio'] ?? null) ?? $picture;
    $percent = fn (mixed $value, int $default) => is_numeric($value) ? max(0, min(100, (float) $value)) : $default;
    $zoom = is_numeric($map['zoom'] ?? null) ? max(100, min(300, (float) $map['zoom'])) : 100;   // 0.13.2
    $layerWidth = max(1, $picture / $window) * $zoom;
    $layerHeight = max(1, $window / $picture) * $zoom;
    $color = hex_color($map['color'] ?? null);
    $panel = hex_color($map['panelColor'] ?? null);
    $number = fn (float $value) => rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

    $view = view('partials.site-map', [
        'image' => wp_get_attachment_image((int) $attrs['id'], 'full', false, [
            'class' => 'site-map__img',
            'sizes' => ceil($layerWidth * .82).'vw',   // Wide = 1560 of 1920
        ]),
        'viewBox' => '0 0 1000 '.$number(1000 / $picture),
        'style' => implode('; ', array_filter([
            '--map-ratio: '.$number($window),
            '--map-w: '.$number($layerWidth).'%',
            '--map-h: '.$number($layerHeight).'%',
            '--map-left: '.$number((100 - $layerWidth) * $percent($map['x'] ?? null, 0) / 100).'%',
            '--map-top: '.$number((100 - $layerHeight) * $percent($map['y'] ?? null, 50) / 100).'%',
            $color ? "--map-color: {$color}" : '',
            $panel ? "--map-panel: {$panel}; --map-text: ".contrast_text($panel) : '',
        ])),
        'buildings' => site_map_buildings((array) ($attrs['buildings'] ?? [])),
        'uid' => wp_unique_id('map-'),
        'more' => setting('more_label'),
    ])->render();

    // In place of the block's <img> (and its link, if it has one); the caption stays
    return (string) preg_replace_callback('#(?:<a\b[^>]*>\s*)?<img\b[^>]*>(?:\s*</a>)?#', fn () => $view, $html, 1);
}, 20, 2);
