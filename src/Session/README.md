# Native PHP sessions

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Session.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    $session = new Session(cookieOptions: ['secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    try {
        $session->set('example', ['name' => 'Ada']);
        $user = $session->get('example');
        $session->delete('example');
    } finally {
        $session->close();
    }
    echo $user['name'], PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

Autostart is enabled by default; autoStart:false allows explicit lifecycle control. Singleton defaults are used. start() is a no-op when already active, so new options are not reapplied; start before output. Stored values preserve types and distinguish a present null. Keys must be non-empty while active. pull() reads and deletes; regenerate() changes the ID. close() writes/releases the lock and requires restarting the session before further access. destroy() expires the cookie; when cookies are disabled it skips cookie parameter changes while still validating options.

## Errors and limitations

Native session errors and RuntimeException failures may propagate. Cookie flags do not replace CSRF protection. Secure-cookie detection reads $_SERVER[HTTPS]; configure proxy handling carefully. The save handler controls locking behavior.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
