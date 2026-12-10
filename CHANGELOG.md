# Changelog

## Unreleased

Este histórico descreve a árvore de trabalho consolidada nas fases de auditoria;
não atribui versão, tag ou data de publicação a mudanças ainda não lançadas.

### Correções

- Process rejeita timeouts não finitos; null continua permitindo espera sem teto.
- RateLimiter::tooManyAttempts() consulta sem criar/podar/regravar estado, com
  lock compartilhado em arquivo existente; remaining() continua podando e gravando.
- EnvLoader::getInt() rejeita overflow e preserva inteiros válidos/zeros à esquerda.
- Retry evita overflow na conversão nativa para microssegundos; sleeper injetado
  continua recebendo milissegundos.
- Session evita configurar parâmetros de cookie quando cookies estão desabilitados.

### Infraestrutura e testes

- Scripts Composer e validação para PHP 8.4/8.5/8.6; PHPStan MAX; requisito
  ext-intl removido após validação da Fase 2. ext-mbstring permanece requerido.
- Coverage consolidada em 95,0716%; MSI/Covered MSI 90,3777%; zero timeouts
  de mutação na validação final da Fase 3.3.
- Benchmarks seriais/concorrentes reproduzíveis da Fase 4; sem otimização de
  produção aplicada por métricas exploratórias.

### Documentação

- Referência de assinaturas públicas, exemplos completos por módulo, requisitos
  de instalação e limitações de segurança/operação alinhados ao código atual.
- JSON parcial documentado conforme precedência nativa; Process continua
  rejeitando argumentos vazios; UUID/ULID documentam faixa de 48 bits e 64 bits.
- Contribuição e uso dos gates esclarecem quando reutilizar resultados de mutação.

Não foi reconstruído histórico de releases sem evidência de tags/publicações.
