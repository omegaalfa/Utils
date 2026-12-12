[English](../../../src/EnvLoader/README.md) | [Português (Brasil)](EnvLoader.md)

# Configuração e ambiente

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\EnvLoader\EnvLoader;

require getcwd() . '/vendor/autoload.php';

try {
    $_ENV['EXAMPLE_PORT'] = '0008080';
    try {
        echo EnvLoader::getInt('EXAMPLE_PORT', 80), PHP_EOL;
        echo EnvLoader::get('EXAMPLE_MISSING', 'fallback'), PHP_EOL;
    } finally {
        unset($_ENV['EXAMPLE_PORT']);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

load() aceita arquivo ou diretório (.env), cwd por padrão. Arquivo opcional ausente é ignorado; required exige existência. Limite 1 MiB, lock compartilhado e cache por caminho canônico: arquivo já carregado não é reaplicado mesmo com overwrite. Precedência $_ENV → getenv() → $_SERVER; overwrite=false preserva valor existente utilizável. has() valida nome e existência escalar, mas string vazia faz require() lançar. getInt() aceita decimal negativo e zeros à esquerda, rejeita overflow, espaços e sinal +. Defaults são usados na ausência, não para mascarar valores inválidos. getBool() aceita 1/true/yes/on e 0/false/no/off, case-insensitive.

## Quais falhas e limites devo tratar?

InvalidArgumentException para sintaxe, nomes e getters incompatíveis; RuntimeException para ausência obrigatória, não escalar ou I/O inseguro. .env é configuração confiável, não entrada de usuário. Use strictPermissions:true e chmod 600 em POSIX; a verificação de permissões é ignorada no Windows. Não há interpolação de variáveis nem parser shell completo.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Presença, valores obrigatórios e cargas repetidas

`has()` informa a disponibilidade de um escalar, incluindo string vazia. Nesse
caso, `has()` retorna true e `get($key, 'fallback')` retorna `''`; `require()`
lança RuntimeException. `require()` aceita `'0'`, false booleano (convertido em
`'0'`) e espaços sem aplicar trim. Valores ausentes ou não escalares não são
valores obrigatórios utilizáveis; nomes inválidos geram InvalidArgumentException.

`overwrite: true` permite substituir variáveis existentes na primeira carga
bem-sucedida do arquivo. Não ignora o cache por caminho canônico do processo:
chamadas posteriores não releem alterações no arquivo, restauram variáveis
alteradas nem aplicam variáveis ignoradas na primeira carga. Carregar o
diretório e seu arquivo `.env` acessa a mesma entrada do cache. Outro arquivo
canônico pode fornecer novos valores com overwrite habilitado. Não há API para
limpar o cache ou forçar recarga.
