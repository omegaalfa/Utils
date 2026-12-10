# Lazy objects

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/LazyObject.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\LazyObject\LazyObject;

require getcwd() . '/vendor/autoload.php';

try {
    class ExampleService
    {
        public function __construct(public string $name) {}
    }
    $service = LazyObject::ghost(ExampleService::class, static function (ExampleService $ghost): void {
        $ghost->__construct('ready');
    });
    echo $service->name, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The proxy factory creates a T-to-object proxy; the ghost factory creates a T-to-void initializer. Input may be a class name or object. Native Reflection options are passed through; only reflection structure is cached. The engine validates the factory and options. Interfaces, traits, enums, and abstract classes are rejected.

## Errors and limitations

Native Reflection/engine exceptions propagate. Initialization is deferred until first access.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
