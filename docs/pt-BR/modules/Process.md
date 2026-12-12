[English](../../../src/Process/README.md) | [Português (Brasil)](Process.md)

# Processos sem shell

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;

require getcwd() . '/vendor/autoload.php';

try {
    $result = Process::run([PHP_BINARY, '-r', 'echo "ok";'], timeoutSeconds: 5.0, maxOutputBytes: 4096);
    if (!$result->successful()) {
        throw new RuntimeException($result->stderr());
    }
    echo $result->stdout(), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

run() recebe lista argv não vazia; nenhum argumento pode ser vazio ou conter NUL. Não interpreta shell, fecha stdin e captura stdout/stderr em temporários separados; retorna ProcessResult com command, stdout, stderr, exitCode, successful()/ok(). Timeout padrão 60s: valor positivo finito ou null para aguardar indefinidamente. maxOutputBytes positivo é limite por stream verificado por polling, não quota rígida de disco; pode haver overshoot entre checks. Captura final materializa as duas saídas em memória. Poll de 10 ms; benchmark trivial incluindo startup PHP ficou perto de 20,6 ms.

## Quais falhas e limites devo tratar?

InvalidArgumentException para parâmetros inválidos; ProcessTimedOutException (subclasse de RuntimeException) para timeout; RuntimeException para I/O e limite de saída. proc_open/proc_terminate e diretório temporário gravável precisam estar disponíveis. Não é sandbox; proteja executável/argv e ambiente. Encerrar o processo não garante encerrar descendentes; sem captura incremental ou stdin customizado.

<a id="api"></a>

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Dados sensíveis e limites operacionais

Mensagens de exceção geradas pela biblioteca omitem argumentos e caminhos de
executáveis, inclusive nas falhas de inicialização, timeout e limite de saída.
Os tipos de exceção são preservados. Isso não remove dados de traces, listagens
de processos do SO, diagnósticos do processo filho ou resultados retornados.
Evite registrar exceções completas ou resultados com credenciais.
`ProcessResult::command()`, stdout e stderr preservam seu conteúdo original,
inclusive em saídas com código diferente de zero.

A captura de saída é ilimitada por padrão (`maxOutputBytes: null`). Temporários
consomem disco durante a execução; ambas as saídas são materializadas em memória
ao terminar. O limite por stream é verificado por polling e pode ser excedido.
O encerramento por timeout/limite de saída visa o filho direto, não um grupo de
processos; descendentes podem sobreviver. Não é quota do SO nem sandbox.
