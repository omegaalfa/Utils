<p align="center"><img src="../../.github/assets/utils-banner.svg" alt="Omegaalfa Utils — modular PHP utilities" width="100%"></p>

# Filesystem

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.4-777BB4?logo=php&logoColor=white)](https://www.php.net/) [![License](https://img.shields.io/badge/license-MIT-22C55E.svg)](../../LICENSE)

> Camada root-scoped, segura e previsível sobre arquivos e diretórios nativos.

[← Portal](../../README.md)

## Introdução

Filesystem centraliza leitura, escrita, cópia, movimento, busca, streams, permissões e metadados. Todo caminho é relativo a uma raiz configurada.

Use-o para storage local de scripts, CLIs e micro-aplicações. Não o use para S3, FTP, mounts remotos não confiáveis ou remoção recursiva de diretórios.

## Recursos

- ✅ raiz isolada;
- ✅ bloqueio de caminhos absolutos, NUL e `..`;
- ✅ detecção de symlink que escapa da raiz (leitura e escrita);
- ✅ escrita atômica por padrão;
- ✅ overwrite explícito;
- ✅ listagem ordenada e recursiva;
- ✅ integração com `Stream`;
- ✅ tamanho, data e permissões;
- ❌ sem adapters remotos;
- ❌ sem delete recursivo.

## Instalação e início rápido

```bash
composer require omegaalfa/utils
```

```php
use Omegaalfa\Utils\Filesystem\Filesystem;

$filesystem = new Filesystem(__DIR__);

$filesystem->write('storage/log.txt', 'Conteúdo');
$filesystem->copy('arquivo.txt', 'backup/arquivo.txt');
$filesystem->delete('arquivo.txt');
```

PHP 8.4+, sem dependências adicionais.

## Conceitos

A raiz é resolvida com `realpath()` (inclusive quando é `/`). Entradas são normalizadas lexicalmente e destinos têm o diretório pai novamente validado depois da criação. Caminhos absolutos e segmentos `..` são rejeitados.

Symlinks que resolvem dentro da raiz são seguidos normalmente. Um destino que é symlink para fora da raiz — ou um symlink pendente que não pode ser resolvido — é rejeitado em qualquer operação de escrita (`write()`, `copy()`, `move()` e `stream()` de escrita), e `createDirectory()` recusa criar sob um componente de caminho que escape da raiz.

A escrita atômica cria um temporário no mesmo diretório, grava, aplica permissões e usa `rename()`. Isso reduz arquivos parcialmente escritos; a semântica final depende do filesystem.

`write()` cria ou substitui o arquivo deliberadamente. Em `copy()` e `move()`, a substituição exige `overwrite: true`. `copy()` preserva os bits de permissão da origem. O movimento preserva o destino em backup quando a plataforma não permite substituição atômica direta.

## Casos de uso

### Leitura e escrita

```php
$filesystem = new Filesystem('/var/lib/my-app');
$filesystem->write('cache/result.json', '{"ok":true}', permissions: 0640);

$json = $filesystem->read('cache/result.json');
```

### Busca

```php
$files = $filesystem->files('reports', recursive: true);

foreach ($files as $relativePath) {
    echo $relativePath . PHP_EOL;
}
```

### Stream incremental

```php
$stream = $filesystem->stream('imports/customers.csv');

foreach ($stream->csvRows() as $row) {
    // Uma linha por vez.
}

$stream->close();
```

### Movimento com overwrite explícito

```php
$filesystem->move(
    'staging/report.pdf',
    'reports/report.pdf',
    overwrite: true,
);
```

## API

| Método | Retorno | Observação |
|---|---|---|
| `__construct(?string $root = null)` | objeto | Usa cwd por padrão e cria raiz ausente. |
| `getRoot()` | `string` | Raiz canônica. |
| `exists(string $path)` | `bool` | Inclui links simbólicos. |
| `read(string $path)` | `string` | Exige arquivo legível dentro da raiz. |
| `write(string $path, string $contents, int $permissions = 0644, bool $atomic = true)` | `void` | Cria pais e cria ou substitui atomicamente por padrão. |
| `createDirectory(string $path, int $permissions = 0755, bool $recursive = true)` | `void` | Idempotente para diretório existente. |
| `copy(string $source, string $destination, bool $overwrite = false)` | `void` | Não sobrescreve implicitamente. |
| `move(...)` | `void` | Overwrite tenta substituição atômica e usa backup com rollback como fallback. |
| `delete(string $path)` | `void` | Arquivo/link; recusa diretórios. Ausência é idempotente. |
| `files(string $directory = '.', bool $recursive = false)` | `list<string>` | Caminhos relativos ordenados. |
| `find(string $pattern, array $filters = [])` | `list<string>` | Busca recursiva por basename com curingas `*`/`?` e filtros `callable(SplFileInfo): bool`. |
| `deleteRecursive(string $path, bool $force = false)` | `bool` | Arquivo/link: remove sempre (link não é seguido). Diretório: exige `force: true` se não estiver vazio. Retorna `false` quando nada existia. |
| `size()`, `lastModified()`, `permissions()` | `int` | Metadados nativos. |
| `changePermissions(string $path, int $permissions)` | `void` | Intervalo 0000–0777. |
| `stream(string $path, string $mode = 'rb')` | `Stream` | Reutiliza o módulo Stream. |

## Fluxo

```mermaid
flowchart LR
 A[Caminho relativo] --> B[Normalizar]
 B --> C{Absoluto, NUL ou ..?}
 C -->|sim| X[InvalidArgumentException]
 C -->|não| D[Combinar com raiz]
 D --> E[Validar realpath/pai]
 E --> F[Executar operação nativa]
```

## Comparações e performance

A API nativa tem overhead mínimo, mas espalha tratamento de `false`, paths e permissões. Flysystem oferece adapters remotos e plugins, com escopo maior. Este módulo é local e root-scoped.

Não há benchmark publicado. Leitura completa aloca conforme o arquivo; `stream()` é indicado para grandes volumes. Atomic write faz uma gravação e um rename adicionais em troca de segurança.

## Boas práticas

- configure raiz dedicada;
- nunca derive a raiz diretamente do usuário;
- use streams para arquivos grandes;
- mantenha overwrite explícito;
- trate exceptions de I/O;
- não suponha que permissões Unix tenham igual efeito no Windows;
- não use como sandbox contra um processo hostil com acesso ao filesystem.

## FAQ e troubleshooting

**Posso usar caminho absoluto?** Não.

**Delete remove diretórios?** Não, por segurança.

**Por que symlink externo falha?** Para preservar a raiz.

| Erro | Ação |
|---|---|
| `Parent directory traversal is not allowed` | Remova `..`. |
| `Path does not exist inside filesystem root` | Corrija caminho ou symlink. |
| `Destination escapes filesystem root` | O destino (ou seu symlink) aponta fora da raiz; corrija o caminho. |
| `Destination is an unresolvable symbolic link` | Remova o symlink pendente ou aponte-o para um alvo existente. |
| `Directory escapes filesystem root` | Não crie diretórios sob symlinks que saiam da raiz. |
| `Destination already exists` | Decida e passe `overwrite: true`. |
| `Unable to atomically replace` | Verifique permissões e semântica do mount. |

## Oportunidades de melhoria

Adapters remotos devem ser outro pacote. Benchmarks por filesystem ainda são necessários.

## Contribuição e licença

Execute `composer check`; cubra traversal, symlinks e falhas. Licença [MIT](../../LICENSE).
