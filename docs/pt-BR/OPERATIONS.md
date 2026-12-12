[English](../OPERATIONS.md) | [Português (Brasil)](OPERATIONS.md)

# Quais requisitos e limites operacionais considerar?

Instale com Composer e preserve suas verificações de plataforma. O pacote
declara PHP >=8.4 e ext-mbstring, sem pacotes externos em runtime nem ext-intl.
A matriz validada é PHP 8.4/8.5/8.6 em Linux de 64 bits; versões posteriores,
PHP de 32 bits, Windows e filesystems de rede não receberam a mesma validação.
Os componentes também dependem das funções nativas usadas (JSON/hash/SPL,
session/filter/Reflection, CSPRNG, streams e processos quando aplicável).

## Onde ficam os limites de confiança?

| Componente | Precondição e responsabilidade da aplicação |
|---|---|
| Filesystem | Raiz privada, sem escritores hostis concorrentes. Validação de caminho não elimina TOCTOU nem implementa sandbox. rename/rollback não equivalem a transação durável. |
| Stream | Valide URI/protocolo antes de abrir. O objeto assume posse do handle; detach transfere o fechamento. Buffer pequeno não limita CSV/linha gigante nem memória do consumidor. |
| Process | Binário/argumentos confiáveis ou validados. Sem shell não impede opções perigosas do executável. Temporários consomem disco; captura final consome RAM. Timeout/limite por polling não são limites rígidos do SO e não controlam todos os descendentes. |
| ScriptRunner | Somente scripts confiáveis; executa com ambiente/permissões do usuário. Device/inode não detectam edição in-place. Sem timeout, quota de saída ou sandbox. |
| Lock / RateLimiter | Todos os participantes devem cooperar com flock no mesmo armazenamento. Não substituir/remover lockfiles usados. Diretórios privados e política de limpeza de chaves fora da carga ativa. Sem garantia distribuída ou crash durability. |
| RateLimiter | attempt reserva cota; callback ocorre fora do lock e não é revertido em falha. tooManyAttempts apenas observa; remaining grava/poda. Relógio de parede e janelas diferentes podem afetar histórico. |
| Session | Save handler confiável, início antes de saída, cookie seguro explícito atrás de proxy, regeneração no login e política CSRF/autorização próprias. close libera lock conforme save handler. |
| EnvLoader | .env confiável, protegido e pequeno (até 1 MiB). Em POSIX use strictPermissions e modo 0600. Em produção prefira variáveis injetadas pelo gestor de processos. Cache impede recarga do mesmo caminho. |
| DTO / Debug | DTO exporta também propriedades privadas/protegidas inicializadas. Debug escapa valores no dump HTML, mas ainda pode revelar credenciais e detalhes internos; restringir a desenvolvimento. |
| Json / Helpers | Validade JSON não implica schema válido. Impor limites de payload antes de materializar. Identificador SQL validado não substitui allowlist nem binding de valores. |
| Identifier / Str / Hasher | IDs temporais expõem tempo e não autorizam acesso. CSPRNG exige fonte nativa funcional. Não derivar segurança de comprimento curto ou slug. Hashing de senha exige política de custo própria. |
| Retry / Profiler / Clock | Retry exige idempotência e timeout interno; callbacks podem falhar. Profiler não mede RSS nem processos filhos; Clock usa relógio de parede. |
| CLI / LazyObject | Tratar falhas de streams e dados de terminal; lazy callbacks podem lançar no primeiro acesso e seguem restrições da engine, não uma validação completa antecipada. |

## Quais exceções podem propagar?

Tipos nativos são a fronteira inicial (`TypeError`, `ValueError`, `Error`).
Validações próprias normalmente usam InvalidArgumentException; falhas de I/O
usam RuntimeException. ProcessTimedOutException estende RuntimeException.
JsonException segue regras nativas, inclusive saída parcial quando solicitada.
Exceções de callbacks não são normalizadas em Retry, Profiler, LazyObject ou
RateLimiter. Application converte falha de handler em exit code 1; ScriptRunner
relata falhas no terminal. Não use ausência de @throws como promessa de sucesso:
veja [referência](API_REFERENCE.md) e os guias dos módulos.

## Como interpretar métricas?

Os [resultados reproduzíveis](../../benchmarks/results/SUMMARY.md) caracterizam
cache quente, tmpfs, quatro CPUs e builds locais, com Xdebug descarregado.
Contenção por chave e volume de histórico limitam RateLimiter. Stream mantém
baixo pico incremental na cópia em blocos; getContents e cast para string
materializam dados. Não há SLA geral de latência, throughput ou memória.
Não foram prometidos disco frio, cluster, RSS agregado ou parsing completo
de .env com base em medições de getter. [Reprodução e dados](../../benchmarks/README.md).
