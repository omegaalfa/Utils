[English](../../../src/Clock/README.md) | [Português (Brasil)](Clock.md)

# Relógios injetáveis

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Clock\OffsetClock;

require getcwd() . '/vendor/autoload.php';

try {
    $base = new FrozenClock(new DateTimeImmutable('2026-08-01 10:00:00 UTC'));
    $clock = new OffsetClock($base, new DateInterval('PT30M'));
    echo $clock->now()->format(DATE_ATOM), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Clock::now() retorna DateTimeImmutable. SystemClock cria o instante atual de relógio de parede; FrozenClock preserva a mesma instância imutável; OffsetClock copia DateInterval defensivamente e aplica add() ao relógio injetado. Composição de offsets é permitida. Não é relógio monotônico nem sleeper; para duração use hrtime().

## Quais falhas e limites devo tratar?

Erros nativos de DateTime/DateInterval propagam; não há wrapping próprio.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
