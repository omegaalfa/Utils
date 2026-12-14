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

## Matriz de travessia lazy de Filesystem

O benchmark usa o checkout atual, inclusive a funcionalidade não commitada.
Hashes do código e IDs imutáveis das imagens Docker ficam nos dados brutos.
Não altera produção nem executa testes de mutação.

```sh
python3 benchmarks/traversal-matrix.py --prepare-only
python3 benchmarks/traversal-matrix.py --skip-prepare
python3 -m venv ../utils-audit/traversal-plot-env
../utils-audit/traversal-plot-env/bin/pip install matplotlib==3.11.2
../utils-audit/traversal-plot-env/bin/python benchmarks/traversal-summary.py
```

Python/matplotlib são ferramentas de benchmark e apresentação, não dependências
de runtime do pacote. Execute na raiz. Docker deve conter previamente as imagens
FrankenPHP Bookworm de PHP 8.4/8.5/8.6 usadas em run-matrix.sh. Não execute outros
benchmarks, testes, Infection ou criação de fixtures durante as medições. O
runner recusa sobrescrever dados brutos: arquive os anteriores antes de repetir.
`--versions 8.4` seleciona um runtime; preserve condições entre versões.

As fixtures ficam em `../utils-audit/traversal-fixtures/`, fora do repositório.
A preparação verifica bytes e inodes livres com margem conservadora antes de
criar 2.222.000 arquivos vazios, modo 0600, com nomes determinísticos por bucket/ID.
O layout plano usa um diretório; o recursivo agrupa 1000 arquivos em diretórios
dNNNN. Cada layout mede 1k/10k/100k/1M arquivos. Criação e limpeza ficam fora da
medição. Fixtures completas podem ser reutilizadas; parciais causam erro. Não
use tmpfs pequeno. Preserve ou remova explicitamente esse diretório dedicado.

Cada runtime recebe as mesmas fixtures e repositório somente leitura, CPUs 0–3,
quota de quatro CPUs, RAM 512 MiB sem swap adicional, 128 PIDs, rede desabilitada
e tmpfs /tmp de 128 MiB apenas para temporários. Cada amostra inicia um processo
`php -n` novo, OPcache CLI/JIT PHP desligados e memory_limit=448M. Xdebug deve
estar descarregado. Metadados do controlador e da amostra são distintos; o limite
INI do controlador não é o do filho. Cache de páginas/inodes do SO permanece
sem limpeza ou fixação. Um warmup não garante cache totalmente quente, sobretudo
em 1M arquivos sob o limite de RAM do container. Cache do SO não faz parte da
memória PHP incremental. Não há
controle térmico/turbo nem isolamento dos serviços preexistentes do host.

São dez implementações: scandir ordenado/sem ordenação, glob, DirectoryIterator,
FilesystemIterator, opendir/readdir e quatro métodos Filesystem. Adaptadores
nativos também verificam realpath/root/tipo e filtram basename, incluindo esses
custos. glob enumera glob('*'); não se mede pushdown de padrões em glob(pattern).
O corpus não tem dotfiles ou symlinks; glob nativo difere nesses contratos.
scandir/glob ordenam por diretório; apenas files/find e os controles ordenados
garantem SORT_STRING global no caso geral. Não se mede overhead nativo puro.

O produto cartesiano mede correspondências de 1%/10%/100% e consumo completo ou
limites de 10/100/1000 resultados em todos os volumes/layouts/backends/runtimes.
Limites maiores que o total de correspondências significam esgotamento, não
interrupção antecipada. Controles completos coletam e ordenam iterate/findIterator
para comparar o mesmo contrato ordenado de files/find. Prefixos em ordem de
descoberta podem diferir dos ordenados; não são consultas ordenadas equivalentes.

Cada caso tem um warmup descartado e 10 amostras em 1k/10k ou cinco em 100k/1M,
com processos isolados e rotação da ordem dos casos. São registrados mediana,
p95 nearest-rank, latência do primeiro resultado, resultados/s, pico incremental
PHP e alocação retida após liberar o generator. Nos dois tamanhos de amostra,
p95 é o máximo observado: estimativa de cauda grosseira. Startup/bootstrap ficam
fora. Cada resultado é validado por caminho/nome derivado da fixture, duplicatas,
pertencimento ao filtro, quantidade e checksum completo. Essa validação comum
integra o tempo; seu bitset N/8 bytes é alocado antes da linha de base de memória.
Descritores devem voltar ao valor inicial após consumo/liberação antecipada.
Mede-se travessia validada de ponta a ponta, não somente enumeração. Não se leem
payloads dos arquivos.

Os arquivos traversal-php*.json contêm NDJSON de amostras, apesar do sufixo .json;
metadados/configuração usam JSON comum. Dados brutos permanecem ignorados. O
sumarizador exige os 3024 casos medidos antes de atualizar os sumários EN/PT-BR
existentes e gerar três gráficos SVG. `--partial` mostra apenas progresso, sem
publicar resultados incompletos.


O runner mede primeiro os casos de 1M com interrupção antecipada dos backends
incrementais, nas três versões. Depois conclui os demais casos de 1M e as fixtures
menores. Chaves de caso/rodada concluídas são sempre reutilizadas. Antes de cada
etapa Docker, stat sequencial no host prepara metadados fora do intervalo medido,
sem cargas de benchmark simultâneas. As primeiras amostras PHP 8.4 ocorreram após
criar as fixtures; a preparação de cache nas retomadas é registrada separadamente.
Não se presume estado de cache idêntico entre sessões.

Os sumários incluem mínimo–máximo e MAD/mediana sem fator de escala, em percentual.
Redução de memória = (pico materializado − pico lazy) / pico materializado × 100;
a razão de consumo é pico materializado / pico lazy. Diferença de latência =
mediana lazy − mediana materializada. Intervalos sobrepostos não comprovam ganho
ou regressão; intervalos separados são observacionais, sem teste de significância
inferencial. As barras dos gráficos mostram mínimo–máximo. Ordenação e condições
de cache integram as limitações de cada comparação.

Para retomar após interrupção, use `python3 benchmarks/traversal-matrix.py --skip-prepare --resume`.
O runner preserva um backup do JSON anterior, verifica imagem e hashes, reutiliza
somente amostras completas e reaquece os grupos incompletos. Rodadas medidas já
registradas não são repetidas. Revisões do controlador ficam no plano; a rotina
medida e o código Filesystem devem permanecer idênticos.

A coleta local foi encerrada a pedido do usuário antes de completar a matriz.
Para reproduzir o sumário dos casos disponíveis, execute o Python do ambiente
de gráficos com `benchmarks/traversal-summary.py --available`. Só entram casos
com todas as amostras previstas; lacunas ficam marcadas como incompletas. Isso
não reduz a verificação padrão de matriz integral. Rodadas válidas de casos
incompletos permanecem preservadas para retomada. Os SVGs indicam a cobertura
incompleta explicitamente.
