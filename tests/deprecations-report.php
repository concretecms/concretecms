<?php

/*
 * Summarizes the deprecations that PHP logged while running the tests with the CCM_TESTS_DEPRECATIONS_LOG
 * environment variable set (see tests/bootstrap.php).
 * It only reports them: the exit code is always 0.
 *
 * Usage: php tests/deprecations-report.php <log file>
 */

$logFile = (string) ($argv[1] ?? '');
if ($logFile === '' || !is_file($logFile)) {
    echo "No deprecations log found.\n";

    return;
}
$baseDir = str_replace(DIRECTORY_SEPARATOR, '/', dirname(__DIR__)) . '/';
$sites = [];
$handle = fopen($logFile, 'rb');
while (($line = fgets($handle)) !== false) {
    if (!preg_match('/^\[[^\]]*\] PHP Deprecated:\s+(.*) in (.+) on line (\d+)$/', rtrim($line), $matches)) {
        continue;
    }
    $file = str_replace(DIRECTORY_SEPARATOR, '/', $matches[2]);
    if (strpos($file, $baseDir) === 0) {
        $file = substr($file, strlen($baseDir));
    }
    $key = "{$file}:{$matches[3]}|{$matches[1]}";
    if (isset($sites[$key])) {
        $sites[$key]['count']++;
    } else {
        $sites[$key] = ['file' => $file, 'line' => (int) $matches[3], 'message' => $matches[1], 'count' => 1];
    }
}
fclose($handle);

$origins = [];
foreach ($sites as $key => $site) {
    if (preg_match('_^concrete/vendor/([^/]+/[^/]+)/_', $site['file'], $matches)) {
        $origin = $matches[1];
    } elseif (strpos($site['file'], 'tests/') === 0) {
        $origin = 'tests';
    } elseif (strpos($site['file'], 'concrete/') === 0) {
        $origin = 'core';
    } else {
        $origin = 'other';
    }
    $sites[$key]['origin'] = $origin;
    $origins[$origin] = ($origins[$origin] ?? 0) + 1;
}
uasort($sites, static function (array $a, array $b): int {
    return [$a['origin'], $a['file'], $a['line']] <=> [$b['origin'], $b['file'], $b['line']];
});
ksort($origins);

$output = sprintf("Deprecations: %d distinct, %d in total\n", count($sites), array_sum(array_column($sites, 'count')));
if ($sites !== []) {
    $output .= "\nBy origin (distinct):\n";
    foreach ($origins as $origin => $count) {
        $output .= sprintf("%5d  %s\n", $count, $origin);
    }
    $output .= "\nDetails:\n";
    foreach ($sites as $site) {
        $output .= sprintf("%s:%d (x%d)\n    %s\n", $site['file'], $site['line'], $site['count'], $site['message']);
    }
}
echo $output;

$summaryFile = (string) getenv('GITHUB_STEP_SUMMARY');
if ($summaryFile !== '') {
    file_put_contents($summaryFile, "## PHP deprecations\n\n```\n{$output}```\n", FILE_APPEND);
}
