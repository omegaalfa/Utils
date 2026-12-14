# Lock — Exclusão mútua local e cooperativa

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Lock: Exclusão mútua local e cooperativa" width="100%">

Coordene workers locais cooperativos com locks nomeados via flock, usando aquisição não bloqueante por padrão.

## Quais problemas resolve?

- Exclusão cooperativa nomeada.
- Aquisição não bloqueante e liberação explícita.

Impeça sobreposição de manutenções em um domínio de armazenamento local compartilhado. Use nome distinto e controlado por escopo de exclusão.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Diretório local gravável e flock nativo. O armazenamento deve preservar o mesmo inode e a semântica de locking para todos os workers.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Lock?

Manutenção sem espera bloqueante

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Lock\LockFactory;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-lock-' . bin2hex(random_bytes(8));
    $factory = new LockFactory($directory);
    $lock = $factory->create('orders:rebuild');
    try {
        if (!$lock->acquire()) { throw new RuntimeException('Another worker owns this job.'); }
        echo 'Exclusive maintenance section.', PHP_EOL;
    } finally {
        $lock->release();
        foreach (glob($directory . '/*.lock') ?: [] as $file) { unlink($file); }
        rmdir($directory); // Demo only; never remove active production lock files.
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como observar contenção com dois objetos de lock independentes?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Lock\LockFactory;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-contend-' . bin2hex(random_bytes(8));
    $factory = new LockFactory($directory);
    $first = $factory->create('invoice-export');
    $second = $factory->create('invoice-export');
    try {
        if (!$first->acquire() || $second->acquire()) { throw new LogicException('Expected contention.'); }
        $first->release();
        if (!$second->acquire()) { throw new LogicException('Lock was not released.'); }
        echo 'Second owner acquired the lock.', PHP_EOL;
    } finally {
        $first->release(); $second->release();
        foreach (glob($directory . '/*.lock') ?: [] as $file) { unlink($file); }
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- LockFactory cria diretórios privados quando necessário, rejeita diretório final symlink, canonicaliza o caminho e usa SHA-256 nos nomes. Nomes precisam apenas ser não vazios.
- acquire(false) retorna false em contenção; acquire(true) espera sem timeout. Reaquisição no mesmo FileLock retorna true, sem contador de recursão.
- release é idempotente e fecha o handle. O destrutor tenta liberar sem propagar exceções. Arquivos de lock permanecem no disco; removê-los/substituí-los durante o uso pode quebrar a exclusão.

## Quais práticas evitar ou adotar?

- Sempre libere em finally; não dependa do momento do destrutor. O lock é cooperativo e só coordena workers que o adquirem.
- Evite diretórios compartilhados não confiáveis e não presuma locks distribuídos em filesystems de rede.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="filelock"></a>
### `Omegaalfa\Utils\Lock\FileLock`

[Código](FileLock.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="filelock-__construct"></a>`__construct(string $name, string $path)` | `—` | Armazene nome diagnóstico e caminho; construir não adquire lock nem valida diretório da fábrica. | — |
| <a id="filelock-__destruct"></a>`__destruct()` | `—` | Tente liberar e suprima falhas lançadas durante encerramento. | — |
| <a id="filelock-acquire"></a>`acquire(bool $blocking = false): bool` | `bool` | Adquira flock exclusivo; false em contenção não bloqueante, true se o objeto já possui lock. | RuntimeException |
| <a id="filelock-release"></a>`release(): void` | `void` | Libere lock e feche; sem efeito se não adquirido; arquivo permanece em disco. | RuntimeException |
| <a id="filelock-isacquired"></a>`isAcquired(): bool` | `bool` | Informe se este objeto possui recurso, não se outro processo possui o nome. | — |

<a id="lockfactory"></a>
### `Omegaalfa\Utils\Lock\LockFactory`

[Código](LockFactory.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="lockfactory-__construct"></a>`__construct(?string $directory = null)` | `—` | Resolva/crie diretório gravável não symlink; padrão é omegaalfa-locks no temporário. | InvalidArgumentException; RuntimeException; nativo ValueError |
| <a id="lockfactory-create"></a>`create(string $name): Omegaalfa\Utils\Lock\LockInterface` | `Omegaalfa\Utils\Lock\LockInterface` | Transforme nome não vazio em caminho hash e retorne novo LockInterface não adquirido. Tipos PHPDoc: `return: LockInterface`. | InvalidArgumentException |
| <a id="lockfactory-getdirectory"></a>`getDirectory(): string` | `string` | Retorne diretório canônico absoluto de armazenamento. | — |

<a id="lockinterface"></a>
### `Omegaalfa\Utils\Lock\LockInterface`

[Código](LockInterface.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="lockinterface-acquire"></a>`acquire(bool $blocking = false): bool` | `bool` | Adquira flock exclusivo; false em contenção não bloqueante, true se o objeto já possui lock. | RuntimeException |
| <a id="lockinterface-release"></a>`release(): void` | `void` | Libere lock e feche; sem efeito se não adquirido; arquivo permanece em disco. | RuntimeException |
| <a id="lockinterface-isacquired"></a>`isAcquired(): bool` | `bool` | Informe se este objeto possui recurso, não se outro processo possui o nome. | — |

## Como compor e verificar os contratos?

Módulos relacionados: [Filesystem](../Filesystem/README.pt-BR.md), [RateLimiter](../RateLimiter/README.pt-BR.md).

Contratos exercitados nos testes existentes: [LockTest.php](../../tests/Lock/LockTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
