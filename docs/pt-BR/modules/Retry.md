[English](../../../src/Retry/README.md) | [Português (Brasil)](Retry.md)

# Tentativas com backoff

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $count = 0;
    $value = Retry::attempt(operation: static function () use (&$count): string {
        if (++$count < 2) {
            throw new RuntimeException('Falha transitória de exemplo.');
        }
        return 'ok';
    }, attempts: 3, retryOn: [RuntimeException::class]);
    echo $value, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

attempts inclui a primeira execução; delayMilliseconds inicial 0, multiplier finito >=1, jitter opcional entre 0 e delay, maxDelayMilliseconds >= delay inicial e não negativo. retryOn não pode ser vazio e exige classes Throwable; shouldRetry/onFailure recebem tentativa 1-based. Exceção final original é relançada. onFailure recebe willRetry calculado antes de chamá-lo. Sleeper injetado recebe milissegundos; nativo usa usleep e rejeita conversão que exceda PHP_INT_MAX. Delay zero não chama sleeper. O teto limita cada intervalo, não toda a duração.

## Quais falhas e limites devo tratar?

InvalidArgumentException para configuração/overflow nativo. Exceções de operação, filtros, hooks e sleeper propagam; falha em hook pode substituir a falha original. Não há cancelamento ou timeout da operação: configure internamente. Só repita ações idempotentes ou com chave de idempotência.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Quais falhas são repetidas?

O padrão permanece `retryOn: [\Throwable::class]`, incluindo Error e TypeError.
Use `retryOn: [\Exception::class]` para repetir exceções e propagar subclasses
de Error após uma chamada. Isso restringe a elegibilidade; tentativas, hooks,
atrasos e a exceção original seguem o contrato existente. Repita apenas operações
seguras para repetição; Error pode indicar uma falha de programação que novas
tentativas não resolvem.
