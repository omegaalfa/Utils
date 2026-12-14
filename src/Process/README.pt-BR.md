# Process — Execução de subprocessos sem shell

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Process: Execução de subprocessos sem shell" width="100%">

Execute uma lista argv, capture stdout/stderr separadamente e inspecione códigos de saída sem invocar shell implicitamente.

## Quais problemas resolve?

- argv literal sem shell implícito.
- Saídas, status e limites opcionais separados.

Execute codificadores confiáveis, workers de consulta ou conversores com caminhos fixos e limites explícitos de saída/tempo.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

proc_open/proc_get_status/proc_terminate/proc_close habilitados e armazenamento temporário gravável; disponibilidade de executáveis depende do SO.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Process?

Obtenha o resultado do filho

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;

require getcwd() . '/vendor/autoload.php';

try {
    $result = Process::run([PHP_BINARY, '-r', 'echo strtoupper($argv[1]);', 'order-42'],
        timeoutSeconds: 2.0, maxOutputBytes: 4096);
    if (!$result->ok()) { throw new RuntimeException('Worker returned failure.'); }
    echo $result->stdout(), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como separar falha da aplicação de falha de execução?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;
use Omegaalfa\Utils\Process\ProcessTimedOutException;

require getcwd() . '/vendor/autoload.php';

try {
    try {
        $result = Process::run([PHP_BINARY, '-r', 'fwrite(STDERR, "rejected"); exit(2);'],
            timeoutSeconds: 2.0, maxOutputBytes: 1024);
        if ($result->exitCode() !== 2 || $result->stderr() !== 'rejected') {
            throw new LogicException('Unexpected worker result.');
        }
        echo 'The worker ran and rejected the request.', PHP_EOL;
    } catch (ProcessTimedOutException $timeout) {
        throw new RuntimeException('Worker exceeded its execution budget.', previous: $timeout);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como repita um worker explicitamente idempotente de leitura?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;
use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $stdout = Retry::attempt(static function (): string {
        $result = Process::run([PHP_BINARY, '-r', 'echo PHP_VERSION_ID >= 80400 ? "ready" : "unsupported";'],
            timeoutSeconds: 2.0, maxOutputBytes: 1024);
        if (!$result->ok()) { throw new RuntimeException('Read-only readiness worker failed.'); }
        return $result->stdout();
    }, attempts: 2, retryOn: [RuntimeException::class]);
    echo $stdout, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Argumentos devem ser strings não vazias e sem NUL. O executável recebe argumentos literais, mas pode interpretar suas próprias flags; valide-os para o programa escolhido.
- Timeout null espera indefinidamente. Demais valores devem ser finitos e positivos. Polling é de cerca de 10 ms e pode exceder o prazo; término por timeout atinge só o filho direto, não descendentes.
- A saída usa arquivos temporários e depois vira strings. Captura é ilimitada por padrão; maxOutputBytes limita cada stream, com checagens periódicas que podem detectar excesso depois de ocorrer.
- Saída não zero do filho normalmente retorna ProcessResult em vez de lançar exceção. Falhas de início, saída e timeout são distintas. Mensagens da biblioteca omitem argv, mas resultados, traces e saída do filho continuam sem redação.

## Quais práticas evitar ou adotar?

- Use caminhos explícitos de executáveis e limites finitos; evite segredos em comandos ou logs quando houver canal específico mais seguro.
- Não há shell implícito; iniciar sh/código PHP explicitamente ainda executa o programa fornecido. Não é sandbox nem supervisor de grupos de processos.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

Controle histórico PHP 8.4 de Process.run: mediana 20,616 ms incluindo início do PHP filho e polling. Exclui memória do filho e não garante throughput nem encerramento da árvore de processos.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="process"></a>
### `Omegaalfa\Utils\Process\Process`

[Código](Process.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="process-run"></a>`static run(array $command, ?float $timeoutSeconds = 60.0, ?string $workingDirectory = null, ?int $maxOutputBytes = null): Omegaalfa\Utils\Process\ProcessResult` | `Omegaalfa\Utils\Process\ProcessResult` | Execute argv literal com timeout opcional finito positivo, cwd e limite por stream; feche stdin do filho. Tipos PHPDoc: `$command: list<string>`. | InvalidArgumentException; ProcessTimedOutException; RuntimeException |

<a id="processresult"></a>
### `Omegaalfa\Utils\Process\ProcessResult`

[Código](ProcessResult.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="processresult-__construct"></a>`__construct(array $command, string $stdout, string $stderr, int $exitCode)` | `—` | Armazene snapshot de comando, stdout, stderr e código; não execute nem redija dados. Tipos PHPDoc: `$command: list<string>`. | — |
| <a id="processresult-command"></a>`command(): array` | `array` | Retorne argv completo original, inclusive argumentos possivelmente sensíveis. Tipos PHPDoc: `return: list<string>`. | — |
| <a id="processresult-ok"></a>`ok(): bool` | `bool` | Retorne true exatamente quando o código é zero. | — |
| <a id="processresult-successful"></a>`successful(): bool` | `bool` | Alias para verificar código de saída zero. | — |
| <a id="processresult-exitcode"></a>`exitCode(): int` | `int` | Retorne código capturado sem alteração. | — |
| <a id="processresult-stdout"></a>`stdout(): string` | `string` | Retorne stdout completo capturado sem redação. | — |
| <a id="processresult-stderr"></a>`stderr(): string` | `string` | Retorne stderr completo capturado sem redação. | — |

<a id="processtimedoutexception"></a>
### `Omegaalfa\Utils\Process\ProcessTimedOutException`

[Código](ProcessTimedOutException.php).

Estende RuntimeException sem métodos próprios. Herda __construct, getMessage, getCode, getFile, getLine, getTrace, getTraceAsString, getPrevious, __wakeup e __toString da hierarquia nativa de Exception.

### Qual API nativa a exceção de timeout herda?

| Método herdado | Retorno | Contrato |
|---|---|---|
| `__construct(string $message = '', int $code = 0, ?Throwable $previous = null)` | `—` | Inicialize mensagem, código e causa anterior. |
| `__wakeup()` | `void (tentative)` | Hook nativo de restauração, não um inicializador da aplicação. |
| `getMessage(): string` | `string` | Mensagem da exceção. |
| `getCode()` | `not declared` | Código definido no construtor; retorno sem tipo nativo declarado. |
| `getFile(): string` | `string` | Arquivo de origem. |
| `getLine(): int` | `int` | Linha de origem. |
| `getTrace(): array` | `array` | Trace pode conter argumentos sensíveis. |
| `getPrevious(): ?Throwable` | `?Throwable` | Causa anterior ou null. |
| `getTraceAsString(): string` | `string` | Trace textual, com caminhos de origem. |
| `__toString(): string` | `string` | Descrição textual com mensagem e trace. |

Tipos de argumentos são verificados pelo engine; hooks/serialização podem lançar erros nativos. Não registre traces sem revisar dados sensíveis.

## Como compor e verificar os contratos?

Módulos relacionados: [Retry](../Retry/README.pt-BR.md), [ScriptRunner](../ScriptRunner/README.pt-BR.md).

Contratos exercitados nos testes existentes: [ProcessTest.php](../../tests/Process/ProcessTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
