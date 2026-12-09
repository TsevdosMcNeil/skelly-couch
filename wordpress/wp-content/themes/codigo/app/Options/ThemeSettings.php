<?php

namespace App\Options;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Options as Field;

/**
 * Appearance → Codigo Theme settings: site-wide options for the template (named after the theme, so editors can
 * tell it is part of the custom build). The slug stays theme-settings: saved values and links keep working.
 * Read them with \App\setting('name') (app/settings.php), which falls back to the defaults below.
 */
class ThemeSettings extends Field
{
    public $name = 'Codigo Theme settings';

    public $slug = 'theme-settings';

    public $title = 'Codigo Theme settings';

    public $capability = 'edit_theme_options';

    public $parent = 'themes.php';

    public $redirect = false;

    public $post = 'options';

    public $autoload = true;

    public function fields(): array
    {
        $fields = Builder::make('theme_settings', ['style' => 'seamless']);

        $fields
            ->addTab('intro', ['label' => 'Intro animation'])
            ->addButtonGroup('intro_replay', [
                'label' => 'Play the intro',
                'instructions' => 'The opening animation of the homepage hero (a Cover with “Reveal” and “Intro” on). Once per visit: it plays the first time the page is opened, and later visits in the same browser session go straight to the page.',
                'choices' => [
                    'visit' => 'Once per visit',
                    'always' => 'Every time the page loads',
                ],
                'default_value' => 'visit',
                'return_format' => 'value',
            ])
            ->addColorPicker('intro_background', [
                'label' => 'Background colour',
                'instructions' => 'Shown while the intro’s first photo loads (on a fast connection you won’t see it). Default: SC Blue, #233F7C.',
                'default_value' => '#233F7C',
                'enable_opacity' => 0,
                'return_format' => 'string',
            ])

            ->addTab('images', ['label' => 'Images'])
            ->addImage('default_image', [
                'label' => 'Default image',
                'instructions' => 'Shown wherever a post’s featured image is used but the post has none, e.g. the cards of the News carousel. Landscape or square, at least 1200px wide; it is cropped to fit.',
                'return_format' => 'id',
                'preview_size' => 'medium',
            ])

            ->addTab('links', ['label' => 'Links'])
            ->addText('more_label', [
                'label' => '“Find out more” text',
                'instructions' => 'The words under the project name in every “Project link” button (homepage hero and project panels).',
                'default_value' => 'Find out more',
                'placeholder' => 'Find out more',
            ])

            // The News page (app/news.php)
            ->addTab('news', ['label' => 'News'])
            ->addPostObject('news_page', [
                'label' => 'News page',
                'instructions' => 'The page that lists the posts (built with “News featured”, “News grid” and the Categories block in the “Filter” style). Category links go there, filtered. Empty: the page at /news/.',
                'post_type' => ['page'],
                'return_format' => 'id',
                'allow_null' => 1,
                'ui' => 1,
            ])
            ->addNumber('news_featured', [
                'label' => 'Featured posts',
                'instructions' => 'The large rows at the top of the News page show every sticky post (Post → “Stick to the top of the blog”), newest first. With fewer sticky posts than this, the latest posts fill up to this number. Default: 3.',
                'default_value' => 3,
                'min' => 0,
                'max' => 12,
                'step' => 1,
            ])

            // Defaults of the Related cards at the end of posts and projects (app/related.php); each post can change them
            ->addTab('related', ['label' => 'Related'])
            ->addText('related_title', [
                'label' => 'Title',
                'instructions' => 'Shown beside the cards.',
                'default_value' => 'Related',
                'placeholder' => 'Related',
            ])
            ->addButtonGroup('related_background', \App\swatches([
                'label' => 'Background colour',
                'instructions' => 'Default: Slate.',
                'default_value' => 'slate',
                'allow_null' => 0,
            ]))
            ->addButtonGroup('related_title_colour', \App\swatches([
                'label' => 'Title colour',
                'instructions' => 'The colour of “Related”. Default: White.',
                'default_value' => 'white',
                'allow_null' => 0,
            ]));

        // One default card colour per post type with Related cards
        foreach (\App\related_types() as $type => $settings) {
            $fields->addButtonGroup("related_card_{$type}", \App\swatches([
                'label' => sprintf('Card colour: %s', $settings['label']),
                'instructions' => sprintf('The top of every “%s” card, unless the card has its own. The text turns white or black to suit it.', $settings['label']),
                'default_value' => $settings['colour'],
                'allow_null' => 0,
            ]));
        }

        return $fields->build();
    }
}
