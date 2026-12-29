<?php

/**
 * What each sync changed here: S+C OpenAsset → Log. The last 100 runs. (The official plugin's own log, Sync Logs, says
 * what was downloaded.)
 */

namespace SkellyCouch\OpenAsset;

/** The runs, newest first: [time, by, lines] */
const LOG = 'sc_openasset_log';
const LOG_RUNS = 100;
const LOG_LINES = 300;

/**
 * Saves a run.
 *
 * @param  array<int, array<int, array{do: string, text: string}>>  ...$done  changes by post (0 = none in particular)
 */
function log_run(array ...$done): void
{
    $lines = [];
    foreach ($done as $posts) {
        foreach ($posts as $post => $changes) {
            foreach ($changes as $change) {
                if (in_array($change['do'], ['change', 'wait'], true)) {
                    $lines[] = [(int) $post, $post ? plain(get_the_title($post)) : '', $change['text']];
                }
            }
        }
    }
    $more = count($lines) - LOG_LINES;
    if ($more > 0) {
        $lines = [...array_slice($lines, 0, LOG_LINES), [0, '', "…and {$more} more"]];
    }

    $user = wp_get_current_user();
    $by = match (true) {
        doing_action('openasset_clear_sync_context') => 'After a sync',
        defined('WP_CLI') && WP_CLI => 'WP-CLI',
        $user->exists() => $user->display_name,
        default => '',
    };
    $log = get_option(LOG);
    update_option(LOG, array_slice([['time' => time(), 'by' => $by, 'lines' => $lines], ...(is_array($log) ? $log : [])], 0, LOG_RUNS), false);
}

function log_page(): void
{
    $log = get_option(LOG);

    echo '<div class="wrap"><h1>Log</h1><p>What was changed on the website with OpenAsset’s data, the newest first (the last '.LOG_RUNS.' times).</p>';
    foreach (is_array($log) ? $log : [] as $i => $run) {
        $count = count($run['lines']);
        printf(
            '<details style="margin:8px 0;max-width:1000px;background:#fff;border:1px solid #ddd;padding:10px 14px"%s><summary style="cursor:pointer"><strong>%s</strong> · %s · %s</summary><ul style="list-style:disc;padding-left:20px">',
            $i === 0 && $count ? ' open' : '',
            esc_html(wp_date('j M Y, H:i', $run['time'])),
            esc_html($run['by']),
            $count ? ($count === 1 ? '1 change' : "{$count} changes") : 'nothing to change',
        );
        foreach ($run['lines'] as [$post, $title, $text]) {
            $link = $post ? get_edit_post_link($post) : '';
            $name = $title === '' ? '' : ($link ? '<a href="'.esc_url($link).'">'.esc_html($title).'</a>' : esc_html($title)).' – ';
            echo '<li>'.$name.esc_html($text).'</li>';
        }
        echo '</ul></details>';
    }
    if (! $log) {
        echo '<p>Nothing yet.</p>';
    }
    echo '</div>';
}
