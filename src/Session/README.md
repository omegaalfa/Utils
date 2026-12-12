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

## Strict session IDs

Session preserves `session.use_strict_mode`; it does not enable or disable it.
Configure it before `new Session()` autostarts, before `instance()`, or before an
explicit `start()`. Cookie options are not session INI options. Configure your
web PHP runtime explicitly, rather than relying on a version default:

```ini
session.use_strict_mode = 1
session.use_only_cookies = 1
session.use_trans_sid = 0
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = Lax
```

Use secure cookies over HTTPS and a trusted save handler. Session recomputes
cookie parameters at start, so INI cookie values alone are not sufficient:
pass `secure: true` in `cookieOptions` for HTTPS deployments, including behind a
TLS-terminating proxy, and keep HttpOnly/SameSite configured. Strict mode rejects an
unknown supplied ID with the native files handler; custom handlers must support
ID validation. Regenerate IDs after authentication; strict mode does not replace
CSRF protection or authorization.

Local isolated `php -n` checks with the native files handler observed defaults
0 on PHP 8.4.25/8.5.9 and 1 on PHP 8.6.0. With strict mode explicitly disabled,
an unknown synthetic ID was accepted; with it enabled, PHP assigned another ID.
Session left each configured value unchanged. These are CLI container checks,
not proof of a deployed web SAPI configuration; verify its loaded INI settings.
