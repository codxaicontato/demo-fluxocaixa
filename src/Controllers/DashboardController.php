<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;

class DashboardController
{
    public function __construct(
        private Twig $view,
        private PDO $db
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $mesAtual = date('Y-m');
        $hoje = date('Y-m-d');
        
        $totalReceitas = $this->getTotalReceitas($mesAtual);
        $totalDespesas = $this->getTotalDespesas($mesAtual);
        $saldoMes = $totalReceitas - $totalDespesas;
        
        $despesasPendentes = $this->getDespesasPendentes();
        $ultimosLancamentos = $this->getUltimosLancamentos(10);
        $evolucaoMensal = $this->getEvolucaoMensal(6);
        $despesasPorCategoria = $this->getDespesasPorCategoria($mesAtual);
        $receitasPorFormaPagamento = $this->getReceitasPorFormaPagamento($mesAtual);
        
        return $this->view->render($response, 'dashboard/index.twig', [
            'current_route' => 'dashboard',
            'total_receitas' => $totalReceitas,
            'total_despesas' => $totalDespesas,
            'saldo_mes' => $saldoMes,
            'despesas_pendentes' => $despesasPendentes,
            'ultimos_lancamentos' => $ultimosLancamentos,
            'evolucao_mensal' => $evolucaoMensal,
            'despesas_por_categoria' => $despesasPorCategoria,
            'receitas_por_forma_pagamento' => $receitasPorFormaPagamento,
            'mes_atual' => $mesAtual,
            'mensagem_boas_vindas' => $this->getMensagemBoasVindas()
        ]);
    }

    public function getDados(Request $request, Response $response): Response
    {
        $mesAtual = date('Y-m');
        
        $data = [
            'total_receitas' => $this->getTotalReceitas($mesAtual),
            'total_despesas' => $this->getTotalDespesas($mesAtual),
            'despesas_pendentes' => $this->getDespesasPendentes(),
            'evolucao_mensal' => $this->getEvolucaoMensal(6),
            'despesas_por_categoria' => $this->getDespesasPorCategoria($mesAtual),
            'receitas_por_forma_pagamento' => $this->getReceitasPorFormaPagamento($mesAtual)
        ];
        
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function getTotalReceitas(string $mes): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(valor), 0) as total 
            FROM receitas 
            WHERE strftime('%Y-%m', data) = ?
        ");
        $stmt->execute([$mes]);
        return (float) $stmt->fetchColumn();
    }

    private function getTotalDespesas(string $mes): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(valor), 0) as total 
            FROM despesas 
            WHERE strftime('%Y-%m', data) = ?
        ");
        $stmt->execute([$mes]);
        return (float) $stmt->fetchColumn();
    }

    private function getDespesasPendentes(): array
    {
        $stmt = $this->db->query("
            SELECT d.*, c.nome as categoria_nome, c.cor as categoria_cor
            FROM despesas d
            JOIN categorias c ON d.categoria_id = c.id
            WHERE d.pago = 0
            ORDER BY d.data_vencimento ASC
            LIMIT 5
        ");
        return $stmt->fetchAll();
    }

    private function getUltimosLancamentos(int $limit): array
    {
        $receitas = $this->db->query("
            SELECT r.id, r.descricao, r.valor, r.data, 'receita' as tipo,
                   c.nome as categoria_nome, c.cor as categoria_cor,
                   fp.nome as forma_pagamento
            FROM receitas r
            JOIN categorias c ON r.categoria_id = c.id
            JOIN formas_pagamento fp ON r.forma_pagamento_id = fp.id
            ORDER BY r.created_at DESC
            LIMIT {$limit}
        ")->fetchAll();

        $despesas = $this->db->query("
            SELECT d.id, d.descricao, d.valor, d.data, 'despesa' as tipo,
                   c.nome as categoria_nome, c.cor as categoria_cor,
                   fp.nome as forma_pagamento
            FROM despesas d
            JOIN categorias c ON d.categoria_id = c.id
            JOIN formas_pagamento fp ON d.forma_pagamento_id = fp.id
            ORDER BY d.created_at DESC
            LIMIT {$limit}
        ")->fetchAll();

        $lancamentos = array_merge($receitas, $despesas);
        usort($lancamentos, fn($a, $b) => strtotime($b['data']) - strtotime($a['data']));
        
        return array_slice($lancamentos, 0, $limit);
    }

    private function getEvolucaoMensal(int $meses): array
    {
        $resultado = [];
        
        for ($i = $meses - 1; $i >= 0; $i--) {
            $mes = date('Y-m', strtotime("-{$i} months"));
            
            $receitas = $this->getTotalReceitas($mes);
            $despesas = $this->getTotalDespesas($mes);
            
            $resultado[] = [
                'mes' => $mes,
                'label' => date('M/Y', strtotime($mes . '-01')),
                'receitas' => $receitas,
                'despesas' => $despesas,
                'saldo' => $receitas - $despesas
            ];
        }
        
        return $resultado;
    }

    private function getDespesasPorCategoria(string $mes): array
    {
        $stmt = $this->db->prepare("
            SELECT c.nome, c.cor, COALESCE(SUM(d.valor), 0) as total
            FROM categorias c
            LEFT JOIN despesas d ON c.id = d.categoria_id AND strftime('%Y-%m', d.data) = ?
            WHERE c.tipo = 'despesa' AND c.ativa = 1
            GROUP BY c.id
            HAVING total > 0
            ORDER BY total DESC
        ");
        $stmt->execute([$mes]);
        return $stmt->fetchAll();
    }

    private function getReceitasPorFormaPagamento(string $mes): array
    {
        $stmt = $this->db->prepare("
            SELECT fp.nome, COALESCE(SUM(r.valor), 0) as total
            FROM formas_pagamento fp
            LEFT JOIN receitas r ON fp.id = r.forma_pagamento_id AND strftime('%Y-%m', r.data) = ?
            WHERE fp.ativa = 1
            GROUP BY fp.id
            HAVING total > 0
            ORDER BY total DESC
        ");
        $stmt->execute([$mes]);
        return $stmt->fetchAll();
    }

    private function getMensagemBoasVindas(): string
    {
        $mensagens = [
            'Bem-vindo(a), %s!',
            'Olá, %s! Tenha um excelente dia!',
            'É bom ter você aqui, %s!',
            '%s, pronto(a) para gerenciar suas finanças?',
            'Seja bem-vindo(a), %s! Vamos começar!',
            'Olá, %s! Que tal conferir seu fluxo de caixa hoje?',
            'Ótimo ter você de volta, %s!'
        ];
        
        return $mensagens[array_rand($mensagens)];
    }
}

