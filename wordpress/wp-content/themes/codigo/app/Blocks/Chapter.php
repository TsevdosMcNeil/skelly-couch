<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Chapter: a sticky bar (project name · chapter title · "+") over any blocks.
 * Each bar is sticky inside its own chapter, so the next chapter's bar pushes it off the top.
 * "Show the page title on the left" (on by default, e.g. the project name on Rhodes House; off on Services): the
 * page's own title, so renamed or copied projects stay right.
 */
class Chapter extends Block
{
    public $name = 'Chapter';

    public $description = 'A chapter of the page, with a bar that sticks to the top while you read it. Add any blocks inside.';

    public $category = 'skelly-couch';

    public $icon = 'excerpt-view';

    public $keywords = ['chapter', 'section', 'sticky'];

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $supports = [
        'align' => false,
        'anchor' => true,
        'jsx' => true,
        'color' => ['background' => true, 'text' => false, 'gradients' => false, 'link' => false],
    ];

    public $template = [
        'core/paragraph' => ['placeholder' => 'Chapter text…'],
    ];

    public function with(): array
    {
        $title = get_field('title') ?: __('Chapter title', 'sage');
        // Not saved yet (chapters made before 0.6.2) = on
        $showPage = get_field('show_page_title');
        $theme = \App\block_theme($this->block, 'white');

        return [
            'title' => $title,
            'id' => \App\chapter_id($this->block->anchor ?? '', get_field('short_title') ?: $title),
            'theme' => $theme,
            'surface' => \App\theme_surface($theme),
            'project' => ($showPage === null || $showPage) ? get_the_title($this->post_id) : '',
            'nav' => \App\section_nav($this->post_id),
        ];
    }

    public function fields(): array
    {
        $fields = Builder::make('chapter');

        $fields
            ->addText('title', [
                'label' => 'Title',
                'required' => 1,
            ])
            ->addText('short_title', [
                'label' => 'Short title',
                'instructions' => 'Optional. Used in the “+” menu and the Contents list.',
            ])
            ->addTrueFalse('show_page_title', [
                'label' => 'Show the page title on the left',
                'instructions' => 'The page’s own title at the left of the bar (e.g. the project name). Turn it off to leave that side empty.',
                'default_value' => 1,
                'ui' => 1,
            ])
            ->addImage('highlight', [
                'label' => 'Highlight in Contents',
                'instructions' => 'Optional. Shown over the Contents image while this chapter is hovered in the list. Use the same size and framing as that image (e.g. the exploded view with this part in grey). The Contents block can replace it.',
                'return_format' => 'id',
                'preview_size' => 'medium',
            ]);

        return $fields->build();
    }
}
