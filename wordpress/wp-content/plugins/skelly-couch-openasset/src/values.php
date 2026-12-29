<?php

/**
 * OpenAsset's values, written as the website shows them.
 */

namespace SkellyCouch\OpenAsset;

/** Names compared without capitals, accents, spaces or signs: "Arts & Culture" = "Arts + Culture". */
function simple(string $name): string
{
    return (string) preg_replace('/[^a-z0-9]+/', '', strtolower(remove_accents(html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
}

/**
 * A field of a downloaded record as plain text (several values = one per line).
 * null = OpenAsset didn't send it, which isn't the same as sending it empty: nothing is emptied because of a null.
 *
 * @param  string  $type  our post type
 * @param  int  $record  the OpenAsset plugin's post
 */
function record_value(string $type, int $record, array $names): ?string
{
    $field = openasset_field($type, $names);
    $data = get_post_meta($record, 'openasset_data', true);
    if (! $field || ! is_array($data)) {
        return null;
    }

    $code = (string) ($field['rest_code'] ?? '');
    $value = $code !== '' && ! empty($field['built_in']) && array_key_exists($code, $data) ? $data[$code] : null;
    foreach (is_array($data['fields'] ?? null) ? $data['fields'] : [] as $sent) {
        if (is_array($sent) && (string) ($sent['id'] ?? '') === (string) ($field['id'] ?? '')) {
            $value = $sent['values'] ?? '';
        }
    }

    return $value === null ? null : text(implode("\n", array_filter((array) $value, 'is_scalar')));
}

/** Plain text, keeping the line breaks (also those of <br> and <p>). */
function text(string $html): string
{
    $text = preg_replace('#<br\s*/?>|</(p|li|div)>#i', "\n", $html);
    $text = preg_replace('/<(?![a-z\/!])/i', '&lt;', (string) $text);   // "<30% energy" isn't a tag
    $text = html_entity_decode(wp_strip_all_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = array_map(fn ($line) => trim((string) preg_replace('/[\h\x{00A0}]+/u', ' ', $line)), preg_split('/\R/u', $text) ?: []);

    return trim(implode("\n", array_filter($lines, fn ($line) => $line !== '')));
}

/** "£23,000,000" → 23000000.0; null when it isn't just a number (then the text is used as it is). */
function number(string $text): ?float
{
    $number = str_replace(['£', ',', ' '], '', $text);

    return preg_match('/^\d+(\.\d+)?$/', $number) ? (float) $number : null;
}

/** 23000000 → "£23m", 1250000 → "£1.3m", 850000 → "£850k" */
function money(string $text): string
{
    $n = number($text);
    if ($n === null) {
        return $text;
    }
    if ($n <= 0) {
        return '';
    }
    $short = fn (float $value) => rtrim(rtrim(number_format($value, 1), '0'), '.');

    return match (true) {
        $n >= 999500 => '£'.$short($n / 1000000).'m',
        $n >= 1000 => '£'.number_format($n / 1000).'k',
        default => '£'.number_format($n),
    };
}

/** 5300 → "5,300 m² GIA" */
function area(string $text): string
{
    $n = number($text);

    return $n === null ? $text : ($n > 0 ? number_format($n).' m² GIA' : '');
}

/** "20230101000000", "2023-01-01" or "January 1st 2023" → "2023" */
function year(string $text): string
{
    return preg_match('/(?:19|20)\d{2}/', $text, $match) ? $match[0] : '';
}

/**
 * The awards text, one per line: "2024 – Dezeen Awards, Heritage Project, Shortlisted" = year – award, result (what
 * comes after the last comma).
 *
 * @return array{awards: array<string, array{year: string, title: string, result: string}>, unread: string[]}  by key
 */
function awards_in(string $text): array
{
    $awards = $unread = [];
    foreach (array_filter(explode("\n", $text)) as $line) {
        if (! preg_match('/^[\s•*+-]*((?:19|20)\d{2})\s*[–—:-]\s*(.+)$/u', $line, $match)) {
            $unread[] = $line;

            continue;
        }
        $comma = strrpos($match[2], ',');
        $title = trim($comma === false ? $match[2] : substr($match[2], 0, $comma));
        $result = $comma === false ? '' : trim(substr($match[2], $comma + 1), " \t.");
        $awards[award_key($match[1], $title)] = ['year' => $match[1], 'title' => $title, 'result' => $result];
    }

    return ['awards' => $awards, 'unread' => $unread];
}

function award_key(string $year, string $title): string
{
    return $year.'|'.simple($title);
}
