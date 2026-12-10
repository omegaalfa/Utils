[English](../../CONTRIBUTING.md) | [Português (Brasil)](CONTRIBUTING.md)

# Como contribuir?

Use PHP 8.4 como versão mínima de sintaxe; valide também em 8.5 e 8.6. Instale
dependências de desenvolvimento com `composer install`; mantenha extensões
requeridas por PHPUnit e pelas ferramentas locais habilitadas. `pcntl_fork()`
permite executar o teste concorrente em vez de ignorá-lo. Cobertura precisa de
Xdebug em modo coverage ou outro driver suportado pelo PHPUnit.

## Quais gates executar?

```bash
composer validate --strict
composer audit
composer check-platform-reqs
composer quality
composer test-coverage
```

`composer quality` já contém validate/audit/platform/lint/test/PHPStan/CS Fixer;
os comandos isolados acima servem para diagnóstico e não precisam ser repetidos
na mesma árvore. Gates: coverage de linhas ≥95%; MSI global e Covered MSI
≥90% usando contagens sem arredondamento; PHPStan MAX em src/tests; lint e CS
Fixer sem erros; PHPUnit em PHP 8.4/8.5/8.6. Não criar exclusões ou testes sem
valor semântico para obter percentuais.

Durante implementação, rode testes direcionados. Consolide mudanças relevantes
antes de uma única execução integral final de `composer quality:full` (inclui
Infection). Se executar Infection separadamente, reutilize seu resultado válido
na validação, sem disparar outra rodada indiretamente. Documentação/benchmarks
sem alterações relevantes em produção/testes reutilizam baseline consolidada.
Erros/timeouts de mutação exigem triagem individual; sobrevivente não é
automaticamente defeito nem equivalente.

## Como propor mudanças de API?

Preserve assinaturas, parâmetros nomeados, tipos, exceções, chaves/ordem e
efeitos colaterais. Não adicione pacotes externos em runtime. Corrija defeitos
com reprodução e regressão semanticamente útil; documente alterações no guia
do módulo, referência de API e CHANGELOG. Propostas amplas devem discutir custo,
segurança e compatibilidade antes da implementação.

## Como alterar documentação e benchmarks?

Cada exemplo PHP deve carregar autoload, importar classes, inicializar suas
entradas e explicitar erros/cleanup. Execute exemplos em fixtures privadas;
não use arquivos reais do usuário. Assinaturas de referência usam blocos text,
não são exemplos executáveis. Documente o que foi executado e o que foi apenas
revisado. Para medições, siga [benchmarks/README.md](../../benchmarks/README.md), com
Xdebug descarregado e nenhuma outra carga de QA simultânea. Não extrapole
throughput local para produção ou compare contratos diferentes como equivalentes.
