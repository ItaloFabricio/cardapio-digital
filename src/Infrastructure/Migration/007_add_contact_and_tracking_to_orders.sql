-- Migration 007: contato do cliente e codigo de acompanhamento no pedido.
--
-- customer_name e customer_phone: o restaurante precisa saber quem chamar
-- quando o pedido ficar pronto. Coletamos SO o necessario (LGPD).
-- O telefone e guardado apenas com digitos (ate 15, padrao E.164).
--
-- tracking_code: codigo aleatorio de 32 caracteres (16 bytes em
-- hexadecimal) usado pelo cliente para acompanhar o pedido. Ele existe
-- para que o acompanhamento NAO dependa do id sequencial (1, 2, 3...),
-- que permitiria espiar pedidos de outras pessoas (falha IDOR).
-- ascii_bin: so tem letras e numeros, entao o indice fica 4x menor.
--
-- As tres colunas aceitam NULL porque ja existem pedidos gravados antes
-- desta migration. A obrigatoriedade para pedidos NOVOS e regra do
-- dominio (a classe Order), nao do banco.
--
-- Este e um ALTER TABLE: roda uma unica vez, controlado pela tabela
-- schema_migrations (veja MigrationRunner).

ALTER TABLE orders
    ADD COLUMN customer_name VARCHAR(100) NULL AFTER customer_id,
    ADD COLUMN customer_phone VARCHAR(20) NULL AFTER customer_name,
    ADD COLUMN tracking_code CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER customer_phone,
    ADD CONSTRAINT uq_orders_tracking_code UNIQUE (tracking_code);
