<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Project hero: a band with the S+C mark, project name (the post title) and subtitle, then the full-width hero image.
 * On projects and (0.9.1) sites; a site page uses it without an image (Figma: Site Page, plaster band). The image is
 * optional (0.9.2; it was required from the start, as every project in Figma has one).
 * The band's colours are in the Color panel: Background (default blue, Figma Project Page Type A; white for Type B)
 * and Text (default white on dark backgrounds, black on light ones). The subtitle is the text colour at 40%.
 * (0.11.0) Also on careers. Style "Title left" (Figma: Careers — Apprentice / Engineering): white band 250 tall, the
 * title at 180 and the subtitle (the intro, full colour) at 970, both Large Body; the photo under it cropped to
 * 1920 × 830. Default for careers; their Practice panel shows the same intro and photo (app/careers.php).
 * (0.11.1) "Hero image" is a choice: choose an image (the "Image" field, as before; empty = no image) or use the
 * post's featured image (so a career's photo is set once). Read it anywhere with App\hero_image($post_id) (app/blocks.php).
 */
class ProjectHero extends Block
{
    public $name = 'Project Hero';

    public $description = 'Name, subtitle and (optional) full-width hero image. One per project or site, at the top.';

    public $category = 'skelly-couch';

    public $icon = 'cover-image';

    public $keywords = ['hero', 'header', 'project'];

    public $post_types = ['project', 'site', 'career', 'wp_block'];   // wp_block: patterns (0.15.0)

    /** "Project" (name and subtitle at 970) and (0.11.0) "Title left" (careers) */
    public $styles = [
        ['name' => 'default', 'label' => 'Project', 'isDefault' => true],
        ['name' => 'title-left', 'label' => 'Title left'],
    ];

    // ACF Blocks V3 + WP Block API v3 (iframe-compatible)
    public $blockVersion = 3;

    public $apiVersion = 3;

    /**
     * Save the fields as post meta, so listings (Work grid, Related cards) can use the subtitle and image:
     * get_field('hero_image', $project_id).
     */
    public $usePostMeta = true;

    public $supports = [
        'align' => false,
        'multiple' => false,
        'reusable' => false,
        'jsx' => false,
        'color' => ['background' => true, 'text' => true, 'gradients' => false, 'link' => false],
    ];

    public function with(): array
    {
        $titleLeft = $this->getStyle() === 'title-left';
        $theme = \App\block_theme($this->block, $titleLeft ? 'white' : 'blue');

        return [
            'theme' => $theme,
            'surface' => \App\theme_surface($theme),
            'title' => get_the_title($this->post_id),
            'subtitle' => get_field('subtitle'),
            'image' => \App\hero_image((int) $this->post_id, [
                'source' => (string) get_field('hero_source'),
                'image' => (int) get_field('hero_image'),
            ]),
            'source' => \App\hero_source((string) get_field('hero_source')),
            // Projects normally have a hero image: the editor shows where it goes until one is chosen. Elsewhere
            // (site pages) the band alone is the hero.
            'imageExpected' => in_array(get_post_type($this->post_id), ['project', 'career'], true),
        ];
    }

    public function fields(): array
    {
        $fields = Builder::make('project_hero');

        $fields
            ->addTextarea('subtitle', [
                'label' => 'Subtitle',
                'instructions' => 'Shown under the project name (the post title). On a career (style “Title left”): the intro beside the title, also shown on its Practice panel.',
                'rows' => 2,
                'new_lines' => 'br',
            ])
            ->addButtonGroup('hero_source', [
                'label' => 'Hero image',
                'instructions' => 'Choose an image for the hero, or use the post’s featured image (set it once: on careers it is also the Practice panel’s photo).',
                'choices' => [
                    'image' => 'Choose an image',
                    'featured' => 'Featured image',
                ],
                'default_value' => 'image',
                'return_format' => 'value',
            ])
            ->addImage('hero_image', [
                'label' => 'Image',
                'instructions' => 'Full width, landscape. At least 2400px wide. Optional: without one the band ends the hero (site pages).',
                'return_format' => 'id',
                'preview_size' => 'medium',
            ])
                ->conditional('hero_source', '==', 'image');

        return $fields->build();
    }
}
