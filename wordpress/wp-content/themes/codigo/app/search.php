<?php

/**
 * Site search (0.12.0; Figma: "Search", component "Menu Bar 3 - search V2"; search.mov).
 *
 * The search line and its results live in the menu bar (sections/header, partials/search-results), on every page.
 * components/search.js fetches /?s=<words> and shows its results in the bar; the same address opened directly is a
 * page with the bar already open (search.blade.php), so there is one template and it works without JavaScript.
 *
 * WordPress's own search is not used: it looks in the raw block code ("blue" would find every page with a blue
 * Section), not in the fields (subtitle, facts, sectors, collaborators), and it only finds whole pages. Here:
 * - `search_index()`: the visible text of everything that can be found, kept in the option `sc_search_index` and
 *   thrown away whenever content changes (rebuilt by the next search). It holds ids, never addresses.
 * - A page made of Chapters gives one entry per Chapter (Figma: "Practice – Careers"), linked to its anchor, and one
 *   per Section with an anchor or a menu name; the rest of its text belongs to the page itself. Projects, News
 *   posts, Sites and Careers are one entry each. The homepage is left out: it only introduces the other pages.
 * - Team members link to their open panel in the People grid (people_url()). Awards have no page: their text belongs
 *   to the projects they are linked to.
 * - Every word typed must start a word of the entry (title or text). Title matches first, then the newest.
 *
 * Settings: Appearance → Codigo Theme settings → Search (what can be found, team members, which results show their
 * image, the search line's placeholder, the "no results" text).
 */

namespace App;

/** Rebuilds the saved index when its format changes. */
const SEARCH_INDEX_VERSION = 2;

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
| Read straight from the options, not with setting(): an unticked box is an answer here, not "use the default".
*/

/**
 * The ticked values of a checkbox setting (never saved: $default).
 *
 * @param  string[]  $default
 * @return string[]
 */
function search_ticked(string $name, array $default): array
{
    $saved = get_option('options_'.$name, false);

    return $saved === false || $saved === null
        ? $default
        : array_values(array_filter(array_map('strval', (array) maybe_unserialize($saved)), fn ($value) => $value !== ''));
}

/** The post types that can be found (default: every public one but media). @return string[] */
function search_types(): array
{
    return array_values(array_filter(search_ticked('search_types', array_keys(related_available_types())), 'post_type_exists'));
}

/** Are team members in the results? (default: yes) */
function search_members(): bool
{
    return (string) get_option('options_search_members', '1') !== '0';
}

/** What can show an image: the public post types and the team. @return array<string, string> type => name */
function search_image_choices(): array
{
    $choices = related_available_types();
    if (isset($choices['page'])) {
        $choices['page'] = __('Pages and their chapters', 'sage');
    }

    return $choices + ['member' => __('Team members', 'sage')];
}

/** The types whose results show their image on hover (default: all). @return string[] */
function search_image_types(): array
{
    return search_ticked('search_images', array_keys(search_image_choices()));
}

/*
|--------------------------------------------------------------------------
| Text
|--------------------------------------------------------------------------
*/

/** HTML to plain text on one line, keeping the words of neighbouring blocks, cells and lines apart. */
function search_plain(string $html): string
{
    $html = (string) preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $html);
    $html = (string) preg_replace('#<(?:br|/(?:p|h[1-6]|li|dt|dd|td|th|tr|div|figure|figcaption|blockquote|cite|summary|button|a))\b#i', ' $0', $html);
    $text = html_entity_decode(wp_strip_all_tags(strip_shortcodes($html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim((string) preg_replace('/\s+/u', ' ', $text));
}

/** Text as it is compared: lower case, no accents (Vitsœ = vitsoe), no apostrophes (Couch’s = couchs). */
function search_normal(string $text): string
{
    $text = str_replace(["'", '’', '‘', 'ʼ', '`'], '', $text);

    return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower(remove_accents($text), 'UTF-8')));
}

/** The words typed; signs on their own ("Skelly + Couch") don't count. @return string[] */
function search_terms(string $query): array
{
    $terms = array_map(
        fn ($term) => (string) preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $term),
        explode(' ', search_normal($query)),
    );

    return array_values(array_unique(array_filter($terms, fn ($term) => $term !== '')));
}

/**
 * The visible text of blocks: their HTML, the title / heading fields of our own blocks, the notes on images, and
 * synced patterns. Post Templates and Term Templates are patterns for other posts' content, so they are left out.
 */
function search_blocks_text(array $blocks, array $patterns = []): string
{
    $text = [];
    foreach ($blocks as $block) {
        $name = $block['blockName'] ?? '';
        $attrs = $block['attrs'] ?? [];

        if (in_array($name, ['core/post-template', 'core/term-template'], true)) {
            continue;
        }
        if ($name === 'core/block') {
            $ref = (int) ($attrs['ref'] ?? 0);
            if ($ref && ! in_array($ref, $patterns, true) && get_post_status($ref) === 'publish') {
                $text[] = search_blocks_text(parse_blocks((string) get_post_field('post_content', $ref)), [...$patterns, $ref]);
            }

            continue;
        }
        if (str_starts_with((string) $name, 'acf/')) {
            foreach (['title', 'heading'] as $field) {
                if (is_string($attrs['data'][$field] ?? null)) {
                    $text[] = search_plain($attrs['data'][$field]);
                }
            }
        }
        foreach ((array) ($attrs['comments'] ?? []) as $comment) {
            if (is_array($comment) && is_string($comment['text'] ?? null)) {
                $text[] = search_plain($comment['text']);
            }
        }
        // Map: its buildings' own titles and texts (the projects are found on their own pages)
        foreach (! empty($attrs['siteMap']['enabled']) ? (array) ($attrs['buildings'] ?? []) : [] as $building) {
            foreach (['title', 'text'] as $field) {
                if (is_array($building) && empty($building['hidden']) && is_string($building[$field] ?? null)) {
                    $text[] = search_plain($building[$field]);
                }
            }
        }
        $text[] = search_plain((string) ($block['innerHTML'] ?? ''));
        $text[] = search_blocks_text($block['innerBlocks'] ?? [], $patterns);
    }

    return trim(implode(' ', array_filter($text, fn ($part) => $part !== '')));
}

/** The first Heading's text in some blocks ('' = none). */
function search_first_heading(array $blocks): string
{
    foreach ($blocks as $block) {
        $found = ($block['blockName'] ?? '') === 'core/heading'
            ? search_plain((string) ($block['innerHTML'] ?? ''))
            : search_first_heading($block['innerBlocks'] ?? []);
        if ($found !== '') {
            return $found;
        }
    }

    return '';
}

/** The first Image block's image in some blocks (0 = none). */
function search_first_image(array $blocks): int
{
    foreach ($blocks as $block) {
        $found = ($block['blockName'] ?? '') === 'core/image'
            ? (int) ($block['attrs']['id'] ?? 0)
            : search_first_image($block['innerBlocks'] ?? []);
        if ($found) {
            return $found;
        }
    }

    return 0;
}

/*
|--------------------------------------------------------------------------
| The index
|--------------------------------------------------------------------------
*/

/**
 * Everything that can be found. `anchor`: a Chapter's or Section's id ('' = the post itself). `image`: its own image
 * (0 = none; never the default image). The settings are applied when searching, so changing them needs no rebuild.
 *
 * @return array<int, array{id: int, type: string, anchor: string, title: string, text: string, image: int, date: string}>
 */
function search_index(): array
{
    $saved = get_option('sc_search_index');
    if (is_array($saved) && ($saved['version'] ?? 0) === SEARCH_INDEX_VERSION) {
        return $saved['entries'];
    }

    $types = array_keys(related_available_types());
    $posts = get_posts([
        'post_type' => [...$types, 'member'],
        'post_status' => 'publish',
        'has_password' => false,
        'numberposts' => -1,
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
        'suppress_filters' => true,   // not the ordering plugin's order
    ]);

    // Awards: their words, for the projects they are linked to
    $awards = [];
    foreach (get_posts(['post_type' => 'award', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true]) as $award) {
        $words = search_plain(implode(' ', [$award->post_title, get_post_meta($award->ID, 'result', true), get_post_meta($award->ID, 'year', true)]));
        foreach (award_projects($award->ID) as $project) {
            $awards[$project] = trim(($awards[$project] ?? '').' '.$words);
        }
    }

    $entries = [];
    foreach ($posts as $post) {
        array_push($entries, ...search_entries($post, $awards[$post->ID] ?? ''));
    }

    update_option('sc_search_index', ['version' => SEARCH_INDEX_VERSION, 'entries' => $entries], false);

    return $entries;
}

/** A post's entries (see search_index()). */
function search_entries(\WP_Post $post, string $extra = ''): array
{
    $entry = [
        'id' => $post->ID,
        'type' => $post->post_type,
        'anchor' => '',
        'title' => html_entity_decode(wp_strip_all_tags($post->post_title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'text' => '',
        'image' => (int) get_post_meta($post->ID, '_thumbnail_id', true) ?: hero_image($post->ID),
        'date' => $post->post_date,
    ];
    $blocks = parse_blocks($post->post_content);
    $parts = [];

    if ($post->post_type === 'page') {
        $rest = [];
        foreach ($blocks as $block) {
            $part = search_part($block);
            $part ? $parts[] = [...$entry, ...$part] : $rest[] = $block;
        }
        $blocks = $rest;
    }

    $text = [search_blocks_text($blocks), search_plain($post->post_excerpt), $extra];
    foreach ($post->post_type === 'member' ? ['role'] : ['subtitle', 'location', 'year'] as $key) {
        $text[] = search_plain((string) get_post_meta($post->ID, $key, true));
    }
    if (in_array($post->post_type, ['project', 'site'], true)) {
        array_push($text, ...array_column(facts_rows($post->ID), 'value'));
    }
    if ($post->post_type === 'project') {
        array_push($text, ...work_sector_names($post->ID), ...work_term_names($post->ID, 'sector'), ...work_term_names($post->ID, 'architect'));
    }
    if ($post->post_type === 'post') {
        array_push($text, ...work_term_names($post->ID, 'category'));
    }
    $entry['text'] = trim(implode(' ', array_filter($text, fn ($part) => $part !== '')));

    return [$entry, ...$parts];
}

/**
 * A page's Chapter, or a Section with an anchor or a menu name, as an entry of its own (null = any other block).
 * Image: a Chapter's "Highlight in Contents", otherwise the first Image inside.
 *
 * @return null|array{anchor: string, title: string, text: string, image: int}
 */
function search_part(array $block): ?array
{
    $attrs = $block['attrs'] ?? [];
    $data = $attrs['data'] ?? [];
    $anchor = (string) ($attrs['anchor'] ?? '');
    $inner = $block['innerBlocks'] ?? [];

    if (($block['blockName'] ?? '') === 'acf/chapter') {
        $title = (string) (($data['title'] ?? '') ?: ($data['short_title'] ?? ''));
        // the same id as the block's (Chapter::with())
        $anchor = chapter_id($anchor, (string) (($data['short_title'] ?? '') ?: $title));
    } elseif (($block['blockName'] ?? '') === 'acf/section') {
        $menu = (string) ($data['nav_label'] ?? '');
        $anchor = $anchor ?: sanitize_title($menu);
        $title = $menu ?: search_first_heading($inner);
    } else {
        return null;
    }

    $title = search_plain($title);

    return $title === '' || $anchor === '' ? null : [
        'anchor' => $anchor,
        'title' => $title,
        'text' => search_blocks_text($inner),
        'image' => (int) ($data['highlight'] ?? 0) ?: search_first_image($inner),
    ];
}

/**
 * Content changed: throw the index away, once, at the end of the request (ACF and the REST API save fields and terms
 * after the post itself).
 */
function search_forget(): void
{
    static $queued = false;
    if (! $queued) {
        $queued = true;
        add_action('shutdown', fn () => delete_option('sc_search_index'));
    }
}

foreach (['transition_post_status', 'save_post', 'deleted_post', 'acf/save_post', 'edited_term', 'delete_term', 'set_object_terms'] as $hook) {
    add_action($hook, __NAMESPACE__.'\\search_forget', 10, 0);
}
// Fields saved on their own (the REST API, seeds, a featured image set or removed); not WordPress's own bookkeeping
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $hook) {
    add_action($hook, function ($ids, $post_id, $key): void {
        if ($key === '_thumbnail_id' || ! str_starts_with((string) $key, '_')) {
            search_forget();
        }
    }, 10, 3);
}

/*
|--------------------------------------------------------------------------
| Searching
|--------------------------------------------------------------------------
*/

/**
 * How well an entry matches: 0 = not at all; its title starts with the words typed, has them, has all of them in
 * any order, has some; the text has them together; the text has them all.
 *
 * @param  string[]  $terms
 */
function search_score(string $title, string $text, array $terms, string $phrase): int
{
    $has = fn (string $in, string $words): bool => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($words, '/').'/u', $in) === 1;

    $inTitle = 0;
    foreach ($terms as $term) {
        if ($has($title, $term)) {
            $inTitle++;
        } elseif (! $has($text, $term)) {
            return 0;
        }
    }

    return match (true) {
        str_starts_with($title, $phrase) => 6,
        $has($title, $phrase) => 5,
        $inTitle === count($terms) => 4,
        $inTitle > 0 => 3,
        $has($text, $phrase) => 2,
        default => 1,
    };
}

/**
 * The results for some words: label (Project, News, or the page a Chapter is in), title, address and image (0 = none
 * or not shown, "Results with an image" in the settings).
 *
 * @return array<int, array{label: string, title: string, url: string, image: int}>
 */
function search_results(string $query): array
{
    $terms = search_terms($query);
    if (! $terms) {
        return [];
    }

    $phrase = search_normal($query);
    $types = search_types();
    if (search_members()) {
        $types[] = 'member';
    }
    $home = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;

    $found = [];
    foreach (search_index() as $entry) {
        if ($entry['id'] === $home || ! in_array($entry['type'], $types, true)) {
            continue;
        }
        $score = search_score(search_normal($entry['title']), search_normal($entry['text']), $terms, $phrase);
        if ($score) {
            $found[] = ['score' => $score] + $entry;
        }
    }
    // Best match first; equal ones stay in the index's order (newest first, a page's chapters in page order)
    usort($found, fn ($a, $b) => $b['score'] <=> $a['score']);

    $images = search_image_types();

    return array_map(fn ($entry) => [
        'label' => search_label($entry),
        'title' => $entry['title'],
        'url' => $entry['type'] === 'member'
            ? people_url((string) get_post_field('post_name', $entry['id']))
            : get_permalink($entry['id']).($entry['anchor'] !== '' ? '#'.$entry['anchor'] : ''),
        'image' => in_array($entry['type'], $images, true) ? $entry['image'] : 0,
    ], $found);
}

/** The word before a result: the page's name for its chapters and for the team (Practice), else the type's. */
function search_label(array $entry): string
{
    $page = match (true) {
        $entry['type'] === 'member' => (int) people_page()?->ID,
        $entry['anchor'] !== '' => $entry['id'],
        default => 0,
    };
    if ($page) {
        return html_entity_decode(get_the_title($page), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    return $entry['type'] === 'member' ? __('Team', 'sage') : related_type_defaults($entry['type'])['label'];
}

/** The words in the address (?s=…). */
function search_query(): string
{
    $raw = $_GET['s'] ?? '';

    return is_string($raw) ? mb_substr(trim(sanitize_text_field(wp_unslash($raw))), 0, 200) : '';
}

/*
|--------------------------------------------------------------------------
| The search address (/?s=…)
|--------------------------------------------------------------------------
*/

// WordPress's own search query isn't needed: ask for nothing
add_action('pre_get_posts', function (\WP_Query $query): void {
    if (! is_admin() && $query->is_main_query() && $query->is_search()) {
        $query->set('post__in', [0]);
        $query->set('no_found_rows', true);
    }
});

// The bar is open on arrival
add_filter('body_class', fn (array $classes): array => is_search() ? [...$classes, 'nav-open'] : $classes);
