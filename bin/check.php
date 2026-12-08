#!/usr/bin/env php
<?php

/*
 * Validates every region feed and optionally stamps "updated_at".
 *
 *   php bin/check.php            check all regions (exit 1 on problems)
 *   php bin/check.php --stamp    check, then set updated_at = now in every feed (run before each push;
 *                                clients hide a feed whose updated_at is older than their max_age_days)
 *
 * Mirrors the rules of apartman-core's EventFeed (title, start date, http(s) source link, source name,
 * image only with a credit and an existing file) so mistakes show up before publishing.
 */

$root = dirname(__DIR__);
$stamp = in_array('--stamp', $argv, true);
$problems = 0;
$feeds = glob($root.'/public/*/events.json');

if (! $feeds) {
    fwrite(STDERR, "No feeds found.\n");
    exit(1);
}

$text = fn ($v) => is_string($v) ? trim($v) !== '' : (is_array($v) && array_filter($v, fn ($t) => is_string($t) && trim($t) !== ''));

foreach ($feeds as $file) {
    $region = basename(dirname($file));
    $before = $problems;
    $fail = function (string $msg) use (&$problems, $region) {
        $problems++;
        echo "[$region] $msg\n";
    };

    $data = json_decode(file_get_contents($file), true);

    if (! is_array($data) || ! is_array($data['events'] ?? null)) {
        $fail('not valid JSON of the expected shape');
        continue;
    }

    if (($data['region'] ?? null) !== $region) {
        $fail('"region" must equal the folder name under public/ ('.$region.')');
    }

    foreach ($data['events'] as $i => $e) {
        $n = '#'.($i + 1).' '.(is_string($e['id'] ?? null) ? $e['id'] : '');

        if (($e['public'] ?? true) === false) {
            continue;
        }
        if (! $text($e['title'] ?? null)) {
            $fail("$n: title missing");
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $e['start'] ?? '') || ! strtotime($e['start'])) {
            $fail("$n: start must be YYYY-MM-DD");
        }
        if (isset($e['end']) && (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $e['end']) || $e['end'] < ($e['start'] ?? ''))) {
            $fail("$n: end must be YYYY-MM-DD and not before start");
        }
        if (! preg_match('#^https?://\S+$#i', $e['url'] ?? '')) {
            $fail("$n: url (link to the original) missing or invalid");
        }
        if (! $text($e['source'] ?? null)) {
            $fail("$n: source (name of the original source) missing");
        }
        if (isset($e['image'])) {
            $img = $e['image'];
            $f = $img['file'] ?? '';
            if (! $text($img['credit'] ?? null)) {
                $fail("$n: image has no credit - clients will not show it");
            }
            if (! preg_match('#^https://#', $f) && (str_contains($f, '..') || ! is_file(dirname($file).'/'.$f))) {
                $fail("$n: image file not found in $region/ ($f)");
            }
        }
    }

    if ($stamp && $problems === $before) {
        $data['updated_at'] = date('c');
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        echo "[$region] updated_at stamped\n";
    }
}

echo $problems ? "$problems problem(s).\n" : "OK\n";
exit($problems ? 1 : 0);
