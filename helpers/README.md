<p align="center"><img src="../.github/assets/utils-banner.svg" alt="Omegaalfa Utils — modular PHP utilities" width="100%"></p>

# Helpers

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.4-777BB4?logo=php&logoColor=white)](https://www.php.net/) [![License](https://img.shields.io/badge/license-MIT-22C55E.svg)](../LICENSE)

> Funções globais opcionais para texto, validação, JSON e tempo.

[← Portal do ecossistema](../README.md)

## Introdução

Os helpers oferecem operações diretas para scripts que não justificam objetos dedicados. Para evitar colisões globais, eles não são carregados automaticamente pelo Composer.

Use-os quando nomes globais e contratos pequenos forem aceitáveis. Não os use como camada de validação de domínio, segurança SQL, serializador configurável, biblioteca Unicode completa ou substituto de componentes especializados.

## Principais recursos

- ✅ carregamento explícito e opt-in;
- ✅ proteção contra redeclaração;
- ✅ tipos estritos;
- ✅ normalização de texto sem extensão adicional;
- ✅ validação sem alteração silenciosa;
- ✅ JSON em uma única passagem para decode;
- ✅ timestamp com timezone sem alterar configuração global;
- ❌ funções globais não são isoladas por namespace;
- ❌ transliteração não cobre todos os alfabetos Unicode;
- ❌ validação SQL não processa consultas.

## Instalação

```bash
composer require omegaalfa/utils
```

Depois do autoload, importe conscientemente o arquivo de helpers:

## Início rápido

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/vendor/omegaalfa/utils/helpers/functions.php';

$slug = slugify('Olá, São Paulo!');
$email = filter_validate_email('developer@example.com');
$json = arrayToJson(['slug' => $slug, 'email' => $email]);

echo $json;
```

Resultado:

```json
{"slug":"ola-sao-paulo","email":"developer@example.com"}
```

## Conceitos

### Funções globais protegidas

Cada declaração usa `function_exists()`. Se a aplicação declarar uma função de mesmo nome antes do autoload, a implementação da aplicação prevalece. Isso evita fatal error, mas significa que o comportamento pode variar conforme a ordem de carregamento.

### Validar não é sanitizar

Os helpers `filter_validate_*` retornam o valor tipado quando válido e `null` quando inválido. Eles não removem partes da entrada para produzir outro valor.

### JSON e passagem única

`arrayToJson()` e `jsonToArray()` delegam ao módulo [Json](../src/Json/README.md), mantendo o contrato leniente dos helpers: sem exceptions quando `throw: false` (retornam `null`), e propagação de `JsonException`/`UnexpectedValueException` com `throw: true`. Executar `json_validate()` antes duplicaria o parsing quando o conteúdo precisa ser materializado.

## Casos de uso

### Texto para URL

```php
$title = '  Introdução ao PHP 8.4 — Guia rápido  ';

$slug = slugify(normalizarEspacos($title));
// introducao-ao-php-8-4-guia-rapido
```

### Validação de entrada

```php
$port = filter_validate_int($_GET['port'] ?? '');
$price = filter_validate_float($_POST['price'] ?? '');
$email = filter_validate_email($_POST['email'] ?? '');

if ($port === null || $email === null) {
    http_response_code(422);
}
```

### Identificador SQL allow-listed

```php
$requestedColumn = filter_validate_sql($_GET['sort'] ?? '');

$allowed = ['name', 'created_at'];
if ($requestedColumn === null || !in_array($requestedColumn, $allowed, true)) {
    $requestedColumn = 'created_at';
}

$sql = "SELECT id, name FROM users ORDER BY {$requestedColumn}";
```

> [!WARNING]
> Isso vale apenas para identificadores allow-listed. Valores pertencem a prepared statements.

### JSON com tratamento simples

```php
$payload = jsonToArray($requestBody);

if ($payload === null) {
    http_response_code(400);
    echo 'Expected a JSON object or array.';
}
```

### JSON com exceptions

```php
try {
    $payload = jsonToArray($requestBody, throw: true);
} catch (JsonException | UnexpectedValueException $exception) {
    // JSON inválido ou raiz escalar.
}
```

### Horário sem estado global

```php
$createdAt = timestamp();      // America/Sao_Paulo
$utc = timestamp('UTC');

// date_default_timezone_get() não é modificado.
```

## Guia completo da API

### Texto

| Função | Retorno | Contrato |
|---|---|---|
| `slugify(string $string)` | `string` | Translitera caracteres latinos conhecidos, substitui grupos não alfanuméricos por hífen e converte ASCII para minúsculas. |
| `removerAcentos(string $string)` | `string` | Translitera o mapa latino interno e remove tudo que não seja letra ASCII, número ou espaço comum. |
| `normalizarEspacos(string $string)` | `string` | Aplica trim e reduz whitespace Unicode consecutivo a um espaço. Em UTF-8 inválido, preserva o conteúdo interno e aplica trim. |

### Validação

| Função | Retorno | Contrato |
|---|---|---|
| `filter_validate_int(int|string $value)` | `?int` | Inteiro válido ou `null`; não aceita `42px`. |
| `filter_validate_float(int|float|string $value)` | `?float` | Float reconhecido pelo filtro nativo ou `null`. |
| `filter_validate_email(string $email)` | `?string` | Remove espaços externos e valida; não corrige endereço inválido. |
| `filter_validate_sql(string $identifier)` | `?string` | Aceita somente `[A-Za-z_][A-Za-z0-9_]*`; não aceita ponto, quoting ou SQL completo. |

### JSON e tempo

| Função | Retorno | Exceptions |
|---|---|---|
| `arrayToJson(array $array, bool $throw = false)` | `?string` | Com `throw: true`, propaga `JsonException`; caso contrário retorna `null`. |
| `jsonToArray(string $json, bool $throw = false)` | `?array` | Exige objeto ou array na raiz. Pode lançar `JsonException` ou `UnexpectedValueException`. |
| `timestamp(string $timezone = 'America/Sao_Paulo')` | `string` | Formato `Y-m-d H:i:s`; timezone inválido gera exception nativa de `DateTimeZone`. |

## Fluxo interno de JSON

```mermaid
flowchart TD
    A[jsonToArray] --> B[Json::decode]
    B -->|JsonException| C{throw?}
    C -->|não| N[null]
    C -->|sim| P[propaga JsonException]
    B -->|valor| F{resultado é array?}
    F -->|não e throw=false| N
    F -->|não e throw=true| G[UnexpectedValueException]
    F -->|sim| H[array]
```

## Problemas que resolve

Sem os helpers, scripts repetem regex, filtros e tratamento de erro JSON. Com eles, há contratos uniformes e retornos tipados para operações pequenas.

## Comparações

- **Funções nativas:** continuam preferíveis quando já expressam exatamente o contrato.
- **Symfony String/UID/Validator e similares:** cobrem Unicode e validação avançada, com dependências e escopo maiores.
- **Helpers:** adequados para regras deliberadamente restritas e zero dependências.

## Performance

Não há benchmark publicado. `jsonToArray()` usa uma passagem e evita exceptions no caminho padrão inválido. Regex e transliteração percorrem a entrada linearmente; a tabela de transliteração é uma constante da classe interna.

## Melhores práticas

- compare retornos validadores com `null`, não com falsy;
- aplique allow-list depois de validar identificador SQL;
- use prepared statements para valores;
- use `jsonToArray(..., throw: true)` quando exceptions fizerem parte do fluxo;
- escape texto no contexto de saída;
- prefira classes namespaced se a aplicação não aceitar funções globais.

## FAQ

**Por que `jsonToArray('null')` retorna null?** Porque a função exige array ou objeto na raiz.

**`removerAcentos()` preserva pontuação?** Não.

**`filter_validate_sql()` impede SQL injection?** Não; ele só valida um identificador simples.

**Os helpers podem colidir com um framework?** A declaração não colide, mas a primeira função carregada prevalece.

## Troubleshooting

| Sintoma | Causa | Solução |
|---|---|---|
| Helper possui comportamento inesperado | Função homônima já existia | Verifique `ReflectionFunction` e ordem do autoload. |
| `jsonToArray()` retorna null para string JSON | Raiz escalar | Use `json_decode()` se escalares forem válidos no domínio. |
| Email internacional retorna null | Limites do `FILTER_VALIDATE_EMAIL` | Use validador especializado conforme requisito. |
| Caracteres desaparecem no slug | Fora do mapa latino | Adote componente Unicode especializado. |

## Oportunidades de melhoria

- Nomes totalmente em inglês e consistentes melhorariam DX em projetos internacionais, mas exigiriam estratégia de compatibilidade.
- Funções namespaced reduziriam colisões globais.
- Para dumps, use o módulo [Debug](../src/Debug/README.md), também opt-in.
- Um helper `isJson()` só agregaria valor se documentasse claramente o uso isolado de `json_validate()`.
- Transliteração Unicode completa exigiria `intl` ou dependência, contrariando o perfil atual.
- Benchmarks de JSON e slug poderiam validar ganhos em cargas reais.

## Contribuição

Execute `composer check`. Helpers novos precisam justificar por que uma função nativa não basta e incluir casos de borda.

## Licença

[MIT](../LICENSE)
