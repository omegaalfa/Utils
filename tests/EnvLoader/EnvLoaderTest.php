<?php

declare(strict_types=1);

namespace Tests\EnvLoader;

use InvalidArgumentException;
use Omegaalfa\Utils\EnvLoader\EnvLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EnvLoaderTest extends TestCase
{
    private string $directory;

    /** @var list<string> */
    private array $keys = [];

    private int $fileCount = 0;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/omegaalfa-utils-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->directory, 0700));
    }

    protected function tearDown(): void
    {
        foreach ($this->keys as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }
        foreach (new \FilesystemIterator($this->directory) as $file) {
            assert($file instanceof \SplFileInfo);
            unlink($file->getPathname());
        }
        rmdir($this->directory);
    }

    public function testLoadsSupportedSyntaxFromDirectoryPath(): void
    {
        $this->envFile(<<<'ENV'
            # application settings
            APP_NAME="Omega Utils"
            export APP_MODE=production # inline comment
            EMPTY=
            SINGLE='literal value'
            ESCAPED="a \"quote\" and \\ slash"
            ENV);

        EnvLoader::load($this->directory, required: true);

        self::assertSame('Omega Utils', EnvLoader::get('APP_NAME'));
        self::assertSame('production', EnvLoader::get('APP_MODE'));
        self::assertSame('', EnvLoader::get('EMPTY'));
        self::assertSame('literal value', EnvLoader::get('SINGLE'));
        self::assertSame('a "quote" and \ slash', EnvLoader::get('ESCAPED'));
    }

    public function testLoadsBomAndTrimsUnquotedValuesAndComments(): void
    {
        $file = $this->envFile("\xEF\xBB\xBF BOM_VALUE=  padded value  # comment\nHASH_VALUE=value#literal\n");

        EnvLoader::load($file);

        self::assertSame('padded value', EnvLoader::get('BOM_VALUE'));
        self::assertSame('value#literal', EnvLoader::get('HASH_VALUE'));
    }

    public function testUsesCurrentWorkingDirectoryByDefault(): void
    {
        $this->envFile('DEFAULT_PATH_VALUE=loaded');
        $previousDirectory = getcwd();
        self::assertNotFalse($previousDirectory);

        try {
            self::assertTrue(chdir($this->directory));
            EnvLoader::load();
            self::assertSame('loaded', EnvLoader::get('DEFAULT_PATH_VALUE'));
        } finally {
            chdir($previousDirectory);
        }
    }

    public function testControlsWhetherExistingValuesAreOverwritten(): void
    {
        $this->setEnvironment('EXISTING_VALUE', 'process');
        EnvLoader::load($this->envFile('EXISTING_VALUE=file'));
        self::assertSame('process', EnvLoader::get('EXISTING_VALUE'));

        $this->setEnvironment('OVERWRITTEN_VALUE', 'old');
        EnvLoader::load($this->envFile('OVERWRITTEN_VALUE=new'), overwrite: true);
        self::assertSame('new', EnvLoader::get('OVERWRITTEN_VALUE'));
    }

    public function testLoadingTheSameCanonicalFileTwiceDoesNotReapplyChanges(): void
    {
        $file = $this->envFile('CACHED_ENV_VALUE=first');
        EnvLoader::load($file);
        self::assertSame('first', EnvLoader::get('CACHED_ENV_VALUE'));

        self::assertNotFalse(file_put_contents($file, 'CACHED_ENV_VALUE=second'));
        EnvLoader::load($file, overwrite: true);

        self::assertSame('first', EnvLoader::get('CACHED_ENV_VALUE'));
    }

    public function testScalarBooleanValuesAreStringifiedConsistently(): void
    {
        $this->keys[] = 'BOOLEAN_FALSE_VALUE';
        $_ENV['BOOLEAN_FALSE_VALUE'] = false;
        $this->keys[] = 'BOOLEAN_TRUE_VALUE';
        $_ENV['BOOLEAN_TRUE_VALUE'] = true;

        self::assertTrue(EnvLoader::has('BOOLEAN_FALSE_VALUE'));
        self::assertSame('0', EnvLoader::get('BOOLEAN_FALSE_VALUE'));
        self::assertSame('1', EnvLoader::get('BOOLEAN_TRUE_VALUE'));
    }

    public function testMissingOptionalFileIsIgnored(): void
    {
        EnvLoader::load($this->directory . '/missing.env');
        self::assertFalse(EnvLoader::has('MISSING_OPTIONAL_VALUE'));
    }

    public function testMissingRequiredFileThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Environment file not found');
        EnvLoader::load($this->directory . '/missing.env', required: true);
    }

    public function testRejectsDirectoryAsEnvironmentFile(): void
    {
        $path = sys_get_temp_dir() . '/omega-env-directory-' . bin2hex(random_bytes(4));
        self::assertTrue(mkdir($path, 0700));
        self::assertTrue(mkdir($path . '/.env', 0700));
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('readable regular file');
            EnvLoader::load($path);
        } finally {
            rmdir($path . '/.env');
            rmdir($path);
        }
    }

    #[DataProvider('invalidLines')]
    public function testRejectsMalformedEntries(string $line, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        EnvLoader::load($this->envFile($line));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidLines(): iterable
    {
        yield 'missing separator' => ['INVALID', 'Invalid .env entry'];
        yield 'invalid name' => ['1INVALID=value', 'Invalid environment variable name'];
        yield 'unclosed quote' => ['VALUE="unclosed', 'Unclosed quoted value'];
        yield 'content after quote' => ['VALUE="valid" invalid', 'Unexpected content'];
        yield 'NUL byte' => ["VALUE=bad\0value", 'NUL byte'];
    }

    public function testTypedAccessorsAndDefaults(): void
    {
        $this->setEnvironment('PORT_NUMBER', '-42');
        $this->setEnvironment('FEATURE_ON', 'YeS');
        $this->setEnvironment('FEATURE_OFF', 'off');

        self::assertSame(-42, EnvLoader::getInt('PORT_NUMBER'));
        self::assertTrue(EnvLoader::getBool('FEATURE_ON'));
        self::assertFalse(EnvLoader::getBool('FEATURE_OFF'));
        self::assertSame(8080, EnvLoader::getInt('ABSENT_INTEGER', 8080));
        self::assertTrue(EnvLoader::getBool('ABSENT_BOOLEAN', true));
        self::assertSame('fallback', EnvLoader::get('ABSENT_STRING', 'fallback'));
    }

    #[DataProvider('booleanValues')]
    public function testBooleanAccessorAcceptsDocumentedRepresentations(string $value, bool $expected): void
    {
        $this->setEnvironment('BOOLEAN_VARIANT', $value);

        self::assertSame($expected, EnvLoader::getBool('BOOLEAN_VARIANT'));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function booleanValues(): iterable
    {
        yield 'one' => ['1', true];
        yield 'true case-insensitive' => ['TRUE', true];
        yield 'yes' => ['yes', true];
        yield 'on' => ['on', true];
        yield 'zero' => ['0', false];
        yield 'false case-insensitive' => ['FALSE', false];
        yield 'no' => ['no', false];
        yield 'off' => ['OFF', false];
    }

    public function testIntegerAccessorRejectsInvalidValue(): void
    {
        $this->setEnvironment('INVALID_INTEGER', '1.5');
        $this->expectException(InvalidArgumentException::class);
        EnvLoader::getInt('INVALID_INTEGER');
    }

    public function testIntegerAccessorRejectsValuesOutsidePlatformRange(): void
    {
        $this->setEnvironment('TOO_LARGE_INTEGER', (string) PHP_INT_MAX . '0');
        try {
            EnvLoader::getInt('TOO_LARGE_INTEGER');
            self::fail('An integer outside the platform range must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('outside the integer range', $exception->getMessage());
        }

        $this->setEnvironment('TOO_SMALL_INTEGER', '-' . (string) PHP_INT_MAX . '0');
        $this->expectException(InvalidArgumentException::class);
        EnvLoader::getInt('TOO_SMALL_INTEGER');
    }

    public function testIntegerAccessorPreservesLeadingZeros(): void
    {
        $this->setEnvironment('LEADING_ZERO_INTEGER', '-00042');

        self::assertSame(-42, EnvLoader::getInt('LEADING_ZERO_INTEGER'));
    }

    public function testBooleanAccessorRejectsInvalidValue(): void
    {
        $this->setEnvironment('INVALID_BOOLEAN', 'maybe');
        $this->expectException(InvalidArgumentException::class);
        EnvLoader::getBool('INVALID_BOOLEAN');
    }

    public function testRequireReturnsValueAndRejectsEmptyValue(): void
    {
        $this->setEnvironment('REQUIRED_VALUE', 'available');
        self::assertSame('available', EnvLoader::require('REQUIRED_VALUE'));

        $this->setEnvironment('EMPTY_REQUIRED_VALUE', '');
        $this->expectException(RuntimeException::class);
        EnvLoader::require('EMPTY_REQUIRED_VALUE');
    }

    public function testRejectsInvalidKeyInPublicApi(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EnvLoader::get('INVALID-KEY');
    }

    public function testReadsServerScalarsAndRejectsNonScalarValues(): void
    {
        $this->keys[] = 'SERVER_VALUE';
        $_SERVER['SERVER_VALUE'] = 1234;
        self::assertSame('1234', EnvLoader::get('SERVER_VALUE'));

        $this->keys[] = 'INVALID_VALUE';
        $_ENV['INVALID_VALUE'] = ['not', 'scalar'];
        $this->expectException(RuntimeException::class);
        EnvLoader::get('INVALID_VALUE');
    }

    public function testHasIgnoresNonScalarValues(): void
    {
        $this->keys[] = 'NON_SCALAR_VALUE';
        $_ENV['NON_SCALAR_VALUE'] = ['not', 'scalar'];
        $this->keys[] = 'SERVER_NON_SCALAR_VALUE';
        $_SERVER['SERVER_NON_SCALAR_VALUE'] = ['also', 'not', 'scalar'];

        self::assertFalse(EnvLoader::has('NON_SCALAR_VALUE'));
        self::assertFalse(EnvLoader::has('SERVER_NON_SCALAR_VALUE'));
    }

    public function testRejectsFilesLargerThanSafetyLimit(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds the 1 MiB safety limit');
        EnvLoader::load($this->envFile(str_repeat('A', 1_048_577)));
    }

    public function testAcceptsAFileExactlyAtTheSafetyLimit(): void
    {
        $prefix = 'MAX_SIZE_VALUE=';
        $value = str_repeat('x', 1_048_576 - strlen($prefix));

        EnvLoader::load($this->envFile($prefix . $value));

        self::assertSame(strlen($value), strlen(EnvLoader::get('MAX_SIZE_VALUE') ?? ''));
    }

    public function testStrictPermissionsRejectBroadUnixPermissions(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Unix file permissions are not available on Windows.');
        }
        $file = $this->envFile('PRIVATE_VALUE=secret');
        chmod($file, 0644);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('permissions are too broad');
        EnvLoader::load($file, strictPermissions: true);
    }

    public function testStrictPermissionsAcceptPrivateUnixFiles(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Unix file permissions are not available on Windows.');
        }

        $file = $this->envFile('PRIVATE_VALUE=secret');
        self::assertTrue(chmod($file, 0600));

        EnvLoader::load($file, strictPermissions: true);

        self::assertSame('secret', EnvLoader::get('PRIVATE_VALUE'));
    }

    public function testIntegerAccessorRejectsTrailingNewlines(): void
    {
        $this->setEnvironment('TRAILING_NEWLINE_INTEGER', "12\n");

        $this->expectException(InvalidArgumentException::class);
        EnvLoader::getInt('TRAILING_NEWLINE_INTEGER');
    }

    public function testReadsProcessEnvironmentWhenSuperglobalsDoNotContainTheKey(): void
    {
        $key = 'OMEGA_UTILS_GETENV_ONLY';
        $this->keys[] = $key;
        unset($_ENV[$key], $_SERVER[$key]);
        putenv($key . '=from-process');

        self::assertTrue(EnvLoader::has($key));
        self::assertSame('from-process', EnvLoader::get($key));
    }

    #[DataProvider('environmentSources')]
    public function testHasAcceptsEmptyScalarWhileRequireRejectsIt(string $source): void
    {
        $key = 'OMEGA_UTILS_EMPTY_CONTRACT';
        $this->keys[] = $key;
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
        if ($source === 'ENV') {
            $_ENV[$key] = '';
        } elseif ($source === 'SERVER') {
            $_SERVER[$key] = '';
        } else {
            self::assertTrue(putenv($key . '='));
        }

        self::assertTrue(EnvLoader::has($key));
        self::assertSame('', EnvLoader::get($key, 'fallback'));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Required environment variable is missing or empty: ' . $key);
        EnvLoader::require($key);
    }

    /** @return iterable<string, array{string}> */
    public static function environmentSources(): iterable
    {
        yield 'ENV' => ['ENV'];
        yield 'process' => ['process'];
        yield 'SERVER' => ['SERVER'];
    }

    public function testRequireAcceptsZeroAndDoesNotTrimWhitespace(): void
    {
        $this->setEnvironment('OMEGA_UTILS_NONEMPTY_CONTRACT', '0');
        self::assertTrue(EnvLoader::has('OMEGA_UTILS_NONEMPTY_CONTRACT'));
        self::assertSame('0', EnvLoader::require('OMEGA_UTILS_NONEMPTY_CONTRACT'));

        $this->setEnvironment('OMEGA_UTILS_NONEMPTY_CONTRACT', ' ');
        self::assertSame(' ', EnvLoader::require('OMEGA_UTILS_NONEMPTY_CONTRACT'));
    }

    public function testCachedFileDoesNotReapplyAnInitiallySkippedVariable(): void
    {
        $this->setEnvironment('OMEGA_UTILS_CACHED_SKIP', 'process');
        $file = $this->envFile('OMEGA_UTILS_CACHED_SKIP=file');
        EnvLoader::load($file);
        EnvLoader::load($this->directory, overwrite: true);

        self::assertSame('process', EnvLoader::get('OMEGA_UTILS_CACHED_SKIP'));
        self::assertSame('process', getenv('OMEGA_UTILS_CACHED_SKIP'));
    }

    public function testOverwriteDoesNotRestoreValuesAfterFirstSuccessfulLoad(): void
    {
        $file = $this->envFile('OMEGA_UTILS_CACHED_OVERWRITE=file');
        EnvLoader::load($file, overwrite: true);
        self::assertSame('file', EnvLoader::get('OMEGA_UTILS_CACHED_OVERWRITE'));
        $this->setEnvironment('OMEGA_UTILS_CACHED_OVERWRITE', 'changed');
        EnvLoader::load($file, overwrite: true);

        self::assertSame('changed', EnvLoader::get('OMEGA_UTILS_CACHED_OVERWRITE'));
        self::assertSame('changed', getenv('OMEGA_UTILS_CACHED_OVERWRITE'));
    }

    public function testDifferentFileCanOverwriteAnAlreadyLoadedVariable(): void
    {
        EnvLoader::load($this->envFile('OMEGA_UTILS_DISTINCT_PATH=first'));
        EnvLoader::load($this->envFile('OMEGA_UTILS_DISTINCT_PATH=second'), overwrite: true);

        self::assertSame('second', EnvLoader::get('OMEGA_UTILS_DISTINCT_PATH'));
        self::assertSame('second', getenv('OMEGA_UTILS_DISTINCT_PATH'));
    }

    private function envFile(string $contents): string
    {
        preg_match_all('/^[A-Za-z_][A-Za-z0-9_]*(?==)/m', $contents, $matches);
        foreach ($matches[0] as $key) {
            $this->keys[] = $key;
        }
        $this->fileCount++;
        $file = $this->directory . ($this->fileCount === 1 ? '/.env' : '/.env-' . $this->fileCount);
        self::assertNotFalse(file_put_contents($file, $contents));
        return $file;
    }

    private function setEnvironment(string $key, string $value): void
    {
        $this->keys[] = $key;
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}
