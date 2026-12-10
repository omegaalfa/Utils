<?php

declare(strict_types=1);

if ($argc !== 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage: php tools/check-mutation.php <infection-summary.log>\n");
    exit(2);
}

$contents = file_get_contents($argv[1]);
if ($contents === false) {
    fwrite(STDERR, "Unable to read Infection summary.\n");
    exit(2);
}

$counts = [];
foreach (preg_split('/\R/', $contents) ?: [] as $line) {
    if (preg_match('/^([A-Za-z ]+):\s+(\d+)$/', trim($line), $matches) === 1) {
        $counts[$matches[1]] = (int) $matches[2];
    }
}

$required = [
    'Total',
    'Killed by Test Framework',
    'Killed by Static Analysis',
    'Errored',
    'Syntax Errors',
    'Escaped',
    'Timed Out',
    'Skipped',
    'Ignored',
    'Not Covered',
];
foreach ($required as $key) {
    if (!array_key_exists($key, $counts)) {
        fwrite(STDERR, "Infection summary is missing the {$key} count.\n");
        exit(2);
    }
}

$classified = array_sum(array_diff_key($counts, ['Total' => true]));
if ($counts['Total'] < 1 || $classified !== $counts['Total']) {
    fwrite(STDERR, "Infection summary counts do not add up to the total.\n");
    exit(2);
}

$killed = $counts['Killed by Test Framework'] + $counts['Killed by Static Analysis'];
$score = ($killed / $counts['Total']) * 100;
printf(
    "Mutation score: %.2f%% (%d/%d); minimum: 90.00%%; escaped: %d; timeouts: %d\n",
    $score,
    $killed,
    $counts['Total'],
    $counts['Escaped'],
    $counts['Timed Out'],
);

exit($score >= 90 ? 0 : 1);
