[English](../../../src/LazyObject/README.md) | [Português (Brasil)](LazyObject.md)

# Objetos lazy nativos

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\LazyObject\LazyObject;

require getcwd() . '/vendor/autoload.php';

try {
    class ExampleService
    {
        public function __construct(public string $name) {}
    }
    $service = LazyObject::ghost(ExampleService::class, static function (ExampleService $ghost): void {
        $ghost->__construct('ready');
    });
    echo $service->name, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

proxy() cria proxy com Closure(T):object; ghost() inicializa in-place com Closure(T):void. Recebem class-string ou objeto e opções nativas de ReflectionClass. Cache de reflection valida apenas estrutura; engine valida compatibilidade/factory/opções a cada criação. Interfaces, traits, enums e classes abstratas são rejeitadas. Objetos internos e casos de herança seguem restrições nativas de lazy objects do PHP 8.4+.

## Quais falhas e limites devo tratar?

InvalidArgumentException para classe inválida/estrutura rejeitada; Error/ReflectionException nativos para incompatibilidade e opções. Exceções do inicializador propagam no primeiro uso que inicializa; não necessariamente na criação.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
