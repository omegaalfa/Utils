[English](../../../src/Str/README.md) | [Português (Brasil)](Str.md)

# Texto e bytes

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    echo Str::slugify('Olá, São Paulo!'), PHP_EOL;
    echo Str::truncate('Olá mundo', 3), PHP_EOL;
    echo Str::mask('4111111111111111', '*', 6, 6), PHP_EOL;
    echo Str::maskUtf8('Olá mundo', '*', 0, 3), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

contains/startsWith/endsWith delegam a funções nativas. slugify() usa mapa latino determinístico, sem ext-intl; scripts não mapeados são removidos, não há transliteração Unicode completa. Divisor validado por tamanho de um byte e não alfanumérico ASCII (a mensagem menciona ASCII mas não há validação geral de codepoint). truncate() conta caracteres UTF-8 e acrescenta append após o limite, podendo excedê-lo. random() retorna comprimento exato em caracteres hexadecimais (não bytes aleatórios decodificados). mask() conta bytes; maskUtf8() conta caracteres e exige entrada UTF-8 válida.

## Quais falhas e limites devo tratar?

InvalidArgumentException para comprimento negativo ou máscara inválida; índices negativos são aceitos em mask()/maskUtf8(). RuntimeException se regex de slug falhar; Random\RandomException pode propagar. mbstring é requisito do pacote. Não use slug como sanitização, random de comprimento curto como segredo forte, ou máscara como remoção definitiva de dados sensíveis.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
