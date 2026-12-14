# Profiler — Tempo monotônico e observação de memória retida

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Profiler: Tempo monotônico e observação de memória retida" width="100%">

Meça operações síncronas nomeadas com hrtime e agregue chamadas, extremos de duração e deltas de memória PHP.

## Quais problemas resolve?

- Medições monotônicas nomeadas.
- Snapshots agregados e deltas de memória retida.

Compare etapas de um job para localizar operações caras e depois planeje benchmarks isolados para decisões de desempenho.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

hrtime e memory_get_usage nativos; sem agente de amostragem ou framework de benchmarks.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Profiler?

Meça e inspecione um snapshot

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Profiler\Profiler;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $profiler = new Profiler();
    $json = $profiler->measure('encode-order', static fn (): string => Json::encode(['id' => 'ORD-42']));
    $entry = $profiler->get('encode-order');
    if ($entry === null || $entry->calls !== 1) { throw new LogicException('Missing measurement.'); }
    echo $json, PHP_EOL, $entry->totalDurationMilliseconds(), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como agregar etapas repetidas e preserve diagnóstico de falha?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Profiler\Profiler;

require getcwd() . '/vendor/autoload.php';

try {
    $profiler = new Profiler();
    foreach ([1, 2, 3] as $batch) {
        $profiler->measure('batch', static fn (): array => range(1, $batch * 10));
    }
    try {
        $profiler->measure('rejected', static fn (): never => throw new RuntimeException('Synthetic rejection.'));
    } catch (RuntimeException $expected) {
        if ($profiler->isActive('rejected')) { throw new LogicException('Stage remained active.'); }
    }
    foreach ($profiler->slowest(2) as $entry) {
        echo $entry->name, ': ', $entry->calls, ' calls', PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Um nome ativo não pode iniciar novamente; stop exige nome ativo. Nomes diferentes podem se sobrepor. measure retorna o resultado e registra em finally, inclusive falhas.
- Deltas observam alocação PHP retida, podem ser negativos e não representam pico, RSS ou alocações totais. O tempo inclui overhead da medição.
- Estatísticas são locais à instância e persistem até reset. ProfileEntry e Measurement expõem campos readonly; construtores diretos não validam valores, então calls=0 causa divisão por zero nas médias.

## Quais práticas evitar ou adotar?

- Use amostras repetidas e isoladas para alegações de desempenho; uma leitura do Profiler é apenas diagnóstico.
- Não reutilize o mesmo nome ativo recursivamente nem reinicie uma instância compartilhada durante outra medição.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="measurement"></a>
### `Omegaalfa\Utils\Profiler\Measurement`

[Código](Measurement.php).

Campos públicos (construtores diretos respeitam tipos nativos, não validam regras de domínio):

| Campo | Tipo | Readonly |
|---|---|---|
| `$name` | `string` | sim |
| `$durationNanoseconds` | `int` | sim |
| `$memoryDeltaBytes` | `int` | sim |

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="measurement-__construct"></a>`__construct(string $name, int $durationNanoseconds, int $memoryDeltaBytes)` | `—` | Armazene nome, duração em nanossegundos e delta de memória retida readonly, sem validar. | — |
| <a id="measurement-durationmilliseconds"></a>`durationMilliseconds(): float` | `float` | Converta durationNanoseconds dividindo por um milhão. | — |

<a id="profileentry"></a>
### `Omegaalfa\Utils\Profiler\ProfileEntry`

[Código](ProfileEntry.php).

Campos públicos (construtores diretos respeitam tipos nativos, não validam regras de domínio):

| Campo | Tipo | Readonly |
|---|---|---|
| `$name` | `string` | sim |
| `$calls` | `int` | sim |
| `$totalDurationNanoseconds` | `int` | sim |
| `$minimumDurationNanoseconds` | `int` | sim |
| `$maximumDurationNanoseconds` | `int` | sim |
| `$totalMemoryDeltaBytes` | `int` | sim |

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="profileentry-__construct"></a>`__construct(string $name, int $calls, int $totalDurationNanoseconds, int $minimumDurationNanoseconds, int $maximumDurationNanoseconds, int $totalMemoryDeltaBytes)` | `—` | Armazene agregados readonly; construção direta não valida calls ou durações. | — |
| <a id="profileentry-totaldurationmilliseconds"></a>`totalDurationMilliseconds(): float` | `float` | Converta nanossegundos totais em milissegundos. | — |
| <a id="profileentry-averagedurationnanoseconds"></a>`averageDurationNanoseconds(): float` | `float` | Divida nanossegundos totais por calls; calls=0 construído externamente é inválido para médias. | DivisionByZeroError |
| <a id="profileentry-averagedurationmilliseconds"></a>`averageDurationMilliseconds(): float` | `float` | Converta média de nanossegundos em milissegundos. | DivisionByZeroError |

<a id="profiler"></a>
### `Omegaalfa\Utils\Profiler\Profiler`

[Código](Profiler.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="profiler-start"></a>`start(string $name): void` | `void` | Inicie nome não vazio e inativo usando hrtime e memória atual. | InvalidArgumentException; LogicException |
| <a id="profiler-stop"></a>`stop(string $name): Omegaalfa\Utils\Profiler\Measurement` | `Omegaalfa\Utils\Profiler\Measurement` | Finalize nome ativo, agregue estatísticas e retorne Measurement. | InvalidArgumentException; LogicException |
| <a id="profiler-measure"></a>`measure(string $name, callable $operation): mixed` | `mixed` | Inicie, invoque operation e finalize em finally; retorne resultado ou propague falha. Tipos PHPDoc: `$operation: callable(): TResult; return: TResult`. | InvalidArgumentException; LogicException; operação Throwable |
| <a id="profiler-isactive"></a>`isActive(string $name): bool` | `bool` | Confira se o nome não vazio está sendo medido. | InvalidArgumentException |
| <a id="profiler-get"></a>`get(string $name): ?Omegaalfa\Utils\Profiler\ProfileEntry` | `?Omegaalfa\Utils\Profiler\ProfileEntry` | Retorne ProfileEntry agregado do nome não vazio, ou null sem registro. | InvalidArgumentException |
| <a id="profiler-all"></a>`all(): array` | `array` | Retorne snapshots agregados por nome, não medições ativas. Tipos PHPDoc: `return: array<string, ProfileEntry>`. | — |
| <a id="profiler-slowest"></a>`slowest(int $limit = 10): array` | `array` | Retorne até limit positivo entradas por duração total decrescente; padrão 10. Tipos PHPDoc: `return: list<ProfileEntry>`. | InvalidArgumentException |
| <a id="profiler-reset"></a>`reset(): void` | `void` | Limpe operações ativas e estatísticas desta instância. | — |

## Como compor e verificar os contratos?

Módulos relacionados: [Json](../Json/README.pt-BR.md), [Stream](../Stream/README.pt-BR.md).

Contratos exercitados nos testes existentes: [ProfilerTest.php](../../tests/Profiler/ProfilerTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
