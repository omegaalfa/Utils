[English](../../../src/Cli/README.md) | [Português (Brasil)](Cli.md)

# Comandos e saída CLI

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Application;
use Omegaalfa\Utils\Cli\Input;
use Omegaalfa\Utils\Cli\Output;

require getcwd() . '/vendor/autoload.php';

try {
    $app = new Application('Example', '1.0.0');
    $app->command('greet', 'Mostra uma saudação', static function (Input $input, Output $output): int {
        $output->writeln('Olá, ' . $input->argument(0, 'mundo'));
        return 0;
    });
    $exitCode = $app->run(['console', 'greet', 'Ada']);
    if ($exitCode !== 0) {
        throw new RuntimeException('Comando falhou.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Application, Input, Output e ProgressBar são APIs distintas. Input aceita argumentos, --name=value, --flag, -abc, -n=value e -- para encerrar opções; não consome o próximo token como valor. run() recebe argv incluindo o nome do programa e retorna exit code; handlers retornam int. Exceções do handler são mostradas em stderr e convertidas em exit code 1; falhas fora desse trecho podem propagar. Output usa streams injetáveis e cores por preferência explícita ou detecção TTY. tabelas usam mb_strwidth(). ProgressBar exige max/width positivos e step não negativo.

## Quais falhas e limites devo tratar?

InvalidArgumentException para comando duplicado/inválido, streams, cores ou tabela incompatível. RuntimeException para escrita falha. Ambiente CLI requer STDIN/STDOUT/STDERR ou resources explícitos.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
