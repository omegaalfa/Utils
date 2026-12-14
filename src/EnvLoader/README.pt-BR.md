# EnvLoader — Configuração de ambiente confiável

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="EnvLoader: Configuração de ambiente confiável" width="100%">

Carregue um .env confiável uma vez por processo e leia configuração escalar com regras explícitas para inteiros, booleanos e valores obrigatórios.

## Quais problemas resolve?

- Carga única de arquivo confiável.
- Regras explícitas para ausente/vazio e acesso tipado.

Inicialize uma CLI local de .env privado e leia limites tipados. Prefira configuração injetada pelo deploy em workers persistentes de produção.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

getenv/putenv habilitados, arquivos locais legíveis e flock. Em produção, prefira injeção pelo gerenciador de processos ou provedor de segredos.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar EnvLoader?

Configuração injetada e tipada

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\EnvLoader\EnvLoader;

require getcwd() . '/vendor/autoload.php';

try {
    $_ENV['OMEGA_DOC_PORT'] = '05432';
    $_ENV['OMEGA_DOC_DEBUG'] = 'off';
    echo EnvLoader::getInt('OMEGA_DOC_PORT'), PHP_EOL;
    var_export(EnvLoader::getBool('OMEGA_DOC_DEBUG'));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como carregar uma fixture privada e observe a carga única?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\EnvLoader\EnvLoader;

require getcwd() . '/vendor/autoload.php';

try {
    $file = tempnam(sys_get_temp_dir(), 'omega-doc-env-');
    if ($file === false) { throw new RuntimeException('Cannot create fixture.'); }
    try {
        chmod($file, 0600);
        file_put_contents($file, "OMEGA_DOC_RETRIES=03\n");
        EnvLoader::load($file, required: true, overwrite: true, strictPermissions: true);
        $_ENV['OMEGA_DOC_RETRIES'] = '7';
        EnvLoader::load($file, overwrite: true);
        if (EnvLoader::getInt('OMEGA_DOC_RETRIES') !== 7) {
            throw new LogicException('A cached file was unexpectedly reapplied.');
        }
        echo EnvLoader::require('OMEGA_DOC_RETRIES'), PHP_EOL;
    } finally {
        unlink($file);
        unset($_ENV['OMEGA_DOC_RETRIES']);
        putenv('OMEGA_DOC_RETRIES');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- A precedência é $_ENV, getenv e $_SERVER. Um valor não escalar prioritário não é ignorado silenciosamente; has retorna false e get pode lançar exceção.
- Strings vazias estão presentes para has/get, mas require as rejeita. Zero e espaços são aceitos por require sem trim. Defaults só valem para ausência.
- Arquivos canônicos são cacheados após processamento bem-sucedido, inclusive se todas as variáveis foram ignoradas. overwrite só afeta a primeira carga; não recarrega edições nem restaura mudanças posteriores.
- Arquivos são limitados a 1 MiB. Suporta export opcional, BOM, valores em linha única com/sem aspas e comentários. Aspas duplas desfazem escape de aspas/barra invertida apenas; não há multilinha, interpolação ou avaliação geral de escapes.
- getInt aceita sinal negativo e zeros à esquerda; rejeita sinal positivo/espaços e valores fora da faixa inteira PHP. getBool aceita 1/0, true/false, yes/no e on/off sem distinguir maiúsculas, mas sem trim.

## Quais práticas evitar ou adotar?

- Ative strictPermissions em .env: no Unix, sem bits de grupo/outros; Windows ignora essa validação. Parsing não é sandbox.
- Não exponha segredos em logs de exceção; diagnósticos podem incluir chaves e caminhos. A carga modifica o ambiente do processo e $_ENV.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

Controle histórico PHP 8.4 de getInt no rótulo 1 KiB: mediana 460 ns e p95 650 ns. Mede acesso escalar repetido, não parsing, carga de arquivos ou ambientes grandes.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="envloader"></a>
### `Omegaalfa\Utils\EnvLoader\EnvLoader`

[Código](EnvLoader.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="envloader-load"></a>`static load(?string $path = null, bool $required = false, bool $overwrite = false, bool $strictPermissions = false): void` | `void` | Carregue arquivo confiável ou diretório/.env, com opções de obrigatório/sobrescrita inicial/permissões Unix; caminho canônico é cacheado. | InvalidArgumentException; RuntimeException; nativo filesystem erros |
| <a id="envloader-has"></a>`static has(string $key): bool` | `bool` | Valide a chave e indique escalar resolvível, inclusive string vazia; não verifica conteúdo não vazio. | InvalidArgumentException |
| <a id="envloader-get"></a>`static get(string $key, ?string $default = null): ?string` | `?string` | Retorne string escalar preservando vazios; use default só na ausência; rejeite não escalares. Tipos PHPDoc: `return: string\|null`. | InvalidArgumentException; RuntimeException |
| <a id="envloader-require"></a>`static require(string $key): string` | `string` | Retorne string escalar não vazia; aceite zero e espaços sem alteração. | InvalidArgumentException; RuntimeException |
| <a id="envloader-getint"></a>`static getInt(string $key, ?int $default = null): ?int` | `?int` | Leia inteiro decimal com sinal negativo e zeros à esquerda; default só para ausente, rejeite overflow/sinal positivo/espaços. Tipos PHPDoc: `return: int\|null`. | InvalidArgumentException; RuntimeException |
| <a id="envloader-getbool"></a>`static getBool(string $key, ?bool $default = null): ?bool` | `?bool` | Leia 1/0, true/false, yes/no, on/off sem trim; default só para ausente. Tipos PHPDoc: `return: bool\|null`. | InvalidArgumentException; RuntimeException |

## Como compor e verificar os contratos?

Módulos relacionados: [Retry](../Retry/README.pt-BR.md), [Process](../Process/README.pt-BR.md).

Contratos exercitados nos testes existentes: [EnvLoaderTest.php](../../tests/EnvLoader/EnvLoaderTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
