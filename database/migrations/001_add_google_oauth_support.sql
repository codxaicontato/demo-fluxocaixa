-- Migration: Adicionar suporte para autenticação com Google OAuth
-- Data: 2026-02-06
-- Descrição: Adiciona campo google_id na tabela usuarios e configurações do Google OAuth

-- Adicionar coluna para armazenar o ID único do Google
ALTER TABLE usuarios ADD COLUMN google_id VARCHAR(255) NULL;

-- Criar índice para busca rápida por google_id
CREATE INDEX IF NOT EXISTS idx_usuarios_google_id ON usuarios(google_id);

-- Inserir configurações do Google OAuth na tabela configuracoes
INSERT INTO configuracoes (chave, valor, updated_at) 
VALUES ('google_oauth_client_id', '[SEU_CLIENT_ID]', datetime('now'));

INSERT INTO configuracoes (chave, valor, updated_at) 
VALUES ('google_oauth_client_secret', '[SEU_CLIENT_SECRET]', datetime('now'));

INSERT INTO configuracoes (chave, valor, updated_at) 
VALUES ('google_oauth_redirect_uri', 'http://localhost:8090/auth/google/callback', datetime('now'));
