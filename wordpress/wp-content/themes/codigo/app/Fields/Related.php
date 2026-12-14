<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * "Related" panel under the content of every post type listed in App\related_types() (posts and projects for now):
 * the cards at the end of the page (app/related.php, partials/related). Empty fields use this post type's defaults in
 * Appearance → Codigo Theme settings → Related.
 */
class Related extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('related', [
            'title' => 'Related',
            'position' => 'normal',
            'menu_order' => 20,
        ]);

        $location = null;
        foreach (\App\related_post_types() as $type) {
            $location = $location ? $location->or('post_type', '==', $type) : $fields->setLocation('post_type', '==', $type);
        }
        if (! $location) {
            $fields->setLocation('post_type', '==', 'sc_none');   // no type ticked in the settings: the panel shows nowhere
        }

        $labels = implode(' or ', array_column(\App\related_types(), 'label'));

        $fields
            ->addTrueFalse('related_show', [
                'label' => 'Show the Related section',
                'instructions' => 'The cards at the end of the page.',
                'ui' => 1,
                'default_value' => 1,
            ])
            ->addRepeater('related_items', [
                'label' => 'Cards',
                'instructions' => 'Empty: two cards are chosen for you (News: the latest posts in the same categories; Sites: projects on the same site; other types: the latest of the same kind; pages: none, so nothing shows). One or two cards sit side by side; three or more become a carousel. Drag the rows to reorder them.',
                'button_label' => 'Add a card',
                'layout' => 'table',
            ])
                ->conditional('related_show', '==', '1')
                ->addPostObject('related_post', [
                    'label' => 'Page',
                    'instructions' => "Any published {$labels}.",
                    'post_type' => \App\related_post_types(),
                    'post_status' => ['publish'],
                    'return_format' => 'id',
                    'ui' => 1,
                    'required' => 1,
                ])
                ->addButtonGroup('related_colour', \App\swatches([
                    'label' => 'Card colour',
                    'instructions' => 'Empty: the default for its type (Codigo Theme settings → Related).',
                ]))
            ->endRepeater()
            ->addButtonGroup('related_background', \App\swatches([
                'label' => 'Background colour',
                'instructions' => 'Empty: the default for this page type (Codigo Theme settings → Related).',
            ]))
            ->conditional('related_show', '==', '1')
            ->addButtonGroup('related_title_colour', \App\swatches([
                'label' => 'Title colour',
                'instructions' => 'The colour of the title. Empty: the default for this page type (Codigo Theme settings → Related).',
            ]))
            ->conditional('related_show', '==', '1');

        return $fields->build();
    }
}
