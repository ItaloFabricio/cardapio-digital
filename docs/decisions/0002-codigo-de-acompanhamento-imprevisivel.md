# ADR 0002: Acompanhar o pedido por um código imprevisível, não pelo id

- **Status:** aceita
- **Data:** 2027-01-01
- **Fase:** 8

## Contexto

Como o cliente não tem conta (ADR 0001), ele precisa de outra forma de consultar o status do pedido. A solução ingênua seria `GET /orders/{id}` com o id numérico do banco.

Ids sequenciais (1, 2, 3...) são **previsíveis**: quem conhece o seu pedido `42` pode testar o `43`, o `44`... e ler pedidos de outras pessoas, com nome e telefone. Essa falha se chama **IDOR** (referência direta insegura a objeto) e aparece no OWASP API Security Top 10 como falha de autorização no nível do objeto.

## Decisão

- Cada pedido novo recebe um **código de acompanhamento**: 16 bytes aleatórios de um gerador criptograficamente seguro (`random_bytes`), escritos em hexadecimal (32 caracteres, 128 bits de aleatoriedade).
- A consulta pública usará o **código**, nunca o id.
- A coluna `orders.tracking_code` é `UNIQUE` e usa o conjunto de caracteres `ascii`.
- A coluna aceita `NULL` porque existem pedidos anteriores à mudança; para pedidos **novos**, o código é obrigatório por regra do domínio.

## Consequências

**Positivas**

- Adivinhar um código válido é impraticável (1 chance em 2^128).
- O acompanhamento funciona sem login e sem expor o id interno.

**Negativas**

- Quem perde o código não consegue consultar o pedido (o restaurante encontra pelo nome e telefone).
- O código precisa ser tratado como um segredo: não vai para logs de acesso, por exemplo.

## Alternativas consideradas

| Alternativa | Por que não |
|---|---|
| Consultar pelo id numérico | Permite enumerar pedidos de terceiros (IDOR) |
| Código curto e amigável (ex.: `A7K2`) | Pequeno demais: poucas combinações, fácil de adivinhar por tentativa |
| `uniqid()` ou `rand()` | Não são criptograficamente seguros; o resultado pode ser previsto |
| UUID v4 | Também serve; preferimos `random_bytes` por ser mais simples e sem dependência |
