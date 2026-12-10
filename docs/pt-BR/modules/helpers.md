[English](../../../helpers/README.md) | [Português (Brasil)](helpers.md)

# Como usar os helpers globais?

Helpers são opt-in: Composer registra apenas PSR-4. Salve o exemplo como
example.php na raiz com vendor/ e execute `php example.php` nessa raiz.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    $packageRoot = dirname((new ReflectionClass(Str::class))->getFileName(), 3);
    require_once $packageRoot . '/helpers/functions.php';
    echo slugify('Olá, São Paulo!'), PHP_EOL;
    echo arrayToJson(['name' => 'Ada'], throw: true), PHP_EOL;
    var_export(jsonToArray('{"active":true}', throw: true));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

Em aplicação instalada, também é possível usar diretamente
`vendor/omegaalfa/utils/helpers/functions.php`; Debug global está em
`vendor/omegaalfa/utils/helpers/debug.php`. Cada função é definida apenas se
seu nome ainda não existir: colisões globais podem manter outra implementação.

## Quais contratos e falhas existem?

- slugify() delega a Str::slugify(); removerAcentos() usa mapa latino limitado e
  remove símbolos fora de ASCII/números/espaço. Não há transliteração Unicode completa.
- normalizarEspacos() colapsa whitespace Unicode; UTF-8 inválido recebe apenas trim.
- filter_validate_int/float/email retornam null se inválidos; filtros não
  sanitizam valores. Email recebe trim. FILTER_VALIDATE_INT não compartilha a
  normalização de zeros à esquerda de EnvLoader::getInt().
- filter_validate_sql() aceita identificador ASCII simples; não torna SQL seguro.
  Use allowlist de identificadores e prepared statements para valores.
- arrayToJson() retorna null em falha; throw:true propaga JsonException.
- jsonToArray() exige objeto/array na raiz, retorna null para erro ou escalar;
  throw:true propaga JsonException/UnexpectedValueException. Não valide antes
  de decodificar se precisa do dado.
- timestamp() usa America/Sao_Paulo por padrão, formato Y-m-d H:i:s, sem mudar
  timezone global; timezone inválida gera exceção nativa de DateTimeZone.
- dump_debug()/ss() imprimem; dd() termina com exit(1). Não use Debug com
  segredos ou entrada não confiável em respostas HTML.

Assinaturas exatas dos 13 helpers e tipos estão na
[referência de API](../API_REFERENCE.md). Requisitos no
[README principal](../../../README.md); [limites operacionais](../OPERATIONS.md).
