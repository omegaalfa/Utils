[English](../../../src/Lock/README.md) | [Português (Brasil)](Lock.md)

# Exclusão mútua local

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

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

## Quais contratos devo preservar?

LockFactory cria diretório privado e nomes SHA-256, retorna LockInterface/FileLock. acquire(false) é não bloqueante: false por disputa, true se adquirido ou já pertencente ao objeto. acquire(true) pode aguardar indefinidamente; sem TTL, timeout ou fairness. release() é idempotente; destrutor tenta liberar e suprime falhas. isAcquired() consulta posse pelo resource local, não disponibilidade global. Arquivos persistem após release: não os remova em uma aplicação concorrente; o exemplo remove apenas sua raiz privada sem outros workers.

## Quais falhas e limites devo tratar?

InvalidArgumentException para nomes/diretório vazios; RuntimeException para diretório inseguro ou falhas de fopen/flock. Lock cooperativo, local, dependente do mount: não é lock distribuído. Não serialize nem clone handles; não compartilhe diretório com usuários hostis.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
