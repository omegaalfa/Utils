# LazyObject — Inicialização adiada nativa de objetos

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="LazyObject: Inicialização adiada nativa de objetos" width="100%">

Crie proxies ou ghosts lazy nativos preservando o tipo do objeto; inicialize estado caro somente quando o engine exigir.

## Quais problemas resolve?

- Preservação do tipo nativo do objeto.
- Construção separada por proxy e ghost no próprio objeto.

Adie hidratação de catálogos/serviços raramente usados até o acesso aos dados; trate falhas na fronteira da aplicação.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Suporte lazy nativo de Reflection no PHP 8.4. Classes concretas de usuário são o uso normal; classes internas e incomuns seguem restrições do engine.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar LazyObject?

Adie um construtor concreto

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\LazyObject\LazyObject;

require getcwd() . '/vendor/autoload.php';

final class Catalog
{
    public function __construct(public string $status) {}
}

try {
    $calls = 0;
    $service = LazyObject::proxy(Catalog::class, static function (Catalog $proxy) use (&$calls): object {
        ++$calls;
        return new Catalog('catalog-ready');
    });
    if ($calls !== 0) { throw new LogicException('Construction was not deferred.'); }
    echo $service->status, PHP_EOL;
    if ($calls !== 1) { throw new LogicException('Unexpected initialization count.'); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como hidratar um ghost no próprio objeto?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\LazyObject\LazyObject;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

final class Profile
{
    public function __construct(public string $name, public bool $active) {}
}

try {
    $payload = '{"name":"Ada","active":true}';
    $profile = LazyObject::ghost(Profile::class, static function (Profile $ghost) use ($payload): void {
        $data = Json::decode($payload);
        if (!is_array($data) || !is_string($data['name'] ?? null) || !is_bool($data['active'] ?? null)) {
            throw new UnexpectedValueException('Invalid profile payload.');
        }
        $ghost->__construct($data['name'], $data['active']);
    });
    echo $profile->name, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- A fábrica proxy recebe o proxy e deve retornar objeto real compatível com o engine. O inicializador ghost recebe o ghost, retorna void e o inicializa no próprio lugar.
- Passar um objeto seleciona sua classe; não devolve nem copia seu estado. Interfaces, traits, enums e classes abstratas/desconhecidas são rejeitadas; regras do engine ainda podem rejeitar classes estruturalmente válidas.
- A inicialização depende do engine: acesso a propriedades, clone ou serialização podem acioná-la. Objetos sem estado podem não ficar lazy. Opções são encaminhadas sem alteração; opções incompatíveis podem gerar ReflectionException.
- Exceções da fábrica/inicializador propagam; uma inicialização malsucedida pode ser tentada novamente no próximo acesso. Metadados Reflection são cacheados por classe; instâncias inicializadas são independentes.

## Quais práticas evitar ou adotar?

- Não dependa de laziness para impor autorização ou ocultar exceções. Torne efeitos externos idempotentes se a inicialização puder falhar.
- Use proxy para construir instância real e ghost para hidratação no próprio objeto. Não presuma que toda chamada de método inicializa.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="lazyobject"></a>
### `Omegaalfa\Utils\LazyObject\LazyObject`

[Código](LazyObject.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="lazyobject-proxy"></a>`static proxy(object\|string $class, Closure $factory, int $options = 0): object` | `object` | Reflita classe concreta/tipo do objeto e crie proxy nativo com Closure(proxy): object e opções inalteradas. Tipos PHPDoc: `$class: class-string<T>\|T; return: T`. | InvalidArgumentException; Error; ReflectionException; fábrica Throwable |
| <a id="lazyobject-ghost"></a>`static ghost(object\|string $class, Closure $initializer, int $options = 0): object` | `object` | Crie ghost lazy nativo com Closure(ghost): void; aplicam-se regras e opções do engine. Tipos PHPDoc: `$class: class-string<T>\|T; return: T`. | InvalidArgumentException; Error; ReflectionException; inicializador Throwable |

## Como compor e verificar os contratos?

Módulos relacionados: [Dto](../Dto/README.pt-BR.md), [Profiler](../Profiler/README.pt-BR.md).

Contratos exercitados nos testes existentes: [LazyObjectTest.php](../../tests/LazyObject/LazyObjectTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
