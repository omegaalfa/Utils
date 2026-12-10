# Instruções de engenharia — omegaalfa/utils
## Quality gates e conclusão

Uma mudança só está pronta quando todos os gates aplicáveis passam:

- Para release, PHPUnit e cobertura de linhas ≥95%; ela não deve ser alcançada
  por exclusões ou testes sem valor semântico.
- MSI global e Covered MSI ≥90%.
- PHPStan `level: max` sem diagnósticos em `src/` e `tests/`.
- `composer validate --strict`, `composer audit`, `composer check-platform-reqs`,
  lint e CS Fixer com exit code zero.
- Matriz CI verde em PHP 8.4, 8.5 e 8.6.
- Erros e timeouts do Infection precisam de triagem individual. Um relatório de
  mutação com esses diagnósticos não é `READY` enquanto não houver causa
  reproduzível, decisão aprovada e risco residual documentado.
- Documentação, changelog e roadmap descrevem qualquer mudança de contrato.

Durante uma fase de auditoria, registrar a baseline antes de editar configuração
e não corrigir produção antes da aprovação do roadmap correspondente.

## Disciplina de Engenharia (Regras de Karpathy)
1. **Pense antes de programar:** Explicite premissas, aponte casos de borda ou ambiguidades antes de alterar qualquer arquivo.
2. **Mantenha simples:** Escreva o mínimo de código necessário para resolver o problema com clareza, sem abstrações especulativas ou over-engineering.
3. **Mexa apenas no que foi pedido:** Faça alterações cirúrgicas. Não refatore, reformate ou altere trechos não relacionados à tarefa.
4. **Prove que funciona:** Valide cada mudança executando testes, comandos de verificação ou análise estática antes de encerrar.
