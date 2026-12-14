[English](../../../src/Filesystem/README.md) | [Português (Brasil)](Filesystem.md)

# Arquivos sob uma raiz

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;

require getcwd() . '/vendor/autoload.php';

try {
    $root = sys_get_temp_dir() . '/utils-doc-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($root);
    try {
        $fs->write('reports/example.txt', 'Ada');
        echo $fs->read('reports/example.txt'), PHP_EOL;
        var_export($fs->find('*.txt'));
    } finally {
        $fs->deleteRecursive('reports', force: true);
        rmdir($root);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Raiz canônica, cwd por padrão; cria diretórios ausentes. Rejeita NUL, traversal .. e destinos resolvidos fora da raiz. write() substitui deliberadamente, por padrão com temporário e rename no mesmo diretório. copy()/move() exigem overwrite:true para destino existente. move() tenta rename e depois backup/rollback; falhas podem deixar backup e exigem inspeção operacional. files()/find() retornam caminhos relativos ordenados, find() usa basename e filtros callables. delete() recusa diretórios; deleteRecursive() não segue symlinks e exige force para diretório não vazio.

## Quais falhas e limites devo tratar?

InvalidArgumentException para caminhos/permissões/padrões/filtros inválidos; RuntimeException para confinamento ou I/O falho. Guards de caminho não são sandbox contra escritores hostis concorrentes (TOCTOU). Use raiz privada; atomicidade/durabilidade dependem do filesystem, sem promessa de fsync, transação ou comportamento igual em rede.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Symlinks e confinamento

Componentes intermediários devem resolver dentro do root configurado. `exists()`,
`delete()` e `deleteRecursive()` rejeitam symlinks intermediários externos ou
quebrados, mesmo quando a entrada final não existe. Caminhos comuns ausentes
no root mantêm false/no-op. Symlinks finais (inclusive externos, encadeados e
quebrados) continuam consultáveis com `exists()` e removíveis pelas APIs de
exclusão sem seguir seus destinos. A exclusão recursiva não segue links internos
à árvore removida.

Leituras, metadados, origens de copy/move e destinos de escrita devem resolver
dentro do root. Cadeias internas e destinos novos sob diretórios internos
continuam suportados. `createDirectory()` também valida diretórios já existentes.
`files()` e `find()` omitem links para arquivos externos ou quebrados; `find()`
valida antes de chamar filtros. Symlinks de diretório não são percorridos
recursivamente. O root é canonicizado no construtor e define o limite confiável.
Isso não é sandbox: substituições concorrentes entre validação e I/O continuam
sendo risco de TOCTOU. Use diretórios com escritores confiáveis.

## Permissões de cópia e falhas de movimentação

`copy()` preserva bits de permissão da origem com máscara 0777, inclusive ao
sobrescrever por um symlink interno. Não preserva proprietário, ACLs ou bits
especiais. Copy e chmod são passos separados; falhas podem deixar dados copiados
ou parciais, sem garantia contra exposição temporária por permissões. A operação
não é substituição atômica nem transação durável.

`move()` tenta rename nativo primeiro. A atomicidade depende do SO/filesystem;
entre filesystems, não há promessa de atomicidade. No fallback de sobrescrita,
o destino é movido para backup `.omega-move-*` antes de mover a origem. Falha
nesse movimento tenta restaurar o backup. Se o rollback também falhar, o backup
permanece para recuperação manual e o destino pode estar ausente. Falha ao
limpar o backup lança exceção após instalar o novo destino. Assim, exceção não
significa ausência de alterações: inspecione origem, destino e backups. Não há
fsync nem protocolo de recuperação após crash. Symlinks de origem continuam
resolvendo para seu alvo interno, preservando o comportamento de copy/move.

## Travessia incremental

`iterate(string $directory = '.', bool $recursive = false): Generator` e
`findIterator(string $pattern, array $filters = []): Generator` produzem strings
com chaves inteiras sequenciais. Caminhos continuam relativos ao root e usam
barras normais. A ordem de descoberta não é garantida. `findIterator()` busca
recursivamente a partir do root, compara basenames com as regras existentes de
`*`/`?` e executa filtros na ordem recebida, preservando a avaliação de truthiness.

`files()` e `find()` continuam retornando listas completas ordenadas por
SORT_STRING. Ambas coletam a travessia compartilhada. Validação e exceções
continuam ocorrendo antes do retorno. Os métodos lazy adiam validação, abertura
de diretórios e execução dos filtros até o avanço da iteração; erros podem
ocorrer após valores já produzidos. Cada chamada cria um generator de passagem
única. Não há snapshot do diretório.

```php
$filesystem = new \Omegaalfa\Utils\Filesystem\Filesystem();
foreach ($filesystem->iterate('.', recursive: true) as $path) {
    echo $path, PHP_EOL;
}

$matches = $filesystem->findIterator('*.log', [
    static fn (\SplFileInfo $file): bool => $file->getSize() > 0,
]);
try {
    foreach ($matches as $path) {
        echo $path, PHP_EOL;
        break;
    }
} finally {
    unset($matches);
}
```

O exemplo pressupõe o autoload Composer carregado. Inclua a iteração e o
processamento do consumidor no try/finally. Um generator referenciado mantém
iteradores de diretório abertos após break; o finally interno não executa
somente porque o consumidor interrompeu o foreach. Esgotamento, exceção interna
ou liberação da última referência liberam o estado da travessia. `unset()` não
libera referências mantidas em outros lugares. A recursão pode manter handles
em vários níveis. Não há promessa de fechamento imediato enquanto um generator
suspenso continua referenciado.

Os métodos lazy não criam array de resultados nem ordenação global. A memória
ainda inclui profundidade, caminhos atuais, caches de metadados e estado do
consumidor; coletar resultados em array recupera os custos de materialização.
As medições, cobertura dos cenários e limitações de ordenação/cache estão no
[sumário de benchmarks](../benchmarks/results/SUMMARY.md#travessia-lazy-de-filesystem).
A coleta foi encerrada antes da matriz integral; ela não está aprovada integralmente.

Validações de confinamento/tipo ocorrem antes dos filtros e do yield. Diretórios
são validados antes da descida recursiva; symlinks de diretório não são seguidos.
Links externos/quebrados são omitidos; aliases de arquivos internos permanecem
visíveis. SKIP_DOTS remove `.` e `..`, não arquivos ocultos. Exceções de
permissões/iteradores são propagadas; subárvores inacessíveis não são ignoradas
silenciosamente. Caminhos pendentes são verificados durante a travessia, mas
mudanças concorrentes ainda podem competir com validações (TOCTOU), remover
arquivos ou alterar os resultados. Um caminho não garante acesso futuro: valide
novamente ao abrir e use roots com escritores confiáveis.
