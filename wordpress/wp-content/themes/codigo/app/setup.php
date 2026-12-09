<?php

/**
 * Theme setup.
 */

namespace App;

use Illuminate\Support\Facades\Vite;

/**
 * Inject styles into the block editor.
 *
 * @return array
 */
add_filter('block_editor_settings_all', function ($settings) {
    $style = Vite::asset('resources/css/editor.css');

    $settings['styles'][] = [
        'css' => "@import url('{$style}')",
    ];

    return $settings;
});

/**
 * Inject scripts into the block editor.
 *
 * @return void
 */
add_action('admin_head', function () {
    if (! get_current_screen()?->is_block_editor()) {
        return;
    }

    if (! Vite::isRunningHot()) {
        $dependencies = json_decode(Vite::content('editor.deps.json'));

        foreach ($dependencies as $dependency) {
            if (! wp_script_is($dependency)) {
                wp_enqueue_script($dependency);
            }
        }
    }
    echo Vite::withEntryPoints([
        'resources/js/editor.js',
    ])->toHtml();
});

/**
 * Use the generated theme.json file.
 *
 * @return string
 */
add_filter('theme_file_path', function ($path, $file) {
    return $file === 'theme.json'
        ? public_path('build/assets/theme.json')
        : $path;
}, 10, 2);

/**
 * Disable on-demand block asset loading.
 *
 * @link https://core.trac.wordpress.org/ticket/61965
 */
add_filter('should_load_separate_core_block_assets', '__return_false');

/**
 * Register the initial theme setup.
 *
 * @return void
 */
add_action('after_setup_theme', function () {
    /**
     * Disable full-site editing support.
     *
     * @link https://wptavern.com/gutenberg-10-5-embeds-pdfs-adds-verse-block-color-options-and-introduces-new-patterns
     */
    remove_theme_support('block-templates');

    /**
     * Register the navigation menus.
     *
     * @link https://developer.wordpress.org/reference/functions/register_nav_menus/
     */
    register_nav_menus([
        'primary_navigation' => __('Primary Navigation', 'sage'),
    ]);

    /**
     * Disable the default block patterns.
     *
     * @link https://developer.wordpress.org/block-editor/developers/themes/theme-support/#disabling-the-default-block-patterns
     */
    remove_theme_support('core-block-patterns');

    /**
     * Enable plugins to manage the document title.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#title-tag
     */
    add_theme_support('title-tag');

    /**
     * Enable post thumbnail support.
     *
     * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
     */
    add_theme_support('post-thumbnails');

    /**
     * Enable responsive embed support.
     *
     * @link https://developer.wordpress.org/block-editor/how-to-guides/themes/theme-support/#responsive-embedded-content
     */
    add_theme_support('responsive-embeds');

    /**
     * Enable HTML5 markup support.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#html5
     */
    add_theme_support('html5', [
        'caption',
        'comment-form',
        'comment-list',
        'gallery',
        'search-form',
        'script',
        'style',
    ]);

    /**
     * Enable selective refresh for widgets in customizer.
     *
     * @link https://developer.wordpress.org/reference/functions/add_theme_support/#customize-selective-refresh-widgets
     */
    add_theme_support('customize-selective-refresh-widgets');
}, 20);

/**
 * Register the theme sidebars.
 *
 * @return void
 */
add_action('widgets_init', function () {
    $config = [
        'before_widget' => '<section class="widget %1$s %2$s">',
        'after_widget' => '</section>',
        'before_title' => '<h3>',
        'after_title' => '</h3>',
    ];

    register_sidebar([
        'name' => __('Primary', 'sage'),
        'id' => 'sidebar-primary',
    ] + $config);

    register_sidebar([
        'name' => __('Footer', 'sage'),
        'id' => 'sidebar-footer',
    ] + $config);
});


/**
 * Preload the web font's regular weight (Chromatic Pro Grotesque).
 *
 * The fonts themselves are declared in resources/css/fonts.css (@font-face, files in resources/fonts, copied and
 * versioned by Vite). Without a preload the browser finds the font late: it downloads app.css, reads @font-face
 * and only then fetches the font, so text first shows in the system font and then switches (font-display: swap).
 * The preload starts the download straight away, alongside the CSS, so text usually appears in the right font
 * from the start. Only the regular weight is preloaded: almost all text uses it; Bold loads when a page needs it.
 *
 * Optional: without this hook everything still works, the font just arrives a little later on a first visit.
 *
 * Prints e.g.:
 *   <link rel="preload" href="…/public/build/assets/chromatic-pro-grotesque-regular-DLyoV1DA.woff2"
 *         as="font" type="font/woff2" crossorigin>
 */
add_action('wp_head', function () {
  // Dev server running (public/hot exists): the font comes from Vite unversioned and a preload isn't worth
  // anything locally. Also avoids pointing at the dev server if public/hot is left behind with it stopped.
  if (Vite::isRunningHot()) {
      return;
  }

  // The built, versioned URL from public/build/manifest.json. It must be exactly the URL fonts.css ends up
  // with after the build, or the browser preloads one file and the CSS asks for another (two downloads).
  $regular = esc_url(Vite::asset('resources/fonts/chromatic-pro-grotesque-regular.woff2'));

  // as/type: tell the browser what it is (browsers without WOFF2 skip it and use the .woff from the CSS).
  // crossorigin: fonts are always fetched in CORS mode, even from the same site; without it the preloaded
  // copy can't be reused and the font is downloaded twice.
  echo "<link rel=\"preload\" href=\"{$regular}\" as=\"font\" type=\"font/woff2\" crossorigin>\n";
}, 1); // priority 1: near the top of <head>, before the stylesheets, so the download starts as early as possible

