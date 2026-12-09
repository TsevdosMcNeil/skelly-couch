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
            ]);

        return $fields->build();
    }
}
