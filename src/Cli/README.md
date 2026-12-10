# Command-line input and output

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Cli.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Application;
use Omegaalfa\Utils\Cli\Input;
use Omegaalfa\Utils\Cli\Output;

require getcwd() . '/vendor/autoload.php';

try {
    $app = new Application('Example', '1.0.0');
    $app->command('greet', 'Mostra uma saudação', static function (Input $input, Output $output): int {
        $output->writeln('Olá, ' . $input->argument(0, 'mundo'));
        return 0;
    });
    $exitCode = $app->run(['console', 'greet', 'Ada']);
    if ($exitCode !== 0) {
        throw new RuntimeException('Comando falhou.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The argument parser supports --name=value, --flag, -abc, -n=value, and -- to end option parsing; it never consumes the next token as a value. run() receives argv including the program name and returns an integer status. Standard streams are injectable; colors depend on TTY unless forced. Table width uses mb_strwidth().

## Errors and limitations

InvalidArgumentException is thrown for invalid definitions or input. Handler exceptions are written to stderr and produce status 1; exceptions outside the handler boundary may propagate.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
