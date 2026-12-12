[English](../../../src/ScriptRunner/README.md) | [Português (Brasil)](ScriptRunner.md)

# Scripts PHP confiáveis

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\ScriptFinder;
use Omegaalfa\Utils\ScriptRunner\ScriptExecutor;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/utils-script-' . bin2hex(random_bytes(8));
    mkdir($directory, 0700);
    file_put_contents($directory . '/example.php', '<?php echo "ok";');
    try {
        $finder = new ScriptFinder([$directory]);
        $scripts = $finder->entries($directory)['scripts'];
        $executor = new ScriptExecutor($finder->allowedDirectories());
        $result = $executor->execute($scripts[0]);
        echo $result->stdout, PHP_EOL;
    } finally {
        unlink($directory . '/example.php');
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

ScriptFinder canoniciza raízes legíveis, ignora ocultos e symlinks na descoberta e ordena naturalmente. Script registra device/inode; execute() revalida identidade, extensão PHP e raiz permitida antes de proc_open sem shell. ScriptExecutionResult expõe script/stdout/stderr/exitCode readonly. ScriptRunner oferece menu; run() captura Throwable no fluxo e escreve erro no Terminal, sem retorno de exit code. Terminal/TerminalMenu são públicas e aceitam resources; EOF equivale a sair.

## Quais falhas e limites devo tratar?

InvalidArgumentException para raízes/binário/script inválidos; RuntimeException para validação/I/O; erros nativos podem propagar. Não é sandbox: script herda permissões/ambiente, sem timeout, limite de saída ou kill de descendentes. Identidade inode/device não impede edição in-place nem remove TOCTOU. Execute somente scripts confiáveis em raízes privadas.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Privacidade das mensagens e limites de recursos

Mensagens de erro do ScriptExecutor omitem caminhos do executável, script e
raízes configuradas. Ele não recebe argumentos arbitrários da aplicação: o
comando consiste no binário PHP e no caminho do script. Resultados (incluindo
metadados do script e stdout/stderr) permanecem sem redação. Traces, diagnósticos
do filho e erros de outros componentes ainda podem expor caminhos de entrada;
não os registre como se fossem dados sanitizados.

Não há timeout de execução ou limite de saída. Temporários podem esgotar disco,
e a captura final pode esgotar memória PHP. Descendentes não são encerrados em
grupo. Execute somente cargas confiáveis e limitadas.
