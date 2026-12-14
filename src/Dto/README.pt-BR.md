# Dto — Objetos readonly para transferência de dados

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Dto: Objetos readonly para transferência de dados" width="100%">

Defina mensagens tipadas por construtor e crie cópias modificadas. A exportação é rasa e segue deliberadamente o contrato atual de visibilidade via Reflection.

## Quais problemas resolve?

- Tipos PHP impostos pelo construtor.
- Reconstrução explícita em vez de alteração no objeto.

Transfira mensagens tipadas entre camadas e crie DTOs públicos de resposta com escopo limitado. Modele estado sensível separadamente.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Estenda a classe abstrata readonly com uma classe readonly; são usados Reflection e JsonSerializable nativos.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Dto?

Mensagem imutável de pedido

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Dto\DataTransferObject;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

final readonly class OrderMessage extends DataTransferObject
{
    public function __construct(public string $orderId, public int $units) {}
}

try {
    $dto = OrderMessage::fromArray(['orderId' => 'ORD-42', 'units' => 2]);
    $updated = $dto->with(['units' => 3]);
    if ($dto->units !== 2 || $updated->units !== 3) {
        throw new LogicException('Unexpected immutable update.');
    }
    echo Json::encode($updated), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como verificar o risco de visibilidade antes de exportar?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Dto\DataTransferObject;

require getcwd() . '/vendor/autoload.php';

final readonly class InternalMessage extends DataTransferObject
{
    public function __construct(public string $label, private string $internal) {}
}

try {
    $message = new InternalMessage('visible', 'synthetic-internal-value');
    $data = $message->toArray();
    if (($data['internal'] ?? null) !== 'synthetic-internal-value') {
        throw new LogicException('Unexpected visibility contract.');
    }
    $public = ['label' => $message->label]; // Explicit response projection.
    var_export($public);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- fromArray encaminha todas as chaves ao construtor por desempacotamento nativo. Argumentos nomeados desconhecidos geram Error nativo, salvo construtor variádico; argumentos ausentes/incorretos mantêm as exceções nativas.
- toArray/jsonSerialize incluem propriedades não estáticas inicializadas visíveis a ReflectionObject: privadas da classe concreta e protegidas/públicas herdadas. Privadas de ancestrais e não inicializadas são omitidas. Esses métodos podem expor segredos.
- with reconstrói a partir da exportação e substituições. Propriedades derivadas não aceitas pelo construtor podem gerar Error de argumento desconhecido; entradas privadas ancestrais omitidas podem gerar ArgumentCountError.
- Readonly impede reatribuição dos campos, não a mutação dos objetos contidos. with reconstrói, não clona estados arbitrários de inicialização.

## Quais práticas evitar ou adotar?

- Use DTOs de resposta específicos com campos não sensíveis. Não serialize um DTO apenas porque os campos sensíveis são privados.
- Mantenha nomes das propriedades exportadas alinhados aos parâmetros do construtor ao usar with.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="datatransferobject"></a>
### `Omegaalfa\Utils\Dto\DataTransferObject`

[Código](DataTransferObject.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="datatransferobject-fromarray"></a>`static fromArray(array $data): static` | `static` | Encaminhe todos os dados nomeados ao construtor concreto; valem defaults, tipos e argumentos nativos. Tipos PHPDoc: `$data: array<string, mixed>`. | Error; TypeError; ArgumentCountError; construtor Throwable |
| <a id="datatransferobject-toarray"></a>`toArray(): array` | `array` | Exporte superficialmente propriedades não estáticas inicializadas visíveis à Reflection, inclusive não públicas. Tipos PHPDoc: `return: array<string, mixed>`. | ReflectionException |
| <a id="datatransferobject-with"></a>`with(array $changes): static` | `static` | Reconstrua com array_replace(exportação, changes); chaves exportadas devem ser aceitas pelo construtor. Tipos PHPDoc: `$changes: array<string, mixed>`. | ReflectionException; Error; TypeError; ArgumentCountError; construtor Throwable |
| <a id="datatransferobject-jsonserialize"></a>`jsonSerialize(): array` | `array` | Retorne a mesma exportação rasa de toArray; não é fronteira para filtrar segredos. Tipos PHPDoc: `return: array<string, mixed>`. | ReflectionException |

## Como compor e verificar os contratos?

Módulos relacionados: [Json](../Json/README.pt-BR.md), [Arr](../Arr/README.pt-BR.md).

Contratos exercitados nos testes existentes: [DataTransferObjectTest.php](../../tests/Dto/DataTransferObjectTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
