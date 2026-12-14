# Retry — Retentativas síncronas limitadas

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Retry: Retentativas síncronas limitadas" width="100%">

Repita operações transitórias com orçamento total de tentativas, atrasos exponenciais, jitter opcional e callbacks explícitos de falha.

## Quais problemas resolve?

- Tentativas e backoff limitados.
- Espera determinística injetável e decisões de falha.

Repita leituras idempotentes após falhas de transporte classificadas. Aplique timeout em cada operação externa e preserve idempotência nas escritas.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Tratamento nativo de Throwable; usleep por padrão e random_int com jitter. Um sleeper personalizado recebe milissegundos.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Retry?

Recupere uma falha transitória

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $calls = 0;
    $value = Retry::attempt(static function () use (&$calls): string {
        if (++$calls === 1) { throw new RuntimeException('Synthetic transient transport failure.'); }
        return 'ORD-42';
    }, attempts: 2, retryOn: [RuntimeException::class]);
    echo $value, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como conferir o backoff sem esperas reais?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $calls = 0; $delays = [];
    $value = Retry::attempt(static function () use (&$calls): int {
        if (++$calls < 3) { throw new RuntimeException('Temporary unavailability.'); }
        return 42;
    }, attempts: 3, delayMilliseconds: 10, multiplier: 2.0,
       retryOn: [Exception::class],
       sleeper: static function (int $milliseconds) use (&$delays): void { $delays[] = $milliseconds; });
    if ($delays !== [10, 20] || $value !== 42) { throw new LogicException('Unexpected retry schedule.'); }
    var_export($delays);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como cancele retentativa por predicado de falha?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $failures = [];
    try {
        Retry::attempt(static fn (): never => throw new RuntimeException('Non-transient rejection.'),
            attempts: 3, retryOn: [Exception::class],
            shouldRetry: static fn (Throwable $failure, int $attempt): bool => false,
            onFailure: static function (Throwable $failure, int $attempt, bool $retry) use (&$failures): void {
                $failures[] = [$attempt, $retry];
            });
    } catch (RuntimeException $expected) {
        if ($failures !== [[1, false]]) { throw new LogicException('Cancellation was ignored.'); }
        echo 'Stopped after the first rejected attempt.', PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- attempts inclui a primeira execução. retryOn padrão é [Throwable::class], portanto Error e TypeError são repetidos; use retryOn:[Exception::class] para excluí-los.
- shouldRetry só executa em falhas elegíveis com tentativas restantes. onFailure executa em toda falha capturada com a decisão de retentar, inclusive finais.
- O atraso cresce com ceil e tem teto; atraso inicial zero permanece zero. Jitter escolhe valor inclusivo entre 0 e delay. Overflow na conversão nativa para microssegundos é rejeitado; sleepers injetados recebem milissegundos.
- A exceção final da operação é relançada sem alteração. Exceções de shouldRetry/onFailure/sleeper propagam e podem substituí-la; não há rollback, deadline ou cancelamento.

## Quais práticas evitar ou adotar?

- Repita apenas falhas transitórias de operações idempotentes, ou use chave de idempotência da aplicação. Não repita falhas de autorização/validação indiscriminadamente.
- Injete sleeper para conferir agendas sem esperar; limitar tentativas não limita a duração da operação.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="retry"></a>
### `Omegaalfa\Utils\Retry\Retry`

[Código](Retry.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="retry-attempt"></a>`static attempt(callable $operation, int $attempts = 3, int $delayMilliseconds = 0, float $multiplier = 2.0, bool $jitter = false, array $retryOn = array (   0 => 'Throwable', ), ?callable $shouldRetry = null, ?callable $onFailure = null, int $maxDelayMilliseconds = 60000, ?callable $sleeper = null): mixed` | `mixed` | Chame operation até attempts; aplique filtro de classe/predicado, callbacks e backoff limitado em milissegundos; retorne valor bem-sucedido. Tipos PHPDoc: `$operation: callable(): TResult; $retryOn: list<string>; $shouldRetry: null\|callable(Throwable, int): bool; $onFailure: null\|callable(Throwable, int, bool): void; $sleeper: null\|callable(int): void; return: TResult`. | InvalidArgumentException; operação/callback/sleeper Throwable; Random\RandomException |

## Como compor e verificar os contratos?

Módulos relacionados: [Process](../Process/README.pt-BR.md), [Clock](../Clock/README.pt-BR.md).

Contratos exercitados nos testes existentes: [RetryTest.php](../../tests/Retry/RetryTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
