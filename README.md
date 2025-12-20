# 💰 FluxoCaixa

Sistema de Controle de Fluxo de Caixa para pequenas lojas, desenvolvido em PHP com Slim Framework.

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![Slim](https://img.shields.io/badge/Slim-4-719e40?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-3-003B57?logo=sqlite&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)

---

## 📋 Índice

- [Tecnologias](#-tecnologias)
- [Funcionalidades](#-funcionalidades)
- [Requisitos](#-requisitos)
- [Instalação](#-instalação)
- [Acesso](#-acesso)
- [Estrutura do Projeto](#-estrutura-do-projeto)
- [Design](#-design)
- [Permissões](#-permissões)
- [Screenshots](#-screenshots)
- [Licença](#-licença)

---

## 🛠 Tecnologias

| Tecnologia | Versão | Descrição |
|------------|--------|-----------|
| PHP | 8.2+ | Linguagem principal |
| Slim Framework | 4.x | Micro-framework PHP |
| SQLite | 3 | Banco de dados leve |
| Twig | 3.x | Template engine |
| Bootstrap | 5.3 | Framework CSS |
| Chart.js | 4.x | Gráficos interativos |
| FontAwesome | 6.x | Ícones |
| Docker | - | Containerização |

---

## ✨ Funcionalidades

### 🔐 Autenticação
- Login/Logout seguro
- Alteração de senha
- Perfis de usuário (Administrador/Operador)
- Controle de sessão

### 📊 Dashboard
- Resumo financeiro do mês
- Gráficos de evolução mensal
- Gráfico de despesas por categoria
- Últimos lançamentos
- Alertas de despesas pendentes
- Ações rápidas

### 📁 Cadastros
- **Usuários**: CRUD completo com controle de perfil
- **Categorias**: Receitas e despesas com cores e ícones
- **Formas de Pagamento**: Dinheiro, cartões, PIX, etc.

### 💵 Lançamentos
- **Receitas**: CRUD completo com filtros
- **Despesas**: CRUD completo com status de pagamento
- Filtros por período, categoria e forma de pagamento
- Paginação de resultados

### 📈 Relatórios
- Fluxo de Caixa detalhado
- Despesas por Categoria
- Receitas por Forma de Pagamento
- Balanço Mensal comparativo
- Exportação para impressão

### ⚙️ Sistema
- Backup do banco de dados
- Restauração de backup
- Logs de atividades
- Configurações gerais
- Informações do sistema

---

## 📦 Requisitos

### Com Docker (Recomendado)
- Docker Desktop 4.0+
- Docker Compose 2.0+

### Sem Docker
- PHP 8.2+
- Composer 2.0+
- Extensões PHP: pdo_sqlite, mbstring, json

---

## 🚀 Instalação

### Com Docker (Recomendado)

```bash
# 1. Navegue até a pasta do projeto
cd FluxoCaixa

# 2. Inicie os containers
docker-compose up -d

# 3. Instale as dependências
docker-compose exec php composer install

# 4. Execute as migrações do banco
docker-compose exec php php database/migrate.php

# 5. Popule com dados de demonstração
docker-compose exec php php database/seed.php
```

### Sem Docker

```bash
# 1. Instale as dependências
composer install

# 2. Execute as migrações
php database/migrate.php

# 3. Popule com dados de demonstração
php database/seed.php

# 4. Inicie o servidor
php -S localhost:8080 -t public
```

### Comandos Úteis (Docker)

```bash
# Parar os containers
docker-compose down

# Ver logs
docker-compose logs -f

# Reiniciar
docker-compose restart

# Acessar shell do container PHP
docker-compose exec php bash
```

---

## 🔑 Acesso

Após a instalação, acesse: **http://localhost:8090**

### Credenciais de Demonstração

| Perfil | E-mail | Senha |
|--------|--------|-------|
| 👤 Administrador | admin@fluxocaixa.com | admin123 |
| 👤 Operador | operador@fluxocaixa.com | operador123 |

---

## 📂 Estrutura do Projeto

```
FluxoCaixa/
├── 📁 config/              # Configurações da aplicação
│   ├── container.php       # Container de dependências
│   └── routes.php          # Rotas da aplicação
├── 📁 database/            # Banco de dados
│   ├── fluxocaixa.sqlite   # Arquivo do banco SQLite
│   ├── migrate.php         # Script de migração
│   ├── migrations.sql      # SQL das migrações
│   └── seed.php            # Dados de demonstração
├── 📁 docker/              # Configurações Docker
│   └── php/
│       └── Dockerfile      # Imagem PHP customizada
├── 📁 public/              # Arquivos públicos
│   ├── css/
│   │   └── style.css       # Estilos customizados
│   ├── js/
│   │   └── app.js          # JavaScript da aplicação
│   └── index.php           # Ponto de entrada
├── 📁 src/                 # Código-fonte
│   ├── Controllers/        # Controllers
│   ├── Middleware/         # Middlewares
│   └── Services/           # Serviços auxiliares
├── 📁 templates/           # Templates Twig
│   ├── auth/               # Login, logout
│   ├── categorias/         # CRUD categorias
│   ├── configuracoes/      # Configurações do sistema
│   ├── dashboard/          # Dashboard principal
│   ├── despesas/           # CRUD despesas
│   ├── formas-pagamento/   # CRUD formas de pagamento
│   ├── layout/             # Layout base e componentes
│   ├── receitas/           # CRUD receitas
│   ├── relatorios/         # Relatórios
│   └── usuarios/           # CRUD usuários
├── .gitignore
├── composer.json
├── docker-compose.yml
└── README.md
```

---

## 🎨 Design

O sistema utiliza um design moderno e elegante com paleta de cores em **tons de bege**:

| Cor | Código | Uso |
|-----|--------|-----|
| 🟤 Primária | `#c9a86c` | Elementos principais, sidebar |
| 🟤 Primária Escura | `#a68b4d` | Hover, acentos |
| 🟤 Primária Clara | `#dbc089` | Gradientes, detalhes |
| 🟫 Accent | `#8b7355` | Elementos secundários |
| ⬜ Background | `#faf8f5` | Fundo da página |
| 🟩 Success | `#6b8e5e` | Receitas, sucesso |
| 🟧 Warning | `#d4a55a` | Alertas, pendências |

**Características:**
- Layout responsivo (mobile-friendly)
- Animações suaves
- Gráficos interativos
- Ícones FontAwesome
- Design inspirado em plataformas modernas

---

## 👥 Permissões

| Funcionalidade | Administrador | Operador |
|----------------|:-------------:|:--------:|
| Dashboard | ✅ | ✅ |
| Gerenciar Usuários | ✅ CRUD | ⚠️ Próprio perfil |
| Categorias | ✅ CRUD | 👁️ Visualizar |
| Formas de Pagamento | ✅ CRUD | 👁️ Visualizar |
| Receitas | ✅ CRUD | ✅ CRUD |
| Despesas | ✅ CRUD | ✅ CRUD |
| Relatórios | ✅ Todos | ⚠️ Básicos |
| Configurações | ✅ Total | ⚠️ Limitado |
| Backup/Restauração | ✅ | ❌ |

---

## 📸 Screenshots

### Dashboard
- Visão geral do fluxo de caixa
- Gráficos de evolução mensal
- Resumo de receitas e despesas

### Lançamentos
- Lista de receitas e despesas
- Filtros avançados
- Status de pagamento

### Relatórios
- Análise detalhada
- Gráficos comparativos
- Exportação para impressão

---

## 📄 Licença

Este projeto está licenciado sob a **MIT License**.

```
MIT License

Copyright (c) 2025 FluxoCaixa

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
```

---

<p align="center">
  Desenvolvido com ❤️ para demonstração
</p>
