<?php

declare(strict_types=1);

function median(array $values): float
{
    sort($values);
    $count = count($values);
    return ($values[intdiv($count - 1, 2)] + $values[intdiv($count, 2)]) / 2;
}

echo "# Medianas entre rodadas\n\nSerial: mediana ns / p95 ns / pico bytes. Concorrência: mediana ns / p95 ns / ops/s / pico máximo por worker bytes.\n";
foreach (['8.4', '8.5', '8.6'] as $version) {
    $groups = [];
    for ($round = 1; $round <= 3; $round++) {
        $data = json_decode(file_get_contents(__DIR__ . "/results/php{$version}-serial-{$round}.json"), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data['results'] as $row) {
            $groups[$row['case'] . ' ' . $row['bytes']][] = $row;
        }
    }
    echo "\n## PHP {$version}\n\n| Caso / bytes | mediana | p95 | pico |\n|---|---:|---:|---:|\n";
    foreach ($groups as $key => $rows) {
        printf("| %s | %.1f | %.1f | %.0f |\n", $key, median(array_column($rows, 'median_ns')), median(array_column($rows, 'p95_ns')), median(array_column($rows, 'median_peak_bytes')));
    }
    $data = json_decode(file_get_contents(__DIR__ . "/results/php{$version}-concurrency.json"), true, 512, JSON_THROW_ON_ERROR);
    $groups = [];
    foreach ($data['results'] as $row) {
        $groups[$row['scenario'] . ' workers=' . $row['workers']][] = $row;
    }
    echo "\n| Caso / workers | mediana | p95 | ops/s | pico por worker |\n|---|---:|---:|---:|---:|\n";
    foreach ($groups as $key => $rows) {
        printf("| %s | %.1f | %.1f | %.1f | %.0f |\n", $key, median(array_column($rows, 'median_ns')), median(array_column($rows, 'p95_ns')), median(array_column($rows, 'operations_per_second')), median(array_column($rows, 'max_worker_peak_bytes')));
    }
}
