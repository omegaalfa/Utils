# Session — Acesso tipado a sessões nativas PHP

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Session: Acesso tipado a sessões nativas PHP" width="100%">

Preserve tipos PHP na sessão e controle explicitamente ciclo de vida, política de cookies e liberação antecipada do lock.

## Quais problemas resolve?

- Dados de sessão com tipos preservados.
- Cookies, regeneração e fechamento antecipado explícitos.

Mantenha preferências pequenas de usuários autenticados e mensagens temporárias. Feche a sessão antes de chamar serviços externos.

## Quais são os requisitos?

PHP 8.4/8.5/8.6. O pacote exige mbstring, mesmo quando este módulo não a chama diretamente. Sem pacotes externos em runtime. Instale `omegaalfa/utils` conforme o [README principal](../../docs/pt-BR/README.md).

Sessões nativas habilitadas e save handler configurado; início/regeneração/destruição de cookie devem ocorrer antes do envio de cabeçalhos.

Salve cada exemplo separadamente como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. Exemplos criam apenas dados sintéticos; não apontam a diretórios reais de produção. O checkout também funciona após `composer install`.

## Quick Start: como usar Session?

Configure antes de iniciar e feche cedo

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    ini_set('session.use_strict_mode', '1');
    $session = new Session(autoStart: false);
    $session->start(['secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    try {
        $session->set('order', ['id' => 'ORD-42', 'units' => 2]);
        $order = $session->get('order');
    } finally { $session->close(); }
    var_export($order);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Como consumir uma mensagem temporária e destrua antes da saída?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    ini_set('session.use_strict_mode', '1');
    $session = new Session(cookieOptions: ['secure' => true, 'samesite' => 'Strict']);
    try {
        $session->regenerate();
        $session->set('flash', 'Order accepted.');
        $flash = $session->pull('flash', 'No message.');
        if ($session->has('flash')) { throw new LogicException('Flash value was not removed.'); }
        $session->destroy();
    } finally { $session->close(); }
    echo $flash, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Avançado: Como preserve null sem aplicar default?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Session\Session;

require getcwd() . '/vendor/autoload.php';

try {
    ini_set('session.use_strict_mode', '1');
    $session = new Session(cookieOptions: ['secure' => true]);
    try {
        $session->set('optional', null);
        if (!$session->has('optional') || $session->get('optional', 'fallback') !== null) {
            throw new LogicException('Missing and null were confused.');
        }
        $session->destroy();
    } finally { $session->close(); }
    echo 'Null was preserved.', PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos e limites devo preservar?

- A construção inicia por padrão; instance é singleton da execução PHP atual. start é idempotente se já ativa e não reaplica opções de cookie.
- Configure session.use_strict_mode=1 antes de qualquer início, inclusive automático. A classe preserva o INI; cookieOptions não configuram diretivas INI de sessão.
- Defaults: lifetime=0, path=/, domínio vazio, httponly=true e SameSite=Lax; secure segue $_SERVER[HTTPS]. Configure secure explicitamente atrás de proxies TLS confiáveis. SameSite=None exige secure=true.
- Valores null permanecem presentes para has/get. Métodos de dados e regenerate/destroy exigem sessão ativa. close grava e libera o lock do handler; é seguro quando inativa, mas dados posteriores exigem novo start.
- destroy limpa os dados, destrói o estado no servidor e tenta expirar o cookie quando cookies estão habilitados. Falhas podem deixar alterações parciais; não há rollback transacional.

## Quais práticas evitar ou adotar?

- Regenere após autenticação válida antes de enviar saída e feche antes de I/O externo lento para reduzir contenção na mesma sessão.
- Valores da sessão não são escapados nem autorizados. Escape na saída e não armazene credenciais, payloads grandes ou objetos serializados não confiáveis.

As exceções indicadas abaixo são específicas da biblioteca e das chamadas mostradas; não formam uma lista fechada. TypeError, ValueError, falhas do SO/extensões e exceções de código do usuário podem propagar. Não suprima falhas de I/O ou dados inválidos como sucesso.

### Quais opções de cookie são aceitas?

| Chave | Tipo/default | Restrição |
|---|---|---|
| `lifetime` | `int`, `0` | Não negativo; duração do cookie, não TTL do armazenamento |
| `path` | `string`, `/` | Encaminhado ao PHP |
| `domain` | `string`, `''` | Encaminhado ao PHP |
| `secure` | `bool`, derivado de HTTPS | HTTPS deve ser string não vazia diferente de `off`; configure explicitamente atrás de proxy confiável |
| `httponly` | `bool`, `true` | Tipo booleano obrigatório |
| `samesite` | `string`, `Lax` | Somente `Lax`, `Strict`, `None`; `None` exige secure=true |

Chaves extras são descartadas; estas opções não configuram INI. Um start com sessão já ativa não reaplica opções.

## Qual é a referência completa da API?

As assinaturas abaixo vêm do código atual e preservam nomes de parâmetros. `—` indica ausência de retorno declarado (por exemplo, construtor), ou ausência de exceção explícita na coluna de falhas; não garante que falhas nativas sejam impossíveis. Tipos PHPDoc refinam arrays, callables e resources; não são validação de schema em runtime. T representa o tipo concreto e TResult o retorno inferido da operação.

<a id="session"></a>
### `Omegaalfa\Utils\Session\Session`

[Código](Session.php).

| Método, parâmetros nomeados e defaults | Retorno | Contrato | Exceções/falhas |
|---|---|---|---|
| <a id="session-__construct"></a>`__construct(bool $autoStart = true, array $cookieOptions = [])` | `—` | Inicie opcionalmente com opções de cookie fornecidas; autoStart padrão true. Tipos PHPDoc: `$cookieOptions: array<string, mixed>`. | InvalidArgumentException; RuntimeException |
| <a id="session-instance"></a>`static instance(): Omegaalfa\Utils\Session\Session` | `Omegaalfa\Utils\Session\Session` | Retorne Session compartilhada na execução PHP atual, iniciando automaticamente no primeiro acesso. Tipos PHPDoc: `return: self`. | InvalidArgumentException; RuntimeException |
| <a id="session-start"></a>`start(array $cookieOptions = []): void` | `void` | Inicie se inativa, preservando INI de strict mode; opções de cookie só se aplicam antes do início real. Tipos PHPDoc: `$cookieOptions: array<string, mixed>`. | InvalidArgumentException; RuntimeException; nativo session erros |
| <a id="session-regenerate"></a>`regenerate(bool $deleteOldSession = true): void` | `void` | Regenere ID da sessão ativa, apagando estado antigo por padrão. | RuntimeException |
| <a id="session-set"></a>`set(string $key, mixed $value): void` | `void` | Armazene valor sem coerção/escape em chave não vazia de sessão ativa. | InvalidArgumentException; RuntimeException |
| <a id="session-get"></a>`get(string $key, mixed $default = null): mixed` | `mixed` | Retorne valor existente, inclusive null; default só se chave ausente. | InvalidArgumentException; RuntimeException |
| <a id="session-has"></a>`has(string $key): bool` | `bool` | Confira chave com array_key_exists, portanto null armazenado está presente. | InvalidArgumentException; RuntimeException |
| <a id="session-delete"></a>`delete(string $key): void` | `void` | Remova chave não vazia; ausente não causa erro se sessão ativa. | InvalidArgumentException; RuntimeException |
| <a id="session-pull"></a>`pull(string $key, mixed $default = null): mixed` | `mixed` | Obtenha valor/default e remova a chave da sessão ativa. | InvalidArgumentException; RuntimeException |
| <a id="session-clear"></a>`clear(): void` | `void` | Substitua dados da sessão ativa por array vazio, sem destruir ID. | RuntimeException |
| <a id="session-getall"></a>`getAll(): array` | `array` | Retorne todos os dados ativos com os tipos PHP originais. Tipos PHPDoc: `return: array<array-key, mixed>`. | RuntimeException |
| <a id="session-all"></a>`all(): array` | `array` | Alias de getAll; exige sessão ativa. Tipos PHPDoc: `return: array<array-key, mixed>`. | RuntimeException |
| <a id="session-close"></a>`close(): void` | `void` | Grave e libere lock da sessão ativa; sem efeito quando inativa. | RuntimeException |
| <a id="session-destroy"></a>`destroy(): void` | `void` | Limpe/destrua estado ativo e expire cookie se habilitado; deve preceder cabeçalhos se usar cookies. | RuntimeException; nativo session/cookie erros |

## Como compor e verificar os contratos?

Módulos relacionados: [Process](../Process/README.pt-BR.md), [Json](../Json/README.pt-BR.md).

Contratos exercitados nos testes existentes: [SessionTest.php](../../tests/Session/SessionTest.php).

[Índice da API](../../docs/pt-BR/API_REFERENCE.md) · [Limitações operacionais](../../docs/pt-BR/OPERATIONS.md).
