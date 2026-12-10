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
