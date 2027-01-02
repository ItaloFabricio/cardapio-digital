-- Migration 006: cria a tabela de usuarios da area administrativa.
--
-- Guarda quem pode entrar no painel (administrador e, no futuro,
-- colaborador). O CLIENTE NAO tem conta: faz o pedido sem login
-- (veja docs/decisions/0001-login-somente-administracao.md).
--
-- password_hash guarda o HASH da senha, nunca a senha. VARCHAR(255)
-- porque o PHP recomenda reservar esse espaco: o algoritmo padrao
-- pode mudar no futuro e gerar hashes maiores.
--
-- email tem tamanho 190 de proposito: e o maximo que cabe num indice
-- UNIQUE em tabelas utf8mb4 mais antigas (190 x 4 bytes = 760).
--
-- role repete os valores do Enum UserRole (defesa em profundidade, como
-- no CHECK dos cupons). Quando surgir um novo papel, uma nova migration
-- atualiza esta regra.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT chk_users_role CHECK (role IN ('admin', 'staff'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
