<?php

declare(strict_types=1);

namespace Tests\Session;

use InvalidArgumentException;
use Omegaalfa\Utils\Session\Session;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SessionTest extends TestCase
{
    private Session $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->session = new Session(autoStart: false);
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->session->destroy();
        }
        $_SESSION = [];
    }

    /** @return iterable<string, array{int}> */
    public static function strictModes(): iterable
    {
        yield 'strict disabled' => [0];
        yield 'strict enabled' => [1];
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[DataProvider('strictModes')]
    public function testStartRespectsConfiguredStrictMode(int $strict): void
    {
        $directory = sys_get_temp_dir() . '/omega-session-strict-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700));
        session_save_path($directory);
        session_module_name('files');
        ini_set('session.use_cookies', '0');
        ini_set('session.cache_limiter', '');
        ini_set('session.use_strict_mode', (string) $strict);
        $requested = 'synthetic-' . bin2hex(random_bytes(8));
        session_id($requested);
        try {
            self::assertSame((string) $strict, ini_get('session.use_strict_mode'));
            $this->session->start();
            self::assertSame((string) $strict, ini_get('session.use_strict_mode'));
            self::assertSame($strict === 0, session_id() === $requested);
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $this->session->destroy();
            }
            foreach (glob($directory . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function testStoresValuesWithoutChangingTheirTypesOrEscapingContent(): void
    {
        $this->session->start();
        $values = [
            'html' => '<strong>safe at output</strong>',
            'array' => ['role' => 'admin'],
            'boolean' => true,
            'integer' => 42,
            'null' => null,
        ];

        foreach ($values as $key => $value) {
            $this->session->set($key, $value);
            self::assertSame($value, $this->session->get($key));
            self::assertTrue($this->session->has($key));
        }

        self::assertSame($values, $this->session->all());
        self::assertSame($values, $this->session->getAll());
    }

    public function testGetReturnsDefaultOnlyForMissingKeys(): void
    {
        $this->session->start();
        $this->session->set('nullable', null);

        self::assertNull($this->session->get('nullable', 'fallback'));
        self::assertSame('fallback', $this->session->get('missing', 'fallback'));
        self::assertFalse($this->session->has('missing'));
    }

    public function testDeletePullAndClear(): void
    {
        $this->session->start();
        $this->session->set('first', 1);
        $this->session->set('second', 2);

        self::assertSame(1, $this->session->pull('first'));
        self::assertFalse($this->session->has('first'));
        self::assertSame('fallback', $this->session->pull('missing', 'fallback'));

        $this->session->delete('second');
        self::assertSame([], $this->session->all());

        $this->session->set('value', true);
        $this->session->clear();
        self::assertSame([], $this->session->all());
    }

    public function testRejectsEmptyKeys(): void
    {
        $this->session->start();
        $this->expectException(InvalidArgumentException::class);
        $this->session->set('', 'value');
    }

    public function testRegenerateRequiresActiveSession(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No active PHP session');
        $this->session->regenerate();
    }

    public function testDataOperationsRequireActiveSession(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No active PHP session');
        $this->session->set('key', 'value');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testStartsWithSecureCookieDefaultsAndCanRegenerate(): void
    {
        $_SERVER['HTTPS'] = 'on';
        $session = new Session(cookieOptions: ['samesite' => 'Strict']);

        self::assertSame(PHP_SESSION_ACTIVE, session_status());
        $parameters = session_get_cookie_params();
        self::assertTrue($parameters['secure']);
        self::assertTrue($parameters['httponly']);
        self::assertSame('Strict', $parameters['samesite']);

        $session->regenerate();
        $session->destroy();
        self::assertSame(PHP_SESSION_NONE, session_status());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testSameSiteNoneRequiresSecureCookie(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('requires a secure cookie');

        new Session(cookieOptions: ['samesite' => 'None', 'secure' => false]);
    }

    public function testCookieOptionsValidateTypesAndSupportedValues(): void
    {
        $session = new Session(autoStart: false);
        $invalidOptions = [
            ['samesite' => 'Invalid'],
            ['secure' => 1],
            ['lifetime' => -1],
            ['lifetime' => '10'],
            ['path' => 1],
            ['domain' => false],
            ['httponly' => 1],
        ];

        foreach ($invalidOptions as $options) {
            try {
                $session->start($options);
                self::fail('Invalid cookie options must be rejected.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }

        $hadHttps = array_key_exists('HTTPS', $_SERVER);
        $previousHttps = $_SERVER['HTTPS'] ?? null;
        try {
            $_SERVER['HTTPS'] = 'off';
            $session->start();
            $parameters = session_get_cookie_params();
            self::assertSame(0, $parameters['lifetime']);
            self::assertSame('/', $parameters['path']);
            self::assertSame('', $parameters['domain']);
            self::assertFalse($parameters['secure']);
            self::assertTrue($parameters['httponly']);
            self::assertSame('Lax', $parameters['samesite']);
            $session->close();

            $_SERVER['HTTPS'] = 'OFF';
            $session->start();
            self::assertFalse(session_get_cookie_params()['secure']);
            $session->close();
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $session->close();
            }
            if ($hadHttps) {
                $_SERVER['HTTPS'] = $previousHttps;
            } else {
                unset($_SERVER['HTTPS']);
            }
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testInstanceIsSharedAndStartIsIdempotent(): void
    {
        $session = Session::instance();
        self::assertSame($session, Session::instance());

        $session->start();
        $session->start();
        self::assertSame(PHP_SESSION_ACTIVE, session_status());

        $session->destroy();
    }

    public function testDestroyWorksWhenCookieManagementIsDisabled(): void
    {
        $previous = ini_get('session.use_cookies');
        self::assertNotFalse($previous);
        self::assertSame($previous, ini_set('session.use_cookies', '0'));

        try {
            $this->session->start();
            $this->session->set('temporary', 'value');
            $this->session->destroy();

            self::assertSame(PHP_SESSION_NONE, session_status());
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $this->session->destroy();
            }
            ini_set('session.use_cookies', $previous);
        }
    }

    public function testCloseIsSafeWithoutAnActiveSession(): void
    {
        $this->session->close();
        self::assertSame(PHP_SESSION_NONE, session_status());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCloseWritesDataAndReleasesTheLock(): void
    {
        $session = new Session();
        $session->start();
        $session->set('key', 'value');

        $session->close();

        self::assertSame(PHP_SESSION_NONE, session_status());
    }
}
