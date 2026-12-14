# Filesystem — Operações e travessia de arquivos sob uma raiz

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Filesystem: Operações e travessia de arquivos sob uma raiz" width="100%">

Opere em arquivos sob uma raiz canônica e escolha listagens materializadas ordenadas ou travessia SPL incremental. Use regras explícitas de sobrescrita e permissões.

## Quais problemas resolve?

- Sobrescrita e recuperação explícitas.
- Travessia compartilhada ordenada/lazy com verificação de raiz.

Publique artefatos JSON pequenos, ingira CSV e percorra diretórios de exportação. Use travessia lazy se a primeira correspondência disponível bastar.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Filesystem nativo, SPL e Stream; escritores confiáveis na raiz e permissões do SO continuam essenciais. A construção pode criar a raiz com modo 0755 (sujeito a umask).

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Filesystem?

Armazene um documento JSON privado

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-fs-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($directory);
    try {
        $fs->write('orders/42.json', Json::encode(['id' => 'ORD-42']), permissions: 0600);
        echo $fs->read('orders/42.json'), PHP_EOL;
    } finally {
        $fs->deleteRecursive('.', force: true); // Only this newly created demo root.
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como filtrar incrementalmente e libere um generator referenciado?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-walk-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($directory);
    try {
        $fs->write('reports/a.csv', "id,total\n42,10\n");
        $fs->write('reports/b.txt', 'not CSV');
        $paths = $fs->findIterator('*.csv', [static fn (SplFileInfo $file): bool => $file->getSize() > 0]);
        try {
            foreach ($paths as $path) {
                $stream = $fs->stream($path);
                try {
                    foreach ($stream->csvRows() as $row) { var_export($row); }
                } finally { $stream->close(); }
                break;
            }
        } finally { unset($paths); }
    } finally { $fs->deleteRecursive('.', force: true); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como sobrescreva com limites de recuperação explícitos?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-move-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($directory);
    try {
        $fs->write('staging/order.json', '{"id":"ORD-42"}', permissions: 0600);
        $fs->write('published/order.json', '{"id":"old"}', permissions: 0600);
        $fs->copy('published/order.json', 'backup/order.json');
        $fs->move('staging/order.json', 'published/order.json', overwrite: true);
        if ($fs->exists('staging/order.json') || $fs->permissions('published/order.json') !== 0600) {
            throw new LogicException('Unexpected move result.');
        }
        echo $fs->read('published/order.json'), PHP_EOL;
    } finally { $fs->deleteRecursive('.', force: true); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Operações recebem caminhos relativos à raiz; caminhos absolutos, segmentos de pai e NUL são rejeitados. A resolução dos pais é confinada; exists/delete podem inspecionar/remover links finais externos ou quebrados sem seguir destinos.
- write substitui conteúdo existente; modo atômico usa temporário no mesmo diretório e rename, sem durabilidade fsync. copy não é atômico e aplica permissões da origem após copiar; falhas podem deixar destino parcial e janela de permissões.
- move tenta rename; o fallback de sobrescrita guarda o destino e tenta rollback. A limpeza pode falhar após concluir o movimento; rollback malsucedido pode deixar .omega-move-* para recuperação manual. Rename entre filesystems não vira copy/delete.
- files/find retornam caminhos relativos com barras normais, chaves sequenciais e ordem lexicográfica. iterate/findIterator retornam ordem de descoberta sem ordenação, com validação adiada até avançar. find recorre desde a raiz; padrões usam basename com * e ? apenas.
- Filtros executam na ordem fornecida antes do yield, após confinamento, tipo e basename. A veracidade controla aceitação; rejeição pula filtros posteriores. Exceções de callback e iteradores nativos propagam.
- A travessia inclui arquivos ocultos, omite links de arquivo externos/não resolvidos e não desce em links de diretório. É uma visão viva, não snapshot ou capacidade; mudanças concorrentes e TOCTOU permanecem possíveis.
- break não libera um generator que continua referenciado. Esgote, propague uma exceção interna ou libere a última referência; use try/finally no consumidor. deleteRecursive com force pode remover a própria raiz configurada.

```mermaid
flowchart LR
    A[Obter Generator] --> B[Avançar: validar e abrir]
    B --> C[Filtrar e produzir]
    C --> D[Consumidor interrompe]
    D --> E[Última referência liberada em finally]
    E --> F[Iteradores liberados]
```

## Quais práticas evitar ou adotar?

- Use raízes privadas e permissions:0600 em arquivos sensíveis; mantenha escritores hostis fora da raiz. Confinamento não é chroot nem fronteira atômica de autorização.
- Não converta o generator lazy em array quando quiser limitar memória de resultados. Escolha files/find se precisar de ordenação global.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

O estudo lazy encerrado tem 1134/3024 casos completos; a matriz integral não está aprovada. Em PHP 8.4 com 1M de arquivos planos e 100% de correspondências, files teve pico mediano 98725896 bytes contra 29056 de iterate (redução 99,9706%, razão 3397,78×). Primeiro resultado: medianas 13682,173 ms contra 0,523 ms. Medianas totais 14394,437/14061,814 ms têm faixas sobrepostas; não comprovam ganho na varredura completa. Ordem de descoberta difere da ordenada.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="filesystem"></a>
### `Omegaalfa\Utils\Filesystem\Filesystem`

[Código](Filesystem.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="filesystem-__construct"></a>`__construct(?string $root = null)` | `—` | Resolva root ou cwd e crie diretórios ausentes; mantenha a raiz canônica. | RuntimeException; nativo filesystem ValueError |
| <a id="filesystem-getroot"></a>`getRoot(): string` | `string` | Retorne raiz canônica absoluta, não caminho relativo. | — |
| <a id="filesystem-exists"></a>`exists(string $path): bool` | `bool` | Verifique entrada confinada; symlinks finais externos/quebrados contam como existentes sem seguir destinos. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-read"></a>`read(string $path): string` | `string` | Leia arquivo regular existente e legível dentro da raiz em uma string completa. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-write"></a>`write(string $path, string $contents, int $permissions = 0644, bool $atomic = true): void` | `void` | Substitua contents aplicando permissões 0000–0777; atomic=true usa temporário e rename. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-createdirectory"></a>`createDirectory(string $path, int $permissions = 0755, bool $recursive = true): void` | `void` | Crie com permissões e recursão fornecidas; valide confinamento de diretório existente. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-copy"></a>`copy(string $source, string $destination, bool $overwrite = false): void` | `void` | Copie arquivo interno, exigindo overwrite se destino existir; aplique depois as permissões da origem. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-move"></a>`move(string $source, string $destination, bool $overwrite = false): void` | `void` | Renomeie origem interna; overwrite suporta arquivos e pode usar backup/rollback; sem fallback de cópia entre filesystems. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-delete"></a>`delete(string $path): void` | `void` | Remova arquivo ou symlink final; ausência não altera nada; recuse diretório real. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-files"></a>`files(string $directory = '.', bool $recursive = false): array` | `array` | Colete caminhos relativos de arquivos de directory, com recursão opcional; retorne ordem SORT_STRING e chaves sequenciais. Tipos PHPDoc: `return: list<string>`. | InvalidArgumentException; RuntimeException; nativo iterator exceptions |
| <a id="filesystem-iterate"></a>`iterate(string $directory = '.', bool $recursive = false): Generator` | `Generator` | Produza caminhos relativos sem ordenação; validação é adiada e generator referenciado mantém iteradores. Tipos PHPDoc: `return: Generator<int, string>`. | adiado InvalidArgumentException/RuntimeException; nativo iterator exceptions |
| <a id="filesystem-find"></a>`find(string $pattern, array $filters = []): array` | `array` | Combine recursivamente padrão de basename e cada filtro callable(SplFileInfo); colete lista ordenada. Tipos PHPDoc: `$filters: array<array-key, mixed>; return: list<string>`. | InvalidArgumentException; RuntimeException; iterator/callback Throwable |
| <a id="filesystem-finditerator"></a>`findIterator(string $pattern, array $filters = []): Generator` | `Generator` | Percorra recursivamente desde a raiz, aplicando padrão e filtros antes de yield; sem ordenação global. Tipos PHPDoc: `$filters: array<array-key, mixed>; return: Generator<int, string>`. | adiado InvalidArgumentException/RuntimeException; iterator/callback Throwable |
| <a id="filesystem-deleterecursive"></a>`deleteRecursive(string $path, bool $force = false): bool` | `bool` | Remova arquivo/link ou diretório; force permite apagar não vazio; retorne false se ausente, true se removido. | InvalidArgumentException; RuntimeException; nativo iterator exceptions |
| <a id="filesystem-size"></a>`size(string $path): int` | `int` | Retorne filesize nativo de caminho existente confinado; tamanho de diretórios depende do SO. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-lastmodified"></a>`lastModified(string $path): int` | `int` | Retorne timestamp Unix de modificação em segundos de caminho existente confinado. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-permissions"></a>`permissions(string $path): int` | `int` | Retorne bits de permissões mascarados com 0777. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-changepermissions"></a>`changePermissions(string $path, int $permissions): void` | `void` | Aplique permissões 0000–0777 a caminho existente confinado. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-stream"></a>`stream(string $path, string $mode = 'rb'): Omegaalfa\Utils\Stream\Stream` | `Omegaalfa\Utils\Stream\Stream` | Abra Stream com propriedade; modos de escrita/atualização validam destino e podem criar diretórios pais. | InvalidArgumentException; RuntimeException; nativo stream erros |

## Como compor e verificar os contratos?

Módulos relacionados: [Stream](../Stream/README.pt-BR.md), [Json](../Json/README.pt-BR.md).

Contratos exercitados nos testes existentes: [FilesystemMoveTest.php](../../tests/Filesystem/FilesystemMoveTest.php), [FilesystemSecurityTest.php](../../tests/Filesystem/FilesystemSecurityTest.php), [FilesystemTest.php](../../tests/Filesystem/FilesystemTest.php), [FilesystemTraversalTest.php](../../tests/Filesystem/FilesystemTraversalTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
