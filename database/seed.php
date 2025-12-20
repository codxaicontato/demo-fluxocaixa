<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/database.sqlite';

echo "=== FluxoCaixa - Seed de Dados ===\n\n";

try {
    if (!file_exists($dbPath)) {
        throw new Exception("Banco de dados não encontrado. Execute migrate.php primeiro.");
    }

    $pdo = new PDO("sqlite:{$dbPath}");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Conexão estabelecida\n\n";

    // Limpar dados existentes
    $pdo->exec("DELETE FROM logs_atividades");
    $pdo->exec("DELETE FROM despesas");
    $pdo->exec("DELETE FROM receitas");
    $pdo->exec("DELETE FROM usuarios");
    $pdo->exec("DELETE FROM categorias");
    $pdo->exec("DELETE FROM formas_pagamento");
    $pdo->exec("DELETE FROM perfis");
    $pdo->exec("DELETE FROM configuracoes");
    
    echo "✓ Dados anteriores removidos\n\n";

    // Perfis
    $perfis = [
        ['Administrador', '{"usuarios":"crud","categorias":"crud","formas_pagamento":"crud","receitas":"crud","despesas":"crud","relatorios":"all","configuracoes":"all","backup":"all"}'],
        ['Operador', '{"usuarios":"read_own","categorias":"read","formas_pagamento":"read","receitas":"crud","despesas":"crud","relatorios":"basic","configuracoes":"read","backup":"none"}']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO perfis (nome, permissoes) VALUES (?, ?)");
    foreach ($perfis as $perfil) {
        $stmt->execute($perfil);
    }
    echo "✓ Perfis inseridos\n";

    // Usuários (senhas: admin123 e operador123)
    $usuarios = [
        ['Administrador', 'admin@fluxocaixa.com', password_hash('admin123', PASSWORD_DEFAULT), 1, 1],
        ['Operador', 'operador@fluxocaixa.com', password_hash('operador123', PASSWORD_DEFAULT), 2, 1]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil_id, ativo) VALUES (?, ?, ?, ?, ?)");
    foreach ($usuarios as $usuario) {
        $stmt->execute($usuario);
    }
    echo "✓ Usuários inseridos\n";

    // Categorias de Receita
    $categoriasReceita = [
        ['Vendas', 'receita', '#2e7d32', 'fa-shopping-cart'],
        ['Serviços', 'receita', '#1976d2', 'fa-wrench'],
        ['Comissões', 'receita', '#7b1fa2', 'fa-percent'],
        ['Outras Receitas', 'receita', '#455a64', 'fa-plus-circle']
    ];
    
    // Categorias de Despesa
    $categoriasDespesa = [
        ['Fornecedores', 'despesa', '#b8956a', 'fa-truck'],
        ['Salários', 'despesa', '#ad1457', 'fa-users'],
        ['Aluguel', 'despesa', '#6a1b9a', 'fa-home'],
        ['Energia Elétrica', 'despesa', '#f57c00', 'fa-bolt'],
        ['Água', 'despesa', '#0288d1', 'fa-tint'],
        ['Internet/Telefone', 'despesa', '#00796b', 'fa-wifi'],
        ['Marketing', 'despesa', '#5d4037', 'fa-bullhorn'],
        ['Material de Escritório', 'despesa', '#616161', 'fa-paperclip'],
        ['Manutenção', 'despesa', '#795548', 'fa-tools'],
        ['Impostos', 'despesa', '#d32f2f', 'fa-file-invoice-dollar'],
        ['Outras Despesas', 'despesa', '#37474f', 'fa-minus-circle']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO categorias (nome, tipo, cor, icone) VALUES (?, ?, ?, ?)");
    foreach (array_merge($categoriasReceita, $categoriasDespesa) as $categoria) {
        $stmt->execute($categoria);
    }
    echo "✓ Categorias inseridas\n";

    // Formas de Pagamento
    $formasPagamento = [
        ['Dinheiro', 'fa-money-bill-wave'],
        ['PIX', 'fa-qrcode'],
        ['Cartão de Crédito', 'fa-credit-card'],
        ['Cartão de Débito', 'fa-credit-card'],
        ['Boleto Bancário', 'fa-barcode'],
        ['Transferência Bancária', 'fa-university'],
        ['Cheque', 'fa-money-check']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO formas_pagamento (nome, icone) VALUES (?, ?)");
    foreach ($formasPagamento as $forma) {
        $stmt->execute($forma);
    }
    echo "✓ Formas de pagamento inseridas\n";

    // Configurações
    $configuracoes = [
        ['nome_empresa', 'Minha Loja'],
        ['moeda', 'BRL'],
        ['formato_data', 'd/m/Y'],
        ['tema', 'light']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES (?, ?)");
    foreach ($configuracoes as $config) {
        $stmt->execute($config);
    }
    echo "✓ Configurações inseridas\n";

    // Dados de demonstração - Receitas dos últimos 3 meses
    $receitas = [];
    $hoje = new DateTime();
    
    for ($i = 90; $i >= 0; $i--) {
        $data = (clone $hoje)->modify("-{$i} days");
        $diaSemana = (int)$data->format('N');
        
        // Mais vendas em dias úteis
        if ($diaSemana <= 5) {
            $numVendas = rand(2, 5);
        } else {
            $numVendas = rand(1, 3);
        }
        
        for ($j = 0; $j < $numVendas; $j++) {
            $categoriaId = rand(1, 4);
            $formaPagamentoId = rand(1, 6);
            $valor = rand(50, 500) + (rand(0, 99) / 100);
            
            $receitas[] = [
                'Venda #' . str_pad((string)(count($receitas) + 1), 4, '0', STR_PAD_LEFT),
                $valor,
                $data->format('Y-m-d'),
                $categoriaId,
                $formaPagamentoId,
                rand(1, 2),
                null
            ];
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO receitas (descricao, valor, data, categoria_id, forma_pagamento_id, usuario_id, observacao) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($receitas as $receita) {
        $stmt->execute($receita);
    }
    echo "✓ " . count($receitas) . " receitas de demonstração inseridas\n";

    // Dados de demonstração - Despesas dos últimos 3 meses
    $despesas = [];
    
    // Despesas fixas mensais
    for ($mes = 2; $mes >= 0; $mes--) {
        $dataBase = (clone $hoje)->modify("-{$mes} months");
        $dataStr = $dataBase->format('Y-m') . '-05';
        
        // Aluguel
        $despesas[] = ['Aluguel do mês', 2500.00, $dataStr, $dataStr, 7, 5, 1, 'Aluguel mensal da loja', 1, $dataStr];
        // Energia
        $despesas[] = ['Energia Elétrica', rand(300, 500) + 0.00, $dataStr, $dataStr, 8, 6, 1, null, 1, $dataStr];
        // Água
        $despesas[] = ['Água', rand(80, 150) + 0.00, $dataStr, $dataStr, 9, 6, 1, null, 1, $dataStr];
        // Internet
        $despesas[] = ['Internet Empresarial', 199.90, $dataStr, $dataStr, 10, 6, 1, null, 1, $dataStr];
    }
    
    // Despesas variáveis
    for ($i = 90; $i >= 0; $i--) {
        $data = (clone $hoje)->modify("-{$i} days");
        
        // Fornecedores (algumas vezes por semana)
        if (rand(1, 3) == 1) {
            $valor = rand(200, 2000) + (rand(0, 99) / 100);
            $pago = rand(0, 1);
            $dataVenc = (clone $data)->modify('+' . rand(7, 30) . ' days')->format('Y-m-d');
            $dataPag = $pago ? $data->format('Y-m-d') : null;
            
            $despesas[] = [
                'Fornecedor - Compra de mercadorias',
                $valor,
                $data->format('Y-m-d'),
                $dataVenc,
                5,
                rand(1, 6),
                1,
                null,
                $pago,
                $dataPag
            ];
        }
        
        // Material de escritório (algumas vezes por mês)
        if (rand(1, 15) == 1) {
            $despesas[] = [
                'Material de escritório',
                rand(30, 150) + 0.00,
                $data->format('Y-m-d'),
                $data->format('Y-m-d'),
                12,
                1,
                1,
                null,
                1,
                $data->format('Y-m-d')
            ];
        }
        
        // Marketing (algumas vezes por mês)
        if (rand(1, 20) == 1) {
            $despesas[] = [
                'Campanha de Marketing Digital',
                rand(100, 500) + 0.00,
                $data->format('Y-m-d'),
                $data->format('Y-m-d'),
                11,
                3,
                1,
                null,
                1,
                $data->format('Y-m-d')
            ];
        }
    }
    
    // Despesas pendentes futuras
    for ($i = 1; $i <= 5; $i++) {
        $dataVenc = (clone $hoje)->modify("+{$i} days")->format('Y-m-d');
        $despesas[] = [
            'Despesa pendente #' . $i,
            rand(100, 800) + 0.00,
            $hoje->format('Y-m-d'),
            $dataVenc,
            5,
            rand(1, 6),
            1,
            'Aguardando pagamento',
            0,
            null
        ];
    }
    
    $stmt = $pdo->prepare("INSERT INTO despesas (descricao, valor, data, data_vencimento, categoria_id, forma_pagamento_id, usuario_id, observacao, pago, data_pagamento) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($despesas as $despesa) {
        $stmt->execute($despesa);
    }
    echo "✓ " . count($despesas) . " despesas de demonstração inseridas\n";

    // Log inicial
    $stmt = $pdo->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
    $stmt->execute([1, 'seed', 'Dados de demonstração inseridos', '127.0.0.1']);
    echo "✓ Log de atividade inserido\n";

    echo "\n=== Seed concluído com sucesso! ===\n\n";
    echo "Usuários criados:\n";
    echo "  - admin@fluxocaixa.com / admin123 (Administrador)\n";
    echo "  - operador@fluxocaixa.com / operador123 (Operador)\n";
    
} catch (Exception $e) {
    echo "✗ Erro: " . $e->getMessage() . "\n";
    exit(1);
}

