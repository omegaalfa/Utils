[English](../../../src/Session/README.md) | [Português (Brasil)](Session.md)

# Sessões nativas

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    $session = new Session(cookieOptions: ['secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    try {
        $session->set('example', ['name' => 'Ada']);
        $user = $session->get('example');
        $session->delete('example');
    } finally {
        $session->close();
    }
    echo $user['name'], PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Construtor inicia por padrão; autoStart:false apenas cria fachada. instance() é singleton com defaults; start() é no-op se já ativa e não reaplica opções. Exige iniciar antes de saída. Valores preservam tipos; null conta como chave existente. Operações de dados exigem sessão ativa e chave não vazia. pull() lê/remove; regenerate() troca ID; close() grava/libera lock e depois operações exigem nova sessão. destroy() expira cookie quando usado e destrói estado. Cookies desabilitados evitam session_set_cookie_params(); opções ainda são validadas ao iniciar.

## Quais falhas e limites devo tratar?

InvalidArgumentException para chave/opções; RuntimeException para sessão inativa, headers enviados ou falha nativa. Cookies secure/httponly/SameSite não substituem CSRF, autorização ou regeneração após login. Secure automático usa $_SERVER['HTTPS'], não interpreta proxy headers; configure explicitamente atrás de proxy. Use save handler confiável; duração do lock depende dele.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).
