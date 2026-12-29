<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;

/**
 * Facts (0.8.6; was "Project facts" in 0.8.5): the project page's details table (Figma: Project Page, the Grid
 * split's left column), from the project's "Project details": the ticked facts with a value, with their labels
 * (this project's, else the defaults in Codigo Theme settings), then the Extra facts rows. See app/facts.php.
 *
 * Same HTML as the core Table with the "Facts" style (figure.wp-block-table.is-style-facts > table > rows of
 * label | value), so it looks exactly like the typed table it replaces (CSS: pcss/blocks/flow.pcss). Nothing is
 * printed without facts (a note in the editor). Projects and (0.9.5) sites, from "Site details".
 */
class Facts extends Block
{
    public $name = 'Facts';

    public $description = 'The facts table, from “Project details” or “Site details” (under the content).';

    public $category = 'skelly-couch';

    public $icon = 'editor-table';

    public $keywords = ['facts', 'details', 'architect', 'client', 'value', 'area', 'table'];

    public $post_types = ['project', 'site', 'wp_block'];   // wp_block: patterns (0.15.0)

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $multiple = false;

    public $supports = [
        'align' => false,
        'anchor' => false,
        'mode' => false,
    ];

    public $mode = 'preview';

    public function with(): array
    {
        $id = (int) ($this->post_id ?: \App\editing_post_id());

        return [
            'rows' => \App\facts_rows($id),
            'box' => get_post_type($id) === 'site' ? __('Site details', 'sage') : __('Project details', 'sage'),
        ];
    }
}
