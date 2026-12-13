<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Facts labels (0.8.6): the default labels of the project page's Facts table, in Appearance → Codigo Theme settings
 * (its own box, under the tabs). A project can override each one in its "Project details" (app/facts.php).
 * Empty = the English name.
 */
class FactsLabels extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('facts_labels', [
            'title' => 'Facts labels (project pages)',
            'style' => 'default',
        ]);

        $fields
            ->setLocation('options_page', '==', 'theme-settings');

        foreach (\App\FACTS as $key => $label) {
            $fields->addText('facts_label_'.$key, [
                'label' => $label,
                'default_value' => $label,
                'placeholder' => $label,
                'wrapper' => ['width' => '20'],
            ]);
        }

        return $fields->build();
    }
}
