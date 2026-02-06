# Configuração do Google OAuth - FluxoCaixa

Este documento descreve como configurar a autenticação com Google OAuth 2.0 no sistema FluxoCaixa.

## Pré-requisitos

- Conta Google (para acessar o Google Cloud Console)
- Sistema FluxoCaixa instalado e rodando
- Acesso ao banco de dados SQLite

## Passo 1: Instalar Dependências

Execute o comando para instalar a biblioteca Guzzle HTTP (necessária para comunicação com a API do Google):

```bash
cd /usr/local/workspace/recebido
composer install
```

Se o Guzzle não estiver listado no composer.lock, execute:

```bash
composer require guzzlehttp/guzzle:^7.8
```

## Passo 2: Aplicar Migration

Execute o script de migration para adicionar suporte ao Google OAuth no banco de dados:

```bash
php database/migrate_google_oauth.php
```

Este script irá:
- Adicionar o campo `google_id` na tabela `usuarios`
- Criar índice para busca rápida por `google_id`
- Inserir configurações iniciais do Google OAuth na tabela `configuracoes`

## Passo 3: Criar Projeto no Google Cloud Console

1. Acesse https://console.cloud.google.com/

2. Crie um novo projeto ou selecione um existente

3. No menu lateral, acesse **APIs e Serviços** → **Credenciais**

4. Clique em **+ CRIAR CREDENCIAIS** → **ID do cliente OAuth**

5. Se for a primeira vez, você precisará configurar a **Tela de consentimento OAuth**:
   - Tipo de usuário: **Externo** (para testes) ou **Interno** (se for G Suite)
   - Nome do aplicativo: **FluxoCaixa**
   - E-mail de suporte: seu e-mail
   - Domínios autorizados: (deixe em branco para desenvolvimento local)
   - Informações de contato do desenvolvedor: seu e-mail
   - Clique em **Salvar e continuar**

6. Em **Escopos**, adicione:
   - `../auth/userinfo.email`
   - `../auth/userinfo.profile`
   - `openid`

7. Volte para **Credenciais** e crie o **ID do cliente OAuth**:
   - Tipo de aplicativo: **Aplicativo da Web**
   - Nome: **FluxoCaixa Web Client**
   - URIs de redirecionamento autorizados:
     - http://localhost:8090/auth/google/callback
     - (adicione outras URLs de produção quando necessário)

8. Clique em **CRIAR**

9. Copie o **Client ID** e o **Client Secret** fornecidos

## Passo 4: Configurar Credenciais no Banco de Dados

Execute os seguintes comandos SQL no banco de dados ou use um cliente SQLite:

```sql
UPDATE configuracoes 
SET valor = 'SEU_CLIENT_ID_AQUI' 
WHERE chave = 'google_oauth_client_id';

UPDATE configuracoes 
SET valor = 'SEU_CLIENT_SECRET_AQUI' 
WHERE chave = 'google_oauth_client_secret';
```

### Via Linha de Comando (SQLite):

```bash
cd /usr/local/workspace/recebido
sqlite3 database/database.sqlite

UPDATE configuracoes SET valor = 'SEU_CLIENT_ID_AQUI' WHERE chave = 'google_oauth_client_id';
UPDATE configuracoes SET valor = 'SEU_CLIENT_SECRET_AQUI' WHERE chave = 'google_oauth_client_secret';

.quit
```

## Passo 5: Testar a Autenticação

1. Inicie o servidor (se ainda não estiver rodando):
   ```bash
   docker-compose up -d
   # ou
   php -S 0.0.0.0:8090 -t public
   ```

2. Acesse http://localhost:8090/login

3. Clique no botão **"Entrar com Google"**

4. Você será redirecionado para a página de login do Google

5. Após autorizar, você será redirecionado de volta ao sistema e estará autenticado

## Cenários de Teste

### Teste 1: Login com Usuário Existente
- Use um e-mail já cadastrado no sistema
- Faça login pelo Google
- Deve autenticar e redirecionar para o dashboard

### Teste 2: Primeiro Login (Criação Automática de Conta)
- Use um e-mail que NÃO está cadastrado
- Faça login pelo Google
- Uma nova conta deve ser criada automaticamente com perfil "Operador"
- Deve exibir mensagem de boas-vindas

### Teste 3: Cancelamento
- Clique em "Entrar com Google"
- Na tela do Google, clique em "Cancelar"
- Deve voltar para a tela de login com mensagem informativa

## Arquivos Criados/Modificados

### Novos Arquivos:
- `src/Services/GoogleOAuthService.php` - Serviço de integração com Google OAuth
- `database/migrations/001_add_google_oauth_support.sql` - Migration
- `database/migrate_google_oauth.php` - Script para aplicar a migration
- `GOOGLE_OAUTH_SETUP.md` - Este arquivo

### Arquivos Modificados:
- `composer.json` - Adicionado Guzzle HTTP
- `src/Controllers/AuthController.php` - Adicionados métodos `googleLogin()` e `googleCallback()`
- `config/routes.php` - Adicionadas rotas `/auth/google` e `/auth/google/callback`
- `config/container.php` - Registrado `GoogleOAuthService` no container
- `templates/auth/login.twig` - Adicionado botão "Entrar com Google"
- `public/css/style.css` - Adicionados estilos para botão do Google

## Segurança

### Boas Práticas Implementadas:
- ✅ Validação de token CSRF (state parameter)
- ✅ Verificação de e-mail verificado no Google
- ✅ Access token do Google NÃO é armazenado no banco
- ✅ Senha aleatória gerada para usuários criados via Google
- ✅ Logs de atividade para auditoria
- ✅ Tratamento de erros sem expor informações sensíveis

### Considerações:
- Em produção, use HTTPS (obrigatório para OAuth)
- Armazene Client Secret em variável de ambiente (.env) ao invés do banco
- Configure corretamente os domínios autorizados no Google Cloud Console
- Implemente rate limiting nos endpoints de callback

## Troubleshooting

### Erro: "redirect_uri_mismatch"
- Verifique se a URL de callback está corretamente configurada no Google Cloud Console
- Deve ser exatamente: http://localhost:8090/auth/google/callback

### Erro: "invalid_client"
- Verifique se o Client ID e Client Secret estão corretos no banco de dados
- Confirme que as credenciais estão ativas no Google Cloud Console

### Erro: "access_denied"
- Usuário cancelou a autorização (comportamento esperado)
- Sistema deve redirecionar para login com mensagem informativa

### Usuário não consegue fazer login
- Verifique se o usuário está ativo no banco (campo `ativo = 1`)
- Verifique logs em `logs_atividades` para mais detalhes

## Logs e Monitoramento

Todas as ações relacionadas ao Google OAuth são registradas na tabela `logs_atividades`:

- `login_google` - Login bem-sucedido via Google
- `cadastro_google` - Nova conta criada via Google
- `google_oauth_csrf_fail` - Falha na validação CSRF
- `google_oauth_token_fail` - Falha ao trocar código por token
- `google_oauth_userinfo_fail` - Falha ao obter informações do usuário
- `google_oauth_create_fail` - Erro ao criar conta automaticamente
- `login_google_conta_inativa` - Tentativa de login com conta inativa

## Suporte

Para dúvidas ou problemas, consulte:
- Documentação oficial do Google OAuth 2.0: https://developers.google.com/identity/protocols/oauth2
- História de usuário: US-003 (Autenticação com Google)
