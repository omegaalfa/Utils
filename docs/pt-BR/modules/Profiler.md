[English](../../../src/Profiler/README.md) | [Português (Brasil)](Profiler.md)

# Medições de duração e memória

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Profiler\Profiler;

require getcwd() . '/vendor/autoload.php';

try {
    $profiler = new Profiler();
    $result = $profiler->measure('serialize', static fn (): string => json_encode(['name' => 'Ada'], JSON_THROW_ON_ERROR));
    $entry = $profiler->get('serialize');
    echo $result, PHP_EOL;
    printf("Chamadas: %d; total: %.3f ms\n", $entry?->calls ?? 0, $entry?->totalDurationMilliseconds() ?? 0.0);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

start()/stop() medem hrtime e memory_get_usage(), agregando snapshots Measurement/ProfileEntry. measure() retorna resultado do callback e encerra em finally. Nomes não podem ser vazios nem iniciar duas medições ativas com o mesmo nome. all()/get() retornam snapshots de concluídas; slowest() ordena por tempo total, limite positivo; reset() limpa todo o estado. Delta de memória pode ser negativo e não é pico/RSS; não inclui automaticamente memória de subprocessos.

## Quais falhas e limites devo tratar?

InvalidArgumentException para nome/limite inválido; LogicException para lifecycle inválido. Exceções do callback propagam; nomes estáveis evitam crescimento de cardinalidade e memória em processos longos.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
