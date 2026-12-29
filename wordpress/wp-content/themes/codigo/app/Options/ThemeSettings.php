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

            // Projects and Sites: the default labels of their Facts tables (app/facts.php)
            ->addTab('projects', ['label' => 'Projects'])
            // What a new project starts with (app/new-project.php)
            ->addPostObject('project_layout', [
                'label' => 'Layout of new projects',
                'instructions' => 'A pattern (Appearance → Patterns). Every new project starts with its own copy of these blocks; projects that already exist don’t change. Empty: a short list of blocks (hero, facts, contents, chapter).',
                'post_type' => ['wp_block'],
                'post_status' => ['publish'],
                'return_format' => 'id',
                'allow_null' => 1,
                'ui' => 1,
            ])
            ->addMessage('Project facts labels', 'The default labels of the Facts table on project pages. A project can change its own in “Project details”. Empty: the usual label.');
        foreach (\App\FACTS as $key => $label) {
            $fields->addText('facts_label_'.$key, [
                'label' => $label,
                'default_value' => $label,
                'placeholder' => $label,
                'wrapper' => ['width' => '20'],
            ]);
        }

        $fields
            ->addTab('sites', ['label' => 'Sites'])
            ->addMessage('Site facts labels', 'The default labels of the Facts table on site pages. A site can change its own in “Site details”. Empty: the usual label.');
        foreach (\App\SITE_FACTS as $key => $label) {
            $fields->addText('facts_site_label_'.$key, [
                'label' => $label,
                'default_value' => $label,
                'placeholder' => $label,
                'wrapper' => ['width' => '33'],
            ]);
        }

        $fields
            // The People grid on the Practice page (Team block, style "Practice"; components/people.js)
            ->addTab('people', ['label' => 'People'])
            ->addNumber('people_hover_delay', [
                'label' => 'Hover delay',
                'instructions' => 'Seconds the mouse has to stay on a person’s photo before their panel opens (also to switch from an open panel to another person). Clicking or tapping a photo opens it at once. Default: 3.',
                'default_value' => 3,
                'min' => 0,
                'max' => 10,
                'step' => 0.1,
                'append' => 's',
            ])

            // Careers (app/careers.php): the default address of the "How to apply" links
            ->addTab('careers', ['label' => 'Careers'])
            ->addEmail('careers_email', [
                'label' => 'Application email',
                'instructions' => 'Where the “How to apply” link on the career pages sends applications (any link to #career-email). A career can have its own address in its “Applications” box; empty there = this one. Empty here and there: the link’s words show without a link.',
            ])

            // Search (app/search.php; the search line in the menu bar)
            ->addTab('search', ['label' => 'Search'])
            ->addText('search_placeholder', [
                'label' => 'Placeholder',
                'instructions' => 'The faded words in the search line before anything is typed.',
                'default_value' => \App\SETTINGS['search_placeholder'],
                'placeholder' => \App\SETTINGS['search_placeholder'],
            ])
            ->addCheckbox('search_types', [
                'label' => 'What can be found',
                'instructions' => 'Only ticked types appear in the search results. A page made of chapters (Practice, Services) shows the matching chapters. The homepage is never listed.',
                'choices' => \App\related_available_types(),
                'default_value' => array_keys(\App\related_available_types()),
                'layout' => 'horizontal',
                'return_format' => 'value',
            ])
            ->addTrueFalse('search_members', [
                'label' => 'Include team members',
                'instructions' => 'On: people can be found by name, role or the words in their About text. A result opens that person’s panel on the Practice page.',
                'default_value' => 1,
                'ui' => 1,
            ])
            ->addCheckbox('search_images', [
                'label' => 'Results with an image',
                'instructions' => 'Ticked types show their image at the left while the mouse is over a result. The image: the featured image or the header’s image; for a chapter, its “Highlight in Contents” or its first image. Results without one show none.',
                'choices' => \App\search_image_choices(),
                'default_value' => array_keys(\App\search_image_choices()),
                'layout' => 'horizontal',
                'return_format' => 'value',
            ])
            ->addText('search_empty', [
                'label' => '“No results” text',
                'instructions' => 'Shown when nothing matches.',
                'default_value' => \App\SETTINGS['search_empty'],
                'placeholder' => \App\SETTINGS['search_empty'],
            ])

            // Related (app/related.php): the post types that have it, then one box per ticked type (each box shows
            // when its type is ticked). Each post can still change the band, title colour and card colours in its own
            // Related panel.
            ->addTab('related', ['label' => 'Related'])
            ->addCheckbox('related_types', [
                'label' => 'Post types with Related',
                'instructions' => 'Ticked types get the “Related” section at the end of their pages and the Related panel in their editor, and their posts can be picked as cards. Save to update the editors. Pages: the section shows only where cards are picked.',
                'choices' => \App\related_available_types(),
                'default_value' => ['post', 'project'],
                'layout' => 'horizontal',
                'return_format' => 'value',
            ]);

        foreach (\App\related_available_types() as $type => $plural) {
            $settings = \App\related_type_defaults($type);
            $fields
                ->addGroup("related_{$type}", [
                    'label' => sprintf('Related on %s', $plural),
                    'instructions' => 'The section at the end of these pages, and the colour of their cards wherever they show.',
                    'layout' => 'block',
                ])
                    ->conditional('related_types', '==', $type)
                    ->addText('title', [
                        'label' => 'Title',
                        'instructions' => 'Shown beside the cards.',
                        'default_value' => 'Related',
                        'placeholder' => 'Related',
                    ])
                    ->addButtonGroup('band', \App\swatches([
                        'label' => 'Background colour',
                        'default_value' => $settings['band'],
                        'allow_null' => 0,
                    ]))
                    ->addButtonGroup('title_colour', \App\swatches([
                        'label' => 'Title colour',
                        'instructions' => 'The colour of the title.',
                        'default_value' => $settings['title_colour'],
                        'allow_null' => 0,
                    ]))
                    ->addButtonGroup('card', \App\swatches([
                        'label' => sprintf('Card colour: %s', $settings['label']),
                        'instructions' => sprintf('The top of every “%s” card, on any page, unless the card has its own colour. The text turns white or black to suit it.', $settings['label']),
                        'default_value' => $settings['colour'],
                        'allow_null' => 0,
                    ]))
                ->endGroup();
        }

        return $fields->build();
    }
}
