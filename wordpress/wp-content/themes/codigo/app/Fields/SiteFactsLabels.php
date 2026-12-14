<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Facts labels for site pages (0.9.5): the default labels of the site page's Facts table, in Appearance → Codigo
 * Theme settings, under the project ones. A site can override each one in its "Site details" (app/facts.php).
 * Empty = the English name.
 */
class SiteFactsLabels extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('facts_labels_site', [
            'title' => 'Facts labels (site pages)',
            'style' => 'default',
            'menu_order' => 1,
        ]);

        $fields
            ->setLocation('options_page', '==', 'theme-settings');

        foreach (\App\SITE_FACTS as $key => $label) {
            $fields->addText('facts_site_label_'.$key, [
                'label' => $label,
                'default_value' => $label,
                'placeholder' => $label,
                'wrapper' => ['width' => '16'],
            ]);
        }

        return $fields->build();
    }
}
