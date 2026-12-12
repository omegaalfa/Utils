[English](../../../src/Stream/README.md) | [Português (Brasil)](Stream.md)

# I/O incremental

Componente do pacote `omegaalfa/utils`, PHP 8.4/8.5/8.6, sem pacote externo em runtime. Instalação e extensões no [README principal](../../../README.md).

## Como usar?

Salve este exemplo como `example.php` na raiz da aplicação (onde está `vendor/`) e execute `php example.php` nessa raiz. O exemplo também funciona no checkout com `composer install` concluído.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;

require getcwd() . '/vendor/autoload.php';

try {
    $source = new Stream('php://temp', 'r+b');
    $target = new Stream('php://temp', 'r+b');
    try {
        $source->write("first\nsecond\n");
        $source->rewind();
        echo 'Bytes: ', $source->copyTo($target), PHP_EOL;
        foreach ($target->lines() as $line) {
            echo $line;
        }
    } finally {
        $source->close();
        $target->close();
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Quais contratos devo preservar?

Construtor/attach() assumem propriedade do resource; close()/destrutor o fecham. detach() transfere responsabilidade ao chamador. attach() fecha o anterior após validar/abrir o novo: não reanexe o mesmo handle. read(0) retorna vazio; read() e write() podem ser parciais. copyTo(Stream $out, int $bufferSize=8192) parte da posição atual, completa writes parciais e lança se destino aceitar zero; read vazio encerra o loop somente no EOF; antes dele lança RuntimeException imediatamente. Não é bomba não bloqueante/event loop. lines()/csvRows() rebobinam por padrão; use rewind:false se não seekable. Generator valida no consumo; limite de CSV/linha é o registro completo, não bufferSize. getContents()/cast string materializam conteúdo; cast captura RuntimeException e retorna vazio.

## Quais falhas e limites devo tratar?

InvalidArgumentException para resource/buffer/controles inválidos; RuntimeException para stream fechado, modo incompatível ou I/O/seek falho. Acesso a URI não é confinado: valide protocolo/caminho de entrada. buffer não limita memória do consumidor nem de php://temp que pode migrar para disco.

## Onde consultar todas as assinaturas?

A [referência completa](../API_REFERENCE.md) lista todos os métodos declarados, parâmetros nomeados, defaults, tipos, propriedades públicas e anotações PHPDoc. Consulte também o [código deste módulo](.) e as [limitações operacionais](../OPERATIONS.md).

## Qual eficiência de memória foi medida?

Nos [resultados reproduzíveis](../../../benchmarks/results/SUMMARY.md), copiar para /dev/null com buffer padrão manteve pico incremental de aproximadamente 34 KiB de alocações PHP, entre 1 KiB e 16 MiB de entrada, nos três runtimes. read() materializado de 16 MiB usou cerca de 16 MiB adicionais. São resultados de contratos distintos, em tmpfs/cache quente; não medem RSS nem garantem memória constante para linhas/CSV gigantes ou consumidores que acumulam dados.

## Integridade da cópia e modos de stream

`copyTo()` deixa de retornar sucesso parcial quando a origem retorna string
vazia antes do EOF. Lança RuntimeException sem repetir a leitura ou aguardar;
bytes já escritos permanecem no destino. Não há rollback. EOF (inclusive quando
atingido por uma leitura vazia) continua sendo término normal, e escritas parciais
no destino continuam sendo completadas. Isso não adiciona suporte assíncrono:
leituras bloqueantes nativas ainda podem bloquear conforme o wrapper configurado.

`isWritable()` retorna false quando o modo nos metadados é vazio. Suporte a
wrappers existentes, assinaturas públicas e modos não vazios reconhecidos de
leitura/escrita permanecem preservados.
