<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * "News list" box in the post sidebar: how the post's card looks in the News grid (app/news.php).
 * Image shape: Default = the shape of the card's place in the grid (Figma); or one chosen here, saved as an
 * aspect ratio ('1/1', '4/3'…) in the post meta `list_shape`.
 */
class NewsList extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('news_list', [
            'title' => 'News list',
            'position' => 'side',
        ]);

        $fields->setLocation('post_type', '==', 'post');

        $fields
            ->addSelect('list_shape', [
                'label' => 'Image shape',
                'instructions' => 'The featured image’s shape in the News grid. Default: the shape of its place in the grid.',
                'choices' => ['' => 'Default'] + \App\NEWS_SHAPES,
                'default_value' => '',
                'return_format' => 'value',
            ]);

        return $fields->build();
    }
}
