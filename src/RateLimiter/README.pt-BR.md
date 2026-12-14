# RateLimiter — Limites de tentativas por janela deslizante em arquivos

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="RateLimiter: Limites de tentativas por janela deslizante em arquivos" width="100%">

Aplique limites por chave entre processos locais cooperativos. Armazene timestamps recentes sob lock exclusivo antes de permitir trabalho.

## Quais problemas resolve?

- Decisões locais atômicas de admissão.
- Janelas deslizantes e consultas personalizadas somente leitura.

Limite tentativas locais de login/jobs entre workers PHP cooperativos. Derive chaves controladas de identidades confiáveis, não de entrada arbitrária ilimitada.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Armazenamento privado confiável e gravável, flock e JSON nativos. Um arquivo JSON nomeado por SHA-256 por chave; não é serviço distribuído.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar RateLimiter?

Permita uma operação local

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-rate-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 2, decaySeconds: 60);
    try {
        $key = 'synthetic-account:42';
        $allowed = $limiter->attempt($key, static function (): void { echo 'Allowed.', PHP_EOL; });
        if (!$allowed || $limiter->remaining($key) !== 1) { throw new LogicException('Unexpected budget.'); }
    } finally {
        foreach (glob($directory . '/*.json') ?: [] as $file) { unlink($file); }
        rmdir($directory); // Demo storage only; no other workers use it.
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como observe, consuma e reinicie sem consulta seguida de ação?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-budget-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 1, decaySeconds: 60);
    try {
        if ($limiter->remaining('new') !== 1 || (glob($directory . '/*') ?: []) !== []) {
            throw new LogicException('An absent-key read created storage.');
        }
        $limiter->attempt('new');
        if ($limiter->attempt('new') || !$limiter->tooManyAttempts('new', 1, 60)) {
            throw new LogicException('Expected a full budget.');
        }
        $limiter->reset('new');
        echo $limiter->remaining('new'), PHP_EOL;
    } finally {
        foreach (glob($directory . '/*.json') ?: [] as $file) { unlink($file); }
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Por que um callback com falha ainda consome a tentativa?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-rate-error-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 1);
    try {
        try {
            $limiter->attempt('job', static function (): void { throw new RuntimeException('Synthetic job failure.'); });
        } catch (RuntimeException $expected) {
            if ($limiter->remaining('job') !== 0) { throw new LogicException('Budget was incorrectly refunded.'); }
        }
        var_export($limiter->attempt('job'));
    } finally {
        foreach (glob($directory . '/*.json') ?: [] as $file) { unlink($file); }
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- attempt registra a tentativa permitida antes de executar o callback fora do lock. Rejeição não consome tentativa nem executa callback; falha no callback não devolve a tentativa.
- tooManyAttempts é somente leitura e não poda nem cria armazenamento. remaining/reset não criam arquivos ausentes, mas reescrevem existentes sob lock exclusivo. reset grava [] sem remover o arquivo.
- JSON inválido gera RuntimeException com JsonException anterior. JSON válido não array é tratado como log vazio; entradas não numéricas são ignoradas. Leituras com janela personalizada não recuperam timestamps já podados por mutações.
- A janela usa timestamps microtime de relógio civil estritamente mais recentes que o corte. Mudanças no relógio afetam o resultado. Arquivos não são coletados automaticamente e operações materializam o log de cada chave.

```mermaid
sequenceDiagram
    participant W as Worker
    participant F as Arquivo da chave
    W->>F: LOCK_EX, ler e podar
    W->>F: Decidir e gravar timestamps
    W->>F: Liberar lock e fechar
    W->>W: Executar callback se permitido
    Note over W,F: Falha do callback não devolve tentativa
```

## Quais práticas evitar ou adotar?

- Não use consultar-e-depois-tentar para admissão: use attempt para decisão atômica. Mantenha callbacks idempotentes quando necessário.
- Proteja o armazenamento de escritores hostis e substituição por symlinks; não remova arquivos de chaves ativos nem prometa atomicidade entre hosts.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

Throughput histórico PHP 8.4 com chave compartilhada caiu de 12752 para 3735 tentativas/s entre 1 e 4 workers; chaves separadas subiram de 12897 para 52260. A lista compartilhada também cresceu de 200 para 800 registros, combinando contenção e crescimento do log. Consultas somente leitura com tamanho fixo escalaram de outra forma.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="fileratelimiter"></a>
### `Omegaalfa\Utils\RateLimiter\FileRateLimiter`

[Código](FileRateLimiter.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="fileratelimiter-__construct"></a>`__construct(string $directory, int $maxAttempts = 60, int $decaySeconds = 60)` | `—` | Crie/resolva armazenamento e exija maxAttempts/decaySeconds positivos; padrões 60/60. | InvalidArgumentException; RuntimeException |
| <a id="fileratelimiter-attempt"></a>`attempt(string $key, ?callable $callback = null): bool` | `bool` | Registre tentativa permitida atomicamente e invoque callback opcional fora do lock; rejeitadas retornam false. Tipos PHPDoc: `$callback: null\|callable(): void`. | InvalidArgumentException; RuntimeException; callback Throwable |
| <a id="fileratelimiter-toomanyattempts"></a>`tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool` | `bool` | Leia com limites personalizados positivos sem gravar, podar ou criar arquivo. | InvalidArgumentException; RuntimeException |
| <a id="fileratelimiter-remaining"></a>`remaining(string $key): int` | `int` | Retorne saldo configurado; chave ausente não cria arquivo, existente é podada/reescrita. | InvalidArgumentException; RuntimeException |
| <a id="fileratelimiter-reset"></a>`reset(string $key): void` | `void` | Valide/leia log existente e grave []; chave ausente não altera nada; nunca remova o inode. | InvalidArgumentException; RuntimeException |

## Como compor e verificar os contratos?

Módulos relacionados: [Lock](../Lock/README.pt-BR.md), [Hasher](../Hasher/README.pt-BR.md).

Contratos exercitados nos testes existentes: [FileRateLimiterTest.php](../../tests/RateLimiter/FileRateLimiterTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
