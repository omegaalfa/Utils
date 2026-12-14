# Cli — Aplicações de linha de comando pequenas e tipadas

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Cli: Aplicações de linha de comando pequenas e tipadas" width="100%">

Registre comandos, interprete tokens argv, produza saída de terminal e mostre progresso sem framework de console.

## Quais problemas resolve?

- Handlers tipados e códigos de saída.
- Opções, tabelas e progresso leves.

Crie comandos operacionais com validação explícita, códigos de saída estáveis e saída de status limitada.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

SAPI CLI e recursos de stream nativos; mbstring para largura de tabelas. Handlers recebem Input e Output e retornam código de saída inteiro.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Cli?

Registre e invoque um comando tipado

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Application;
use Omegaalfa\Utils\Cli\Input;
use Omegaalfa\Utils\Cli\Output;

require getcwd() . '/vendor/autoload.php';

try {
    $app = new Application('Orders', '1.0.0');
    $app->command('order:show', 'Show one order', static function (Input $input, Output $output): int {
        $id = $input->argument(0);
        if ($id === null) { $output->error('Order ID is required.'); return 2; }
        $output->writeln('Order ' . $id);
        return 0;
    });
    $status = $app->run(['orders', 'order:show', 'ORD-42'], new Output(colors: false));
    if ($status !== 0) { throw new RuntimeException('Command failed.'); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como ler uma opção e valide seu valor antes do uso?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Input;
use Omegaalfa\Utils\Cli\Output;

require getcwd() . '/vendor/autoload.php';

try {
    $input = new Input(['--limit=25', '--dry-run', '--', '--literal-order']);
    $limitText = $input->option('limit', '10');
    if (!is_string($limitText) || filter_var($limitText, FILTER_VALIDATE_INT) === false) {
        throw new InvalidArgumentException('limit must be an integer.');
    }
    $output = new Output(colors: false);
    $output->table(['Option', 'Value'], [['limit', (int) $limitText], ['dry-run', $input->hasOption('dry-run')]]);
    echo $input->argument(0), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como renderize progresso em uma fixture de memória?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Output;
use Omegaalfa\Utils\Cli\ProgressBar;

require getcwd() . '/vendor/autoload.php';

try {
    $buffer = fopen('php://temp', 'r+b');
    if ($buffer === false) { throw new RuntimeException('Cannot open buffer.'); }
    try {
        $output = new Output(stdout: $buffer, stderr: $buffer, colors: false);
        $progress = new ProgressBar($output, max: 3, width: 12);
        $progress->start();
        foreach (['ORD-42', 'ORD-43', 'ORD-44'] as $order) { $progress->advance(); }
        $progress->finish();
        if ($progress->current() !== 3) { throw new LogicException('Unexpected progress.'); }
        rewind($buffer); echo stream_get_contents($buffer);
    } finally { fclose($buffer); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- run aceita argv completo incluindo programa e comando. Help/list retorna 0; comando desconhecido e exceção capturada do handler retornam 1. Mensagens de exceção do handler são impressas sem redação.
- Input aceita --name=value, --flag, flags -abc, -n=value e terminador --. Não associa --name value: value permanece posicional. Opções repetidas mantêm o último valor; não há schema de opções.
- Output usa streams injetados sem fechá-los. Valida o tipo, mas não promete completar escritas parciais. Tabelas exigem igual número de colunas e materializam células normalizadas.
- max/width de ProgressBar devem ser positivos; step não negativo. Progresso para em max; quadros intermediários usam retorno de carro e finish adiciona quebra de linha.

## Quais práticas evitar ou adotar?

- Valide tipos de opções antes de converter: ausência, flag booleana e string são distintos. Evite sequências de escape de entrada não confiável no terminal.
- Retorne códigos de saída deliberados e evite segredos em exceções do handler. Desative cores em saída para máquinas.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="application"></a>
### `Omegaalfa\Utils\Cli\Application`

[Código](Application.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="application-__construct"></a>`__construct(string $name = 'Console', string $version = '1.0.0')` | `—` | Defina nome e versão usados na ajuda. | — |
| <a id="application-command"></a>`command(string $name, string $description, callable $handler): Omegaalfa\Utils\Cli\Application` | `Omegaalfa\Utils\Cli\Application` | Registre nome único no padrão de comandos e handler(Input, Output): int; retorne esta aplicação. Tipos PHPDoc: `$handler: callable(Input, Output): int`. | InvalidArgumentException |
| <a id="application-run"></a>`run(?array $argv = null, ?Omegaalfa\Utils\Cli\Output $output = null): int` | `int` | Consuma argv completo; mostre ajuda/lista, execute comando ou retorne 1 se desconhecido/falha capturada do handler. Tipos PHPDoc: `$argv: list<string>\|null`. | Output erros; handler erros são capturados |

<a id="input"></a>
### `Omegaalfa\Utils\Cli\Input`

[Código](Input.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="input-__construct"></a>`__construct(array $tokens)` | `—` | Interprete tokens sem programa/comando em argumentos posicionais e opções string/booleanas. Tipos PHPDoc: `$tokens: list<string>`. | nativo TypeError para tokens de tipo inválido |
| <a id="input-argument"></a>`argument(int $index, ?string $default = null): ?string` | `?string` | Leia índice posicional baseado em zero ou default anulável; índices negativos ausentes usam default. | — |
| <a id="input-arguments"></a>`arguments(): array` | `array` | Retorne argumentos posicionais sequenciais após parsing e terminador --. Tipos PHPDoc: `return: list<string>`. | — |
| <a id="input-option"></a>`option(string $name, string\|bool\|null $default = null): string\|bool\|null` | `string\|bool\|null` | Retorne string/flag da opção ou default; true booleano difere de string de valor. | — |
| <a id="input-hasoption"></a>`hasOption(string $name): bool` | `bool` | Confira se um nome de opção foi fornecido, independentemente do valor. | — |
| <a id="input-options"></a>`options(): array` | `array` | Retorne todas as opções string/booleanas indexadas por nome. Tipos PHPDoc: `return: array<string, string\|bool>`. | — |

<a id="output"></a>
### `Omegaalfa\Utils\Cli\Output`

[Código](Output.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="output-__construct"></a>`__construct(mixed $stdout = null, mixed $stderr = null, mixed $stdin = null, ?bool $colors = null)` | `—` | Use streams stdout/stderr/stdin fornecidos ou constantes CLI; colors=null detecta terminal no stdout. | InvalidArgumentException; Error com defaults fora de CLI |
| <a id="output-write"></a>`write(string $text): void` | `void` | Escreva texto no stdout uma vez; escrita nativa false gera exceção. | RuntimeException |
| <a id="output-writeln"></a>`writeln(string $text = ''): void` | `void` | Escreva texto mais PHP_EOL no stdout. | RuntimeException |
| <a id="output-error"></a>`error(string $text): void` | `void` | Escreva linha vermelha no stderr se cores estiverem habilitadas. | RuntimeException |
| <a id="output-success"></a>`success(string $text): void` | `void` | Escreva linha verde no stdout se cores estiverem habilitadas. | RuntimeException |
| <a id="output-style"></a>`style(string $text, string $color): string` | `string` | Retorne wrapper ANSI suportado ou texto original; cor desconhecida sempre falha. | InvalidArgumentException |
| <a id="output-ask"></a>`ask(string $question, ?string $default = null): ?string` | `?string` | Pergunte no stdout e leia linha stdin com trim; entrada vazia ou EOF usa default. | RuntimeException; nativo stream erros |
| <a id="output-table"></a>`table(array $headers, array $rows): void` | `void` | Materialize linhas com padding por largura visual; linhas devem ter a quantidade de colunas do cabeçalho; bool/null têm formatação explícita. Tipos PHPDoc: `$headers: list<string>; $rows: list<list<string\|int\|float\|bool\|null>>`. | InvalidArgumentException; RuntimeException |

<a id="progressbar"></a>
### `Omegaalfa\Utils\Cli\ProgressBar`

[Código](ProgressBar.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="progressbar-__construct"></a>`__construct(Omegaalfa\Utils\Cli\Output $output, int $max, int $width = 30)` | `—` | Use Output e máximo/largura positivos; largura padrão 30. | InvalidArgumentException |
| <a id="progressbar-start"></a>`start(): void` | `void` | Zere progresso atual e renderize quadro com retorno de carro. | Output RuntimeException |
| <a id="progressbar-advance"></a>`advance(int $step = 1): void` | `void` | Some step não negativo, limite a max e redesenhe. | InvalidArgumentException; Output RuntimeException |
| <a id="progressbar-finish"></a>`finish(): void` | `void` | Defina progresso máximo e imprima quadro final com quebra de linha. | Output RuntimeException |
| <a id="progressbar-current"></a>`current(): int` | `int` | Retorne contador atual de progresso. | — |

## Como compor e verificar os contratos?

Módulos relacionados: [Process](../Process/README.pt-BR.md), [Profiler](../Profiler/README.pt-BR.md).

Contratos exercitados nos testes existentes: [CliTest.php](../../tests/Cli/CliTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
