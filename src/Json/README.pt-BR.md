# Json — JSON com falhas explícitas

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Json: JSON com falhas explícitas" width="100%">

Codifique e decodifique payloads sem aceitar JSON malformado silenciosamente. Valide a sintaxe sem construir o valor PHP decodificado.

## Quais problemas resolve?

- Codificação/decodificação com exceções.
- Validação exclusiva de sintaxe.

Decodifique webhooks e grave configurações de tamanho controlado. Valide separadamente a estrutura do domínio.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Funções JSON nativas, incluindo json_validate; sem framework de serialização ou validador de schema.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Json?

Confira a estrutura decodificada

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $payload = Json::decode('{"order":"ORD-42","units":2}');
    if (!is_array($payload) || !is_string($payload['order'] ?? null) || !is_int($payload['units'] ?? null)) {
        throw new UnexpectedValueException('Invalid order shape.');
    }
    echo Json::encode($payload, JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como tratar JSON parcial nativo explicitamente?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $values = ['known' => 'ok', 'nonFinite' => INF];
    try {
        Json::encode($values);
        throw new LogicException('Non-finite float unexpectedly encoded.');
    } catch (JsonException $expected) {
        echo 'Strict encoding rejected the value.', PHP_EOL;
    }
    $partial = Json::encode($values, JSON_PARTIAL_OUTPUT_ON_ERROR);
    if ($partial !== '{"known":"ok","nonFinite":0}') {
        throw new LogicException('Unexpected native partial-output contract.');
    }
    echo $partial, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- encode sempre adiciona JSON_THROW_ON_ERROR, com profundidade 512. JSON_PARTIAL_OUTPUT_ON_ERROR nativo tem precedência e pode retornar saída parcial sem lançar exceção.
- decode usa arrays associativos para objetos por padrão; false retorna objetos stdClass. JSON null e raízes escalares válidas são aceitos.
- isValid verifica apenas a sintaxe. Não estabelece campos obrigatórios, tipos, autorização, regras de negócio UTF-8 ou correção semântica.

## Quais práticas evitar ou adotar?

- Decodifique uma vez quando precisar do valor; evite validar e depois decodificar o mesmo documento.
- Use saída parcial apenas se suas substituições forem aceitáveis; não a persista silenciosamente como dados financeiros ou de segurança completos.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## O que os benchmarks comprovam?

decode histórico PHP 8.4 de 1 MiB: mediana 708397 ns, p95 882532 ns e pico incremental 1053080 bytes; decode nativo com flags/profundidade/modo equivalentes teve mediana 708554 ns. Não estabelece vantagem geral de velocidade.

Referências históricas da Fase 4: três rodadas, cinco warmups e 30 amostras por caso; Docker Bookworm, CPUs 0–3, quota de quatro CPUs, 512 MiB, sem Xdebug/JIT. Medianas e p95 agregados por rodadas não equivalem a percentil global. Não são SLA nem novas medições deste checkout. O estudo lazy usa cinco/dez amostras e está incompleto; seus dados não devem ser misturados com a matriz anterior.

Memória refere-se à alocação PHP incremental, não RSS. Cache, extensões, wrappers e serviços do host limitam a generalização. Consulte [metodologia](../../benchmarks/README.md) e [resultados com limitações](../../benchmarks/results/SUMMARY.md).

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="json"></a>
### `Omegaalfa\Utils\Json\Json`

[Código](Json.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="json-encode"></a>`static encode(mixed $value, int $flags = 0): string` | `string` | Codifique com profundidade 512 e flags mais JSON_THROW_ON_ERROR; saída parcial pode prevalecer sobre exceção. | JsonException; JsonSerializable callback erros |
| <a id="json-decode"></a>`static decode(string $json, bool $associative = true): mixed` | `mixed` | Decodifique com profundidade 512; associative=true usa arrays para objetos e false usa stdClass; raízes escalares são válidas. | JsonException |
| <a id="json-isvalid"></a>`static isValid(string $json): bool` | `bool` | Valide sintaxe JSON com profundidade 512 sem construir valor decodificado. | — |

## Como compor e verificar os contratos?

Módulos relacionados: [Arr](../Arr/README.pt-BR.md), [Stream](../Stream/README.pt-BR.md), [Dto](../Dto/README.pt-BR.md).

Contratos exercitados nos testes existentes: [JsonTest.php](../../tests/Json/JsonTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
