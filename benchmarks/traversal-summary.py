#!/usr/bin/env python3
"""Summarize local traversal NDJSON; update existing EN/PT summaries and SVG charts."""
import argparse
import collections
import hashlib
import json
import math
from pathlib import Path
import statistics

REPO = Path(__file__).resolve().parents[1]
RESULTS = REPO / 'benchmarks/results'
BACKENDS = ['scandir_sorted', 'scandir_unsorted', 'glob', 'DirectoryIterator',
            'FilesystemIterator', 'readdir', 'files', 'find', 'iterate', 'findIterator']
SIZES = [1000, 10000, 100000, 1000000]


def p95(values):
    return sorted(values)[math.ceil(len(values) * 0.95) - 1]


def read_data(partial=False):
    grouped = collections.defaultdict(list)
    metadata = {}
    metadata_records = []
    seen_rounds = set()
    for version in ['8.4', '8.5', '8.6']:
        filename = RESULTS / f'traversal-php{version}.json'
        if not filename.exists() and partial:
            continue
        for line in filename.read_text().splitlines():
            row = json.loads(line)
            if row['kind'] == 'metadata':
                metadata[version] = row['data']
                metadata_records.append(row['data'])
                continue
            if row['warmup']:
                continue
            c = row['case']
            key = (version, c['files'], c['layout'], c['rate'], c['limit'], c['backend'])
            identity = key + (row['round'],)
            rounds = 10 if c['files'] < 100000 else 5
            if not 0 <= row['round'] < rounds:
                raise RuntimeError(f'Invalid measured round: {identity}')
            if identity in seen_rounds:
                raise RuntimeError(f'Duplicate measured round: {identity}')
            seen_rounds.add(identity)
            if row['sample']['count'] != min(c['limit'] or c['files'], c['files'] * c['rate'] // 100):
                raise RuntimeError(f'Invalid measured count: {identity}')
            grouped[key].append(row['sample'])
    stats = {}
    for key, samples in grouped.items():
        expected = 10 if key[1] < 100000 else 5
        if not partial and len(samples) != expected:
            raise RuntimeError(f'Incomplete sample set: {key} {len(samples)}/{expected}')
        elapsed = [s['elapsed_ns'] for s in samples]
        first = [s['first_ns'] for s in samples if s['first_ns'] is not None]
        median = statistics.median(elapsed)
        first_median = statistics.median(first) if first else None
        stats[key] = {'samples': len(samples), 'median_ms': statistics.median(elapsed) / 1e6,
                      'p95_ms': p95(elapsed) / 1e6,
                      'min_ms': min(elapsed) / 1e6, 'max_ms': max(elapsed) / 1e6,
                      'mad_percent': statistics.median(abs(x-median) for x in elapsed) / median * 100,
                      'first_ms': statistics.median(first) / 1e6 if first else None,
                      'first_p95_ms': p95(first) / 1e6 if first else None,
                      'first_min_ms': min(first) / 1e6 if first else None,
                      'first_max_ms': max(first) / 1e6 if first else None,
                      'first_mad_percent': statistics.median(abs(x-first_median) for x in first) / first_median * 100 if first else None,
                      'peak_bytes': statistics.median(s['peak_bytes'] for s in samples),
                      'peak_min_bytes': min(s['peak_bytes'] for s in samples),
                      'peak_max_bytes': max(s['peak_bytes'] for s in samples),
                      'retained_bytes': statistics.median(s['retained_bytes'] for s in samples),
                      'results_per_second': statistics.median(s['count'] * 1e9 / s['elapsed_ns'] for s in samples),
                      'result_count': samples[0]['count']}
    if not partial and (len(stats) != 3024 or len(metadata) != 3):
        raise RuntimeError(f'Incomplete matrix: {len(stats)} cases, {len(metadata)} versions')
    plan = json.loads((RESULTS / 'traversal-plan.json').read_text())
    current_measurement = hashlib.sha256((REPO / 'benchmarks/traversal.php').read_bytes().split(b'function matrix(', 1)[0]).hexdigest()
    if current_measurement != plan['measurement_sha256']:
        raise RuntimeError('Measurement routine changed')
    source_hash = hashlib.sha256((REPO / 'src/Filesystem/Filesystem.php').read_bytes()).hexdigest()
    if source_hash != plan['filesystem_sha256']:
        raise RuntimeError('Filesystem source changed')
    for record in metadata_records:
        if record['script_sha256'] not in plan['script_revisions'] or record['filesystem_sha256'] != source_hash:
            raise RuntimeError('Unrecognized benchmark input revision')
        if record.get('measurement_sha256', current_measurement) != current_measurement:
            raise RuntimeError('Recorded measurement routine differs')
    return stats, metadata


def get(stats, version, files, layout, rate, limit, backend):
    return stats[(version, files, layout, rate, limit, backend)]


def comparison(eager, lazy):
    def ranges(prefix=''):
        if eager[prefix+'min_ms'] > lazy[prefix+'max_ms']:
            return 'lazy lower'
        if lazy[prefix+'min_ms'] > eager[prefix+'max_ms']:
            return 'lazy higher'
        return 'overlap'
    return {
        'peak_reduction_percent': (eager['peak_bytes']-lazy['peak_bytes']) / eager['peak_bytes'] * 100,
        'peak_eager_to_lazy_ratio': eager['peak_bytes'] / lazy['peak_bytes'],
        'elapsed_delta_ms_lazy_minus_eager': lazy['median_ms']-eager['median_ms'],
        'elapsed_reduction_percent': (eager['median_ms']-lazy['median_ms']) / eager['median_ms'] * 100,
        'elapsed_sample_ranges': ranges(),
        'first_delta_ms_lazy_minus_eager': lazy['first_ms']-eager['first_ms'],
        'first_reduction_percent': (eager['first_ms']-lazy['first_ms']) / eager['first_ms'] * 100,
        'first_sample_ranges': ranges('first_'),
    }


def paired_sections(stats, portuguese=False):
    text = ['### ' + ('Memória e dispersão em 1M' if portuguese else 'Memory and dispersion at 1M'), '',
            ('Correspondências 100%; E = materializado, L = lazy. Redução = (E−L)/E × 100; razão = E/L, sobre o pico incremental PHP.'
             if portuguese else '100% matches; E = materialized, L = lazy. Reduction = (E−L)/E × 100; ratio = E/L, using incremental PHP peak.'),
            ('Δ total = mediana L − mediana E. MAD% = mediana do desvio absoluto / mediana × 100, sem fator de escala.'
             if portuguese else 'Total Δ = median L − median E. MAD% = median absolute deviation / median × 100, without a scale factor.'), '',
            '| PHP | Layout | Limit | E → L | Peak reduction % | Peak E/L | Total Δ ms | MAD% E / L | Total ranges |',
            '|---|---|---|---|---:|---:|---:|---:|---|']
    first_rows = []
    for version in ['8.4', '8.5', '8.6']:
        for layout in ['flat', 'tree']:
            for eager_name, lazy_name in [('files', 'iterate'), ('find', 'findIterator')]:
                for limit in [0, 10]:
                    eager = get(stats, version, 1000000, layout, 100, limit, eager_name)
                    lazy = get(stats, version, 1000000, layout, 100, limit, lazy_name)
                    c = comparison(eager, lazy)
                    text.append(f'| {version} | {layout} | {limit or "all"} | {eager_name} → {lazy_name} | '
                                f'{c["peak_reduction_percent"]:.4f} | {c["peak_eager_to_lazy_ratio"]:.2f} | '
                                f'{c["elapsed_delta_ms_lazy_minus_eager"]:+.3f} | '
                                f'{eager["mad_percent"]:.2f} / {lazy["mad_percent"]:.2f} | {c["elapsed_sample_ranges"]} |')
                eager = get(stats, version, 1000000, layout, 1, 10, eager_name)
                lazy = get(stats, version, 1000000, layout, 1, 10, lazy_name)
                c = comparison(eager, lazy)
                first_rows.append(f'| {version} | {layout} | {eager_name} → {lazy_name} | '
                                  f'{eager["first_ms"]:.3f} | {lazy["first_ms"]:.3f} | '
                                  f'{c["first_delta_ms_lazy_minus_eager"]:+.3f} | {c["first_reduction_percent"]:.3f} | '
                                  f'{eager["first_min_ms"]:.3f}–{eager["first_max_ms"]:.3f} | '
                                  f'{lazy["first_min_ms"]:.3f}–{lazy["first_max_ms"]:.3f} | {c["first_sample_ranges"]} |')
    text += ['', '### ' + ('Primeiro resultado em 1M, filtro 1%, limite 10' if portuguese else 'First result at 1M, 1% filter, limit 10'), '',
             '| PHP | Layout | E → L | First E ms | First L ms | Δ ms (L−E) | Reduction % | E min–max ms | L min–max ms | First ranges |',
             '|---|---|---|---:|---:|---:|---:|---|---|---|', *first_rows, '']
    if portuguese:
        text += ['`overlap` significa intervalos mínimo–máximo sobrepostos; `lazy lower/higher` significa',
                 'intervalos observados separados, não significância estatística. Não há teste inferencial.',
                 'Com cinco amostras, p95 é apenas o máximo. Diferenças de mediana pequenas ou com',
                 'intervalos sobrepostos não comprovam ganho/regressão de velocidade. Cache, ordem dos',
                 'casos e pressão de I/O limitam inferências mesmo com intervalos separados.',
                 'As comparações E/L pressupõem aceitar a ordem de descoberta; o primeiro resultado',
                 'é a primeira correspondência disponível, não necessariamente o mesmo caminho ordenado.', '']
    else:
        text += ['`overlap` means overlapping sample min–max ranges; `lazy lower/higher` means separated',
                 'observed ranges, not statistical significance. No inferential test is performed.',
                 'With five samples, p95 is only the maximum. Small median differences or overlapping',
                 'ranges do not establish a speedup/regression. Cache state, case order and I/O pressure',
                 'limit inference even when ranges are separated. E/L comparisons require accepting',
                 'discovery order; the first result is the first available match, which need not be',
                 'the same path as the first sorted result.', '']
    return text


def section(stats, metadata, portuguese=False):
    title = 'Travessia lazy de Filesystem' if portuguese else 'Lazy Filesystem Traversal'
    text = [f'## {title}', '']
    if portuguese:
        text += ['Matriz local completa: 3 runtimes, 4 volumes, layouts plano/recursivo,',
                 'taxas de correspondência 1%/10%/100% e consumo total/10/100/1000 resultados.',
                 'Cada caso usa processo PHP isolado, um warmup descartado e 10 amostras',
                 'em 1k/10k ou 5 em 100k/1M. p95 usa nearest rank; com 5 ou 10 amostras,',
                 'p95 é o máximo observado e tem baixa resolução. Mediana e p95 são de amostras,',
                 'não de medianas agregadas entre rodadas.', '']
    else:
        text += ['Complete local matrix: 3 runtimes, 4 sizes, flat/recursive layouts,',
                 '1%/10%/100% match rates and full/10/100/1000-result consumption.',
                 'Each case uses an isolated PHP process, one discarded warmup, and 10 samples',
                 'at 1k/10k or 5 at 100k/1M. p95 uses nearest rank; with 5 or 10 samples,',
                 'p95 is the observed maximum and has low resolution. These are sample',
                 'medians/p95 values, not medians of per-round percentiles.', '']
    text += ['### ' + ('Ambiente e rastreabilidade' if portuguese else 'Environment and traceability'), '',
             '| PHP | Docker image ID | Metadata sessions |', '|---|---|---:|']
    resumed = False
    for version in ['8.4', '8.5', '8.6']:
        image = json.loads((RESULTS / f'traversal-php{version}-image.json').read_text())[0]['Id']
        sessions = sum(json.loads(line)['kind'] == 'metadata'
                       for line in (RESULTS / f'traversal-php{version}.json').read_text().splitlines())
        resumed |= sessions > 1
        text.append(f'| {metadata[version]["php"]} | `{image}` | {sessions} |')
    text += ['']
    if resumed:
        text += [('Há sessões retomadas, com hashes e imagens preservados. Grupos incompletos recebem warmups adicionais descartados. Não se presume cache equivalente entre sessões.'
                  if portuguese else 'Resumed sessions preserve source hashes and images. Incomplete groups receive additional discarded warmups. Equivalent cache state across sessions is not assumed.'), '']
    text += [
             ('As versões usam os mesmos limites e fixtures. Diferenças entre versões são observacionais, não uma prova causal de melhoria do runtime.'
              if portuguese else 'Versions use the same resource limits and fixtures. Cross-version differences are observational, not causal proof of runtime improvements.'), '']
    host_path = RESULTS / 'traversal-host-resume.json'
    if host_path.exists():
        host = json.loads(host_path.read_text())
        label = 'Snapshot do host após retomada' if portuguese else 'Host snapshot after resume'
        text += [f'{label}: {host["captured_at"]}; CPU {host["cpu_model"]}; '
                 f'RAM {host["memory"]["MemTotal"]}; kernel `{host["kernel"]}`.', '']
    pressure_path = RESULTS / 'traversal-pressure8.4.json'
    if pressure_path.exists():
        pressure = json.loads(pressure_path.read_text())
        events = dict(line.split() for line in pressure['memory.events'].splitlines())
        text += [('Snapshot durante a retomada PHP 8.4: ' if portuguese else 'Mid-resume PHP 8.4 snapshot: ')
                 + f'memory.max events={events["max"]}, OOM={events["oom"]}, OOM kills={events["oom_kill"]}. '
                 + ('Pressão de I/O foi observada; isso limita inferências sobre custo exclusivo da biblioteca.'
                    if portuguese else 'I/O pressure was observed; this limits inference about library-only cost.'), '']
    if list(RESULTS.glob('traversal-cache-warmup-*.json')):
        text += [('Após a retomada, cada etapa Docker foi precedida por stat sequencial das fixtures no host, fora da medição. As primeiras amostras PHP 8.4 ocorreram após criar as fixtures. Não há limpeza/fixação do cache nem garantia de estado idêntico.'
                  if portuguese else 'After resume, each Docker stage was preceded by a sequential host stat pass outside measurement. Initial PHP 8.4 samples followed fixture creation. Caches are not flushed/pinned and identical cache state is not guaranteed.'), '']
    prefix = '../../../../benchmarks/results/' if portuguese else ''
    for filename, label in [('traversal-scalability.svg', 'Escalabilidade' if portuguese else 'Scalability'),
                            ('traversal-memory.svg', 'Memória incremental' if portuguese else 'Incremental memory'),
                            ('traversal-first-result.svg', 'Primeiro resultado' if portuguese else 'First result')]:
        text += [f'![{label}]({prefix}{filename})', '']
    text += [('### Consumo total de 1M, correspondência 100%' if portuguese else '### Full 1M traversal, 100% matches'), '']
    for version in ['8.4', '8.5', '8.6']:
        for layout in ['flat', 'tree']:
            text += [f'#### PHP {metadata[version]["php"]} — {layout}', '',
                     '| Backend | Median ms | p95 ms | Min–max ms | MAD% | First ms | Results/s | Peak MiB | Retained KiB |',
                     '|---|---:|---:|---|---:|---:|---:|---:|---:|']
            for backend in BACKENDS:
                r = get(stats, version, 1000000, layout, 100, 0, backend)
                text.append(f'| {backend} | {r["median_ms"]:.3f} | {r["p95_ms"]:.3f} | {r["min_ms"]:.3f}–{r["max_ms"]:.3f} | {r["mad_percent"]:.2f} | {r["first_ms"]:.3f} | {r["results_per_second"]:.0f} | {r["peak_bytes"]/1048576:.3f} | {r["retained_bytes"]/1024:.2f} |')
            text += ['']
    text += paired_sections(stats, portuguese)
    text += [('### Filtros e interrupção antecipada em 1M' if portuguese else '### Filtering and early termination at 1M'), '',
             ('Medianas em ms. `all` consome todos os resultados; limites contam correspondências.' if portuguese else 'Median milliseconds. `all` consumes all results; limits count matches.'),
             ('Ganhos = (tempo materializado − tempo lazy) / tempo materializado × 100; exigem aceitar ordem de descoberta.'
              if portuguese else 'Gains = (materialized time − lazy time) / materialized time × 100; accepting discovery order is required.'), '']
    for version in ['8.4', '8.5', '8.6']:
        for layout in ['flat', 'tree']:
            text += [f'#### PHP {version} — {layout}', '',
                     '| Match % | Limit | files ms | find ms | iterate ms | findIterator ms | FilesystemIterator ms | files→iterate gain % | find→findIterator gain % |',
                     '|---:|---:|---:|---:|---:|---:|---:|---:|---:|']
            for rate in [1, 10, 100]:
                for limit in [0, 10, 100, 1000]:
                    times = [get(stats, version, 1000000, layout, rate, limit, b)['median_ms']
                             for b in ['files', 'find', 'iterate', 'findIterator', 'FilesystemIterator']]
                    gains = [(times[0]-times[2])/times[0]*100, (times[1]-times[3])/times[1]*100]
                    text.append(f'| {rate} | {limit or "all"} | ' + ' | '.join(f'{x:.3f}' for x in times)
                                + ' | ' + ' | '.join(f'{x:+.2f}' for x in gains) + ' |')
            text += ['']
    text += [('### Comparações equivalentes e diferenças de contrato' if portuguese else '### Equivalent comparisons and contract differences'), '',
             '| PHP | Layout | Match % | files ms | sorted iterate ms | Delta % | Ranges | find ms | sorted findIterator ms | Delta % | Ranges |',
             '|---|---|---:|---:|---:|---:|---|---:|---:|---:|---|']
    for version in ['8.4', '8.5', '8.6']:
        for layout in ['flat', 'tree']:
            for rate in [1, 10, 100]:
                rows=[get(stats,version,1000000,layout,rate,0,x) for x in ['files','iterate_sorted','find','findIterator_sorted']]
                a,b,c,d=[r['median_ms'] for r in rows]
                ab=comparison(rows[0],rows[1])['elapsed_sample_ranges']
                cd=comparison(rows[2],rows[3])['elapsed_sample_ranges']
                text.append(f'| {version} | {layout} | {rate} | {a:.3f} | {b:.3f} | {(a-b)/a*100:+.2f} | {ab} | {c:.3f} | {d:.3f} | {(c-d)/c*100:+.2f} | {cd} |')
    text += ['']
    if portuguese:
        text += ['Delta positivo indica menor tempo no controle lazy materializado e ordenado.',
                 'Esses controles preservam ordenação e conteúdo; não representam consumo incremental.',
                 'Comparar diretamente files/find ordenados com generators sem ordenação muda o contrato.',
                 'Reduções de memória e latência ao aceitar ordem de descoberta devem ser lidas com essa condição.',
                 'Os seis adaptadores nativos aplicam realpath, confinamento, tipo de arquivo e o mesmo',
                 'filtro por basename. Não são medições de chamadas nativas puras. `glob` enumera com',
                 '`glob("*")`; otimização por `glob(pattern)` não foi medida. O corpus não tem dotfiles',
                 'nem symlinks: glob nativo difere nesses contratos fora deste corpus.', '',
                 'A validação exata de nomes/caminhos, duplicatas, quantidade e checksum integra o tempo',
                 'medido em todos os casos. O bitset de validação (N/8 bytes) é alocado antes da linha de base.',
                 'Memória é alocação PHP incremental/pico após bootstrap, não RSS nem cache de inodes do SO.',
                 'Tempos incluem encerramento do generator; descritores devem voltar ao valor inicial.',
                 'As fixtures são vazias e imutáveis, em disco. Criação e startup PHP ficam',
                 'fora da medição. Cache do SO não é controlado; um warmup não garante cache quente',
                 'sob o limite de 512 MiB do container. A árvore tem até 1000 diretórios com 1000',
                 'arquivos cada; não mede',
                 'profundidade extrema, armazenamento remoto, contenção de escritores ou disco frio.',
                 'Mesma família de imagens, com versões/extensões compiladas distintas; sem controle',
                 'térmico/turbo. Diferenças pequenas não sustentam alegações gerais de performance.', '',
                 'Resultados brutos, metadados de imagem e hashes permanecem ignorados localmente.',
                 'Reprodução e configuração: [guia de benchmarks](../README.md).', '']
    else:
        text += ['Positive delta means lower time for the collected/sorted lazy control.',
                 'These controls preserve order and content; they are not incremental consumption.',
                 'Directly comparing sorted files/find with unordered generators changes the contract.',
                 'Memory/latency reductions from accepting discovery order must be read with that condition.',
                 'All six native adapters apply realpath, confinement, regular-file checks, and the same',
                 'basename predicate. These are not bare native-call timings. `glob` enumerates using',
                 '`glob("*")`; optimized `glob(pattern)` was not measured. The corpus has no dotfiles',
                 'or symlinks: raw glob has different contracts outside this corpus.', '',
                 'Exact path/name, duplicate, count and checksum validation is included in every timing.',
                 'The validation bitset (N/8 bytes) is allocated before the memory baseline.',
                 'Memory is incremental/peak PHP allocation after bootstrap, not RSS or OS inode cache.',
                 'Times include generator cleanup; descriptor counts must return to baseline.',
                 'Fixtures are empty, immutable, disk-backed files. Creation and PHP startup',
                 'are outside measurement. OS caches are uncontrolled; a warmup does not guarantee',
                 'a warm cache under the 512 MiB container cap. Trees contain up to 1000 directories',
                 'of 1000 files; these runs',
                 'do not measure extreme depth, remote storage, writer contention, or cold disk.',
                 'Images share a family but differ in versions/compiled extensions; no thermal/turbo',
                 'control. Small differences do not support general performance claims.', '',
                 'Raw samples, image metadata and hashes remain ignored locally.',
                 'Reproduction/configuration: [benchmark guide](../README.md).', '']
    return '\n'.join(text)


def available_section(stats, metadata, portuguese=False):
    title = 'Travessia lazy de Filesystem' if portuguese else 'Lazy Filesystem Traversal'
    text = [f'## {title}', '',
            ('**COLETA ENCERRADA A PEDIDO DO USUÁRIO; MATRIZ INCOMPLETA.** Somente casos com todas as amostras previstas entram nos resultados. A matriz integral não está aprovada.'
             if portuguese else '**COLLECTION STOPPED AT USER REQUEST; INCOMPLETE MATRIX.** Results include only cases with all planned samples. The full matrix is not approved.'), '',
            '| PHP | Complete cases / planned |', '|---|---:|']
    for version in ['8.4','8.5','8.6']:
        text.append(f'| {metadata[version]["php"]} | {sum(k[0]==version for k in stats)} / 1008 |')
    text += ['', '| PHP | Docker image ID |', '|---|---|']
    for version in ['8.4','8.5','8.6']:
        image=json.loads((RESULTS/f'traversal-php{version}-image.json').read_text())[0]['Id']
        text.append(f'| {metadata[version]["php"]} | `{image}` |')
    text += ['', ('Casos completos por volume, de 252 planejados por célula:' if portuguese else 'Complete cases by volume, out of 252 planned per cell:')]
    text += ['', '| PHP | 1k / 252 | 10k / 252 | 100k / 252 | 1M / 252 |', '|---|---:|---:|---:|---:|']
    for version in ['8.4','8.5','8.6']:
        counts=[sum(k[0]==version and k[1]==n for k in stats) for n in SIZES]
        text.append(f'| {version} | ' + ' | '.join(str(n) for n in counts) + ' |')
    text += ['', ('São 10 amostras em 1k/10k e cinco em 100k/1M, após warmup descartado. Rodadas válidas de casos incompletos permanecem nos dados brutos, sem entrar nas tabelas.'
                  if portuguese else 'Cases use 10 samples at 1k/10k and five at 100k/1M after discarded warmup. Valid rounds of incomplete cases remain in raw data and are excluded from tables.'), '',
             '### ' + ('Comparações completas em 1M' if portuguese else 'Complete comparisons at 1M'), '',
             '| PHP | Layout | Match % | Limit | E → L | E ms | L ms | Peak E KiB | Peak L KiB | Reduction % | Peak E/L | Δ ms (L−E) | Ranges | Δ first ms |',
             '|---|---|---:|---|---|---:|---:|---:|---:|---:|---:|---:|---|---:|']
    for key,eager in sorted(stats.items()):
        v,n,layout,rate,limit,name=key
        if n!=1000000 or name not in ['files','find']: continue
        lazy_name='iterate' if name=='files' else 'findIterator'
        lazy=stats.get((*key[:-1],lazy_name))
        if lazy is None: continue
        c=comparison(eager,lazy)
        text.append(f'| {v} | {layout} | {rate} | {limit or "all"} | {name} → {lazy_name} | '
                    f'{eager["median_ms"]:.3f} | {lazy["median_ms"]:.3f} | {eager["peak_bytes"]/1024:.3f} | '
                    f'{lazy["peak_bytes"]/1024:.3f} | {c["peak_reduction_percent"]:.4f} | {c["peak_eager_to_lazy_ratio"]:.2f} | '
                    f'{c["elapsed_delta_ms_lazy_minus_eager"]:+.3f} | {c["elapsed_sample_ranges"]} | {c["first_delta_ms_lazy_minus_eager"]:+.3f} |')
    for early in [False,True]:
        title=('Interrupção antecipada em 1M' if early else 'Varreduras completas em 1M') if portuguese else ('Early termination at 1M' if early else 'Full traversals at 1M')
        text += ['',f'### {title}', '',
                 '| PHP | Layout | Match % | Limit | Backend | Median ms | p95 ms | Min–max ms | MAD% | First ms | Results/s | Peak KiB | Retained KiB |',
                 '|---|---|---:|---|---|---:|---:|---|---:|---:|---:|---:|---:|']
        for key,r in sorted(stats.items()):
            v,n,layout,rate,limit,backend=key
            if n!=1000000 or (limit>0)!=early: continue
            if early and backend not in ['iterate','findIterator']: continue
            text.append(f'| {v} | {layout} | {rate} | {limit or "all"} | {backend} | {r["median_ms"]:.3f} | '
                        f'{r["p95_ms"]:.3f} | {r["min_ms"]:.3f}–{r["max_ms"]:.3f} | {r["mad_percent"]:.2f} | '
                        f'{r["first_ms"]:.3f} | {r["results_per_second"]:.0f} | {r["peak_bytes"]/1024:.3f} | {r["retained_bytes"]/1024:.3f} |')
    prefix='../../../../benchmarks/results/' if portuguese else ''
    text += ['', '### ' + ('Gráficos dos casos completos disponíveis' if portuguese else 'Plots of available complete cases'), '']
    for name in ['scalability','memory','first-result']:
        text += [f'![{name}]({prefix}traversal-{name}.svg)', '']
    notes = [
        ('Lacunas nos gráficos são medições pendentes, nunca zero. Não se infere escalabilidade ou desempenho entre versões sem casos completos equivalentes.', 'Plot gaps represent pending measurements, never zero. Do not infer scaling or cross-version performance without equivalent complete cases.'),
        ('Redução de pico = (E−L)/E × 100; razão = E/L; diferenças de latência usam medianas. KiB é alocação PHP incremental, não RSS ou cache do SO.', 'Peak reduction = (E−L)/E × 100; ratio = E/L; latency deltas use medians. KiB is incremental PHP allocation, not RSS or OS cache.'),
        ('MAD% = mediana dos desvios absolutos / mediana × 100, sem escala. p95 é o máximo com cinco ou dez amostras.', 'MAD% = median absolute deviation / median × 100, without scaling. p95 is the maximum with five or ten samples.'),
        ('`overlap` significa mínimo–máximo sobreposto. Pequenas diferenças com sobreposição não comprovam ganho/regressão. `lazy lower/higher` descreve intervalos observados separados, sem teste inferencial.', '`overlap` means overlapping sample min–max ranges. Small differences with overlap do not establish a speedup/regression. `lazy lower/higher` describes separated observed ranges, without an inferential test.'),
        ('E/L exige aceitar ordem de descoberta. files/find ordenam; nativos podem ordenar apenas por diretório. O primeiro resultado pode ser outro caminho.', 'E/L comparisons require accepting discovery order. files/find sort; native adapters may only sort each directory. The first result may be a different path.'),
        ('Adaptadores nativos incluem realpath, confinamento, tipo de arquivo e filtro. glob usa glob("*"); não se mede glob(pattern) otimizado.', 'Native adapters include realpath, confinement, regular-file checks and filtering. glob uses glob("*"); optimized glob(pattern) is not measured.'),
        ('As primeiras amostras PHP 8.4 ocorreram após criar as fixtures. Após reinicialização houve pressão de I/O e warmups adicionais; stat no host passou a preceder cada etapa Docker, fora da medição. Não há cache idêntico entre sessões.', 'Initial PHP 8.4 samples followed fixture creation. After restart, I/O pressure and extra warmups occurred; host stat passes now precede Docker stages outside measurement. Cache state is not identical across sessions.'),
        ('Fixtures vazias, sem symlinks/dotfiles; árvore com até 1000 diretórios de 1000 arquivos. Não mede disco frio, armazenamento remoto, profundidade extrema ou escritores concorrentes.', 'Fixtures are empty without symlinks/dotfiles; trees contain up to 1000 directories of 1000 files. Cold disk, remote storage, extreme depth and concurrent writers are not measured.'),
        ('Validação de caminhos, duplicatas, contagem e checksum integra o tempo. O bitset N/8 é alocado antes da linha de base. Descritores voltaram ao valor inicial nos casos concluídos.', 'Path, duplicate, count and checksum validation is timed. The N/8 bitset is allocated before baseline. Descriptors returned to baseline in completed cases.'),
        ('Não houve alteração da implementação por resultados parciais. Sem controle térmico/turbo ou isolamento dos serviços do host. Dados brutos e checkpoints permanecem ignorados.', 'Partial results did not change the implementation. There is no thermal/turbo control or host-service isolation. Raw samples and checkpoints remain ignored.'),
    ]
    text += [pt if portuguese else en for pt,en in notes]
    text += ['', '[Metodologia](../README.md).' if portuguese else '[Methodology](../README.md).', '']
    return '\n'.join(text)


def plots(stats, incomplete=False):
    import matplotlib
    matplotlib.use('Agg')
    import matplotlib.pyplot as plt
    selected = ['files', 'find', 'iterate', 'findIterator', 'FilesystemIterator', 'readdir']
    plt.rcParams['svg.hashsalt'] = 'omega-utils-traversal'
    for metric, filename, ylabel, rate, limit in [
        ('median_ms','traversal-scalability.svg','Full traversal median (ms)',100,0),
        ('peak_bytes','traversal-memory.svg','Incremental PHP peak (KiB)',100,0),
        ('first_ms','traversal-first-result.svg','First match median (ms)',1,10)]:
        fig, axes = plt.subplots(2,3,figsize=(14,8),sharex=True,sharey=True)
        for row,layout in enumerate(['flat','tree']):
            for col,version in enumerate(['8.4','8.5','8.6']):
                ax=axes[row,col]
                for backend in selected:
                    sizes=[n for n in SIZES if (version,n,layout,rate,limit,backend) in stats]
                    rows=[get(stats,version,n,layout,rate,limit,backend) for n in sizes]
                    if not rows: continue
                    low_key,high_key={'median_ms':('min_ms','max_ms'),
                                      'first_ms':('first_min_ms','first_max_ms'),
                                      'peak_bytes':('peak_min_bytes','peak_max_bytes')}[metric]
                    scale=1024 if metric=='peak_bytes' else 1
                    values=[r[metric]/scale for r in rows]
                    errors=[[max(0,r[metric]-r[low_key])/scale for r in rows],
                            [max(0,r[high_key]-r[metric])/scale for r in rows]]
                    ax.errorbar(sizes,values,yerr=errors,marker='o',capsize=2,label=backend)
                if not ax.lines:
                    ax.text(.5,.5,'Not measured completely',ha='center',va='center',transform=ax.transAxes)
                ax.set_xscale('log'); ax.set_yscale('log'); ax.set_xlim(800,1250000)
                ax.set_title(f'PHP {version} — {layout}')
                ax.set_xlabel('Files'); ax.set_ylabel(ylabel); ax.grid(True,alpha=.25)
        handles,labels=axes[0,0].get_legend_handles_labels()
        fig.legend(handles,labels,loc='lower center',bbox_to_anchor=(.5,.035),ncol=6)
        fig.text(.5,.025,'Ordering differs: files/find sorted; generators discovery order. Native adapters include guards.',ha='center',fontsize=9)
        fig.text(.5,.008,'Whiskers: observed sample min–max; no statistical significance claim.',ha='center',fontsize=9)
        fig.suptitle(('INCOMPLETE MATRIX — ' if incomplete else '')+ylabel
                     + (' — 1% matches, stop after 10' if limit else ' — 100% matches'))
        fig.tight_layout(rect=(0,.10,1,.95))
        target=RESULTS/filename
        fig.savefig(target,metadata={'Date':None})
        target.write_text('\n'.join(line.rstrip() for line in target.read_text().splitlines())+'\n')
        plt.close(fig)


if __name__=='__main__':
    parser=argparse.ArgumentParser(); parser.add_argument('--partial',action='store_true')
    parser.add_argument('--available',action='store_true',help='Publish complete recorded cases with explicit incomplete-matrix status')
    args=parser.parse_args(); stats,metadata=read_data(args.partial or args.available)
    if args.partial:
        print('Complete/partial measured cases:',len(stats)); raise SystemExit(0)
    if args.available:
        stats={k:r for k,r in stats.items() if r['samples']==(10 if k[1]<100000 else 5)}
    incomplete=len(stats)!=3024
    plots(stats,incomplete)
    destinations=[(RESULTS/'SUMMARY.md','## Lazy Filesystem Traversal',False),
                  (REPO/'docs/pt-BR/benchmarks/results/SUMMARY.md','## Travessia lazy de Filesystem',True)]
    for path,marker,pt in destinations:
        original=path.read_text().split(marker)[0].rstrip()
        render=available_section if incomplete else section
        path.write_text(original+'\n\n'+render(stats,metadata,pt).rstrip()+'\n')
    serial=[{'key':list(key),**value} for key,value in stats.items()]
    comparisons=[]
    for version in ['8.4','8.5','8.6']:
        for files in SIZES:
            for layout in ['flat','tree']:
                for rate in [1,10,100]:
                    for limit in [0,10,100,1000]:
                        for eager,lazy in [('files','iterate'),('find','findIterator')]:
                            if (version,files,layout,rate,limit,eager) not in stats or (version,files,layout,rate,limit,lazy) not in stats:
                                continue
                            comparisons.append({'version':version,'files':files,'layout':layout,
                                                'rate':rate,'limit':limit,'eager':eager,'lazy':lazy,
                                                **comparison(get(stats,version,files,layout,rate,limit,eager),
                                                             get(stats,version,files,layout,rate,limit,lazy))})
    (RESULTS/'traversal-summary.json').write_text(json.dumps({'complete_matrix':not incomplete,'complete_cases':len(stats),'planned_cases':3024,
                                                            'metadata':metadata,'statistics':serial,
                                                            'comparisons':comparisons},indent=2)+'\n')
    print('Summaries and plots generated from',len(stats),'measured cases.')
