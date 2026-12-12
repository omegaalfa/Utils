[English](../../../src/RateLimiter/README.md) | [Português (Brasil)](RateLimiter.md)

# Janela deslizante por arquivo

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/utils-rate-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 2, decaySeconds: 60);
    try {
        var_export($limiter->attempt('example'));
        var_export($limiter->tooManyAttempts('example', 2, 60));
        echo ' Disponíveis: ', $limiter->remaining('example'), PHP_EOL;
    } finally {
        unlink($directory . '/' . hash('sha256', 'example') . '.json');
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Um arquivo SHA-256.json por chave, com timestamps microtime(true). attempt() poda, consome se permitido e persiste sob LOCK_EX; rejeição não consome. Callback roda após liberar o lock; sua falha não desfaz o consumo e não fica serializada. tooManyAttempts() exige limites explícitos, usa LOCK_SH quando existe arquivo e não cria/poda/regrava estado. Para chave ausente, remaining() retorna a cota total e reset() não faz nada; nenhum cria arquivo. Para arquivos existentes, remaining() mantém escrita/poda sob lock exclusivo; reset() valida JSON e grava lista vazia, sem remover arquivo nem substituir o inode. Use janelas coerentes na mesma chave: attempt() descarta hits segundo a janela da instância.

## Quais falhas e limites devo tratar?

InvalidArgumentException para chave/limites/diretório inválidos; RuntimeException para I/O/JSON falho. Proteja diretório privado de symlinks/escritores hostis; locks cooperativos dependem do filesystem. Não é limite distribuído nem armazenamento crash-safe; sem fsync, TTL de arquivo ou coleta automática de chaves. Relógio de parede pode avançar/retroceder. Consulta seguida de outra ação não reserva cota: use attempt().

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Como a contenção afeta capacidade?

Nos [resultados reproduzíveis](../../../benchmarks/results/SUMMARY.md), quatro workers em chaves separadas alcançaram aproximadamente 51–53 mil tentativas/s; na mesma chave, cerca de 3,7–3,8 mil/s. O cenário compartilhado também aumentou o histórico de 200 para 800 hits, combinando volume e contenção. Consulta de chave fixa com 256 hits escalou de aproximadamente 15–16 mil para 60 mil consultas/s. Dados locais em tmpfs, sem garantia de capacidade em produção. Estado cresce por chave/hits; não há coleta automática de arquivos.

A consulta de chave ausente observa a ausência naquele instante; não reserva
cota nem impede uma tentativa concorrente posterior de criar estado. Operações
sobre estado existente mantêm leitura-modificação-escrita sob LOCK_EX. JSON
malformado gera RuntimeException sem limpar o arquivo. Não remova ou substitua
arquivos ativos externamente; falhas de filesystem continuam sendo propagadas.
