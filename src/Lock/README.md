# Filesystem locks

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Lock.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Lock\LockFactory;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/utils-lock-' . bin2hex(random_bytes(8));
    $factory = new LockFactory($directory);
    $lock = $factory->create('example');
    try {
        if ($lock->acquire()) {
            echo 'Seção exclusiva', PHP_EOL;
        }
    } finally {
        $lock->release();
        unlink($directory . '/' . hash('sha256', 'example') . '.lock');
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

Lock files live in a private directory and use hashed names. Non-blocking acquire() returns false on contention and true when acquired or already held by the same object. Blocking acquisition can wait indefinitely: there is no TTL, timeout, or fairness guarantee. release() is idempotent; the destructor attempts best-effort release. Ownership state is local to the object; lock files remain on disk.

## Errors and limitations

InvalidArgumentException is thrown for invalid configuration; RuntimeException for I/O failures. Locks are cooperative and filesystem-local, not distributed.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
