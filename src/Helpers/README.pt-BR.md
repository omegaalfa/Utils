# Helpers — Funções globais com inclusão explícita

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Helpers: Funções globais com inclusão explícita" width="100%">

Adicione funções globais pequenas de texto, validação, JSON e debug para compatibilidade legada somente com inclusão explícita da aplicação.

## Quais problemas resolve?

- Entradas de compatibilidade opt-in.
- Validação tipada sem sanitização silenciosa.

Dê suporte a aplicação legada que já chama funções globais enquanto código reutilizável novo adota classes com namespace.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

O autoload Composer deve ser carregado primeiro. helpers/functions.php e helpers/debug.php são entradas opt-in separadas; mbstring segue o requisito do pacote.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Helpers?

Inclua helpers de texto e validação explicitamente

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    $source = (new ReflectionClass(Str::class))->getFileName();
    if (!is_string($source)) { throw new RuntimeException('Cannot locate the installed package.'); }
    require_once dirname($source, 3) . '/helpers/functions.php';
    echo slugify('Relatório de São Paulo'), PHP_EOL;
    $limit = filter_validate_int('25');
    if ($limit === null) { throw new InvalidArgumentException('Invalid limit.'); }
    echo $limit, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como rejeitar raízes JSON escalares e inclua debug separadamente?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $source = (new ReflectionClass(Json::class))->getFileName();
    if (!is_string($source)) { throw new RuntimeException('Cannot locate the installed package.'); }
    require_once dirname($source, 3) . '/helpers/functions.php';
    require_once dirname($source, 3) . '/helpers/debug.php';
    try {
        jsonToArray('42', throw: true);
        throw new LogicException('Scalar root was unexpectedly accepted.');
    } catch (UnexpectedValueException $expected) {
        dump_debug(['rejected' => 'scalar JSON root']);
    }
    echo arrayToJson(['order' => 'ORD-42'], throw: true), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Definições usam function_exists. Se outro pacote já definiu um nome, sua implementação prevalece; a inclusão não garante estes contratos em namespace global conflituoso.
- Validadores filter_validate_* retornam valores tipados ou null; não sanitizam entradas inválidas. A validação de email faz trim antes. Inteiros seguem FILTER_VALIDATE_INT, diferente da normalização de zeros do EnvLoader.
- filter_validate_sql verifica apenas um identificador ASCII simples. Não escapa SQL, não aceita identificadores qualificados, não vincula valores nem autoriza tabelas.
- arrayToJson/jsonToArray retornam null em falhas JSON previstas por padrão; throw:true expõe exceções. jsonToArray aceita somente raízes array/objeto e rejeita escalares mesmo sendo JSON válido.
- timestamp usa o fuso solicitado sem alterar o fuso global. LatinText é classe interna: mapeamento latino limitado, mantendo caracteres não mapeados; prefira Str nas APIs públicas de texto.

## Quais práticas evitar ou adotar?

- Prefira classes com namespace em bibliotecas reutilizáveis. Inclua globais em um único bootstrap da aplicação e verifique conflitos.
- Use prepared statements para valores SQL e allowlist de identificadores; a validação isolada não impede injeção SQL.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="latintext"></a>
### `Omegaalfa\Utils\Helpers\LatinText`

[Código](LatinText.php).

Classe interna; o método público é inventariado, mas não é API estável para extensão.

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="latintext-transliterate"></a>`static transliterate(string $value): string` | `string` | API interna: mapeie bytes latinos suportados com strtr; mantenha os demais; sem contrato público estável de extensão. | — |

### Funções globais opt-in

| Função e parâmetros | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="function-removeracentos"></a>`removerAcentos(string $string): string` | `string` | Translitere latim suportado e remova símbolos fora de letras/dígitos/espaços ASCII. | — |
| <a id="function-slugify"></a>`slugify(string $string): string` | `string` | Delegue a Str::slugify com separador padrão. | InvalidArgumentException; RuntimeException |
| <a id="function-normalizarespacos"></a>`normalizarEspacos(string $string): string` | `string` | Aplique trim e reduza espaços Unicode; falha de regex por UTF-8 inválido devolve entrada com trim. | — |
| <a id="function-filter_validate_int"></a>`filter_validate_int(string\|int $value): ?int` | `?int` | Use FILTER_VALIDATE_INT nativo sem sanitizar; retorne int ou null; zeros à esquerda seguem regras nativas. | — |
| <a id="function-filter_validate_float"></a>`filter_validate_float(string\|int\|float $value): ?float` | `?float` | Use FILTER_VALIDATE_FLOAT nativo; retorne float ou null, sem modificar entrada inválida. | — |
| <a id="function-filter_validate_email"></a>`filter_validate_email(string $email): ?string` | `?string` | Aplique trim no endereço e valide com FILTER_VALIDATE_EMAIL; retorne string validada ou null. | — |
| <a id="function-filter_validate_sql"></a>`filter_validate_sql(string $identifier): ?string` | `?string` | Aceite identificador ASCII iniciado por letra/underscore; retorne original ou null; não escapa SQL. | — |
| <a id="function-timestamp"></a>`timestamp(string $timezone = 'America/Sao_Paulo'): string` | `string` | Formate instante civil atual como Y-m-d H:i:s no fuso fornecido sem alterar o fuso global. | DateInvalidTimeZoneException |
| <a id="function-arraytojson"></a>`arrayToJson(array $array, bool $throw = false): ?string` | `?string` | Codifique array com Json; retorne null em JsonException, salvo throw=true, que relança. | JsonException com throw=true; serialização callback erros |
| <a id="function-jsontoarray"></a>`jsonToArray(string $json, bool $throw = false): ?array` | `?array` | Decodifique somente raízes objeto/array; padrão null para entrada malformada/escalar, ou exponha erros com throw=true. | JsonException; UnexpectedValueException com throw=true |
| <a id="function-dump_debug"></a>`dump_debug(mixed ...$values): void` | `void` | Alias global opt-in de Debug::dump sem término. | var_dump / __debugInfo erros |
| <a id="function-ss"></a>`ss(mixed ...$values): void` | `void` | Alias global opt-in de Debug::ss. | var_dump / __debugInfo erros |
| <a id="function-dd"></a>`dd(mixed ...$values): never` | `never` | Alias global opt-in de Debug::dd; termina com código 1. | var_dump / __debugInfo erros; exit(1) |

## Como compor e verificar os contratos?

Módulos relacionados: [Str](../Str/README.pt-BR.md), [Json](../Json/README.pt-BR.md), [Debug](../Debug/README.pt-BR.md).

Contratos exercitados nos testes existentes: [FunctionsTest.php](../../tests/Helpers/FunctionsTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
