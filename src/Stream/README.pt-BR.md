# Stream — Streams com propriedade e I/O incremental

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Stream: Streams com propriedade e I/O incremental" width="100%">

Encapsule streams PHP com propriedade explícita, cópia por blocos e generators de linhas/CSV. Evite materializar payloads grandes em arrays.

## Quais problemas resolve?

- Ciclo de vida com propriedade de recurso.
- Cópia por blocos e generators de linhas/CSV.

Copie exportações por blocos e transforme registros CSV um a um; limite o tamanho dos registros no contrato de entrada.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Streams nativos e wrappers habilitados; wrappers, rede e buffers seguem a configuração PHP. Não implementa interface PSR de streams.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Stream?

Copie bytes restantes por blocos

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;

require getcwd() . '/vendor/autoload.php';

try {
    $input = new Stream();
    $output = new Stream();
    try {
        $input->write("order,total\n42,10\n");
        $input->rewind();
        $bytes = $input->copyTo($output, bufferSize: 8);
        $output->rewind();
        echo $bytes, PHP_EOL, $output->getContents();
    } finally { $input->close(); $output->close(); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como transformar registros CSV sem acumular a entrada?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $input = new Stream();
    try {
        $input->write("id,units\nORD-42,2\nORD-43,3\n");
        $header = true;
        foreach ($input->csvRows(escape: '') as $row) {
            if ($header) { $header = false; continue; }
            if (count($row) !== 2 || $row[0] === null || !ctype_digit($row[1] ?? '')) {
                throw new UnexpectedValueException('Invalid CSV order record.');
            }
            echo Json::encode(['id' => $row[0], 'units' => (int) $row[1]]), PHP_EOL;
        }
    } finally { $input->close(); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como transfira a propriedade do handle explicitamente?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;

require getcwd() . '/vendor/autoload.php';

try {
    $stream = new Stream();
    $stream->write('ORD-42');
    $resource = $stream->detach();
    try {
        $stream->close(); // Does not close the detached resource.
        if (!is_resource($resource)) { throw new LogicException('Ownership was not transferred.'); }
        rewind($resource);
        echo stream_get_contents($resource), PHP_EOL;
    } finally { if (is_resource($resource)) { fclose($resource); } }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- O objeto possui o recurso anexado e o fecha em close/destruição/substituição. detach transfere a propriedade ao chamador. Aliases do mesmo handle nativo não criam propriedades independentes.
- write pode retornar contagem parcial. copyTo completa escritas parciais, falha em escrita zero ou leitura vazia antes do EOF e não espera prontidão. Começa na posição atual e mantém bytes já copiados em caso de falha.
- lines/csvRows adiam validação até a iteração e rebobinam por padrão; use rewind:false em entrada não reposicionável. lines mantém terminadores; registros CSV vazios podem ser [null]. countLines rebobina e consome sem restaurar posição.
- getContents materializa bytes restantes. A conversão em string rebobina entradas reposicionáveis, consome e converte RuntimeException em string vazia. Não a use se precisar distinguir falha de conteúdo vazio.
- Separador/enclosure CSV devem ter um byte e escape no máximo um; escape vazio evita comportamento implícito PHP. false de fgets/fgetcsv encerra iteração; generators não distinguem toda falha de leitura do EOF.

```mermaid
flowchart LR
    A[Handle nativo] --> B[Stream possui handle]
    B -->|close ou destruição| C[Handle fechado]
    B -->|detach| D[Chamador possui handle]
    D -->|chamador fecha| C
```

## Quais práticas evitar ou adotar?

- Use try/finally e handles distintos para origem/destino. Não trate este wrapper síncrono como loop assíncrono de prontidão.
- php://temp pode usar disco. Uma linha/registro CSV grande e um consumidor que acumula valores ainda podem usar muita memória.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

copyTo histórico PHP 8.4 para /dev/null teve pico incremental de 33840 bytes em 1 MiB e 16 MiB; medianas 0,569 ms e 9,422 ms. Sustenta buffering limitado nessa carga, não em todo wrapper/tamanho de registro. Copiar não equivale a materializar Filesystem.read.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="stream"></a>
### `Omegaalfa\Utils\Stream\Stream`

[Código](Stream.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="stream-__construct"></a>`__construct(mixed $resource = 'php://temp', string $mode = 'r+b')` | `—` | Abra URI em mode ou assuma stream nativo existente; padrão php://temp r+b. | InvalidArgumentException; RuntimeException; nativo stream erros |
| <a id="stream-__destruct"></a>`__destruct()` | `—` | Feche o handle próprio se ainda anexado. | nativo fclose erros |
| <a id="stream-__tostring"></a>`__toString(): string` | `string` | Rebobine se possível e consuma conteúdo legível; retorne vazio em RuntimeException ou modo ilegível. | outros erros nativos podem propagar |
| <a id="stream-attach"></a>`attach(mixed $resource, string $mode = 'r+b'): void` | `void` | Valide/abra substituto, feche handle anterior e assuma o novo; evite aliases do mesmo handle. | InvalidArgumentException; RuntimeException; nativo stream erros |
| <a id="stream-getresource"></a>`getResource()` | `resource` | Retorne stream nativo anexado; chamador deve respeitar propriedade. Tipos PHPDoc: `return: resource`. | RuntimeException |
| <a id="stream-detach"></a>`detach()` | `resource\|null` | Retorne recurso e abandone sua propriedade; null se nenhum restar. Tipos PHPDoc: `return: resource\|null`. | — |
| <a id="stream-close"></a>`close(): void` | `void` | Desanexe e feche uma vez; chamadas repetidas são seguras. | nativo fclose erros |
| <a id="stream-getsize"></a>`getSize(): ?int` | `?int` | Retorne tamanho fstat ou null se falhar; tamanho depende do wrapper e não indica necessariamente bytes restantes. Tipos PHPDoc: `return: int\|null`. | RuntimeException |
| <a id="stream-tell"></a>`tell(): int` | `int` | Retorne posição atual em bytes. | RuntimeException |
| <a id="stream-eof"></a>`eof(): bool` | `bool` | Retorne estado feof nativo atual; pode mudar após leitura. | RuntimeException |
| <a id="stream-isseekable"></a>`isSeekable(): bool` | `bool` | Leia capacidade seekable dos metadados atuais. | RuntimeException |
| <a id="stream-seek"></a>`seek(int $offset, int $whence = Omegaalfa\Utils\Stream\SEEK_SET): void` | `void` | Reposicione por offset em bytes usando SEEK_SET/CUR/END; falhe sem suporte. | RuntimeException; nativo ValueError |
| <a id="stream-rewind"></a>`rewind(): void` | `void` | Vá ao byte zero; falhe em entrada não reposicionável. | RuntimeException |
| <a id="stream-iswritable"></a>`isWritable(): bool` | `bool` | Interprete modo nativo; modo vazio é false e sinal mais permite escrever. | RuntimeException |
| <a id="stream-write"></a>`write(string $data): int` | `int` | Escreva bytes uma vez e retorne contagem real, que pode ser parcial ou zero. | RuntimeException |
| <a id="stream-copyto"></a>`copyTo(Omegaalfa\Utils\Stream\Stream $out, int $bufferSize = 8192): int` | `int` | Copie da posição atual com bufferSize positivo; rejeite mesmo objeto, escrita zero e leitura sem progresso antes de EOF. | InvalidArgumentException; RuntimeException |
| <a id="stream-isreadable"></a>`isReadable(): bool` | `bool` | Interprete flags de leitura/mais dos metadados do modo. | RuntimeException |
| <a id="stream-read"></a>`read(int $length): string` | `string` | Leia até length bytes; zero retorna vazio antes de validar leitura; negativos são inválidos. | InvalidArgumentException; RuntimeException |
| <a id="stream-getcontents"></a>`getContents(): string` | `string` | Materialize conteúdo legível restante da posição atual. | RuntimeException |
| <a id="stream-getmetadata"></a>`getMetadata(?string $key = null): mixed` | `mixed` | Retorne todos os metadados nativos ou uma chave; chave desconhecida retorna null. Tipos PHPDoc: `return: array<string, mixed>\|mixed\|null`. | RuntimeException |
| <a id="stream-lines"></a>`lines(bool $rewind = true): Generator` | `Generator` | Produza strings com terminadores; rewind padrão true; entradas não reposicionáveis exigem false. Tipos PHPDoc: `return: Generator<int, string>`. | adiado RuntimeException |
| <a id="stream-csvrows"></a>`csvRows(string $separator = ',', string $enclosure = '"', string $escape = '', bool $rewind = true): Generator` | `Generator` | Produza registros list<string\|null> com controles CSV de um byte; escape pode ser vazio; rewind padrão true. Tipos PHPDoc: `return: Generator<int, list<string\|null>>`. | adiado InvalidArgumentException/RuntimeException; nativo ValueError |
| <a id="stream-countlines"></a>`countLines(): int` | `int` | Rebobine e consuma linhas retornando contagem; posição não é restaurada. | RuntimeException |

## Como compor e verificar os contratos?

Módulos relacionados: [Filesystem](../Filesystem/README.pt-BR.md), [Json](../Json/README.pt-BR.md).

Contratos exercitados nos testes existentes: [StreamTest.php](../../tests/Stream/StreamTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
