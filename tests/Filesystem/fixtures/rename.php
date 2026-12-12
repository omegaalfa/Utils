<?php

declare(strict_types=1);

namespace Omegaalfa\Utils\Filesystem;

use Tests\Filesystem\RenameFaults;

/**
 * Injects rename failures only in isolated move tests; successful steps use real files.
 *
 * @phpstan-impure
 */
function rename(string $from, string $to): bool
{
    if (RenameFaults::$plan === []) {
        throw new \RuntimeException('Unexpected rename beyond the test plan.');
    }
    return array_shift(RenameFaults::$plan) ? \rename($from, $to) : false;
}
