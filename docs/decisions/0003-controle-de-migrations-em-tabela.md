# ADR 0003: Controlar as migrations numa tabela (`schema_migrations`)

- **Status:** aceita
- **Data:** 2027-01-01
- **Fase:** 8

## Contexto

Até a Fase 7, o script `migrate.php` executava **todos** os arquivos `.sql` a cada vez. Isso só funcionava porque todas as migrations eram `CREATE TABLE IF NOT EXISTS`, que podem rodar várias vezes.

A Fase 8 exige migrations que **alteram** tabelas existentes (`ALTER TABLE ... ADD COLUMN`). Uma segunda execução falha:

```
ERROR 1060 (42S21): Duplicate column name 'customer_name'
```

## Decisão

- Criar a tabela `schema_migrations`, com uma linha para cada migration já aplicada.
- Criar a classe `MigrationRunner`, que lista as pendentes (`pending()`) e aplica uma de cada vez (`apply()`), registrando-a **depois** de o SQL dar certo.
- O `bin/migrate.php` passa a ser um script fino que só usa essa classe.
- Regras do projeto:
  1. Uma migration aplicada **nunca é editada**; muda-se o banco com uma nova migration.
  2. Cada migration contém **um único comando**, porque no MySQL comandos de estrutura não podem ser desfeitos por transação.
  3. Não há "desfazer" (*down*): o histórico só avança.

## Consequências

**Positivas**

- Cada migration roda exatamente uma vez.
- O estado do banco é consultável (`SELECT * FROM schema_migrations`).
- A lógica é testável sem um banco real (`bin/test-migration-runner.php`, com SQLite em memória).

**Negativas**

- Sem o *down*, corrigir um erro de estrutura exige uma nova migration.
- Na primeira execução em um banco que já existia, as migrations 001 a 005 rodam de novo e são registradas; é inofensivo porque são idempotentes.

## Alternativas consideradas

| Alternativa | Por que não agora |
|---|---|
| `ADD COLUMN IF NOT EXISTS` | Existe no MariaDB, mas não no MySQL 8; o projeto deve funcionar nos dois |
| Ferramentas prontas (Phinx, Doctrine Migrations) | Boas opções para projetos reais; aqui queremos entender o mecanismo antes de delegá-lo |
