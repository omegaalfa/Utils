# Hasher — Hashes de senhas e assinaturas com chave

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Hasher: Hashes de senhas e assinaturas com chave" width="100%">

Use primitivas nativas para senhas e HMAC por operações tipadas explícitas; compare assinaturas esperadas e recebidas com hash_equals.

## Quais problemas resolve?

- Algoritmos de senha nativos e rehash.
- HMAC binário e comparação com esperado primeiro.

Armazene hashes de login e verifique assinaturas de webhook sobre bytes exatos da requisição. Mantenha chaves fora do repositório.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Funções nativas de hash/senhas; algoritmos disponíveis dependem do build PHP (consulte password_algos).

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Hasher?

Verifique um hash de senha

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Hasher\Hasher;

require getcwd() . '/vendor/autoload.php';

try {
    $hash = Hasher::passwordHash('synthetic-example-password');
    if (!Hasher::passwordVerify('synthetic-example-password', $hash)) {
        throw new LogicException('Password verification failed.');
    }
    var_export(Hasher::passwordNeedsRehash($hash));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como assinar bytes JSON exatos com chave binária?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Hasher\Hasher;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $key = random_bytes(32); // Demo only: production must reuse a securely stored key.
    $body = Json::encode(['event' => 'order.created', 'id' => 'ORD-42']);
    $signature = Hasher::hmac($body, $key);
    if (!Hasher::hmacVerify($body, $key, $signature)) {
        throw new RuntimeException('Signature mismatch.');
    }
    echo 'Signature verified.', PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- Chaves HMAC aceitam bytes binários, inclusive NUL, mas não podem ser vazias. O algoritmo deve constar em hash_hmac_algos. Assinaturas binárias e hexadecimais são formatos distintos.
- Opções e falhas de senhas seguem PHP nativo após validar o algoritmo. PASSWORD_DEFAULT pode mudar entre versões; armazene o hash completo e verifique rehash após login válido.
- equals delega a hash_equals com o valor esperado primeiro. Isso não elimina diferenças de tempo por comprimentos distintos ou pela lógica ao redor.

## Quais práticas evitar ou adotar?

- Carregue uma chave HMAC persistente de configuração confiável; rotacioná-la invalida assinaturas existentes se o protocolo não tiver versões de chave.
- Não use HMAC como criptografia ou hash rápido para armazenar senhas. Não registre senhas ou chaves em texto puro.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="hasher"></a>
### `Omegaalfa\Utils\Hasher\Hasher`

[Código](Hasher.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="hasher-passwordhash"></a>`static passwordHash(string $password, string $algorithm = Omegaalfa\Utils\Hasher\PASSWORD_DEFAULT, array $options = []): string` | `string` | Gere hash da senha com algoritmo nativo suportado e opções próprias dele. Tipos PHPDoc: `$options: array<string, mixed>`. | InvalidArgumentException; nativo ValueError/Error |
| <a id="hasher-passwordverify"></a>`static passwordVerify(string $password, string $hash): bool` | `bool` | Verifique texto puro contra hash nativo armazenado; divergência retorna false. | nativo password API erros |
| <a id="hasher-passwordneedsrehash"></a>`static passwordNeedsRehash(string $hash, string $algorithm = Omegaalfa\Utils\Hasher\PASSWORD_DEFAULT, array $options = []): bool` | `bool` | Compare parâmetros do hash ao algoritmo/opções suportados selecionados. Tipos PHPDoc: `$options: array<string, mixed>`. | InvalidArgumentException; nativo password API erros |
| <a id="hasher-hmac"></a>`static hmac(string $payload, string $key, string $algorithm = 'sha256', bool $raw = false): string` | `string` | Assine bytes exatos de payload/key; chave não vazia e algoritmo suportado; raw seleciona saída binária. | InvalidArgumentException |
| <a id="hasher-hmacverify"></a>`static hmacVerify(string $payload, string $key, string $signature, string $algorithm = 'sha256', bool $raw = false): bool` | `bool` | Recalcule no formato escolhido e compare primeiro a assinatura esperada usando equals. | InvalidArgumentException |
| <a id="hasher-equals"></a>`static equals(string $known, string $given): bool` | `bool` | Delegue bytes esperados known e recebidos given a hash_equals; comprimentos diferentes falham. | — |

## Como compor e verificar os contratos?

Módulos relacionados: [EnvLoader](../EnvLoader/README.pt-BR.md), [Json](../Json/README.pt-BR.md).

Contratos exercitados nos testes existentes: [HasherTest.php](../../tests/Hasher/HasherTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
