<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Omegaalfa\Utils\Filesystem\Filesystem;
use Omegaalfa\Utils\RateLimiter\FileRateLimiter;
use Omegaalfa\Utils\Stream\Stream;

if (extension_loaded('xdebug')) {
    throw new RuntimeException('Run with php -n (Xdebug unloaded).');
}

// Workers wait for a byte on stdin; measured intervals exclude process startup.
if (($argv[1] ?? '') === 'worker') {
    [$script, $mode, $root, $scenario, $worker, $iterations, $limit] = $argv;
    $limiter = new FileRateLimiter($root . '/limits', (int) $limit, 600);
    $source = $scenario === 'copy' ? new Stream($root . '/payload', 'rb') : null;
    $sink = $scenario === 'copy' ? new Stream('/dev/null', 'wb') : null;
    fwrite(STDOUT, "ready\n");
    fread(STDIN, 1);
    $times = [];
    $accepted = 0;
    memory_reset_peak_usage();
    $before = memory_get_usage();
    $start = hrtime(true);
    for ($i = 0; $i < (int) $iterations; $i++) {
        $t = hrtime(true);
        if ($scenario === 'copy') {
            $source->rewind();
            if ($source->copyTo($sink) !== 1048576) {
                throw new RuntimeException('Short copy.');
            }
        } elseif ($scenario === 'read') {
            if (strlen(file_get_contents($root . '/payload')) !== 1048576) {
                throw new RuntimeException('Short read.');
            }
        } elseif ($scenario === 'query') {
            $limiter->tooManyAttempts('shared', 10000, 600);
        } else {
            $key = $scenario === 'sharded' ? 'worker-' . $worker : 'shared';
            $accepted += (int) $limiter->attempt($key);
        }
        $times[] = hrtime(true) - $t;
    }
    $elapsed = hrtime(true) - $start;
    $peak = memory_get_peak_usage() - $before;
    echo json_encode(compact('times', 'accepted', 'elapsed', 'peak'), JSON_THROW_ON_ERROR);
    exit(0);
}

$root = sys_get_temp_dir() . '/omega-contention-' . bin2hex(random_bytes(8));
$fs = new Filesystem($root);
$fs->write('payload', str_repeat('x', 1048576));
$rows = [];
try {
    foreach (['shared', 'sharded', 'limited', 'query', 'read', 'copy'] as $scenario) {
        foreach ([1, 2, 4] as $workers) {
            // First round warms the filesystem and executable caches.
            for ($round = -1; $round < 5; $round++) {
                $fs->deleteRecursive('limits', force: true);
                $limiter = new FileRateLimiter($root . '/limits', 10000, 600);
                if ($scenario === 'query') {
                    for ($i = 0; $i < 256; $i++) {
                        $limiter->attempt('shared');
                    }
                }
                $jobs = [];
                $iterations = in_array($scenario, ['read', 'copy'], true) ? 30 : 200;
                $limit = $scenario === 'limited' ? 50 : 10000;
                for ($w = 0; $w < $workers; $w++) {
                    $process = proc_open(
                        [PHP_BINARY, '-n', '-d', 'opcache.enable_cli=0', __FILE__, 'worker', $root, $scenario, (string) $w, (string) $iterations, (string) $limit],
                        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                        $pipes,
                    );
                    if (!is_resource($process)) {
                        throw new RuntimeException('Worker creation failed.');
                    }
                    if (fgets($pipes[1]) !== "ready\n") {
                        throw new RuntimeException('Worker did not reach barrier.');
                    }
                    $jobs[] = [$process, $pipes];
                }
                foreach ($jobs as [$process, $pipes]) {
                    fwrite($pipes[0], 'g');
                    fclose($pipes[0]);
                }
                $samples = $peaks = $elapsed = [];
                $accepted = 0;
                foreach ($jobs as [$process, $pipes]) {
                    $output = stream_get_contents($pipes[1]);
                    $error = stream_get_contents($pipes[2]);
                    fclose($pipes[1]);
                    fclose($pipes[2]);
                    if (proc_close($process) !== 0) {
                        throw new RuntimeException($error);
                    }
                    $data = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
                    array_push($samples, ...$data['times']);
                    $peaks[] = $data['peak'];
                    $elapsed[] = $data['elapsed'];
                    $accepted += $data['accepted'];
                }
                if (in_array($scenario, ['shared', 'sharded', 'limited'], true)) {
                    $expected = $scenario === 'limited' ? 50 : $iterations * $workers;
                    if ($accepted !== $expected) {
                        throw new RuntimeException('Atomicity check failed.');
                    }
                    if ($scenario !== 'sharded') {
                        $hits = json_decode(file_get_contents($root . '/limits/' . hash('sha256', 'shared') . '.json'), true, 512, JSON_THROW_ON_ERROR);
                        if (count($hits) !== $expected) {
                            throw new RuntimeException('Persisted count differs.');
                        }
                    }
                }
                sort($samples);
                if ($round >= 0) {
                    $n = count($samples);
                    $rows[] = [
                        'scenario' => $scenario, 'workers' => $workers, 'round' => $round,
                        'median_ns' => ($samples[(int) ($n / 2) - 1] + $samples[(int) ($n / 2)]) / 2,
                        'p95_ns' => $samples[(int) ceil($n * .95) - 1],
                        'operations_per_second' => $iterations * $workers * 1e9 / max($elapsed),
                        'max_worker_peak_bytes' => max($peaks), 'accepted' => $accepted,
                    ];
                }
            }
        }
    }
    echo json_encode(['php' => PHP_VERSION, 'results' => $rows], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} finally {
    $fs->deleteRecursive('limits', force: true);
    $fs->delete('payload');
    rmdir($root);
}
