# Session — Typed access to native PHP sessions

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Session: Typed access to native PHP sessions" width="100%">

Preserve PHP value types in session storage and control the native session lifecycle, cookie policy and early lock release explicitly.

## What does this module provide?

- Type-preserving session data.
- Explicit cookies, regeneration and early close.

Keep small authenticated-user preferences and one-shot flash values. Close the session before calling external services.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Enabled native sessions and a configured save handler; start/regenerate/cookie destruction must occur before response headers are sent.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Session?

Configure before starting and close early

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    ini_set('session.use_strict_mode', '1');
    $session = new Session(autoStart: false);
    $session->start(['secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    try {
        $session->set('order', ['id' => 'ORD-42', 'units' => 2]);
        $order = $session->get('order');
    } finally { $session->close(); }
    var_export($order);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I consume a flash value and destroy before output?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    ini_set('session.use_strict_mode', '1');
    $session = new Session(cookieOptions: ['secure' => true, 'samesite' => 'Strict']);
    try {
        $session->regenerate();
        $session->set('flash', 'Order accepted.');
        $flash = $session->pull('flash', 'No message.');
        if ($session->has('flash')) { throw new LogicException('Flash value was not removed.'); }
        $session->destroy();
    } finally { $session->close(); }
    echo $flash, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I preserve null without applying a default?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    ini_set('session.use_strict_mode', '1');
    $session = new Session(cookieOptions: ['secure' => true]);
    try {
        $session->set('optional', null);
        if (!$session->has('optional') || $session->get('optional', 'fallback') !== null) {
            throw new LogicException('Missing and null were confused.');
        }
        $session->destroy();
    } finally { $session->close(); }
    echo 'Null was preserved.', PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Construction auto-starts by default; instance is a singleton for the current PHP execution. start is idempotent when already active and does not reapply cookie options.
- Configure session.use_strict_mode=1 before any start, including auto-start. The class preserves the INI value; cookieOptions do not configure session INI directives.
- Defaults: lifetime=0, path=/, domain empty, httponly=true, SameSite=Lax; secure follows $_SERVER[HTTPS]. Explicitly configure secure behind trusted TLS proxies. SameSite=None requires secure=true.
- Null values remain present to has/get. Data methods and regenerate/destroy require an active session. close writes data and releases the handler lock; it is safe when inactive, but later data calls require a new start.
- destroy clears data, destroys server state and tries to expire the cookie when cookies are enabled. Cookie/session failures can leave a partial lifecycle change; there is no transactional rollback.

## Which practices should I follow or avoid?

- Regenerate after successful authentication before sending output, and close before slow external I/O to reduce same-session contention.
- Session values are not escaped or authorized. Escape at output boundaries and do not store credentials, large payloads or untrusted serialized objects.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

### Which cookie options are accepted?

| Key | Type/default | Constraint |
|---|---|---|
| `lifetime` | `int`, `0` | Non-negative; cookie lifetime, not storage TTL |
| `path` | `string`, `/` | Forwarded to PHP |
| `domain` | `string`, `''` | Forwarded to PHP |
| `secure` | `bool`, derived from HTTPS | HTTPS must be a non-empty string other than `off`; configure explicitly behind a trusted proxy |
| `httponly` | `bool`, `true` | Must be boolean |
| `samesite` | `string`, `Lax` | Only `Lax`, `Strict`, `None`; `None` requires secure=true |

Extra keys are discarded; these options do not configure INI. Starting an already active session does not reapply options.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="session"></a>
### `Omegaalfa\Utils\Session\Session`

[Source](Session.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="session-__construct"></a>`__construct(bool $autoStart = true, array $cookieOptions = [])` | `—` | Optionally start immediately with supplied cookie options; autoStart defaults true. PHPDoc types: `$cookieOptions: array<string, mixed>`. | InvalidArgumentException; RuntimeException |
| <a id="session-instance"></a>`static instance(): Omegaalfa\Utils\Session\Session` | `Omegaalfa\Utils\Session\Session` | Return one Session shared by the current PHP execution, creating it with auto-start on first access. PHPDoc types: `return: self`. | InvalidArgumentException; RuntimeException |
| <a id="session-start"></a>`start(array $cookieOptions = []): void` | `void` | Start if inactive, preserving strict-mode INI; cookie overrides apply only before actual start. PHPDoc types: `$cookieOptions: array<string, mixed>`. | InvalidArgumentException; RuntimeException; native session errors |
| <a id="session-regenerate"></a>`regenerate(bool $deleteOldSession = true): void` | `void` | Regenerate active session ID, deleting old state by default. | RuntimeException |
| <a id="session-set"></a>`set(string $key, mixed $value): void` | `void` | Store value without coercion/escaping under a non-empty key in an active session. | InvalidArgumentException; RuntimeException |
| <a id="session-get"></a>`get(string $key, mixed $default = null): mixed` | `mixed` | Return existing value, including null; default only if key is absent. | InvalidArgumentException; RuntimeException |
| <a id="session-has"></a>`has(string $key): bool` | `bool` | Check key with array_key_exists, so stored null counts as present. | InvalidArgumentException; RuntimeException |
| <a id="session-delete"></a>`delete(string $key): void` | `void` | Unset a non-empty key; missing key is harmless when session is active. | InvalidArgumentException; RuntimeException |
| <a id="session-pull"></a>`pull(string $key, mixed $default = null): mixed` | `mixed` | Get value/default then delete the key in the active session. | InvalidArgumentException; RuntimeException |
| <a id="session-clear"></a>`clear(): void` | `void` | Replace active session data with an empty array, without destroying the session ID. | RuntimeException |
| <a id="session-getall"></a>`getAll(): array` | `array` | Return all active session data with its original PHP value types. PHPDoc types: `return: array<array-key, mixed>`. | RuntimeException |
| <a id="session-all"></a>`all(): array` | `array` | Alias of getAll; active session is required. PHPDoc types: `return: array<array-key, mixed>`. | RuntimeException |
| <a id="session-close"></a>`close(): void` | `void` | Write and release active session lock; safe no-op when inactive. | RuntimeException |
| <a id="session-destroy"></a>`destroy(): void` | `void` | Clear/destroy active state and expire the cookie if enabled; must precede headers when using cookies. | RuntimeException; native session/cookie errors |

## How can I compose and verify these contracts?

Related modules: [Process](../Process/README.md), [Json](../Json/README.md).

Contracts exercised by existing tests: [SessionTest.php](../../tests/Session/SessionTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
