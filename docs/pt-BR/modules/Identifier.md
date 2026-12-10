[English](../../../src/Identifier/README.md) | [Português (Brasil)](Identifier.md)

# UUID v7 e ULID

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Identifier\Uuid;
use Omegaalfa\Utils\Identifier\Ulid;

require getcwd() . '/vendor/autoload.php';

try {
    $uuid = Uuid::v7(1700000000000);
    $ulid = Ulid::generate(1700000000000);
    echo $uuid, PHP_EOL, $ulid, PHP_EOL;
    var_export([Uuid::timestamp($uuid), Ulid::timestamp($ulid)]);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Timestamp opcional em milissegundos entre 0 e 2^48−1; padrão usa relógio de parede. Uuid::isValid() aceita versões 1–8 e variante RFC; timestamp() exige v7. ULID é canônico uppercase Crockford, 26 caracteres; lowercase, ambiguidades e overflow são rejeitados. Aleatoriedade via random_bytes(); não há contador monotônico para IDs no mesmo milissegundo. IDs expõem tempo aproximado e não substituem autorização.

## Quais falhas e limites devo tratar?

InvalidArgumentException para timestamp/identificador inválido; Random\RandomException pode propagar. Geração temporal pressupõe build com inteiros de 64 bits para toda a faixa.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
