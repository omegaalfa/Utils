# Arr — Transformações de arrays aninhados

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Arr: Transformações de arrays aninhados" width="100%">

Leia caminhos de configuração e reorganize registros sem modificar o array de entrada. Diferencie chave ausente de chave contendo null.

## Quais problemas resolve?

- Leituras pontuadas que preservam null.
- Projeções e agrupamentos por cópia.

Projete campos de saída de APIs e agrupe itens por depósito. Valide regras de negócio antes da transformação.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Arrays nativos; leituras aninhadas podem percorrer ArrayAccess e propriedades públicas inicializadas de objetos.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Arr?

Configuração com null

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;

require getcwd() . '/vendor/autoload.php';

try {
    $config = ['database' => ['host' => 'localhost', 'password' => null]];
    if (!Arr::has($config, 'database.password')) {
        throw new LogicException('The password key must exist.');
    }
    $next = Arr::set($config, 'database.port', 5432);
    var_export(Arr::only($next, ['database.host', 'database.port']));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como agrupar itens de pedido e exporte uma projeção pública?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $lines = ['a' => ['sku' => 'BK-1', 'warehouse' => 'east', 'units' => 2],
              'b' => ['sku' => 'BK-2', 'warehouse' => 'west', 'units' => 1]];
    $groups = Arr::groupBy($lines, static fn (array $line, string $key): string => $line['warehouse']);
    $public = array_map(static fn (array $line): array => Arr::only($line, ['sku', 'units']), $lines);
    echo Json::encode(['warehouses' => array_keys($groups), 'lines' => $public]), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Caminhos pontuados rejeitam string vazia, NUL e segmentos vazios. Uma chave numérica é um segmento. Pontos literais em chaves não podem ser escapados.
- set/forget/only criam arrays; isso não clona profundamente objetos aninhados. set substitui valores escalares intermediários por arrays.
- pluck preserva as chaves originais. groupBy mantém a ordem de encontro dos grupos, mas adiciona membros com novas chaves numéricas. Strings são caminhos; use Closure para callbacks.
- A detecção de null em ArrayAccess depende de offsetExists, que pode usar semântica de isset. dot/undot podem colidir quando chaves originais contêm pontos.

## Quais práticas evitar ou adotar?

- Selecione campos de saída com only; seleção não substitui validação ou autorização.
- Evite copiar arrays grandes repetidamente em loops; transforme uma vez e meça a memória da carga real.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

Controle histórico PHP 8.4 de Arr.get com caminho fixo: mediana 510 ns, p95 630 ns e pico incremental 496 bytes no rótulo 1 KiB. Profundidade fixa; não mede escalabilidade pelo tamanho do array.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="arr"></a>
### `Omegaalfa\Utils\Arr\Arr`

[Código](Arr.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="arr-get"></a>`static get(array $array, string\|int $key, mixed $default = null): mixed` | `mixed` | Leia caminho pontuado; retorne default só na ausência, preservando null existente. Tipos PHPDoc: `$array: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess erros |
| <a id="arr-has"></a>`static has(array $array, string\|int $key): bool` | `bool` | Informe existência do caminho; presença em ArrayAccess segue offsetExists. Tipos PHPDoc: `$array: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess erros |
| <a id="arr-set"></a>`static set(array $array, string\|int $key, mixed $value): array` | `array` | Retorne novo array aninhado com value em key; substitua escalares intermediários. Tipos PHPDoc: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException |
| <a id="arr-forget"></a>`static forget(array $array, string\|int ...$keys): array` | `array` | Remova cada caminho variádico; ignore ausentes e preserve demais chaves. Tipos PHPDoc: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException |
| <a id="arr-pluck"></a>`static pluck(array $array, string\|int $key, mixed $default = null): array` | `array` | Extraia um caminho por elemento, preservando chaves externas e default para ausência. Tipos PHPDoc: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess erros |
| <a id="arr-groupby"></a>`static groupBy(array $array, callable\|string\|int $by): array` | `array` | Agrupe por caminho ou callable não string(value, key); chaves devem ser string ou int. Tipos PHPDoc: `$array: array<array-key, mixed>; $by: string\|int\|callable(mixed, array-key): mixed; return: array<string\|int, array<array-key, mixed>>`. | InvalidArgumentException; callback Throwable |
| <a id="arr-only"></a>`static only(array $array, array $keys): array` | `array` | Selecione caminhos existentes em novo array aninhado; keys é lista de caminhos. Tipos PHPDoc: `$array: array<array-key, mixed>; $keys: list<string\|int>; return: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess erros |
| <a id="arr-dot"></a>`static dot(array $array): array` | `array` | Achate arrays aninhados não vazios; mantenha vazios como folhas; colisões são possíveis. Tipos PHPDoc: `$array: array<array-key, mixed>; return: array<string, mixed>`. | — |
| <a id="arr-undot"></a>`static undot(array $array): array` | `array` | Expanda caminhos pontuados em arrays; conflitos seguem a ordem de iteração. Tipos PHPDoc: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException |
| <a id="arr-first"></a>`static first(array $array, ?callable $callback = null, mixed $default = null): mixed` | `mixed` | Retorne primeiro valor aceito por callback(value, key), ou default; null pode corresponder. Tipos PHPDoc: `$array: array<array-key, mixed>; $callback: null\|callable(mixed, array-key): bool`. | callback Throwable |
| <a id="arr-last"></a>`static last(array $array, ?callable $callback = null, mixed $default = null): mixed` | `mixed` | Retorne último valor correspondente ou default; sem callback use diretamente a última chave. Tipos PHPDoc: `$array: array<array-key, mixed>; $callback: null\|callable(mixed, array-key): bool`. | callback Throwable |

## Como compor e verificar os contratos?

Módulos relacionados: [Json](../Json/README.pt-BR.md), [EnvLoader](../EnvLoader/README.pt-BR.md).

Contratos exercitados nos testes existentes: [ArrTest.php](../../tests/Arr/ArrTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
