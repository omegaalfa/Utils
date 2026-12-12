<?php

declare(strict_types=1);

namespace Tests\Debug;

require_once dirname(__DIR__, 2) . '/helpers/debug.php';

use Omegaalfa\Utils\Debug\Debug;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use ReflectionFunction;
use ReflectionMethod;

final class DebugTest extends TestCase
{
    public function testDumpPrintsEveryValueWithoutTerminating(): void
    {
        ob_start();
        Debug::dump('omega', 42);
        $output = ob_get_clean();

        self::assertIsString($output);
        self::assertStringContainsString('Debug #1', $output);
        self::assertStringContainsString('omega', $output);
        self::assertStringContainsString('42', $output);
    }

    public function testShortAliasDelegatesToDump(): void
    {
        ob_start();
        ss(['active' => true]);
        $output = ob_get_clean();

        self::assertIsString($output);
        self::assertStringContainsString('active', $output);
        self::assertStringContainsString('true', $output);
    }

    public function testColorsCanBeForcedForCliOutput(): void
    {
        putenv('OMEGA_DEBUG_COLORS=1');
        putenv('NO_COLOR');

        try {
            ob_start();
            Debug::dump('colored');
            $output = ob_get_clean();
        } finally {
            putenv('OMEGA_DEBUG_COLORS');
        }

        self::assertIsString($output);
        self::assertStringContainsString("\033[1;36m", $output);
        self::assertStringContainsString("\033[0m", $output);
    }

    public function testNoColorStandardOverridesForcedColors(): void
    {
        putenv('OMEGA_DEBUG_COLORS=1');
        putenv('NO_COLOR=1');

        try {
            ob_start();
            Debug::dump('plain');
            $output = ob_get_clean();
        } finally {
            putenv('OMEGA_DEBUG_COLORS');
            putenv('NO_COLOR');
        }

        self::assertIsString($output);
        self::assertStringNotContainsString("\033[", $output);
    }

    public function testUsesPlainOutputWhenNoColorPreferenceIsSet(): void
    {
        putenv('OMEGA_DEBUG_COLORS');
        putenv('NO_COLOR');

        ob_start();
        Debug::dump('plain');
        $output = ob_get_clean();

        self::assertIsString($output);
        self::assertStringNotContainsString("\033[", $output);
    }

    public function testDumpWithNoValuesProducesNoOutput(): void
    {
        self::expectOutputString('');
        Debug::dump();
    }

    public function testDumpAndDdTerminateTheChildProcessWithFailureStatus(): void
    {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        $script = sprintf(
            'require %s; \\Omegaalfa\\Utils\\Debug\\Debug::dd("stop here");',
            var_export($autoload, true),
        );
        $process = proc_open(
            [PHP_BINARY, '-r', $script],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame(1, proc_close($process), is_string($stderr) ? $stderr : '');
        self::assertIsString($stdout);
        self::assertStringContainsString('stop here', $stdout);
    }

    public function testOptionalGlobalHelpersAndNeverContractAreAvailable(): void
    {
        self::assertTrue(function_exists('dump_debug'));
        self::assertTrue(function_exists('ss'));
        self::assertTrue(function_exists('dd'));
        ob_start();
        dump_debug('helper');
        $output = ob_get_clean();
        self::assertIsString($output);
        self::assertStringContainsString('helper', $output);
        self::assertSame('never', (string) (new ReflectionFunction('dd'))->getReturnType());
        self::assertSame(
            'never',
            (string) (new ReflectionMethod(Debug::class, 'dd'))->getReturnType(),
        );
    }

    public function testGlobalDdHelperTerminatesTheChildProcess(): void
    {
        $helper = dirname(__DIR__, 2) . '/helpers/debug.php';
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        $script = sprintf(
            'require %s; require %s; dd("helper stop");',
            var_export($autoload, true),
            var_export($helper, true),
        );
        $process = proc_open(
            [PHP_BINARY, '-r', $script],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame(1, proc_close($process), is_string($stderr) ? $stderr : '');
        self::assertIsString($stdout);
        self::assertStringContainsString('helper stop', $stdout);
    }
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testHtmlDumpEscapesValuesAndPreservesOuterBuffer(): void
    {
        // Exercise the non-CLI branch without changing the public API.
        define('Omegaalfa\\Utils\\Debug\\PHP_SAPI', 'cli-server');
        $level = ob_get_level();
        ob_start();
        try {
            echo 'outer-prefix';
            Debug::dump('</pre><script>alert("x")</script> & \'', "invalid:\xFF");
            self::assertSame($level + 1, ob_get_level());
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        self::assertIsString($output);
        self::assertStringStartsWith('outer-prefix<pre ', $output);
        self::assertStringContainsString('Debug #1', $output);
        self::assertStringContainsString('Debug #2', $output);
        self::assertStringContainsString('&lt;/pre&gt;&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &#039;', $output);
        self::assertStringContainsString("invalid:\u{FFFD}", $output);
        self::assertStringNotContainsString('<script>', $output);
        self::assertStringEndsWith('</pre>', $output);
        self::assertSame($level, ob_get_level());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testHtmlDumpCleansItsBufferWhenDumpingThrows(): void
    {
        define('Omegaalfa\\Utils\\Debug\\PHP_SAPI', 'cli-server');
        require __DIR__ . '/fixtures/var_dump.php';
        $error = new \RuntimeException('synthetic dump failure');
        $level = ob_get_level();
        ob_start();
        try {
            echo 'outer-prefix';
            try {
                Debug::dump($error);
                self::fail('The dump failure must propagate.');
            } catch (\RuntimeException $caught) {
                self::assertSame($error, $caught);
            }
            self::assertSame($level + 1, ob_get_level());
            $output = ob_get_contents();
            self::assertIsString($output);
            self::assertStringStartsWith('outer-prefix', $output);
            self::assertStringNotContainsString('partial dump', $output);
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testPlainDumpKeepsNativeValueOutputUnescaped(): void
    {
        $value = '<script>"quoted" & \'</script>';
        ob_start();
        var_dump($value);
        $native = ob_get_clean();
        ob_start();
        Debug::dump($value);
        $actual = ob_get_clean();

        self::assertIsString($native);
        self::assertNotSame('', $native);
        self::assertIsString($actual);
        self::assertSame($native, substr($actual, -strlen($native)));
        self::assertStringNotContainsString('&lt;script&gt;', $actual);
    }

}
