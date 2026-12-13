<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;

/**
 * Project facts (0.8.5): the project page's details table (Figma: Project Page, the Grid split's left column),
 * filled from the project's "Project details" fields (app/Fields/ProjectDetails.php) instead of being typed:
 * Architect, Client, Completion Date, Value, Area. Empty fields are left out; nothing is printed when all are empty
 * (a note in the editor).
 *
 * Same markup as the core Table with the "Facts" style (labels faded, Body), so it looks exactly like the table it
 * replaces (CSS: pcss/blocks/flow.pcss, .wp-block-table.is-style-facts). Text colour comes from its band.
 * Projects only.
 */
class ProjectFacts extends Block
{
    public $name = 'Project facts';

    public $description = 'Architect, Client, Completion Date, Value and Area from this project’s “Project details” (sidebar).';

    public $category = 'skelly-couch';

    public $icon = 'editor-table';

    public $keywords = ['facts', 'details', 'architect', 'client', 'value', 'area', 'table'];

    public $post_types = ['project'];

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $multiple = false;

    public $supports = [
        'align' => false,
        'anchor' => false,
        'mode' => false,
    ];

    public $mode = 'preview';

    /** Field (post meta) => row label, in the order of the table */
    private const ROWS = [
        'architect' => 'Architect',
        'client' => 'Client',
        'year' => 'Completion Date',
        'value' => 'Value',
        'area' => 'Area',
    ];

    public function with(): array
    {
        $post_id = (int) ($this->post_id ?: \App\editing_post_id());
        $rows = [];
        foreach (self::ROWS as $key => $label) {
            $value = $post_id ? trim((string) get_post_meta($post_id, $key, true)) : '';
            if ($value !== '') {
                $rows[] = ['label' => __($label, 'sage'), 'value' => $value];
            }
        }

        return ['rows' => $rows];
    }
}
