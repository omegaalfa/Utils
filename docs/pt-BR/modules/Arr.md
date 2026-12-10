[English](../../../src/Arr/README.md) | [Português (Brasil)](Arr.md)

# Arrays com caminhos em ponto

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;

require getcwd() . '/vendor/autoload.php';

try {
    $data = ['user' => ['name' => 'Ada', 'active' => null]];
    echo Arr::get($data, 'user.name'), PHP_EOL;
    var_export(Arr::has($data, 'user.active'));
    $next = Arr::set($data, 'user.age', 36);
    var_export(Arr::forget($next, 'user.active'));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

get()/has() aceitam array na raiz; níveis internos também podem ser ArrayAccess ou objetos com propriedades públicas. null existente difere de chave ausente. pluck() preserva chaves; set()/forget() retornam arrays novos e substituem intermediários escalares quando necessário. Caminhos vazios, com NUL ou segmentos vazios são inválidos. groupBy() exige chave string ou int no resultado (inclusive quando produzida por callback); string/int são caminhos, callbacks devem ser callables não-string. dot()/undot() não garantem round-trip para chaves que já contêm pontos.

## Quais falhas e limites devo tratar?

InvalidArgumentException para caminhos e agrupamentos inválidos. Erros de callbacks/ArrayAccess propagam.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
