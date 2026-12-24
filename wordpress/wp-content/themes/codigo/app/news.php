<?php

/**
 * The News page (Figma: "News"): a normal Page built from blocks, at /news/ (Appearance → Codigo Theme settings →
 * News → "News page"). It is NOT the WordPress "Posts page" (Settings → Reading), whose own content is never shown.
 *
 * - "News featured" (core Query Loop variation, query.scNews = 'featured'): the sticky posts, newest first, topped up
 *   with the latest posts to the number in the settings ("Featured posts", 3). Not shown while a filter is on, nor
 *   after page 1 of the grid.
 * - "News grid" (core Query Loop variation, query.scNews = 'grid'): every other post, paginated. With a filter on:
 *   every post in ANY of the chosen categories (featured ones included).
 * - Filter: core Categories block, style "Filter" (render filter below). The chosen categories are in the address:
 *   /news/?category=awards,journal, so a filter can be linked to. Old category addresses (/category/awards/) and the
 *   Post header's category links land there too.
 * - Image shape per post in the grid: the post's "News list" box (app/Fields/NewsList.php); default = the slot's.
 * - No page reloads: components/news-list.js fetches the page for the new address and swaps the featured area, the
 *   grid and the filter (the server renders the same HTML for both, so there is only one card template).
 * Look: pcss/blocks/news-list.pcss.
 */

namespace App;

/**
 * The News page's address.
 */
function news_url(): string
{
    $page = (int) setting('news_page');
    if (! $page && ($found = get_page_by_path('news'))) {
        $page = (int) $found->ID;
    }

    return $page && get_post_status($page) === 'publish' ? (string) get_permalink($page) : home_url('/news/');
}

/**
 * The categories chosen in the address (?category=awards,journal), as existing category slugs.
 *
 * @return string[]
 */
function news_filter_slugs(): array
{
    static $slugs = null;

    if ($slugs === null) {
        $raw = isset($_GET['category']) ? (string) wp_unslash($_GET['category']) : '';
        $slugs = array_values(array_unique(array_filter(
            array_map('sanitize_title', explode(',', $raw)),
            fn ($slug) => $slug !== '' && term_exists($slug, 'category')
        )));
    }

    return $slugs;
}

/**
 * Is the grid past its first page? (core Query Loop pages are ?query-{id}-page=N)
 */
function news_paged(): bool
{
    foreach ($_GET as $key => $value) {
        if (preg_match('/^query-\d+-page$/', (string) $key) && (int) $value > 1) {
            return true;
        }
    }

    return false;
}

/**
 * The featured posts: every sticky post, newest first, topped up with the latest posts to the minimum
 * ("Featured posts" in the settings). Five stickies and a minimum of 3: five. No stickies: the latest three.
 *
 * @return int[]
 */
function news_featured_ids(): array
{
    static $ids = null;

    if ($ids !== null) {
        return $ids;
    }

    $base = ['post_type' => 'post', 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC',
        'ignore_sticky_posts' => true, 'no_found_rows' => true, 'fields' => 'ids', 'suppress_filters' => false];

    $sticky = array_filter(array_map('intval', (array) get_option('sticky_posts', [])));
    $ids = $sticky ? get_posts($base + ['post__in' => $sticky, 'posts_per_page' => -1]) : [];

    $min = max(0, (int) setting('news_featured'));
    if (count($ids) < $min) {
        $ids = array_merge($ids, get_posts($base + ['post__not_in' => $ids ?: [0], 'posts_per_page' => $min - count($ids)]));
    }

    return $ids = array_map('intval', $ids);
}

/** Which News loop a block belongs to ('featured', 'grid' or ''), from the Query Loop's query (context or attribute). */
function news_role(array $query): string
{
    $role = $query['scNews'] ?? '';

    return in_array($role, ['featured', 'grid'], true) ? $role : '';
}

/*
|--------------------------------------------------------------------------
| The two loops' posts
|--------------------------------------------------------------------------
| After the "Choose posts" filter in app/blocks.php (priority 10), which these loops don't use.
*/
add_filter('query_loop_block_query_vars', function (array $query, $block) {
    $role = $block instanceof \WP_Block ? news_role($block->context['query'] ?? []) : '';
    if (! $role) {
        return $query;
    }

    $slugs = news_filter_slugs();

    if ($role === 'featured') {
        $ids = ($slugs || news_paged()) ? [] : news_featured_ids();
        unset($query['post__not_in'], $query['tax_query']);

        return array_merge($query, [
            'post__in' => $ids ?: [0],
            'orderby' => 'post__in',
            'posts_per_page' => max(1, count($ids)),
            'offset' => 0,
            'ignore_sticky_posts' => true,
        ]);
    }

    // Grid
    $query['ignore_sticky_posts'] = true;
    if ($slugs) {
        $query['tax_query'] = array_merge((array) ($query['tax_query'] ?? []), [
            ['taxonomy' => 'category', 'field' => 'slug', 'terms' => $slugs, 'operator' => 'IN'],
        ]);
    } else {
        $query['post__not_in'] = array_values(array_unique(array_merge((array) ($query['post__not_in'] ?? []), news_featured_ids())));
    }

    return $query;
}, 20, 2);

/*
|--------------------------------------------------------------------------
| The loops' wrappers: regions the page swaps without reloading, the featured rows' surface
|--------------------------------------------------------------------------
*/
add_filter('render_block_core/query', function (string $html, array $block) {
    $role = news_role($block['attrs']['query'] ?? []);
    if (! $role) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag()) {
        return $html;
    }
    $tags->set_attribute('data-news-region', $role);
    if ($role === 'featured') {
        $tags->set_attribute('data-surface', 'dark');
        if (news_filter_slugs() || news_paged() || ! news_featured_ids()) {
            $tags->set_attribute('hidden', true);
        }
    }

    return $tags->get_updated_html();
}, 10, 2);

/*
|--------------------------------------------------------------------------
| Grid images: the post's own shape ("News list" box), otherwise the slot's (CSS)
|--------------------------------------------------------------------------
*/
const NEWS_SHAPES = ['1/1' => 'Square', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', '3/4' => 'Portrait 3:4'];

add_filter('render_block_core/post-featured-image', function (string $html, array $block, $instance = null) {
    if (! $instance instanceof \WP_Block || news_role($instance->context['query'] ?? []) !== 'grid') {
        return $html;
    }

    $shape = (string) get_post_meta((int) ($instance->context['postId'] ?? 0), 'list_shape', true);
    if (! isset(NEWS_SHAPES[$shape])) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    if ($tags->next_tag()) {
        $tags->add_class('has-shape');
        $tags->set_attribute('style', trim(((string) $tags->get_attribute('style')).'; --shape: '.$shape, '; '));
    }

    return $tags->get_updated_html();
}, 10, 3);

/*
|--------------------------------------------------------------------------
| core/categories style "Filter" (resources/js/styles/categories.filter.style.js)
|--------------------------------------------------------------------------
| "Filter", then the categories (shown on hover, and kept open once one is chosen). Each category is a link to the
| News page with that category added to or taken out of the chosen ones, so it also works without JavaScript;
| components/news-list.js follows the links without reloading the page.
*/
add_filter('render_block_core/categories', function (string $html, array $block) {
    if (! preg_match('/\bis-style-filter\b/', $block['attrs']['className'] ?? '')) {
        return $html;
    }

    $active = news_filter_slugs();
    $base = news_url();

    $html = preg_replace_callback(
        '#<li\b([^>]*)\bcat-item-(\d+)\b([^>]*)>\s*<a\b[^>]*>(.*?)</a>#s',
        function ($m) use ($active, $base) {
            $term = get_term((int) $m[2], 'category');
            if (! $term || is_wp_error($term)) {
                return $m[0];
            }
            $on = in_array($term->slug, $active, true);
            $next = $on ? array_values(array_diff($active, [$term->slug])) : array_merge($active, [$term->slug]);
            $url = $next ? add_query_arg('category', implode(',', $next), $base) : $base;

            return sprintf(
                '<li%s%scat-item-%d%s><a href="%s" data-news-link%s>%s%s</a>',
                $m[1], $on ? 'is-active ' : '', $m[2], $m[3], esc_url($url),
                $on ? ' aria-current="true"' : '',
                $m[4],
                $on ? '<span class="sr-only"> '.esc_html__('(chosen, click to remove)', 'sage').'</span>' : ''
            );
        },
        $html
    );

    return sprintf(
        '<div class="news-filter%s" data-news-filter><button class="news-filter__toggle" type="button" aria-expanded="%s">%s</button>%s</div>',
        $active ? ' has-active' : '',
        $active ? 'true' : 'false',
        esc_html__('Filter', 'sage'),
        $html
    );
}, 10, 2);

/*
|--------------------------------------------------------------------------
| Category addresses go to the filtered News page (e.g. the Post header's categories)
|--------------------------------------------------------------------------
*/
add_action('template_redirect', function () {
    if (is_category() && ($term = get_queried_object()) instanceof \WP_Term) {
        wp_safe_redirect(add_query_arg('category', $term->slug, news_url()), 301);
        exit;
    }
});

/*
|--------------------------------------------------------------------------
| "Pages" + page numbers: left out when there is only one page (e.g. a filter with few posts)
|--------------------------------------------------------------------------
| core Query Pagination prints nothing with a single page; the group around it ("Pages") goes with it.
*/
add_filter('render_block_core/group', function (string $html, array $block) {
    if (! preg_match('/\bnews-pages\b/', $block['attrs']['className'] ?? '')) {
        return $html;
    }

    return str_contains($html, 'wp-block-query-pagination') ? $html : '';
}, 10, 2);

/*
|--------------------------------------------------------------------------
| Page numbers without "?cst"
|--------------------------------------------------------------------------
| For a Query Loop with its own query, core adds an empty `cst` argument to every page-number link when you are not
| on page 1, so the link to page 1 isn't empty (core.trac.wordpress.org/ticket/53868). It does nothing, but shows in
| the address (/news/?cst). Taking it out leaves page 1's link as the page's address with its other arguments
| (e.g. ?category=awards), which is what that link needs. Applies to every Query Pagination's numbers (on the site:
| the News grid). Core writes these links relative to the page ("?cst", "?category=awards&cst"): without other
| arguments page 1's link would be empty, i.e. the page being viewed (page 2 linking to itself, 0.14.1), so it gets
| the page's own path ("/news/").
*/
add_filter('render_block_core/query-pagination-numbers', function (string $html) {
    if (! str_contains($html, 'cst')) {
        return $html;
    }

    $path = strtok((string) wp_unslash($_SERVER['REQUEST_URI'] ?? '/'), '?#') ?: '/';

    $tags = new \WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('a')) {
        $href = $tags->get_attribute('href');
        if (is_string($href) && str_contains($href, 'cst')) {
            $href = remove_query_arg('cst', $href);
            $tags->set_attribute('href', in_array($href, ['', '?'], true) ? $path : $href);
        }
    }

    return $tags->get_updated_html();
});
