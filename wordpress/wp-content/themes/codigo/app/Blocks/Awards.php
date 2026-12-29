<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Awards (Figma: Project Page Type A, the blue "Awards" band): the awards linked to this project (post type `award`,
 * field "Project", which can hold several projects), newest year first and, within a year, in the order set by dragging in the admin list.
 * Year on the left (only on its first row) · award at 338 (771 wide) · result at 1293; all Large Body.
 * The heading is a link (default: the Practice page's awards, /practice/#awards); on hover it slides right and a
 * drawn "+" fades in where it started, like the "Plus on hover" button (Figma: AwardsTitle prototype).
 * The block is its own coloured band (like a Section: 40 above, 120 below): Color panel → Background (default blue)
 * and Text (default white on dark backgrounds, black on light ones). Nothing shows on the page when the project has
 * no awards.
 *
 * Style "Practice" (0.10.0; Figma: Practice, "Selected Awards"; also used on any page that isn't a project): every
 * award, not just this project's, with no band or heading of its own (it sits in a Chapter, which gives the title and
 * colours; a background chosen in the Color panel still makes it a band). Each year (newest first, archived awards
 * left out) gets a row: the year at the page margin, then a grid of three columns from 653 (653 / 970 / 1289,
 * 297 wide), each award as Result / Award / Project (the project faded, linked to the first linked project's page;
 * "Project name" when it has none). The first "Shown per year" awards (default 12) show; "+ See more" reveals the
 * rest of that year (George's pin). Then "Archive": the awards with the Archive tick, newest first, in the same grid
 * (pin: "a list of old awards they want to mention, presented in one large list"). See more: components/awards.js.
 * CSS: resources/css/pcss/blocks/awards.pcss.
 */
class Awards extends Block
{
    public $name = 'Awards';

    public $description = 'Awards (Awards in the admin menu) by year: this project’s (style “Project”), or all of them with the Archive (style “Practice”).';

    public $category = 'skelly-couch';

    public $icon = 'awards';

    public $keywords = ['awards', 'prizes', 'winner', 'shortlisted'];

    public $post_types = ['project', 'page', 'wp_block'];   // wp_block: patterns (0.15.0)

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $multiple = false;

    public $supports = [
        'align' => false,
        'anchor' => true,
        'mode' => false,
        'color' => ['background' => true, 'text' => true, 'gradients' => false, 'link' => false],
    ];

    public $mode = 'preview';

    /** "Project" (a project's own awards, the band) and "Practice" (every award by year, then the Archive). */
    public $styles = [
        ['name' => 'project', 'label' => 'Project', 'isDefault' => true],
        ['name' => 'practice', 'label' => 'Practice'],
    ];

    /** Awards shown per year before "See more" when the field is empty. */
    private const VISIBLE = 12;

    public function with(): array
    {
        $post_id = (int) ($this->post_id ?: \App\editing_post_id());

        // Practice layout: chosen, or anywhere that isn't a project or a pattern (a page has no awards of its own)
        if ($this->getStyle() === 'practice' || ($post_id && ! in_array(get_post_type($post_id), ['project', 'wp_block'], true))) {
            $theme = \App\block_theme($this->block, '');
            $visible = (int) get_field('visible');

            return [
                'layout' => 'practice',
                'uid' => wp_unique_id('awards-'),
                'theme' => $theme,
                'surface' => $theme !== '' ? \App\theme_surface($theme) : '',
                'visible' => $visible > 0 ? $visible : self::VISIBLE,
                'groups' => $this->practice(),
            ];
        }

        $theme = \App\block_theme($this->block, 'blue');

        return [
            'layout' => 'project',
            'theme' => $theme,
            'surface' => \App\theme_surface($theme),
            'heading' => get_field('heading') ?: __('Awards', 'sage'),
            'link' => $this->link(),
            'years' => $post_id ? $this->byYear($post_id) : [],
        ];
    }

    /**
     * The heading's link: the "Heading link" field, or the Practice page's awards.
     */
    private function link(): array
    {
        $link = get_field('heading_link');

        return [
            'url' => is_array($link) && ! empty($link['url']) ? $link['url'] : home_url('/practice/#awards'),
            'target' => is_array($link) ? ($link['target'] ?? '') : '',
        ];
    }

    /**
     * This project's awards as [year => [['award' => …, 'result' => …], …]], newest year first.
     */
    private function byYear(int $project): array
    {
        $awards = get_posts([
            'post_type' => 'award',
            'post_status' => 'publish',
            'numberposts' => -1,
            // "Project" holds a list of ids (serialized: "123" in quotes), or one id for awards saved before 0.7.6
            'meta_query' => [
                'relation' => 'OR',
                ['key' => 'project', 'value' => '"'.$project.'"', 'compare' => 'LIKE'],
                ['key' => 'project', 'value' => (string) $project],
            ],
            'meta_key' => 'year',
            'orderby' => ['meta_value_num' => 'DESC', 'menu_order' => 'ASC', 'title' => 'ASC'],
            // Our order exactly (the ordering plugin only sets menu_order, which is used here)
            'suppress_filters' => true,
        ]);

        $years = [];
        foreach ($awards as $award) {
            $years[(string) get_post_meta($award->ID, 'year', true)][] = [
                // get_the_title() returns HTML (& → &#038;, curly quotes); decode it, Blade escapes it again
                'award' => html_entity_decode(get_the_title($award), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'result' => (string) get_post_meta($award->ID, 'result', true),
            ];
        }

        return $years;
    }

    /**
     * Every published award for the Practice layout: one group per year (newest first) without the archived ones,
     * then one "Archive" group. Each award: result, award, project (name + url, url empty when it has no page).
     *
     * @return array<int, array{label: string, archive: bool, items: array<int, array{result: string, award: string, project: string, url: string}>}>
     */
    private function practice(): array
    {
        $awards = get_posts([
            'post_type' => 'award',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_key' => 'year',
            'orderby' => ['meta_value_num' => 'DESC', 'menu_order' => 'ASC', 'title' => 'ASC'],
            'suppress_filters' => true,
        ]);

        $years = [];
        $archive = [];
        foreach ($awards as $award) {
            $item = ['result' => (string) get_post_meta($award->ID, 'result', true), 'award' => html_entity_decode(get_the_title($award), ENT_QUOTES | ENT_HTML5, 'UTF-8')] + $this->project($award->ID);
            if (get_post_meta($award->ID, 'archive', true)) {
                $archive[] = $item;
            } else {
                $years[(string) get_post_meta($award->ID, 'year', true)][] = $item;
            }
        }

        $groups = [];
        foreach ($years as $year => $items) {
            $groups[] = ['label' => (string) $year, 'archive' => false, 'items' => $items];
        }
        if ($archive) {
            $groups[] = ['label' => __('Archive', 'sage'), 'archive' => true, 'items' => $archive];
        }

        return $groups;
    }

    /**
     * The project an award names on the Practice page: its first published linked project (an award linked to two
     * versions of one project, like Rhodes House, names it once), or "Project name" when it has no page.
     *
     * @return array{project: string, url: string}
     */
    private function project(int $award): array
    {
        foreach (\App\award_projects($award) as $id) {
            if (get_post_status($id) === 'publish') {
                return [
                    'project' => html_entity_decode(get_the_title($id), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => (string) get_permalink($id),
                ];
            }
        }

        return ['project' => (string) get_post_meta($award, 'project_name', true), 'url' => ''];
    }

    public function fields(): array
    {
        $fields = Builder::make('awards');

        $fields
            ->addText('heading', [
                'label' => 'Heading',
                'placeholder' => 'Awards',
                'instructions' => 'Style “Project”. Empty = “Awards”. The awards come from Awards in the admin menu (field “Project”).',
            ])
            ->addLink('heading_link', [
                'label' => 'Heading link',
                'instructions' => 'Style “Project”. Where the heading goes. Empty = the Practice page’s awards (/practice/#awards).',
                'return_format' => 'array',
            ])
            ->addNumber('visible', [
                'label' => 'Shown per year',
                'instructions' => 'Style “Practice”. Awards shown for each year (and the Archive) before “+ See more” reveals the rest. Empty = 12.',
                'placeholder' => self::VISIBLE,
                'min' => 1,
                'step' => 1,
            ]);

        return $fields->build();
    }
}
