# ADR 0001: Login apenas para a administração; o cliente faz pedido sem conta

- **Status:** aceita
- **Data:** 2027-01-01
- **Fase:** 8

## Contexto

O sistema precisa proteger as ações administrativas (alterar o status de um pedido, gerenciar produtos e cupons). Também era preciso decidir se o **cliente** teria conta.

Um cardápio digital costuma ser usado na hora, por quem está no restaurante: a pessoa abre o cardápio (muitas vezes por um QR code), escolhe e pede. Cada passo extra, como criar conta, confirmar e-mail e lembrar senha, aumenta a chance de desistência.

A tabela `orders` já nasceu com `customer_id` **opcional**, e a API já **não aceita** `customerId` vindo do corpo da requisição.

## Decisão

1. Apenas a **administração** (papéis `admin` e `staff`) faz login, com e-mail e senha.
2. O **cliente não tem conta**: faz o pedido informando somente **nome** e **telefone** de contato.
3. A conta do cliente fica como recurso **opcional** para uma fase futura (Fase 10), como um novo papel no mesmo sistema de login.

## Consequências

**Positivas**

- Menos atrito para quem pede.
- Menos dados pessoais guardados (princípio da necessidade da LGPD) e menos senhas para proteger.
- A Fase 8 fica menor e mais segura.
- A Fase 10 pode adicionar o papel `customer` sem reescrever o login.

**Negativas**

- O cliente não tem histórico de pedidos nem dados salvos.
- O acompanhamento do pedido precisa de outro mecanismo (veja o ADR 0002).

## Alternativas consideradas

| Alternativa | Por que não |
|---|---|
| Login obrigatório para todos | Atrito alto e mais dados sensíveis, sem benefício real para consumo no local |
| Login do cliente já na Fase 8 | Fase muito longa e mais superfície de ataque, sem necessidade imediata |
| Tabelas separadas (`admins` e `customers`) | Duplicaria a lógica de senha e login; um único `users` com `role` resolve |
