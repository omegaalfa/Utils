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

dump()/ss() imprimem e continuam; dd() termina com exit(1), retorno never. Nenhum argumento significa nenhuma saída. HTML é usado fora de CLI; var_dump() não é um renderizador seguro para dados não confiáveis. OMEGA_DEBUG_COLORS=1 força ANSI em CLI, NO_COLOR tem precedência. Helpers globais opt-in dump_debug(), ss(), dd() ficam em helpers/debug.php.

## Quais falhas e limites devo tratar?

Pode expor segredos, estrutura de objetos e conteúdo não escapado. Use apenas em desenvolvimento e nunca despeje entrada não confiável em respostas HTML.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
