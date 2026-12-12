# Trusted PHP scripts

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/ScriptRunner.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\ScriptFinder;
use Omegaalfa\Utils\ScriptRunner\ScriptExecutor;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/utils-script-' . bin2hex(random_bytes(8));
    mkdir($directory, 0700);
    file_put_contents($directory . '/example.php', '<?php echo "ok";');
    try {
        $finder = new ScriptFinder([$directory]);
        $scripts = $finder->entries($directory)['scripts'];
        $executor = new ScriptExecutor($finder->allowedDirectories());
        $result = $executor->execute($scripts[0]);
        echo $result->stdout, PHP_EOL;
    } finally {
        unlink($directory . '/example.php');
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

ScriptFinder canonicalizes readable roots, skips hidden files and symlinks during discovery, and sorts naturally. Script records device/inode; execute() revalidates identity, PHP extension, and allowed root before proc_open without a shell. ScriptExecutionResult exposes readonly script/stdout/stderr/exitCode. ScriptRunner provides a menu; run() catches Throwable and writes to Terminal without returning an exit code. Terminal/TerminalMenu accept resources; EOF exits.

## Errors and limitations

InvalidArgumentException is thrown for invalid roots/binary/scripts; RuntimeException for validation/I/O failures; native errors may propagate. This is not a sandbox: scripts inherit permissions/environment and have no timeout, output limit, or descendant termination. Device/inode identity does not prevent in-place edits or TOCTOU. Run only trusted scripts from private roots.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## Error-message privacy and resource limits

ScriptExecutor error messages omit executable/script paths and configured
root paths. It does not accept arbitrary application arguments; its command is
PHP binary plus script path. Results (including script metadata and stdout/stderr)
remain unredacted. Exception traces, child diagnostics, and errors from other
components can still expose input paths; do not log them as sanitized data.

There is no execution timeout or output-size limit. Temporary output files can
exhaust disk, and final capture can exhaust PHP memory. Descendant processes
are not terminated as a group. Execute trusted, bounded workloads only.
