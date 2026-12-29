<?php

/**
 * A project's awards: one Award per line of OpenAsset's "Awards" text.
 *
 * - An award already on the project with the same year and name is used, never doubled.
 * - Awards go with their project: published if it is, else drafts that are published with it (the Practice page lists
 *   every published award, and would name a project that isn't public yet).
 * - A line that leaves OpenAsset turns its award into a draft. One deleted here isn't created again.
 */

namespace SkellyCouch\OpenAsset;

/** On an award: 'project' = a draft until its project is published; 'gone' = a draft because it left OpenAsset */
const DRAFT_WHY = '_sc_openasset_draft';

/**
 * @param  array<string, int>  $known  the awards received before: key => post
 * @return array{0: array<int, array{do: string, text: string}>, 1: array<string, int>}
 */
function update_awards(int $project, int $record, array $known, bool $write): array
{
    $text = record_value('project', $record, FIELDS['project']['Awards']);
    if ($text === null || ! post_type_exists('award')) {
        return [[], $known];
    }

    ['awards' => $awards, 'unread' => $unread] = awards_in($text);
    $lines = array_map(fn ($line) => ['do' => 'check', 'text' => "Award not understood: “{$line}” (expected: year – award, result)"], $unread);
    $public = get_post_status($project) === 'publish';
    $here = project_awards($project);
    $order = 0;

    foreach ($awards as $key => $award) {
        $order++;
        $name = "{$award['year']} {$award['title']}";
        $id = $known[$key] ?? $here[$key] ?? 0;

        if (! $id) {
            $lines[] = ['do' => 'change', 'text' => "New award: {$name}".($award['result'] !== '' ? ", {$award['result']}" : ' (no result)').($public ? '' : ' (draft, like its project)')];
            if ($write) {
                $known[$key] = create_award($project, $award, $order, $public);
            }

            continue;
        }

        $known[$key] = $id;
        if (! in_array(get_post_status($id), ['publish', 'draft', 'private', 'pending', 'future'], true)) {
            continue;   // deleted here: stays deleted
        }

        if (get_post_meta($id, DRAFT_WHY, true) === 'gone') {
            $lines[] = ['do' => 'change', 'text' => "Award back in OpenAsset: {$name}"];
            if ($write) {
                $public ? publish_award($id) : update_post_meta($id, DRAFT_WHY, 'project');
            }
        }

        $last = last_values($id);
        $current = trim((string) get_post_meta($id, 'result', true));
        $do = decide($current, $award['result'], $last['result'] ?? null);
        $lines = [...$lines, ...change_line($do, "Result of {$name}", $current, $award['result'])];
        if ($write) {
            if ($do === 'change') {
                update_post_meta($id, 'result', wp_slash($award['result']));
            }
            if ($do !== 'kept') {
                update_post_meta($id, LAST, wp_slash(['result' => $award['result'], 'title' => $award['title']]));
            }
        }
    }

    foreach (array_diff_key($known, $awards) as $key => $id) {
        if (get_post_status($id) !== 'publish') {
            if ($write && get_post_meta($id, DRAFT_WHY, true) === 'project') {
                update_post_meta($id, DRAFT_WHY, 'gone');
            }

            continue;
        }
        $title = plain(get_the_title($id));
        $last = last_values($id);
        if (simple($title) !== simple($last['title'] ?? $title) || trim((string) get_post_meta($id, 'result', true)) !== ($last['result'] ?? '')) {
            $lines[] = ['do' => 'kept', 'text' => "Award no longer in OpenAsset, but changed by an editor: {$title}"];

            continue;
        }
        $lines[] = ['do' => 'change', 'text' => "Award no longer in OpenAsset, becomes a draft: {$title}"];
        if ($write) {
            update_post_meta($id, DRAFT_WHY, 'gone');
            wp_update_post(['ID' => $id, 'post_status' => 'draft']);
        }
    }

    // Typed here: could be the same award under another name
    foreach (array_diff($awards ? $here : [], $known) as $id) {
        if (get_post_status($id) === 'publish') {
            $lines[] = ['do' => 'check', 'text' => 'Award only on the website (the same one with another name?): '.get_post_meta($id, 'year', true).' '.plain(get_the_title($id))];
        }
    }

    return [$lines, $known];
}

/**
 * The awards on a project, drafts and the bin included.
 *
 * @return array<string, int> key => post
 */
function project_awards(int $project): array
{
    $awards = [];
    foreach (get_posts([
        'post_type' => 'award',
        'post_status' => ['publish', 'draft', 'private', 'pending', 'future', 'trash'],
        'numberposts' => -1,
        // A list of ids, or one id in awards from before 0.7.6
        'meta_query' => [
            'relation' => 'OR',
            ['key' => 'project', 'value' => '"'.$project.'"', 'compare' => 'LIKE'],
            ['key' => 'project', 'value' => (string) $project],
        ],
        'suppress_filters' => true,
    ]) as $post) {
        $awards[award_key((string) get_post_meta($post->ID, 'year', true), $post->post_title)] = $post->ID;
    }

    return $awards;
}

function create_award(int $project, array $award, int $order, bool $public): int
{
    $meta = [
        'year' => $award['year'],
        '_year' => 'field_award_year',
        'result' => $award['result'],
        '_result' => 'field_award_result',
        'project' => [(string) $project],
        '_project' => 'field_award_project',
        LAST => ['result' => $award['result'], 'title' => $award['title']],
    ];

    return (int) wp_insert_post(wp_slash([
        'post_type' => 'award',
        'post_title' => $award['title'],
        'post_status' => $public ? 'publish' : 'draft',
        'menu_order' => $order,
        'meta_input' => $public ? $meta : $meta + [DRAFT_WHY => 'project'],
    ]));
}

function publish_award(int $award): void
{
    delete_post_meta($award, DRAFT_WHY);
    wp_update_post(['ID' => $award, 'post_status' => 'publish']);
}

// A project is published: the awards that were waiting for it too
add_action('transition_post_status', function (string $new, string $old, \WP_Post $post): void {
    if ($post->post_type !== 'project' || $new !== 'publish' || $old === 'publish') {
        return;
    }
    foreach (project_awards($post->ID) as $award) {
        if (get_post_status($award) === 'draft' && get_post_meta($award, DRAFT_WHY, true) === 'project') {
            publish_award($award);
        }
    }
}, 10, 3);
