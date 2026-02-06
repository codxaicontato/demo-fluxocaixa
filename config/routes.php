<?php

declare(strict_types=1);

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UsuarioController;
use App\Controllers\CategoriaController;
use App\Controllers\FormaPagamentoController;
use App\Controllers\ReceitaController;
use App\Controllers\DespesaController;
use App\Controllers\RelatorioController;
use App\Controllers\ConfiguracaoController;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;

return function (App $app) {
    
    // Auth routes (public)
    $app->get('/login', [AuthController::class, 'showLogin'])->setName('login');
    $app->post('/login', [AuthController::class, 'login']);
    $app->get('/logout', [AuthController::class, 'logout'])->setName('logout');
    
    // Google OAuth routes
    $app->get('/auth/google', [AuthController::class, 'googleLogin'])->setName('auth.google');
    $app->get('/auth/google/callback', [AuthController::class, 'googleCallback'])->setName('auth.google.callback');
    
    // Protected routes
    $app->group('', function (RouteCollectorProxy $group) {
        
        // Dashboard
        $group->get('/', [DashboardController::class, 'index'])->setName('dashboard');
        $group->get('/dashboard', [DashboardController::class, 'index']);
        $group->get('/dashboard/dados', [DashboardController::class, 'getDados'])->setName('dashboard.dados');
        
        // Perfil do usuário
        $group->get('/perfil', [AuthController::class, 'showPerfil'])->setName('perfil');
        $group->post('/perfil', [AuthController::class, 'updatePerfil']);
        $group->get('/alterar-senha', [AuthController::class, 'showAlterarSenha'])->setName('alterar-senha');
        $group->post('/alterar-senha', [AuthController::class, 'alterarSenha']);
        
        // Usuários (admin only)
        $group->group('/usuarios', function (RouteCollectorProxy $group) {
            $group->get('', [UsuarioController::class, 'index'])->setName('usuarios');
            $group->get('/criar', [UsuarioController::class, 'create'])->setName('usuarios.criar');
            $group->post('/criar', [UsuarioController::class, 'store']);
            $group->get('/{id}/editar', [UsuarioController::class, 'edit'])->setName('usuarios.editar');
            $group->post('/{id}/editar', [UsuarioController::class, 'update']);
            $group->post('/{id}/excluir', [UsuarioController::class, 'delete'])->setName('usuarios.excluir');
            $group->post('/{id}/toggle-status', [UsuarioController::class, 'toggleStatus'])->setName('usuarios.toggle');
        })->add(AdminMiddleware::class);
        
        // Categorias
        $group->group('/categorias', function (RouteCollectorProxy $group) {
            $group->get('', [CategoriaController::class, 'index'])->setName('categorias');
            $group->get('/criar', [CategoriaController::class, 'create'])->setName('categorias.criar');
            $group->post('/criar', [CategoriaController::class, 'store']);
            $group->get('/{id}/editar', [CategoriaController::class, 'edit'])->setName('categorias.editar');
            $group->post('/{id}/editar', [CategoriaController::class, 'update']);
            $group->post('/{id}/excluir', [CategoriaController::class, 'delete'])->setName('categorias.excluir');
        });
        
        // Formas de Pagamento
        $group->group('/formas-pagamento', function (RouteCollectorProxy $group) {
            $group->get('', [FormaPagamentoController::class, 'index'])->setName('formas-pagamento');
            $group->get('/criar', [FormaPagamentoController::class, 'create'])->setName('formas-pagamento.criar');
            $group->post('/criar', [FormaPagamentoController::class, 'store']);
            $group->get('/{id}/editar', [FormaPagamentoController::class, 'edit'])->setName('formas-pagamento.editar');
            $group->post('/{id}/editar', [FormaPagamentoController::class, 'update']);
            $group->post('/{id}/excluir', [FormaPagamentoController::class, 'delete'])->setName('formas-pagamento.excluir');
        });
        
        // Receitas
        $group->group('/receitas', function (RouteCollectorProxy $group) {
            $group->get('', [ReceitaController::class, 'index'])->setName('receitas');
            $group->get('/criar', [ReceitaController::class, 'create'])->setName('receitas.criar');
            $group->post('/criar', [ReceitaController::class, 'store']);
            $group->get('/{id}/editar', [ReceitaController::class, 'edit'])->setName('receitas.editar');
            $group->post('/{id}/editar', [ReceitaController::class, 'update']);
            $group->post('/{id}/excluir', [ReceitaController::class, 'delete'])->setName('receitas.excluir');
        });
        
        // Despesas
        $group->group('/despesas', function (RouteCollectorProxy $group) {
            $group->get('', [DespesaController::class, 'index'])->setName('despesas');
            $group->get('/criar', [DespesaController::class, 'create'])->setName('despesas.criar');
            $group->post('/criar', [DespesaController::class, 'store']);
            $group->get('/{id}/editar', [DespesaController::class, 'edit'])->setName('despesas.editar');
            $group->post('/{id}/editar', [DespesaController::class, 'update']);
            $group->post('/{id}/excluir', [DespesaController::class, 'delete'])->setName('despesas.excluir');
            $group->post('/{id}/pagar', [DespesaController::class, 'marcarPago'])->setName('despesas.pagar');
        });
        
        // Relatórios
        $group->group('/relatorios', function (RouteCollectorProxy $group) {
            $group->get('', [RelatorioController::class, 'index'])->setName('relatorios');
            $group->get('/fluxo-caixa', [RelatorioController::class, 'fluxoCaixa'])->setName('relatorios.fluxo-caixa');
            $group->get('/despesas-categoria', [RelatorioController::class, 'despesasPorCategoria'])->setName('relatorios.despesas-categoria');
            $group->get('/receitas-forma-pagamento', [RelatorioController::class, 'receitasPorFormaPagamento'])->setName('relatorios.receitas-forma-pagamento');
            $group->get('/balanco-mensal', [RelatorioController::class, 'balancoMensal'])->setName('relatorios.balanco-mensal');
        });
        
        // Configurações (admin only)
        $group->group('/configuracoes', function (RouteCollectorProxy $group) {
            $group->get('', [ConfiguracaoController::class, 'index'])->setName('configuracoes');
            $group->post('', [ConfiguracaoController::class, 'update']);
            $group->get('/backup', [ConfiguracaoController::class, 'backup'])->setName('configuracoes.backup');
            $group->get('/logs', [ConfiguracaoController::class, 'logs'])->setName('configuracoes.logs');
        })->add(AdminMiddleware::class);
        
    })->add(AuthMiddleware::class);
};

