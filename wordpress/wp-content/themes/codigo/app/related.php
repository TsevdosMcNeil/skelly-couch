<?php

/**
 * Related: the cards at the end of a post, a project, and (later) other post types.
 *
 * Not a block: it comes after the post content on every post type listed in related_types() (layouts/app →
 * partials/related, data from App\View\Composers\Related). Editors fill it in the post's "Related" panel, under the
 * content (app/Fields/Related.php); the defaults are in Appearance → Codigo Theme settings → Related.
 *
 * - Cards picked by hand: one or two sit side by side (Figma), three or more become a carousel (components/carousel).
 * - None picked: automatic, two cards. News: the latest posts sharing a category (topped up with the latest posts);
 *   projects and other types: the latest of their own kind; pages: none (no section without picked cards).
 * - Which post types have Related: ticked in the settings (related_types()).
 * - "Show the Related section" (on by default) hides it on one post.
 * - Settings per post type (Appearance → Codigo Theme settings → Related, one box per type; related_settings()): the
 *   title, the band colour and the title colour of the section at the end of that type's pages, and the colour of
 *   that type's cards wherever they show. A post can change the band, title colour and card colours in its own
 *   Related panel.
 * - Colours are palette swatches (ACF button groups, swatches()). The card's text turns white or black to suit its
 *   colour. A card left on its type's default that is the band's own colour (News on the slate band) turns
 *   off-white, as in the Figma (plaster on an off-white band).
 */

namespace App;

/**
 * Post types that have Related: the ones ticked in Codigo Theme settings → Related → "Post types with Related"
 * (News posts and Projects until that is saved), each with its defaults (related_type_defaults()). A ticked type gets
 * the Related section at the end of its pages, the Related panel in its editor, its own settings box, and its posts
 * can be picked as cards.
 *
 * @return array<string, array{label: string, plural: string, colour: string, band: string, title_colour: string, auto: string, taxonomy?: string}>
 */
function related_types(): array
{
    $types = [];
    foreach (related_enabled() as $type) {
        $types[$type] = related_type_defaults($type);
    }

    return apply_filters('sc/related_types', $types);
}

/**
 * The ticked post types. Read straight from the option (ACF stores it as options_related_types), because the field
 * groups ask for it while ACF is still building them. Never saved: News posts and Projects.
 *
 * @return string[]
 */
function related_enabled(): array
{
    $saved = get_option('options_related_types', false);
    $types = $saved === false ? ['post', 'project'] : (array) maybe_unserialize($saved);

    return array_values(array_filter(array_map('strval', $types), 'post_type_exists'));
}

/**
 * Post types that can have Related (the choices in the settings): every public type but media.
 *
 * @return array<string, string> type => plural name
 */
function related_available_types(): array
{
    $types = [];
    foreach (get_post_types(['public' => true], 'objects') as $type => $object) {
        if ($type !== 'attachment') {
            $types[$type] = $type === 'post' ? __('News posts', 'sage') : $object->labels->name;
        }
    }

    return $types;
}

/**
 * A post type's Related defaults:
 * - label: above the card title; plural: its settings box;
 * - colour: default card top; band / title_colour: default band and title colours on its pages (palette slugs;
 *   Figma: News Single Page slate + white, Project Page Type B and (0.9.1) Site Page off-white + black; other types slate + white);
 * - auto: the automatic cards when none are picked: 'terms' (posts sharing a term of `taxonomy`, topped up with the
 *   latest), 'latest', 'site-projects' (sites: projects on the site, newest first, topped up with the latest
 *   projects; 0.9.3; on the site's page those projects are labelled "Site", the others "Project", 0.9.4), or 'none'
 *   (pages: Related shows only with cards picked by hand).
 *
 * @return array{label: string, plural: string, colour: string, band: string, title_colour: string, auto: string, taxonomy?: string}
 */
function related_type_defaults(string $type): array
{
    $known = [
        'post' => ['label' => __('News', 'sage'), 'plural' => __('News posts', 'sage'), 'colour' => 'slate', 'band' => 'slate', 'title_colour' => 'white', 'auto' => 'terms', 'taxonomy' => 'category'],
        'project' => ['label' => __('Project', 'sage'), 'plural' => __('Projects', 'sage'), 'colour' => 'blue', 'band' => 'off-white', 'title_colour' => 'black', 'auto' => 'latest'],
        'site' => ['label' => __('Site', 'sage'), 'plural' => __('Sites', 'sage'), 'colour' => 'blue', 'band' => 'off-white', 'title_colour' => 'black', 'auto' => 'site-projects'],   // Figma: Site Page, as projects; cards = projects on the site (Pablo, 0.9.3)
        'page' => ['label' => __('Page', 'sage'), 'plural' => __('Pages', 'sage'), 'colour' => 'plaster', 'band' => 'slate', 'title_colour' => 'white', 'auto' => 'none'],
    ];
    if (isset($known[$type])) {
        return $known[$type];
    }

    $object = get_post_type_object($type);
    $defaults = [
        'label' => $object ? $object->labels->singular_name : ucfirst($type),
        'plural' => $object ? $object->labels->name : ucfirst($type),
        'colour' => 'blue',
        'band' => 'slate',
        'title_colour' => 'white',
        'auto' => 'latest',
    ];
    if (is_object_in_taxonomy($type, 'category')) {
        $defaults['auto'] = 'terms';
        $defaults['taxonomy'] = 'category';
    }

    return $defaults;
}

/**
 * A post type's Related settings (its box in Codigo Theme settings → Related), each falling back to the type's
 * defaults in related_types(): title, band, title_colour, card (palette slugs).
 *
 * @return array{title: string, band: string, title_colour: string, card: string}
 */
function related_settings(string $type): array
{
    static $cache = [];

    if (! isset($cache[$type])) {
        $defaults = related_types()[$type] ?? related_type_defaults($type);
        $saved = function_exists('get_field') ? (array) get_field("related_{$type}", 'option') : [];
        $pick = fn (string $key, string $default) => ! empty($saved[$key]) ? (string) $saved[$key] : $default;

        $cache[$type] = [
            'title' => $pick('title', __('Related', 'sage')),
            'band' => $pick('band', $defaults['band']),
            'title_colour' => $pick('title_colour', $defaults['title_colour']),
            'card' => $pick('card', $defaults['colour']),
        ];
    }

    return $cache[$type];
}

/** @return string[] */
function related_post_types(): array
{
    return array_keys(related_types());
}

/** How many cards the automatic choice shows. */
const RELATED_AUTO = 2;

/**
 * The colour palette (theme.json): slug => [name, hex].
 *
 * @return array<string, array{name: string, color: string}>
 */
function palette(): array
{
    static $palette = null;

    if ($palette === null) {
        $palette = [];
        $theme = wp_get_global_settings(['color', 'palette'])['theme'] ?? [];
        foreach ($theme as $colour) {
            $palette[$colour['slug']] = ['name' => $colour['name'], 'color' => $colour['color']];
        }
        // theme.json not built yet: the Figma colours
        $palette = $palette ?: [
            'white' => ['name' => 'White', 'color' => '#ffffff'],
            'off-white' => ['name' => 'Off-white', 'color' => '#f7f7f2'],
            'plaster' => ['name' => 'Plaster', 'color' => '#d6d6c7'],
            'blue' => ['name' => 'Blue', 'color' => '#233f7c'],
            'slate' => ['name' => 'Slate', 'color' => '#626c77'],
            'black' => ['name' => 'Black', 'color' => '#000000'],
        ];
    }

    return $palette;
}

/**
 * A palette slug's hex value, or null.
 */
function palette_hex(?string $slug): ?string
{
    return $slug ? (palette()[$slug]['color'] ?? null) : null;
}

/**
 * ACF settings for a colour chosen from the palette swatches (a button group drawn as swatches, see the
 * acf/input/admin_head style below). Saves the palette slug. allow_null: clicking the chosen swatch again empties it.
 */
function swatches(array $args = []): array
{
    return array_replace_recursive([
        'choices' => array_map(fn ($colour) => $colour['name'], palette()),
        'allow_null' => 1,
        'layout' => 'horizontal',
        'return_format' => 'value',
        'wrapper' => ['class' => 'sc-swatches'],
    ], $args);
}

/**
 * The swatches' look in the admin (post edit screens and the settings page).
 */
add_action('acf/input/admin_head', function () {
    $css = '.sc-swatches .acf-button-group{display:flex;flex-wrap:wrap;gap:8px}'
        .'.sc-swatches .acf-button-group label{width:32px;height:32px;padding:0;margin:0!important;border:1px solid #c3c4c7!important;border-radius:50%!important;font-size:0;line-height:0;cursor:pointer;flex:none}'
        .'.sc-swatches .acf-button-group label.selected{box-shadow:0 0 0 2px #fff,0 0 0 4px #1e1e1e;z-index:1}'
        .'.sc-swatches .acf-button-group label:focus-within{outline:2px solid var(--wp-admin-theme-color,#2271b1);outline-offset:3px}';
    foreach (palette() as $slug => $colour) {
        $css .= sprintf('.sc-swatches .acf-button-group label:has(input[value="%s"]){background:%s!important}', esc_attr($slug), esc_attr($colour['color']));
    }
    echo '<style id="sc-swatches">'.$css.'</style>';
});

/**
 * The Related section of a post, or null when it is hidden or has nothing to show.
 *
 * @return null|array{title: string, background: string, color: string, surface: string, carousel: bool,
 *     cards: array<int, array{url: string, type: string, title: string, image: int, background: string, color: string}>}
 */
function related(int $post_id): ?array
{
    $types = related_types();
    $type = get_post_type($post_id);

    if (! isset($types[$type]) || ! function_exists('get_field')) {
        return null;
    }
    if (get_field('related_show', $post_id) === false) {   // null = never saved: shown
        return null;
    }

    // Cards picked by hand
    $cards = [];
    foreach ((array) get_field('related_items', $post_id) as $row) {
        $id = (int) ($row['related_post'] ?? 0);
        if ($id && $id !== $post_id && get_post_status($id) === 'publish' && isset($types[get_post_type($id)])) {
            $cards[] = ['id' => $id, 'colour' => $row['related_colour'] ?? null];
        }
    }

    // None: automatic
    if (! $cards) {
        $cards = array_map(fn ($id) => ['id' => $id, 'colour' => null], related_auto($post_id, $type, $types[$type]));
    }
    if (! $cards) {
        return null;
    }

    // The band, and its title: the post's colours, else its post type's settings. A post that changes only the band
    // gets black or white text to suit it (the default title colour is chosen for the default band).
    $settings = related_settings($type);
    $ownBackground = get_field('related_background', $post_id);
    $background = palette_hex($ownBackground ?: $settings['band']) ?? '#626c77';
    $color = palette_hex(get_field('related_title_colour', $post_id) ?: ($ownBackground ? null : $settings['title_colour']))
        ?? contrast_text($background);

    return [
        'title' => $settings['title'],
        'background' => $background,
        'color' => $color,
        'surface' => contrast_text($background) === '#ffffff' ? 'dark' : 'light',
        'carousel' => count($cards) > 2,
        'cards' => array_map(function ($card) use ($types, $background, $post_id, $type) {
            $pageType = $type;
            $type = get_post_type($card['id']);
            $top = palette_hex($card['colour'] ?: related_settings($type)['card']) ?? '#233f7c';
            // A default colour that matches the band would make the card's top disappear: off-white instead (plaster
            // on an off-white band)
            if (! $card['colour'] && strcasecmp($top, $background) === 0) {
                $offWhite = palette_hex('off-white') ?? '#f7f7f2';
                $top = strcasecmp($background, $offWhite) === 0 ? (palette_hex('plaster') ?? '#d6d6c7') : $offWhite;
            }

            // On a site page, a project on that site is labelled as the site's type ("Site"); other projects keep
            // their own label ("Project") (Pablo, 0.9.4)
            $label = $types[$type]['label'];
            if ($pageType === 'site' && $type === 'project' && function_exists(__NAMESPACE__.'\\project_site') && project_site($card['id']) === $post_id) {
                $label = $types['site']['label'] ?? __('Site', 'sage');
            }

            return [
                'url' => (string) get_permalink($card['id']),
                'type' => $label,
                'title' => get_the_title($card['id']),
                'image' => related_image($card['id']),
                'background' => $top,
                'color' => contrast_text($top),
            ];
        }, $cards),
    ];
}

/**
 * The automatic cards: posts sharing a term (topped up with the latest), the latest of the same type, or (sites) the
 * projects on the site (topped up with the latest projects).
 *
 * @return int[]
 */
function related_auto(int $post_id, string $type, array $settings): array
{
    if (($settings['auto'] ?? '') === 'none') {
        return [];
    }

    $base = [
        'post_type' => $type,
        'post_status' => 'publish',
        'posts_per_page' => RELATED_AUTO,
        'post__not_in' => [$post_id],
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'fields' => 'ids',
    ];

    $ids = [];
    $exclude = [$post_id];
    if (($settings['auto'] ?? '') === 'site-projects') {
        // A site's cards are projects: those on the site (sites.php), then the latest projects
        $base['post_type'] = 'project';
        $ids = function_exists(__NAMESPACE__.'\\site_projects') ? array_slice(site_projects($post_id, 'publish'), 0, RELATED_AUTO) : [];
    }
    if (($settings['auto'] ?? '') === 'terms' && ! empty($settings['taxonomy'])) {
        $terms = wp_get_post_terms($post_id, $settings['taxonomy'], ['fields' => 'ids']);
        if ($terms && ! is_wp_error($terms)) {
            $ids = get_posts($base + ['tax_query' => [['taxonomy' => $settings['taxonomy'], 'terms' => $terms]]]);
        }
    }
    if (count($ids) < RELATED_AUTO) {
        $base['posts_per_page'] = RELATED_AUTO - count($ids);
        $base['post__not_in'] = array_merge($exclude, $ids);
        $ids = array_merge($ids, get_posts($base));
    }

    return array_map('intval', $ids);
}

/**
 * A card's image: a project's hero image, otherwise the featured image (or the default image, app/settings.php).
 */
function related_image(int $id): int
{
    if (get_post_type($id) === 'project' && ($hero = (int) get_post_meta($id, 'hero_image', true))) {
        return $hero;
    }

    return (int) get_post_thumbnail_id($id);
}
