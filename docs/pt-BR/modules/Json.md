[English](../../../src/Json/README.md) | [Português (Brasil)](Json.md)

# JSON com contratos nativos

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $raw = '{"name":"Ada"}';
    try {
        $data = Json::decode($raw);
        echo Json::encode($data, JSON_UNESCAPED_UNICODE), PHP_EOL;
    } catch (JsonException $error) {
        fwrite(STDERR, 'JSON inválido: ' . $error->getMessage() . PHP_EOL);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

<a id="validar-entrada-antes-de-decodificar"></a>

## Quais contratos devo preservar?

decode() valida e decodifica numa única passagem; retorna arrays por padrão ou objetos com associative:false. Raiz escalar e null são JSON válidos. encode() combina flags com JSON_THROW_ON_ERROR; JSON_PARTIAL_OUTPUT_ON_ERROR prevalece e pode retornar saída parcial (por exemplo NAN vira 0). Profundidade fixa 512. isValid() usa json_validate() sem materializar o resultado; use para validação isolada, não antes de decode() quando precisa do dado.

## Quais falhas e limites devo tratar?

JsonException para encode/decode inválidos no modo padrão; opções parciais seguem a precedência nativa. UTF-8, recursos, recursão e limites de profundidade seguem PHP. O helper não aplica schema, limites de payload ou validação de domínio.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
