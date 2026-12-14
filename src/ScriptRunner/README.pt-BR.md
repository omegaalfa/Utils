# ScriptRunner — Descubra e execute rotinas PHP confiáveis

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="ScriptRunner: Descubra e execute rotinas PHP confiáveis" width="100%">

Navegue em diretórios de scripts registrados ou execute um script PHP selecionado com saída capturada e verificação explícita de identidade do arquivo.

## Quais problemas resolve?

- Navegação em ordem natural de raízes confiáveis.
- Resultados separados e checagem de identidade por inode.

Ofereça menu interno de rotinas de manutenção revisadas; execute com o menor privilégio adequado.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Streams CLI, SPL, identidade stat de dispositivo/inode, proc_open/proc_close habilitados e temporários graváveis. O executável PHP deve estar disponível.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar ScriptRunner?

Execute um script sintético privado

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\Script;
use Omegaalfa\Utils\ScriptRunner\ScriptExecutor;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-script-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) { throw new RuntimeException('Cannot create fixture directory.'); }
    $path = $directory . '/report.php';
    try {
        file_put_contents($path, '<?php declare(strict_types=1); echo "ORD-42";');
        $script = new Script($path, 'report.php');
        $result = (new ScriptExecutor([$directory]))->execute($script);
        if ($result->exitCode !== 0 || $result->stdout !== 'ORD-42') {
            throw new RuntimeException('Script result did not match the expected contract.');
        }
        echo $result->stdout, PHP_EOL;
    } finally { unlink($path); rmdir($directory); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como inspecionar uma raiz e use um menu não interativo?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\ScriptFinder;
use Omegaalfa\Utils\ScriptRunner\Terminal;
use Omegaalfa\Utils\ScriptRunner\TerminalMenu;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-menu-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) { throw new RuntimeException('Cannot create fixture directory.'); }
    $input = fopen('php://temp', 'r+b'); $output = fopen('php://temp', 'r+b');
    if ($input === false || $output === false) { throw new RuntimeException('Cannot open fixture streams.'); }
    try {
        $finder = new ScriptFinder([$directory]);
        if ($finder->entries($directory)['scripts'] !== []) { throw new LogicException('Expected an empty root.'); }
        fwrite($input, "invalid\n1\n"); rewind($input);
        $terminal = new Terminal($input, $output, $output);
        $choice = (new TerminalMenu($terminal))->choose('Actions', ['Inspect'], 'Exit');
        if ($choice !== 1) { throw new LogicException('Expected the first action.'); }
        echo 'Menu fixture selected action 1.', PHP_EOL;
    } finally { fclose($input); fclose($output); rmdir($directory); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como execute a navegação com entrada determinística?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\ScriptRunner;
use Omegaalfa\Utils\ScriptRunner\Terminal;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-browser-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) { throw new RuntimeException('Cannot create fixture directory.'); }
    $input = fopen('php://temp', 'r+b'); $output = fopen('php://temp', 'r+b');
    if ($input === false || $output === false) { throw new RuntimeException('Cannot open fixture streams.'); }
    try {
        file_put_contents($directory . '/job.php', '<?php echo "demo";');
        fwrite($input, "0\n"); rewind($input); // Exit at the root menu, without starting a job.
        $terminal = new Terminal($input, $output, $output);
        (new ScriptRunner([$directory], terminal: $terminal))->run();
        rewind($output); echo stream_get_contents($output);
    } finally { fclose($input); fclose($output); unlink($directory . '/job.php'); rmdir($directory); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- ScriptFinder exclui caminhos ocultos e symlinks, lista entradas imediatas em ordem natural sem distinguir maiúsculas e restringe entries às raízes registradas. roots diferencia basenames iguais com caminhos completos.
- Script captura dispositivo/inode, não hash de conteúdo. ScriptExecutor rejeita symlinks finais, identidade alterada, caminhos ilegíveis/não PHP e externos. Edições no mesmo inode e TOCTOU não são eliminados.
- Execução usa [phpBinary, scriptPath], fecha stdin e usa o diretório do script como cwd. Não há timeout nem limite de saída; disco temporário e strings finais podem crescer sem limite.
- Scripts usam permissões do usuário atual e ambiente herdado. Não é sandbox; descendentes não são supervisionados. Mensagens omitem argumentos executável/script, mas traces, campos de resultado e saída não são redigidos.
- TerminalMenu retorna 0 na opção zero ou EOF. ScriptRunner exibe menus em português, captura falhas de execução/configuração e retorna void em vez de código de saída.

## Quais práticas evitar ou adotar?

- Permita somente raízes confiáveis com acesso controlado. Verificação de identidade não torna seguro executar PHP enviado por usuários.
- Use Process se precisar de limites finitos de timeout/saída. Não devolva saída capturada a clientes não confiáveis sem revisão.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="script"></a>
### `Omegaalfa\Utils\ScriptRunner\Script`

[Código](Script.php).

Campos públicos (construtores diretos respeitam tipos nativos, não validam regras de domínio):

| Campo | Tipo | Readonly |
|---|---|---|
| `$path` | `string` | sim |
| `$relativePath` | `string` | sim |

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="script-__construct"></a>`__construct(string $path, string $relativePath)` | `—` | Capture path/relativePath e dispositivo/inode atuais; rejeite symlink final ou arquivo regular ausente. | InvalidArgumentException |
| <a id="script-name"></a>`name(): string` | `string` | Retorne basename do caminho selecionado original. | — |
| <a id="script-hassameidentity"></a>`hasSameIdentity(string $path): bool` | `bool` | Compare dispositivo/inode atuais com os capturados; não compara conteúdo. | — |

<a id="scriptexecutionresult"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult`

[Código](ScriptExecutionResult.php).

Campos públicos (construtores diretos respeitam tipos nativos, não validam regras de domínio):

| Campo | Tipo | Readonly |
|---|---|---|
| `$script` | `Omegaalfa\Utils\ScriptRunner\Script` | sim |
| `$stdout` | `string` | sim |
| `$stderr` | `string` | sim |
| `$exitCode` | `int` | sim |

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="scriptexecutionresult-__construct"></a>`__construct(Omegaalfa\Utils\ScriptRunner\Script $script, string $stdout, string $stderr, int $exitCode)` | `—` | Armazene script/stdout/stderr/exitCode readonly sem executar nem redigir dados. | — |

<a id="scriptexecutor"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptExecutor`

[Código](ScriptExecutor.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="scriptexecutor-__construct"></a>`__construct(array $allowedDirectories, string $phpBinary = Omegaalfa\Utils\ScriptRunner\PHP_BINARY)` | `—` | Resolva lista não vazia de diretórios permitidos e valide string do executável PHP; rejeite raízes finais symlink. Tipos PHPDoc: `$allowedDirectories: list<string>`. | InvalidArgumentException |
| <a id="scriptexecutor-execute"></a>`execute(Omegaalfa\Utils\ScriptRunner\Script $script): Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult` | `Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult` | Revalide arquivo PHP/identidade/confinamento, execute com cwd do script e materialize saídas separadas; sem timeout ou limite de saída. | RuntimeException |

<a id="scriptfinder"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptFinder`

[Código](ScriptFinder.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="scriptfinder-__construct"></a>`__construct(array $directories)` | `—` | Canonicalize/deduplique raízes legíveis não symlink; lista não pode ser vazia. Tipos PHPDoc: `$directories: list<string>`. | InvalidArgumentException |
| <a id="scriptfinder-roots"></a>`roots(): array` | `array` | Retorne lista name/path em ordem natural; basenames repetidos usam nomes absolutos. Tipos PHPDoc: `return: list<array{name: string, path: string}>`. | — |
| <a id="scriptfinder-entries"></a>`entries(string $directory): array` | `array` | Liste diretórios imediatos e objetos Script PHP não ocultos/não symlink sob raiz registrada; listas em ordem natural. Tipos PHPDoc: `return: array{     directories: list<array{name: string, path: string}>,     scripts: list<Script> }`. | RuntimeException; InvalidArgumentException; nativo iterator exceptions |
| <a id="scriptfinder-hasscripts"></a>`hasScripts(): bool` | `bool` | Informe se descoberta recursiva encontra arquivo PHP não oculto sem seguir symlinks de diretório. | nativo iterator exceptions |
| <a id="scriptfinder-alloweddirectories"></a>`allowedDirectories(): array` | `array` | Retorne raízes permitidas canônicas na ordem de registro. Tipos PHPDoc: `return: list<string>`. | — |

<a id="scriptrunner"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptRunner`

[Código](ScriptRunner.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="scriptrunner-__construct"></a>`__construct(array $directories, string $phpBinary = Omegaalfa\Utils\ScriptRunner\PHP_BINARY, ?Omegaalfa\Utils\ScriptRunner\Terminal $terminal = null)` | `—` | Armazene diretórios, executável e Terminal opcional; validação é adiada até run. Tipos PHPDoc: `$directories: list<string>`. | — |
| <a id="scriptrunner-run"></a>`run(): void` | `void` | Execute navegador interativo em português; EOF/zero sai; erros capturados são impressos, sem retorno de status. | Terminal erros podem propagar |

<a id="terminal"></a>
### `Omegaalfa\Utils\ScriptRunner\Terminal`

[Código](Terminal.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="terminal-__construct"></a>`__construct(mixed $input = null, mixed $output = null, mixed $error = null)` | `—` | Use streams input/output/error ou constantes CLI; sem transferência de propriedade. Tipos PHPDoc: `$input: resource\|null; $output: resource\|null; $error: resource\|null`. | InvalidArgumentException; Error com defaults fora de CLI |
| <a id="terminal-clear"></a>`clear(): void` | `void` | Emita limpeza/início ANSI somente se saída for terminal. | RuntimeException |
| <a id="terminal-title"></a>`title(string $title): void` | `void` | Imprima título com borda de largura mínima 29. | RuntimeException |
| <a id="terminal-write"></a>`write(string $text): void` | `void` | Escreva na saída uma vez; escritas nativas false falham. | RuntimeException |
| <a id="terminal-writeln"></a>`writeln(string $text = ''): void` | `void` | Escreva texto mais quebra de linha na saída. | RuntimeException |
| <a id="terminal-error"></a>`error(string $text): void` | `void` | Escreva texto mais quebra no stream de erro, sem cores. | RuntimeException |
| <a id="terminal-read"></a>`read(): ?string` | `?string` | Leia e aplique trim em uma linha de entrada; retorne null no EOF. Tipos PHPDoc: `return: string\|null`. | RuntimeException; nativo stream erros |

<a id="terminalmenu"></a>
### `Omegaalfa\Utils\ScriptRunner\TerminalMenu`

[Código](TerminalMenu.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="terminalmenu-__construct"></a>`__construct(Omegaalfa\Utils\ScriptRunner\Terminal $terminal)` | `—` | Mantenha Terminal usado em perguntas e entrada. | — |
| <a id="terminalmenu-choose"></a>`choose(string $title, array $items, string $zeroLabel): int` | `int` | Mostre lista sequencial, repita escolhas inválidas e retorne inteiro 0..count(items); EOF retorna 0. Tipos PHPDoc: `$items: list<string>`. | Terminal RuntimeException |

## Como compor e verificar os contratos?

Módulos relacionados: [Process](../Process/README.pt-BR.md), [Cli](../Cli/README.pt-BR.md).

Contratos exercitados nos testes existentes: [ScriptRunnerTest.php](../../tests/ScriptRunner/ScriptRunnerTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
