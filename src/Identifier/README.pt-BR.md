# Identifier — Identificadores UUID e ULID com timestamp

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Identifier: Identificadores UUID e ULID com timestamp" width="100%">

Gere strings UUIDv7 e ULID canônicas com timestamp em milissegundos e componentes aleatórios, sem serviço de banco de dados.

## Quais problemas resolve?

- Extração de timestamp sem banco de dados.
- Formatos canônicos UUIDv7 e ULID em maiúsculas.

Gere IDs de eventos/pedidos antes da inserção no banco e extraia horários em milissegundos para roteamento ou diagnóstico.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

PHP de 64 bits para a faixa completa de timestamps de 48 bits; random_bytes e expressões regulares nativos.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Identifier?

Gere e inspecione um identificador

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Identifier\Uuid;
use Omegaalfa\Utils\Identifier\Ulid;

require getcwd() . '/vendor/autoload.php';

try {
    $milliseconds = 1_800_000_000_000;
    $uuid = Uuid::v7($milliseconds);
    $ulid = Ulid::generate($milliseconds);
    if (Uuid::timestamp($uuid) !== $milliseconds || Ulid::timestamp($ulid) !== $milliseconds) {
        throw new LogicException('Timestamp did not round-trip.');
    }
    echo $uuid, PHP_EOL, $ulid, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como derivar timestamps de eventos de um relógio injetado?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Identifier\Uuid;

require getcwd() . '/vendor/autoload.php';

try {
    $clock = new FrozenClock(new DateTimeImmutable('2026-01-01T12:00:00+00:00'));
    $milliseconds = $clock->now()->getTimestamp() * 1000;
    $id = Uuid::v7($milliseconds);
    if (!Uuid::isValid($id) || Uuid::timestamp($id) !== $milliseconds) {
        throw new LogicException('Invalid event identifier.');
    }
    echo $id, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Timestamps são milissegundos entre 0 e 281474976710655. Null usa o relógio atual. timestamp extrai milissegundos, não segundos.
- A validação UUID aceita versões 1–8 com variante padrão, sem distinguir maiúsculas; extração exige versão 7. ULIDs devem ser base32 Crockford em maiúsculas, com 26 caracteres e inicial 0–7.
- Timestamps diferentes ordenam cronologicamente na saída canônica. Valores do mesmo milissegundo são aleatórios, não monotônicos; regressão do relógio pode quebrar a ordem temporal.

## Quais práticas evitar ou adotar?

- Imponha unicidade no armazenamento; aleatoriedade não garante ausência absoluta de colisões.
- Identificadores expõem o horário aproximado de criação e não são tokens de autorização.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

Controle histórico PHP 8.4 de UUIDv7 com carga fixa: mediana 1255 ns e p95 1690 ns no rótulo 1 KiB. O rótulo não representa buffer de entrada nem escalabilidade por bytes.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="ulid"></a>
### `Omegaalfa\Utils\Identifier\Ulid`

[Código](Ulid.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="ulid-generate"></a>`static generate(?int $timestampMilliseconds = null): string` | `string` | Gere ULID de 26 caracteres em maiúsculas; timestamp opcional é valor de milissegundos de 48 bits sem sinal. | InvalidArgumentException; Random\RandomException |
| <a id="ulid-isvalid"></a>`static isValid(string $ulid): bool` | `bool` | Verifique alfabeto canônico em maiúsculas, tamanho e overflow; não normalize minúsculas. | — |
| <a id="ulid-timestamp"></a>`static timestamp(string $ulid): int` | `int` | Extraia timestamp em milissegundos de ULID canônico válido. | InvalidArgumentException |

<a id="uuid"></a>
### `Omegaalfa\Utils\Identifier\Uuid`

[Código](Uuid.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="uuid-v7"></a>`static v7(?int $timestampMilliseconds = null): string` | `string` | Gere UUIDv7 canônico; timestamp opcional representa milissegundos de 48 bits sem sinal. | InvalidArgumentException; Random\RandomException |
| <a id="uuid-isvalid"></a>`static isValid(string $uuid): bool` | `bool` | Aceite UUID de variante padrão e versões 1–8 sem distinguir maiúsculas; não se restringe a v7. | — |
| <a id="uuid-timestamp"></a>`static timestamp(string $uuid): int` | `int` | Extraia timestamp em milissegundos; entrada deve ser UUID válido versão 7. | InvalidArgumentException |

## Como compor e verificar os contratos?

Módulos relacionados: [Clock](../Clock/README.pt-BR.md), [Dto](../Dto/README.pt-BR.md).

Contratos exercitados nos testes existentes: [IdentifierTest.php](../../tests/Identifier/IdentifierTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
