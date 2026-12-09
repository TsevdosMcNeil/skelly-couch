<?php

/**
 * Theme settings (Appearance → Theme settings, app/Options/ThemeSettings.php).
 */

namespace App;

/** Defaults, used until the settings page is saved (or if ACF is off). */
const SETTINGS = [
    'intro_replay' => 'visit',
    'more_label' => 'Find out more',
];

/**
 * A theme setting, or its default when it's empty.
 */
function setting(string $name): mixed
{
    static $cache = [];

    if (! array_key_exists($name, $cache)) {
        $value = function_exists('get_field') ? get_field($name, 'option') : null;
        $cache[$name] = ($value === null || $value === '' || $value === false) ? (SETTINGS[$name] ?? null) : $value;
    }

    return $cache[$name];
}
