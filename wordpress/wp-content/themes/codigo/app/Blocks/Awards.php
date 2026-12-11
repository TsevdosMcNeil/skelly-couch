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
 * no awards. The Practice page layout ("Selected Awards", by year, "See more", Archive) will be a
 * second style of this block.
 * CSS: resources/css/pcss/blocks/awards.pcss.
 */
class Awards extends Block
{
    public $name = 'Awards';

    public $description = 'The awards linked to this project (Awards in the admin menu), grouped by year.';

    public $category = 'skelly-couch';

    public $icon = 'awards';

    public $keywords = ['awards', 'prizes', 'winner', 'shortlisted'];

    public $post_types = ['project'];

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

    public function with(): array
    {
        $post_id = (int) ($this->post_id ?: \App\editing_post_id());
        $theme = \App\block_theme($this->block, 'blue');

        return [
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

    public function fields(): array
    {
        $fields = Builder::make('awards');

        $fields
            ->addText('heading', [
                'label' => 'Heading',
                'placeholder' => 'Awards',
                'instructions' => 'Empty = “Awards”. The awards come from Awards in the admin menu (field “Project”).',
            ])
            ->addLink('heading_link', [
                'label' => 'Heading link',
                'instructions' => 'Where the heading goes. Empty = the Practice page’s awards (/practice/#awards).',
                'return_format' => 'array',
            ]);

        return $fields->build();
    }
}
