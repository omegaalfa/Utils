# Str — Operações explícitas com strings

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Str: Operações explícitas com strings" width="100%">

Crie slugs, trunque texto UTF-8 e mascare intervalos conhecidos. Escolha conscientemente semântica de bytes ou caracteres.

## Quais problemas resolve?

- Operações explícitas em bytes/UTF-8.
- Slugs e strings hexadecimais aleatórias.

Produza rótulos de catálogo, prévias e exibições mascaradas para operadores. Separe identidade canônica de slugs legíveis.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

mbstring em truncate/maskUtf8; random_bytes nativo em random. LatinText interno fornece transliteração limitada sem intl.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Str?

Comprimentos para exibição

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    echo Str::slugify('Relatório de São Paulo'), PHP_EOL;
    echo Str::truncate('Pedido recebido em São Paulo', 15), PHP_EOL;
    echo Str::maskUtf8('João da Silva', '*', 2, 5), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como criar um rótulo de busca sem tratá-lo como identidade?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;
use Omegaalfa\Utils\Identifier\Uuid;

require getcwd() . '/vendor/autoload.php';

try {
    $title = 'Café especial — lote 42';
    $record = ['id' => Uuid::v7(), 'slug' => Str::slugify($title),
               'preview' => Str::truncate($title, 12, '…')];
    $token = Str::random(32);
    if (strlen($token) !== 32 || !ctype_xdigit($token)) {
        throw new LogicException('Unexpected token format.');
    }
    var_export($record);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- contains/startsWith/endsWith usam comparações nativas sensíveis a maiúsculas em bytes; uma busca vazia corresponde.
- slugify converte caracteres latinos suportados, substitui sequências não alfanuméricas ASCII e remove separadores nas pontas. O separador deve ser um byte não alfanumérico; não há normalização Unicode geral.
- truncate conta pontos de código UTF-8 e acrescenta o sufixo fora do comprimento solicitado. mask opera em bytes; maskUtf8 conta pontos de código, não grafemas.
- random retorna exatamente a quantidade solicitada de caracteres hexadecimais; comprimentos ímpares removem um nibble. Zero retorna string vazia.

## Quais práticas evitar ou adotar?

- Use maskUtf8 para UTF-8 válido; mascarar é apresentação, não criptografia ou remoção do segredo original.
- Não use slug como identificador único; strings diferentes podem gerar a mesma saída.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

contains histórico PHP 8.4 em string de 1 MiB: mediana 8840 ns, contra 8830 ns de str_contains nativo. A diferença mínima não prova ganho; ambos usam correspondência nativa em bytes.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="str"></a>
### `Omegaalfa\Utils\Str\Str`

[Código](Str.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="str-contains"></a>`static contains(string $haystack, string $needle): bool` | `bool` | Busca nativa de substring sensível a maiúsculas; needle vazio retorna true. | — |
| <a id="str-startswith"></a>`static startsWith(string $haystack, string $needle): bool` | `bool` | Verifique prefixo nativo; prefixo vazio retorna true. | — |
| <a id="str-endswith"></a>`static endsWith(string $haystack, string $needle): bool` | `bool` | Verifique sufixo nativo; sufixo vazio retorna true. | — |
| <a id="str-slugify"></a>`static slugify(string $text, string $divider = '-'): string` | `string` | Translitere caracteres latinos suportados e una sequências ASCII alfanuméricas com divider. | InvalidArgumentException; RuntimeException |
| <a id="str-truncate"></a>`static truncate(string $text, int $length, string $append = '...'): string` | `string` | Mantenha até length pontos de código UTF-8 e acrescente sufixo só se truncar; length não pode ser negativo. | InvalidArgumentException |
| <a id="str-random"></a>`static random(int $length = 16): string` | `string` | Gere length caracteres hexadecimais; zero é vazio e negativo é inválido. | InvalidArgumentException; Random\RandomException |
| <a id="str-mask"></a>`static mask(string $string, string $character, int $index, ?int $length = null): string` | `string` | Substitua intervalo de bytes; character tem um byte, índice negativo conta do fim, length null mascara o restante. | InvalidArgumentException |
| <a id="str-maskutf8"></a>`static maskUtf8(string $string, string $character, int $index, ?int $length = null): string` | `string` | Substitua intervalo de pontos de código; exija entrada UTF-8 válida e máscara de um ponto; length opcional não negativo. | InvalidArgumentException |

## Como compor e verificar os contratos?

Módulos relacionados: [Identifier](../Identifier/README.pt-BR.md), [Helpers](../Helpers/README.pt-BR.md).

Contratos exercitados nos testes existentes: [StrTest.php](../../tests/StrTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
