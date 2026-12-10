<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Omegaalfa\Utils\Arr\Arr;
use Omegaalfa\Utils\EnvLoader\EnvLoader;
use Omegaalfa\Utils\Filesystem\Filesystem;
use Omegaalfa\Utils\Identifier\Uuid;
use Omegaalfa\Utils\Json\Json;
use Omegaalfa\Utils\Process\Process;
use Omegaalfa\Utils\RateLimiter\FileRateLimiter;
use Omegaalfa\Utils\Str\Str;
use Omegaalfa\Utils\Stream\Stream;

if (extension_loaded('xdebug')) {
    throw new RuntimeException('Run with php -n (Xdebug unloaded).');
}

$root = sys_get_temp_dir() . '/omega-bench-' . bin2hex(random_bytes(8));
$fs = new Filesystem($root);
$limiter = new FileRateLimiter($root . '/limits');
putenv('OMEGA_BENCH_INTEGER=00042');
$results = [];
try {
    foreach ([1024, 65536, 1048576, 16777216] as $size) {
        $text = str_repeat('x', $size);
        $fs->write('payload', $text);
        $json = Json::encode(['payload' => $text]);
        $array = ['nested' => ['payload' => $text]];
        $cases = [
            'Arr.get' => static fn () => Arr::get($array, 'nested.payload'),
            'Str.contains' => static fn () => Str::contains($text, 'missing'),
            'native.str_contains' => static fn () => str_contains($text, 'missing'),
            'Json.decode' => static fn () => Json::decode($json),
            'native.json_decode' => static fn () => json_decode($json, true, 512, JSON_THROW_ON_ERROR),
            'Filesystem.read' => static fn () => $fs->read('payload'),
            'native.file_get_contents' => static fn () => file_get_contents($root . '/payload'),
            'Stream.copyTo' => static function () use ($fs): void {
                $source = $fs->stream('payload');
                $target = fopen('/dev/null', 'wb');
                if (!is_resource($target)) {
                    throw new RuntimeException('Cannot open sink.');
                }
                try {
                    $source->copyTo(new Stream($target));
                } finally {
                    $source->close();
                    if (is_resource($target)) {
                        fclose($target);
                    }
                }
            },
            'Process.run' => static fn () => Process::run([PHP_BINARY, '-n', '-d', 'opcache.enable_cli=0', '-r', 'echo "ok";']),
            'RateLimiter.read' => static fn () => $limiter->tooManyAttempts('absent', 60, 60),
            'EnvLoader.getInt' => static fn () => EnvLoader::getInt('OMEGA_BENCH_INTEGER'),
            'Identifier.uuid7' => static fn () => Uuid::v7(),
        ];
        foreach ($cases as $name => $operation) {
            for ($i = 0; $i < 5; $i++) {
                $operation();
            }
            $times = $peaks = $memory = [];
            for ($i = 0; $i < 30; $i++) {
                memory_reset_peak_usage();
                $before = memory_get_usage();
                $start = hrtime(true);
                $value = $operation();
                $elapsed = hrtime(true) - $start;
                $peaks[] = memory_get_peak_usage() - $before;
                $memory[] = memory_get_usage() - $before;
                $times[] = $elapsed;
                unset($value);
            }
            sort($times);
            sort($peaks);
            sort($memory);
            $median = ($times[14] + $times[15]) / 2;
            $results[] = [
                'case' => $name, 'bytes' => $size, 'median_ns' => $median,
                'p95_ns' => $times[28], 'operations_per_second' => 1e9 / $median,
                'median_retained_bytes' => ($memory[14] + $memory[15]) / 2,
                'median_peak_bytes' => ($peaks[14] + $peaks[15]) / 2,
                'samples_ns' => $times,
            ];
        }
    }
    echo json_encode([
        'php' => PHP_VERSION, 'os' => php_uname(), 'warmup' => 5, 'samples' => 30,
        'opcache_cli' => ini_get('opcache.enable_cli'), 'jit' => ini_get('opcache.jit'),
        'extensions' => get_loaded_extensions(), 'integer_bytes' => PHP_INT_SIZE,
        'cpu' => file_get_contents('/proc/cpuinfo'),
        'results' => $results,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} finally {
    putenv('OMEGA_BENCH_INTEGER');
    $fs->deleteRecursive('limits', force: true);
    $fs->delete('payload');
    rmdir($root);
}
