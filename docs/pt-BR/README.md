[English](../../README.md) | [Português (Brasil)](README.md)

<div align="center">

<img src="../../.github/assets/utils-banner.svg" alt="Omegaalfa Utils — modular PHP utilities" width="100%">

# Omegaalfa Utils

**Utilitários PHP pequenos, tipados e sem pacotes externos em runtime.**

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Tests](https://github.com/omegaalfa/Utils/actions/workflows/ci.yaml/badge.svg)](https://github.com/omegaalfa/Utils/actions/workflows/ci.yaml)
[![License](https://img.shields.io/badge/license-MIT-22C55E.svg)](../../LICENSE)
[![Runtime dependencies](https://img.shields.io/badge/runtime_dependencies-0-0EA5E9.svg)](../../composer.json)

Um ecossistema modular para scripts, aplicações CLI e microsserviços.

</div>

## Para que serve?

O Omegaalfa Utils reúne 21 componentes independentes para problemas recorrentes de infraestrutura PHP — de leitura de arrays e JSON até execução de processos, rate limiting e hashing seguro. O projeto prioriza APIs pequenas, comportamento explícito e baixo custo de adoção.

Cada módulo possui responsabilidade e documentação próprias. Você pode usar somente as APIs necessárias; nenhum framework, container ou ciclo de vida global é imposto pelo pacote.

<a id="instalação"></a>

## Como instalar?

Todos os módulos são distribuídos atualmente pelo mesmo pacote Composer:

```bash
composer require omegaalfa/utils
```

Requisitos:

| Requisito | Versão |
|---|---|
| PHP | 8.4 ou superior |
| Extensões obrigatórias adicionais | mbstring |
| Pacotes externos em runtime | Nenhum; extensões PHP continuam necessárias |
| Autoload | PSR-4; helpers globais são opt-in |

Compatibilidade validada em PHP **8.4, 8.5 e 8.6**, em Linux 64 bits.
Composer declara `php >=8.4`, sem limite superior; versões posteriores não
foram validadas. `ext-intl` não é necessária: transliteração usa mapa latino
limitado. Além de mbstring, os módulos usam recursos nativos como JSON, hash,
SPL, session e filter. Process/ScriptRunner requerem `proc_open` habilitado e
temporários graváveis; Session requer sessões disponíveis e save handler
configurado. `pcntl` é usado apenas em testes concorrentes, não em runtime.
Veja [limitações por módulo](OPERATIONS.md).

## Como executar o primeiro exemplo?

Salve como `example.php` na raiz que contém `vendor/` e execute `php example.php`:

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $data = ['user' => ['name' => 'Ada']];
    echo Json::encode(['name' => Arr::get($data, 'user.name')]), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

[Referência completa das APIs](API_REFERENCE.md): assinaturas, defaults,
nomes de parâmetros, propriedades públicas e PHPDocs. Cada guia abaixo contém
um exemplo completo e seus contratos de erro.

## Qual módulo escolher?

| Módulo | Responsabilidade | Use quando | Documentação |
|---|---|---|---|
| EnvLoader | Ler configuração de arquivos `.env` confiáveis | Scripts, CLIs e desenvolvimento local precisam carregar variáveis | [Guia do EnvLoader](modules/EnvLoader.md) |
| Stream | Encapsular resources nativos com leitura incremental | Você precisa manipular arquivos, memória, linhas ou CSV sem carregar tudo | [Guia de Stream](modules/Stream.md) |
| Session | Gerenciar a sessão nativa preservando tipos | Uma aplicação HTTP pequena precisa de uma API previsível sobre `$_SESSION` | [Guia de Session](modules/Session.md) |
| Helpers | Funções opcionais de texto, JSON e validação | Um script aceita importar explicitamente funções globais | [Guia de Helpers](modules/helpers.md) |
| Debug | Dump tipado com atalhos globais opcionais | Você precisa inspecionar valores durante o desenvolvimento | [Guia de Debug](modules/Debug.md) |
| Clock | Tempo atual injetável e determinístico | Regras temporais precisam ser testadas sem depender do relógio real | [Guia de Clock](modules/Clock.md) |
| LazyObject | Fachada tipada sobre lazy objects nativos | Construção ou hidratação cara deve ocorrer somente no primeiro uso | [Guia de LazyObject](modules/LazyObject.md) |
| ScriptRunner | Descobrir e executar scripts PHP por menu seguro | Rotinas locais precisam de navegação, isolamento e captura de resultado | [Guia de ScriptRunner](modules/ScriptRunner.md) |
| String Utils | Operações estáticas de string | Você precisa de consultas, slug, truncamento, random ou máscara | [Guia de String Utils](modules/Str.md) |
| Lock | Exclusão mútua entre processos locais | Uma operação não pode executar simultaneamente | [Guia de Lock](modules/Lock.md) |
| Profiler | Tempo, memória, chamadas e etapas | Você precisa localizar gargalos com dados reais | [Guia de Profiler](modules/Profiler.md) |
| Filesystem | Arquivos e diretórios com raiz isolada e operações previsíveis | Você precisa controlar caminhos, escrita, cópia, movimentação ou streams | [Guia de Filesystem](modules/Filesystem.md) |
| UUID e ULID | Identificadores únicos e ordenáveis por tempo | Você precisa gerar IDs sem depender do banco de dados | [Guia de UUID e ULID](modules/Identifier.md) |
| Retry | Repetição controlada de operações temporariamente instáveis | APIs, bancos ou filas podem falhar de forma transitória | [Guia de Retry](modules/Retry.md) |
| CLI | Comandos, argumentos, opções e saída de terminal | Você precisa estruturar ferramentas de linha de comando pequenas | [Guia de CLI](modules/Cli.md) |
| DTO | Objetos imutáveis e tipados para transporte de dados | Arrays sem contrato precisam virar dados previsíveis entre camadas | [Guia de DTO](modules/Dto.md) |
| Arr | Acesso e transformação de arrays com notação em ponto | Estruturas aninhadas precisam ser lidas ou reescritas sem mutação | [Guia de Arr](modules/Arr.md) |
| Process | Executar comandos sem shell, com timeout e captura de saída | Um binário externo precisa rodar com argumentos seguros e resultado previsível | [Guia de Process](modules/Process.md) |
| Hasher | Hash de senhas, HMAC e comparação nativa timing-safe | Você precisa das APIs nativas de senha e assinatura | [Guia de Hasher](modules/Hasher.md) |
| RateLimiter | Limite de tentativas por chave com janela deslizante | Login, APIs locais e cotas precisam bloquear abuso entre processos | [Guia de RateLimiter](modules/RateLimiter.md) |
| Json | Codificação e decodificação JSON com falhas explícitas | Payloads e configuração não devem tratar `false`/`null` silencioso | [Guia de Json](modules/Json.md) |

## Escolha rápida

```mermaid
flowchart TD
    A[Qual problema preciso resolver?]
    A -->|Configuração .env| B[EnvLoader]
    A -->|I/O incremental| C[Stream]
    A -->|Estado HTTP por usuário| D[Session]
    A -->|Transformação pequena| F[Helpers]
    A -->|Operações de texto| G[Str]
    A -->|Evitar execução simultânea| H[Lock]
    A -->|Localizar gargalos| I[Profiler]
    A -->|Operar arquivos com segurança| J[Filesystem]
    A -->|Gerar identificadores| K[UUID e ULID]
    A -->|Repetir falhas temporárias| L[Retry]
    A -->|Criar comandos| M[CLI]
    A -->|Transportar dados tipados| N[DTO]
    A -->|Inspecionar valores| O[Debug]
    A -->|Controlar o tempo em testes| P[Clock]
    A -->|Adiar construção de objetos| Q[LazyObject]
    A -->|Executar scripts por menu| R[ScriptRunner]
    A -->|Ler ou reescrever arrays aninhados| S[Arr]
    A -->|Rodar comando externo sem shell| T[Process]
    A -->|Hash de senha ou HMAC seguro| U[Hasher]
    A -->|Limitar tentativas por chave| V[RateLimiter]
    A -->|Codificar ou decodificar JSON| X[Json]
```

> [!IMPORTANT]
> Os módulos permanecem no mesmo pacote Composer; instale omegaalfa/utils e importe somente as APIs desejadas.

Os requisitos de ambiente são compartilhados enquanto os módulos estiverem no mesmo pacote. Helpers globais não são registrados automaticamente.

## Princípios do ecossistema

- zero pacotes externos em produção;
- tipos estritos e PHP moderno;
- namespaces PSR-4 sob `Omegaalfa\Utils`;
- falhas explícitas por exceptions;
- segurança por contrato: comandos sem shell, comparações em tempo constante e locks por arquivo;
- processamento incremental quando aplicável;
- ausência de integração obrigatória com frameworks;
- testes automatizados e PHPStan no nível máximo.

## Como desenvolver e validar?

```bash
composer install
composer check
composer test-coverage
composer audit
```

`composer check` executa os gates sem mutação (incluindo lint, testes,
PHPStan MAX e CS Fixer). `composer test-coverage` gera e verifica coverage
≥95%, exigindo driver de cobertura. `composer quality:full` inclui Infection:
reserve-o para validação final de mudanças relevantes; não o repita por
documentação ou benchmarks. Veja [guia de contribuição](CONTRIBUTING.md).

## Quais resultados de qualidade e desempenho foram comprovados?

Baseline local consolidada: **397 testes, 1270 asserções**
na matriz PHP 8.4/8.5/8.6; coverage **1659/1745 = 95,0716%**; MSI e Covered
MSI **2273/2515 = 90,3777%**, zero erros/timeouts. São resultados locais
datados, não uma promessa sobre cada ambiente ou CI remoto.

Nos benchmarks controlados da Fase 4, Stream::copyTo() com buffer padrão para
/dev/null manteve aproximadamente **34 KiB de pico incremental PHP** em
entradas de 1 KiB a 16 MiB. Não é RSS nem limite para CSV, linhas grandes ou
consumidores que acumulam dados. RateLimiter escala melhor em chaves distintas:
quatro workers atingiram cerca de 51–53 mil tentativas/s, contra 3,7–3,8 mil/s
na mesma chave com histórico crescente. Os cenários combinam volume e
contenção; números em tmpfs/cache quente não são SLA. [dados e metodologia](benchmarks/README.md).

## Quais limites de segurança e operação devo conhecer?

Process evita interpretação por shell, mas executa com as permissões do
usuário. Filesystem valida caminhos, mas não é sandbox contra alterações
hostis concorrentes. Locks e RateLimiter são cooperativos e dependem do mount,
sem coordenação distribuída. Sessões exigem política de cookie/CSRF/autorização
na aplicação; DTO exporta inclusive propriedades não públicas inicializadas.
Não exponha Debug em produção. Consulte [operação e segurança](OPERATIONS.md).

## Como contribuir?

Antes de propor um novo módulo, confirme que ele:

1. resolve uma responsabilidade pequena e bem definida;
2. não duplica uma solução nativa simples sem ganho claro;
3. não introduz dependência de runtime sem justificativa;
4. possui contratos tipados, testes e documentação independente;
5. não mistura responsabilidades de outro módulo.

Abra uma issue para discutir alterações amplas. Pull requests devem passar por `composer check` e `composer audit`.

Consulte o [guia de contribuição](../../CONTRIBUTING.md) e o [histórico ainda não publicado](../../CHANGELOG.md).

## Licença

Distribuído sob a [licença MIT](../../LICENSE).
