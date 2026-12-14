# Debug — Dumps de desenvolvimento conforme a SAPI

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Debug: Dumps de desenvolvimento conforme a SAPI" width="100%">

Inspecione um ou mais valores PHP com cabeçalhos numerados; escolha dumps sem término ou saída explícita com falha.

## Quais problemas resolve?

- Dumps variádicos numerados.
- Escape HTML por SAPI e controle de cores CLI.

Inspecione reproduções sintéticas de falhas de produção em desenvolvimento controlado. Tráfego de produção deve usar diagnósticos revisados e redigidos.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

var_dump e buffers de saída nativos. Funções globais opcionais exigem inclusão explícita de helpers/debug.php.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Debug?

Inspecione um payload sintético

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Debug\Debug;

require getcwd() . '/vendor/autoload.php';

try {
    Debug::dump(['order' => 'ORD-42', 'units' => 2], 'validation stage');
    echo 'Execution continues.', PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como capturar um diagnóstico local sem imprimir credenciais?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Debug\Debug;
use Omegaalfa\Utils\Arr\Arr;

require getcwd() . '/vendor/autoload.php';

try {
    $context = ['job' => 'import', 'records' => 12, 'credential' => 'synthetic-only'];
    ob_start();
    try {
        Debug::ss(Arr::only($context, ['job', 'records']));
        $diagnostic = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (!is_string($diagnostic) || str_contains($diagnostic, 'synthetic-only')) {
        throw new LogicException('Unsafe diagnostic projection.');
    }
    echo $diagnostic;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- PHP_SAPI === cli usa texto nativo. Toda outra SAPI, inclusive cli-server/phpdbg, usa HTML escapado com ENT_QUOTES e ENT_SUBSTITUTE em UTF-8.
- NO_COLOR tem precedência sobre OMEGA_DEBUG_COLORS=1. No restante, cores CLI dependem da detecção de terminal no stdout. dump sem valores não imprime nada; dd sempre termina com código 1.
- A captura HTML libera seu próprio buffer mesmo se o dump lançar exceção; um fragmento HTML externo incompleto pode já ter sido enviado. Código __debugInfo do usuário pode executar e falhar.

## Quais práticas evitar ou adotar?

- Mantenha dumps fora de respostas de produção e logs com dados pessoais ou segredos; escape impede injeção de markup, não divulgação.
- Use dd somente quando terminar o processo com código 1 for intencional.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="debug"></a>
### `Omegaalfa\Utils\Debug\Debug`

[Código](Debug.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="debug-dump"></a>`static dump(mixed ...$values): void` | `void` | Imprima cada valor variádico com cabeçalho numerado; SAPI decide texto ou HTML escapado; sem valores não imprime nada. | var_dump / __debugInfo erros |
| <a id="debug-ss"></a>`static ss(mixed ...$values): void` | `void` | Alias de dump sem término, com mesmas regras de SAPI e buffers. | var_dump / __debugInfo erros |
| <a id="debug-dd"></a>`static dd(mixed ...$values): never` | `never` | Imprima valores e encerre incondicionalmente o processo com código 1. | var_dump / __debugInfo erros; exit(1) |

## Como compor e verificar os contratos?

Módulos relacionados: [Cli](../Cli/README.pt-BR.md), [Helpers](../Helpers/README.pt-BR.md).

Contratos exercitados nos testes existentes: [DebugTest.php](../../tests/Debug/DebugTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
