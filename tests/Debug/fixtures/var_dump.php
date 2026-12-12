<?php

declare(strict_types=1);

namespace Omegaalfa\Utils\Debug;

/** Fault injection for the isolated output-buffer exception test. */
function var_dump(mixed ...$values): void
{
    foreach ($values as $value) {
        if ($value instanceof \RuntimeException) {
            echo 'partial dump';
            throw $value;
        }
        \var_dump($value);
    }
}
