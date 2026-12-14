# Clock — Tempo de relógio injetável

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Clock: Tempo de relógio injetável" width="100%">

Forneça o tempo por uma dependência Clock para regras de negócio usarem instante fixo ou deslocamento de calendário sem esperas.

## Quais problemas resolve?

- Regras temporais determinísticas.
- Deslocamentos de calendário imutáveis e compostos.

Teste expiração de tokens e limites de cobrança agendada com instantes fixos, sem esperas ou mutação global de fuso.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

DateTimeImmutable e DateInterval nativos. SystemClock usa o fuso padrão configurado.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Clock?

Expiração determinística

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Clock\Clock;

require getcwd() . '/vendor/autoload.php';

try {
    $clock = new FrozenClock(new DateTimeImmutable('2026-01-01T12:00:00+00:00'));
    $isExpired = static fn (DateTimeImmutable $expiresAt, Clock $clock): bool => $expiresAt <= $clock->now();
    var_export($isExpired(new DateTimeImmutable('2026-01-01T11:00:00+00:00'), $clock));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como compor deslocamento sem modificar a configuração?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Clock\OffsetClock;

require getcwd() . '/vendor/autoload.php';

try {
    $base = new FrozenClock(new DateTimeImmutable('2026-01-01T12:00:00+00:00'));
    $offset = new DateInterval('PT2H');
    $clock = new OffsetClock($base, $offset);
    $offset->h = 10;
    if ($clock->now()->format('H:i') !== '14:00') {
        throw new LogicException('Offset was not defensively copied.');
    }
    echo $clock->now()->format(DATE_ATOM), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- FrozenClock retorna a mesma instância imutável fornecida ao construtor. OffsetClock clona o DateInterval e o aplica a cada resultado do relógio base.
- Deslocamentos usam aritmética de calendário, incluindo fuso e horário de verão. SystemClock é relógio civil e não promete monotonicidade; use hrtime/Profiler para durações.

## Quais práticas evitar ou adotar?

- Injete Clock nas políticas de expiração em vez de construir SystemClock em cada regra.
- Use fusos explícitos em instantes armazenados; não trate durações decorridas como deslocamentos de calendário indiscriminadamente.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="clock"></a>
### `Omegaalfa\Utils\Clock\Clock`

[Código](Clock.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="clock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Retorne DateTimeImmutable com o instante civil da implementação. | específico da implementação Throwable |

<a id="frozenclock"></a>
### `Omegaalfa\Utils\Clock\FrozenClock`

[Código](FrozenClock.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="frozenclock-__construct"></a>`__construct(DateTimeImmutable $instant)` | `—` | Mantenha o instante imutável fornecido sem clonar. | — |
| <a id="frozenclock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Retorne exatamente a instância DateTimeImmutable fornecida. | — |

<a id="offsetclock"></a>
### `Omegaalfa\Utils\Clock\OffsetClock`

[Código](OffsetClock.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="offsetclock-__construct"></a>`__construct(Omegaalfa\Utils\Clock\Clock $clock, DateInterval $offset)` | `—` | Mantenha clock e clone o intervalo de calendário fornecido. | — |
| <a id="offsetclock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Some o intervalo clonado a cada instante atual do relógio base. | Clock base Throwable; nativo date erros |

<a id="systemclock"></a>
### `Omegaalfa\Utils\Clock\SystemClock`

[Código](SystemClock.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="systemclock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Construa instante civil atual no fuso padrão PHP; não é monotônico. | nativo date erros |

## Como compor e verificar os contratos?

Módulos relacionados: [Identifier](../Identifier/README.pt-BR.md), [Profiler](../Profiler/README.pt-BR.md).

Contratos exercitados nos testes existentes: [ClockTest.php](../../tests/Clock/ClockTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
