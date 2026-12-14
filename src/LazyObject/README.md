# LazyObject — Native deferred object initialization

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="LazyObject: Native deferred object initialization" width="100%">

Create native PHP lazy proxies or ghosts while preserving the target object type; initialize expensive state only when the engine requires it.

## What does this module provide?

- Native object type preservation.
- Separate proxy and in-place ghost construction.

Defer rarely used catalog/service hydration until data is accessed; expose initialization failures at the application boundary.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

PHP 8.4 native Reflection lazy-object support. Concrete user classes are the normal use case; internal and unusual classes follow engine restrictions.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use LazyObject?

Defer a concrete constructor

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\LazyObject\LazyObject;

require getcwd() . '/vendor/autoload.php';

final class Catalog
{
    public function __construct(public string $status) {}
}

try {
    $calls = 0;
    $service = LazyObject::proxy(Catalog::class, static function (Catalog $proxy) use (&$calls): object {
        ++$calls;
        return new Catalog('catalog-ready');
    });
    if ($calls !== 0) { throw new LogicException('Construction was not deferred.'); }
    echo $service->status, PHP_EOL;
    if ($calls !== 1) { throw new LogicException('Unexpected initialization count.'); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I hydrate a ghost in place?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\LazyObject\LazyObject;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

final class Profile
{
    public function __construct(public string $name, public bool $active) {}
}

try {
    $payload = '{"name":"Ada","active":true}';
    $profile = LazyObject::ghost(Profile::class, static function (Profile $ghost) use ($payload): void {
        $data = Json::decode($payload);
        if (!is_array($data) || !is_string($data['name'] ?? null) || !is_bool($data['active'] ?? null)) {
            throw new UnexpectedValueException('Invalid profile payload.');
        }
        $ghost->__construct($data['name'], $data['active']);
    });
    echo $profile->name, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- proxy factory receives the proxy and must return an engine-compatible real object. ghost initializer receives the ghost, returns void and initializes it in place.
- Passing an existing object selects its class; it does not return or copy that object state. Interfaces, traits, enums, abstract or unknown classes are rejected; engine-specific rules can still reject structurally valid classes.
- Initialization is engine-driven: property access, cloning or serialization can trigger it. Stateless objects may not remain lazy. Options are forwarded unchanged; incompatible options can raise ReflectionException.
- Factory/initializer exceptions propagate; a failed initialization can be attempted again on later access. Reflection metadata is cached per class; initialized object instances are independent.

## Which practices should I follow or avoid?

- Do not rely on laziness to enforce authorization or hide initialization exceptions. Make external effects idempotent if initialization can fail.
- Use proxy when constructing a real instance; use ghost for in-place hydration. Do not assume every method call triggers initialization.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="lazyobject"></a>
### `Omegaalfa\Utils\LazyObject\LazyObject`

[Source](LazyObject.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="lazyobject-proxy"></a>`static proxy(object\|string $class, Closure $factory, int $options = 0): object` | `object` | Reflect a concrete class/object type and create native proxy using Closure(proxy): object and unchanged options. PHPDoc types: `$class: class-string<T>\|T; return: T`. | InvalidArgumentException; Error; ReflectionException; factory Throwable |
| <a id="lazyobject-ghost"></a>`static ghost(object\|string $class, Closure $initializer, int $options = 0): object` | `object` | Create a native in-place lazy ghost with Closure(ghost): void; engine rules and options apply. PHPDoc types: `$class: class-string<T>\|T; return: T`. | InvalidArgumentException; Error; ReflectionException; initializer Throwable |

## How can I compose and verify these contracts?

Related modules: [Dto](../Dto/README.md), [Profiler](../Profiler/README.md).

Contracts exercised by existing tests: [LazyObjectTest.php](../../tests/LazyObject/LazyObjectTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
