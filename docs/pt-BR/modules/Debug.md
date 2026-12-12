[English](../../../src/Debug/README.md) | [Português (Brasil)](Debug.md)

# Inspeção de valores

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Debug\Debug;

require getcwd() . '/vendor/autoload.php';

try {
    Debug::dump(['name' => 'Ada', 'active' => true]);
    Debug::ss('Execução continua.');
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

dump()/ss() imprimem e continuam; dd() termina com exit(1), retorno never. Nenhum argumento significa nenhuma saída. Quando PHP_SAPI não é cli, os valores são capturados e escapados para HTML com ENT_QUOTES | ENT_SUBSTITUTE e UTF-8. Bytes UTF-8 inválidos são substituídos. O buffer interno é limpo em finally, inclusive se o dump lançar exceção; buffers externos permanecem ativos. CLI/texto preserva o comportamento nativo de var_dump(). OMEGA_DEBUG_COLORS=1 força ANSI em CLI, NO_COLOR tem precedência. Helpers globais opt-in dump_debug(), ss(), dd() ficam em helpers/debug.php.

## Quais falhas e limites devo tratar?

O escape impede a interpretação de markup injetado, mas não remove segredos ou detalhes internos de objetos. Use apenas em desenvolvimento. Capturar dumps HTML consome memória proporcional à saída. Callbacks __debugInfo() podem ter efeitos colaterais ou falhar; erros fatais do motor não são exceções recuperáveis.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
