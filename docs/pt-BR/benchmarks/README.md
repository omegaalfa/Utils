[English](../../../benchmarks/README.md) | [Português (Brasil)](README.md)

# Benchmarks

## Matriz final controlada

Execute `bash benchmarks/run-matrix.sh` na raiz, sem cargas concorrentes.
Requer Docker e as imagens locais FrankenPHP Bookworm de PHP 8.4/8.5/8.6.
O script resolve cada tag para ID imutável e preserva inspect em `results/`.
Use `php benchmarks/summarize.php` para gerar o sumário no stdout.

Condições comuns: CPUs 0–3, quota quatro CPUs, RAM 512 MiB sem swap adicional,
128 PIDs, rede desligada, /tmp tmpfs 128 MiB, repositório somente leitura,
CLI `php -n`, Xdebug descarregado, OPcache CLI e JIT desabilitados. Extensões
compiladas inerentes às versões diferem e são registradas no JSON. Não são
exercitadas APIs exclusivas dessas extensões. Mesma família de imagens/base;
não são builds idênticos. Host compartilhado com serviços preexistentes,
sem controle térmico/turbo: não interpretar pequenas diferenças como speedups.

`run.php` mede três rodadas, cinco warmups e 30 amostras por caso, incluindo
16 MiB além dos três volumes originais. Preserva amostras de tempo ordenadas.
Memória é alocação PHP incremental/retida, não RSS; Process exclui memória do
filho. Callbacks/relógio afetam especialmente chamadas submicrossegundo.
Process invoca `php -n` também no filho. Controles de tamanho constante não
medem escalabilidade por bytes: Arr usa caminho fixo, EnvLoader usa getInt
(não parsing/load), Identifier/RateLimiter ausente/Process usam carga fixa.

`concurrency.php` usa proc_open e barreira em stdin, 1/2/4 workers, uma rodada
de warmup e cinco medidas. Cada rodada reinicializa o estado. Cenários:

- shared: 200 tentativas por worker, mesma chave, limite 10000.
- sharded: 200 por worker, chaves distintas.
- limited: 200 por worker, mesma chave, limite 50; confere 50 aceitações.
- query: 200 consultas por worker, chave com 256 hits fixos.
- read/copy: 30 leituras/cópias de 1 MiB por worker.

Confere total aceito e, para chave compartilhada, persistido. Janela 600s evita
expiração. Shared combina contenção e crescimento de 200/400/800 hits; limited
e query mantêm cardinalidade fixa. Startup de workers fora da medição;
throughput usa maior intervalo medido por worker (há skew de scheduling).
p95 agrega operações da rodada; pico é máximo incremental por worker.
O sumário toma mediana das métricas entre rodadas; mediana dos p95 não é p95
global. JSONs completos preservam throughput/memória/metadados. Cache quente e
tmpfs não representam disco frio ou durável.

## Histórico da execução exploratória (supersedido pela matriz acima)

Execute sequencialmente, sem Infection ou outras cargas concorrentes:

```sh
XDEBUG_MODE=off php benchmarks/run.php > /tmp/omega-benchmark.json
docker run --rm -e XDEBUG_MODE=off -v "$PWD:/app" -w /app omegaalfa-httpclient-php84 php benchmarks/run.php
docker run --rm -e XDEBUG_MODE=off -v "$PWD:/app" -w /app omegaalfa-httpclient-php85 php benchmarks/run.php
```

O runner cria uma raiz temporária própria e mede 1 KiB, 64 KiB e 1 MiB,
com cinco warmups e 30 amostras por caso. A mediana usa as posições centrais;
o p95 usa nearest rank (posição 29). Throughput é operações por segundo.
Memória retida inclui o resultado; pico é relativo ao início de cada amostra.
Fixtures são preparadas fora da medição. Dados fixos de Process, Identifier,
EnvLoader e RateLimiter se repetem em cada volume como controles, sem alegar
escalabilidade por bytes desses casos. Arquivos são lidos de cache quente.

JSON nativo usa flags, profundidade e retorno associativo iguais ao helper.
Leitura nativa é referência de custo, sem os guards de confinamento da API
Filesystem. Stream copia para /dev/null e não é equivalente a materializar uma
string. O teste Process inclui inicialização do próprio PHP e configuração do
binário filho. As imagens precisam existir localmente; os comandos não instalam
dependências. O JSON registra versão, SO, OPcache e JIT.

Esta rodada inicial não mede contenção ou concorrência. Comparar host PHP 8.6
com containers 8.4/8.5 permite apenas observação exploratória: ambiente,
extensões e executáveis não são equivalentes. Não derivar speedups entre
versões desses resultados.
