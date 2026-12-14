<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Site details (0.9.5), under the site's content in the editor, like "Project details" on projects: the site page's
 * Facts block (app/facts.php, app/Blocks/Facts.php) prints them. Site, Location, Buildings in site, Timescale, Area,
 * Total value, each with its own Label (empty = the default from Codigo Theme settings → "Facts labels (site
 * pages)") and a "Show" tick; then the Extra facts rows. Empty Site = the site's title; empty "Buildings in site" =
 * the number of projects on the site.
 */
class SiteDetails extends Field
{
    /** Fixed facts: key => [field label, instructions] (default labels: App\SITE_FACTS) */
    private const FACTS = [
        'site_name' => ['Site', 'Empty: the site’s title.'],
        'location' => ['Location', 'e.g. Brighton, East Sussex'],
        'buildings' => ['Buildings in site', 'Empty: the number of projects on this site.'],
        'timescale' => ['Timescale', 'e.g. 2012 – 2024'],
        'area' => ['Area', 'As it should read, e.g. 5,300 m² GIA'],
        'value' => ['Total value', 'As it should read, e.g. £38m'],
    ];

    public function fields(): array
    {
        $fields = Builder::make('site_details', [
            'title' => 'Site details',
            'position' => 'normal',
            'style' => 'default',
        ]);

        $fields
            ->setLocation('post_type', '==', 'site');

        foreach (self::FACTS as $key => [$label, $instructions]) {
            $fields
                ->addText($key, ['label' => $label, 'instructions' => $instructions, 'wrapper' => ['width' => '50']])
                ->addText($key.'_label', [
                    'label' => 'Label',
                    'instructions' => 'Only for this site (empty = the default).',
                    'wrapper' => ['width' => '35'],
                ])
                ->addTrueFalse($key.'_show', [
                    'label' => 'Show in Facts',
                    'ui' => 1,
                    'default_value' => 1,
                    'wrapper' => ['width' => '15'],
                ]);
        }

        $fields
            ->addRepeater('facts_extra', [
                'label' => 'Extra facts',
                'instructions' => 'More rows for the Facts table, after the ones above.',
                'layout' => 'table',
                'button_label' => 'Add a row',
            ])
                ->addText('label', ['label' => 'Label', 'wrapper' => ['width' => '35']])
                ->addText('value', ['label' => 'Value', 'wrapper' => ['width' => '65']])
            ->endRepeater();

        return $fields->build();
    }
}
