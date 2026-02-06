# Instruções para Execução em VM Docker

## TIPO_APLICACAO
WEB

## PORTA
80

## COMANDO_BUILD
docker build -t fluxocaixa:latest .

## COMANDO_RUN
docker run -d -p 8080:80 --name fluxocaixa fluxocaixa:latest

## URL_BASE
http://localhost:8080

## OBSERVACOES
**Stack Tecnológica:**
- PHP 8.2 com Slim Framework 4.x
- Nginx Alpine como servidor web
- PHP-FPM 8.2 como processador PHP
- SQLite 3 como banco de dados (autocontido, sem dependências externas)
- Twig 3.x como template engine
- Bootstrap 5.3 para interface frontend

**Credenciais de Acesso:**
- Administrador: admin@fluxocaixa.com / admin123
- Operador: operador@fluxocaixa.com / operador123

**Características da Aplicação:**
- Sistema de Controle de Fluxo de Caixa para pequenas lojas
- O banco SQLite é criado automaticamente durante o build (migrations + seed)
- Não requer configuração adicional de variáveis de ambiente
- O container expõe a porta 80 internamente, mapeada para porta 8080 do host
- A aplicação já vem com dados de demonstração populados

**Build Multi-stage:**
- Estágio 1: Instalação de dependências com Composer, execução de migrations e seed
- Estágio 2: Imagem final otimizada com Nginx + PHP-FPM, apenas com arquivos necessários para runtime

**Observações Técnicas:**
- O Dockerfile unifica Nginx e PHP-FPM em um único container para simplicidade
- O script de inicialização (/start.sh) inicia PHP-FPM em background e Nginx em foreground
- Banco SQLite com permissões 777 no diretório database/ para permitir escrita
- Logs da aplicação em /var/www/html/logs com permissões 777
