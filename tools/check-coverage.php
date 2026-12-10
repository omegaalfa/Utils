<?php

declare(strict_types=1);

if ($argc !== 3 || !is_file($argv[1]) || !is_numeric($argv[2])) {
    fwrite(STDERR, "Usage: php tools/check-coverage.php <clover.xml> <minimum-percent>\n");
    exit(2);
}

$minimum = (float) $argv[2];
if ($minimum < 0 || $minimum > 100) {
    fwrite(STDERR, "Minimum coverage must be between 0 and 100.\n");
    exit(2);
}

$xml = simplexml_load_file($argv[1]);
if ($xml === false || !isset($xml->project->metrics['statements'], $xml->project->metrics['coveredstatements'])) {
    fwrite(STDERR, "Unable to read statement coverage from Clover report.\n");
    exit(2);
}

$statements = (int) $xml->project->metrics['statements'];
$covered = (int) $xml->project->metrics['coveredstatements'];
$percentage = $statements === 0 ? 100.0 : ($covered / $statements) * 100;

printf("Statement coverage: %.2f%% (%d/%d); minimum: %.2f%%\n", $percentage, $covered, $statements, $minimum);
exit($percentage >= $minimum ? 0 : 1);
