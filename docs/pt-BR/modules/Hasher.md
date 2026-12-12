[English](../../../src/Hasher/README.md) | [Português (Brasil)](Hasher.md)

# Senhas e HMAC

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Hasher\Hasher;

require getcwd() . '/vendor/autoload.php';

try {
    $password = 'example-passphrase';
    $hash = Hasher::passwordHash($password, PASSWORD_DEFAULT, ['cost' => 4]);
    var_export(Hasher::passwordVerify($password, $hash));
    $body = '{"event":"created"}';
    $key = 'example-only-secret';
    $signature = Hasher::hmac($body, $key);
    var_export(Hasher::hmacVerify($body, $key, $signature));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

passwordHash()/passwordVerify()/passwordNeedsRehash() delegam aos algoritmos nativos disponíveis em password_algos(). O cost=4 do exemplo reduz apenas o custo da demonstração: escolha parâmetros de produção medindo seu ambiente. Não use o exemplo como política de senha. hmac()/hmacVerify() usam payload e chave em bytes; somente chave vazia é rejeitada; chaves binárias não vazias, inclusive com NUL, são passadas sem alteração a hash_hmac(). equals() usa hash_equals(); raw=true produz assinatura binária.

## Quais falhas e limites devo tratar?

InvalidArgumentException para algoritmo/chave inválidos; erros nativos de opções/password_hash podem propagar. Comparação timing-safe não torna toda a aplicação constante em tempo. Use segredo real protegido e protocolo antirreplay para webhooks.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
