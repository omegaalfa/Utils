<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/Filesystem/Filesystem.php';

use Omegaalfa\Utils\Filesystem\Filesystem;

/** @return Generator<int, SplFileInfo|string> */
function entries(string $directory, string $backend): Generator
{
    if ($backend === 'readdir') {
        $handle = opendir($directory);
        if ($handle === false) {
            throw new RuntimeException('Unable to open benchmark directory.');
        }
        try {
            while (($name = readdir($handle)) !== false) {
                if ($name !== '.' && $name !== '..') {
                    yield $directory . '/' . $name;
                }
            }
        } finally {
            closedir($handle);
        }
        return;
    }
    if ($backend === 'DirectoryIterator' || $backend === 'FilesystemIterator') {
        $iterator = $backend === 'DirectoryIterator'
            ? new DirectoryIterator($directory)
            : new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS);
        foreach ($iterator as $file) {
            if ($file instanceof DirectoryIterator && $file->isDot()) {
                continue;
            }
            yield $file;
        }
        return;
    }
    $paths = match ($backend) {
        'scandir_sorted' => scandir($directory, SCANDIR_SORT_ASCENDING),
        'scandir_unsorted' => scandir($directory, SCANDIR_SORT_NONE),
        'glob' => glob($directory . '/*'),
        default => throw new InvalidArgumentException('Unknown native backend.'),
    };
    if ($paths === false) {
        throw new RuntimeException('Native directory enumeration failed.');
    }
    foreach ($paths as $path) {
        if ($path === '.' || $path === '..') {
            continue;
        }
        yield $backend === 'glob' ? $path : $directory . '/' . $path;
    }
}

/** @return Generator<int, string> */
function nativePaths(string $root, string $directory, bool $recursive, string $backend, string $regex): Generator
{
    $resolved = realpath($directory);
    if ($resolved === false || ($resolved !== $root && !str_starts_with($resolved, $root . '/'))) {
        throw new RuntimeException('Native adapter directory escapes root.');
    }
    foreach (entries($directory, $backend) as $entry) {
        $path = $entry instanceof SplFileInfo ? $entry->getPathname() : $entry;
        $canonical = $entry instanceof SplFileInfo ? $entry->getRealPath() : realpath($path);
        if ($canonical === false || !str_starts_with($canonical, $root . '/')) {
            continue;
        }
        $directoryEntry = $entry instanceof SplFileInfo ? $entry->isDir() : is_dir($path);
        if ($directoryEntry) {
            if ($recursive && !is_link($path)) {
                yield from nativePaths($root, $path, true, $backend, $regex);
            }
            continue;
        }
        $regular = $entry instanceof SplFileInfo ? $entry->isFile() : is_file($path);
        if ($regular && preg_match($regex, basename($path))) {
            yield substr($path, strlen($root) + 1);
        }
    }
}

/** @return Generator<int, string> */
function results(Filesystem $filesystem, array $case): Generator
{
    $pattern = match ($case['rate']) { 1 => 'b00-*', 10 => 'b0?-*', 100 => '*' };
    $regex = '/^' . str_replace(['\\*', '\\?'], ['.*', '.'], preg_quote($pattern, '/')) . '$/D';
    $backend = $case['backend'];
    $paths = match ($backend) {
        'files' => $filesystem->files('.', recursive: $case['layout'] === 'tree'),
        'find' => $filesystem->find($pattern),
        'iterate', 'iterate_sorted' => $filesystem->iterate('.', recursive: $case['layout'] === 'tree'),
        'findIterator', 'findIterator_sorted' => $filesystem->findIterator($pattern),
        default => nativePaths($filesystem->getRoot(), $filesystem->getRoot(), $case['layout'] === 'tree', $backend, $regex),
    };
    if (str_ends_with($backend, '_sorted') && in_array($backend, ['iterate_sorted', 'findIterator_sorted'], true)) {
        $paths = iterator_to_array($paths, preserve_keys: false);
        sort($paths, SORT_STRING);
    }
    try {
        foreach ($paths as $path) {
            if (in_array($backend, ['files', 'iterate', 'iterate_sorted'], true) && !preg_match($regex, basename($path))) {
                continue;
            }
            yield $path;
        }
    } finally {
        unset($paths);
    }
}

function descriptorCount(): int
{
    $descriptors = scandir('/proc/self/fd');
    return $descriptors === false ? -1 : count($descriptors);
}

function sample(array $case): array
{
    if (PHP_INT_SIZE !== 8 || extension_loaded('xdebug')
        || (function_exists('opcache_get_status') && (opcache_get_status(false)['jit']['enabled'] ?? false))) {
        throw new RuntimeException('Requires 64-bit PHP, Xdebug unloaded and JIT disabled.');
    }
    $filesystem = new Filesystem($case['root']);
    $seen = str_repeat("\0", intdiv($case['files'] + 7, 8));
    $expected = intdiv($case['files'], 100) * $case['rate'];
    if ($case['limit'] > 0) {
        $expected = min($expected, $case['limit']);
    }
    $count = 0;
    $checksum = 0;
    $first = null;
    $previous = null;
    $descriptors = descriptorCount();
    $baseline = memory_get_usage(false);
    memory_reset_peak_usage();
    $start = hrtime(true);
    $generator = results($filesystem, $case);
    try {
        foreach ($generator as $path) {
            $first ??= hrtime(true) - $start;
            $name = basename($path);
            $id = (int) substr($name, 4, 7);
            $expectedPath = ($case['layout'] === 'tree' ? sprintf('d%04d/', intdiv($id, 1000)) : '')
                . sprintf('b%02d-%07d.dat', $id % 100, $id);
            if ($id < 0 || $id >= $case['files'] || $id % 100 >= $case['rate'] || $path !== $expectedPath) {
                throw new RuntimeException('Result does not match fixture content: ' . $path);
            }
            $byte = intdiv($id, 8);
            $mask = 1 << ($id % 8);
            if ((ord($seen[$byte]) & $mask) !== 0) {
                throw new RuntimeException('Duplicate result: ' . $path);
            }
            $seen[$byte] = chr(ord($seen[$byte]) | $mask);
            if (in_array($case['backend'], ['files', 'find', 'iterate_sorted', 'findIterator_sorted'], true)
                && $previous !== null && strcmp($previous, $path) > 0) {
                throw new RuntimeException('Sorted contract violated.');
            }
            $previous = $path;
            $count++;
            $checksum += $id;
            if ($case['limit'] > 0 && $count >= $case['limit']) {
                break;
            }
        }
    } finally {
        unset($generator);
    }
    $elapsed = hrtime(true) - $start;
    $peak = max(0, memory_get_peak_usage(false) - $baseline);
    $retained = memory_get_usage(false) - $baseline;
    if ($count !== $expected) {
        throw new RuntimeException("Incorrect result count: {$count} instead of {$expected}.");
    }
    if ($case['limit'] === 0) {
        $cycles = intdiv($case['files'], 100);
        $expectedSum = 100 * $case['rate'] * intdiv($cycles * ($cycles - 1), 2)
            + $cycles * intdiv($case['rate'] * ($case['rate'] - 1), 2);
        if ($checksum !== $expectedSum) {
            throw new RuntimeException('Incorrect full traversal checksum.');
        }
    }
    if (descriptorCount() !== $descriptors) {
        throw new RuntimeException('Directory descriptors leaked.');
    }
    return ['elapsed_ns' => $elapsed, 'first_ns' => $first, 'count' => $count, 'checksum' => $checksum,
        'peak_bytes' => $peak, 'retained_bytes' => $retained, 'validation_bytes' => strlen($seen),
        'php' => PHP_VERSION, 'xdebug' => extension_loaded('xdebug'), 'jit' => ini_get('opcache.jit')];
}

function childSample(array $case): array
{
    $process = proc_open([PHP_BINARY, '-n', '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0',
        '-d', 'memory_limit=448M', __FILE__, 'sample', json_encode($case, JSON_THROW_ON_ERROR)],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Cannot start isolated sample.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0 || $stderr !== '') {
        throw new RuntimeException('Sample failed: ' . json_encode($case) . ' ' . $stderr . ' ' . $stdout);
    }
    return json_decode($stdout, true, flags: JSON_THROW_ON_ERROR);
}

function matrix(string $fixtures, ?string $checkpoint = null, string $phase = 'all'): void
{
    $completed = [];
    if ($checkpoint !== null) {
        foreach (json_decode(file_get_contents($checkpoint), true, flags: JSON_THROW_ON_ERROR) as $key) {
            $completed[json_encode($key, JSON_THROW_ON_ERROR)] = true;
        }
    }
    if (!in_array($phase, ['all', 'priority', 'million', 'remaining'], true)) {
        throw new InvalidArgumentException('Unknown benchmark phase.');
    }
    $backends = ['iterate', 'findIterator', 'FilesystemIterator', 'DirectoryIterator', 'readdir',
        'scandir_unsorted', 'scandir_sorted', 'glob', 'files', 'find'];
    $metadata = ['php' => PHP_VERSION, 'uname' => php_uname(), 'memory_limit' => ini_get('memory_limit'),
        'xdebug' => extension_loaded('xdebug'), 'jit' => ini_get('opcache.jit'), 'extensions' => get_loaded_extensions(),
        'script_sha256' => hash_file('sha256', __FILE__),
        'filesystem_sha256' => hash_file('sha256', dirname(__DIR__) . '/src/Filesystem/Filesystem.php')];
    $metadata['measurement_sha256'] = hash('sha256', explode('function matrix(', file_get_contents(__FILE__), 2)[0]);
    $metadata['resume_records'] = count($completed);
    $metadata['phase'] = $phase;
    echo json_encode(['kind' => 'metadata', 'data' => $metadata], JSON_THROW_ON_ERROR), "\n";
    foreach ([1000000, 100000, 10000, 1000] as $files) {
        if (($phase === 'remaining' && $files === 1000000)
            || (in_array($phase, ['priority', 'million'], true) && $files !== 1000000)) {
            continue;
        }
        foreach (['flat', 'tree'] as $layout) {
            foreach ([1, 10, 100] as $rate) {
                $cases = [];
                foreach ([10, 100, 1000, 0] as $limit) {
                    foreach ($backends as $backend) {
                        $cases[] = compact('files', 'layout', 'rate', 'limit', 'backend')
                            + ['root' => $fixtures . '/' . $layout . '-' . $files];
                    }
                }
                foreach (['iterate_sorted', 'findIterator_sorted'] as $backend) {
                    $cases[] = compact('files', 'layout', 'rate', 'backend')
                        + ['limit' => 0, 'root' => $fixtures . '/' . $layout . '-' . $files];
                }
                $samples = $files < 100000 ? 10 : 5;
                $pendingCases = [];
                foreach ($cases as $case) {
                    $priority = $case['limit'] > 0 && in_array($case['backend'],
                        ['iterate', 'findIterator', 'FilesystemIterator', 'DirectoryIterator', 'readdir'], true);
                    if (($phase === 'priority' && !$priority) || ($phase === 'million' && $priority)) {
                        continue;
                    }
                    for ($round = 0; $round < $samples; $round++) {
                        $key = [$files, $layout, $rate, $case['limit'], $case['backend'], $round];
                        if (!isset($completed[json_encode($key, JSON_THROW_ON_ERROR)])) {
                            $pendingCases[] = $case;
                            break;
                        }
                    }
                }
                $cases = $pendingCases;
                if ($cases === []) {
                    continue;
                }
                // Interleave sample rounds and rotate backends to reduce fixed-order bias.
                for ($round = -1; $round < $samples; $round++) {
                    $offset = ($round + 1) % count($cases);
                    $ordered = array_merge(array_slice($cases, $offset), array_slice($cases, 0, $offset));
                    foreach ($ordered as $case) {
                        $key = [$files, $layout, $rate, $case['limit'], $case['backend'], $round];
                        if ($round >= 0 && isset($completed[json_encode($key, JSON_THROW_ON_ERROR)])) {
                            continue;
                        }
                        $row = childSample($case);
                        echo json_encode(['kind' => 'sample', 'warmup' => $round === -1, 'round' => $round,
                            'case' => $case, 'sample' => $row], JSON_THROW_ON_ERROR), "\n";
                        fflush(STDOUT);
                    }
                }
                fwrite(STDERR, sprintf("PHP %s: %d %s %d%% complete\n", PHP_VERSION, $files, $layout, $rate));
            }
        }
    }
}

if (($argv[1] ?? '') === 'sample') {
    echo json_encode(sample(json_decode($argv[2], true, flags: JSON_THROW_ON_ERROR)), JSON_THROW_ON_ERROR), "\n";
} elseif (($argv[1] ?? '') === 'matrix') {
    matrix($argv[2], $argv[3] ?? null, $argv[4] ?? 'all');
} else {
    fwrite(STDERR, "Usage: php -n -d opcache.jit=0 benchmarks/traversal.php sample <json> | matrix <fixtures>\n");
    exit(2);
}
