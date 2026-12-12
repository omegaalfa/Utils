[English](../../../src/Dto/README.md) | [Português (Brasil)](Dto.md)

# DTOs readonly

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Dto\DataTransferObject;

require getcwd() . '/vendor/autoload.php';

try {
    final readonly class ExampleUserData extends DataTransferObject
    {
        public function __construct(public string $name, public int $age) {}
    }
    $data = ExampleUserData::fromArray(['name' => 'Ada', 'age' => 36]);
    $updated = $data->with(['age' => 37]);
    echo json_encode($updated, JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Base abstrata readonly implementa JsonSerializable. fromArray() e with() usam argumentos nomeados do construtor; chaves/tipos devem corresponder a ele. toArray() inclui propriedades inicializadas não estáticas retornadas por Reflection, inclusive privadas da classe concreta e protegidas herdadas: não armazene segredos que não devam ser exportados. Conversão rasa, não recursiva; propriedades com nomes iguais podem colidir na representação por nome. with() cria nova instância, não clona o estado fora do construtor.

## Quais falhas e limites devo tratar?

TypeError/ArgumentCountError/Error nativos para dados incompatíveis; ReflectionException pode propagar na exportação. json_encode() pode lançar JsonException quando usado com JSON_THROW_ON_ERROR.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Casos de borda do construtor e da herança

`fromArray()` encaminha as chaves diretamente como argumentos nomeados ao
construtor. Chaves desconhecidas geram `Error` nativo em construtores não
variádicos; parâmetros obrigatórios ausentes geram `ArgumentCountError`, e tipos
incompatíveis geram `TypeError`. Um construtor variádico pode aceitar nomes
extras. `with()` segue as mesmas regras, sem descartar chaves ou normalizar
exceções silenciosamente.

Propriedades inicializadas não promovidas também são exportadas. Funcionam com
`with()` se seus nomes corresponderem aos parâmetros do construtor. Uma
propriedade calculada como `label`, ausente do construtor, é exportada, mas faz
`with()` falhar por argumento nomeado desconhecido. Propriedades não
inicializadas são omitidas; `with()` reconstrói o estado em vez de cloná-lo.

Reflection inclui propriedades privadas declaradas na classe concreta e
propriedades públicas/protegidas herdadas, mas omite privadas dos ancestrais.
Assim, um DTO filho pode expor segredos protegidos herdados enquanto `with()`
falha se o construtor herdado exigir um valor privado omitido. `readonly` impede
reatribuição, mas não divulgação nem mutação interna de objetos referenciados.
`jsonSerialize()` e `json_encode($dto)` usam a mesma exportação.

Não armazene segredos em DTOs destinados à serialização genérica. Exportar
somente propriedades públicas ou uniformizar a exceção de validação alteraria
os contratos existentes; essas mudanças não foram implementadas. Restringir a
exportação também exige decidir separadamente como `with()` reconstruirá o
estado privado do construtor.
