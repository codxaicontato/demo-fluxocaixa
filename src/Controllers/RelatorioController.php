<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;

class RelatorioController
{
    public function __construct(
        private Twig $view,
        private PDO $db
    ) {}

    public function index(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'relatorios/index.twig', [
            'current_route' => 'relatorios'
        ]);
    }

    public function fluxoCaixa(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        
        $dataInicio = $params['data_inicio'] ?? date('Y-m-01', strtotime('-5 months'));
        $dataFim = $params['data_fim'] ?? date('Y-m-t');
        
        $dados = [];
        
        $inicio = new \DateTime($dataInicio);
        $fim = new \DateTime($dataFim);
        $fim->modify('first day of next month');
        
        while ($inicio < $fim) {
            $mes = $inicio->format('Y-m');
            
            $stmtReceitas = $this->db->prepare("
                SELECT COALESCE(SUM(valor), 0) as total 
                FROM receitas 
                WHERE strftime('%Y-%m', data) = ?
            ");
            $stmtReceitas->execute([$mes]);
            $receitas = (float) $stmtReceitas->fetchColumn();
            
            $stmtDespesas = $this->db->prepare("
                SELECT COALESCE(SUM(valor), 0) as total 
                FROM despesas 
                WHERE strftime('%Y-%m', data) = ?
            ");
            $stmtDespesas->execute([$mes]);
            $despesas = (float) $stmtDespesas->fetchColumn();
            
            $dados[] = [
                'mes' => $mes,
                'label' => $inicio->format('M/Y'),
                'receitas' => $receitas,
                'despesas' => $despesas,
                'saldo' => $receitas - $despesas
            ];
            
            $inicio->modify('+1 month');
        }
        
        $totalReceitas = array_sum(array_column($dados, 'receitas'));
        $totalDespesas = array_sum(array_column($dados, 'despesas'));
        $saldoTotal = $totalReceitas - $totalDespesas;

        return $this->view->render($response, 'relatorios/fluxo-caixa.twig', [
            'current_route' => 'relatorios',
            'dados' => $dados,
            'total_receitas' => $totalReceitas,
            'total_despesas' => $totalDespesas,
            'saldo_total' => $saldoTotal,
            'filtros' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim
            ]
        ]);
    }

    public function despesasPorCategoria(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        
        $dataInicio = $params['data_inicio'] ?? date('Y-m-01');
        $dataFim = $params['data_fim'] ?? date('Y-m-t');
        
        $stmt = $this->db->prepare("
            SELECT c.nome, c.cor, c.icone, COALESCE(SUM(d.valor), 0) as total,
                   COUNT(d.id) as quantidade
            FROM categorias c
            LEFT JOIN despesas d ON c.id = d.categoria_id AND d.data BETWEEN ? AND ?
            WHERE c.tipo = 'despesa' AND c.ativa = 1
            GROUP BY c.id
            ORDER BY total DESC
        ");
        $stmt->execute([$dataInicio, $dataFim]);
        $dados = $stmt->fetchAll();
        
        $total = array_sum(array_column($dados, 'total'));
        
        foreach ($dados as &$item) {
            $item['percentual'] = $total > 0 ? round(($item['total'] / $total) * 100, 1) : 0;
        }

        return $this->view->render($response, 'relatorios/despesas-categoria.twig', [
            'current_route' => 'relatorios',
            'dados' => $dados,
            'total' => $total,
            'filtros' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim
            ]
        ]);
    }

    public function receitasPorFormaPagamento(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        
        $dataInicio = $params['data_inicio'] ?? date('Y-m-01');
        $dataFim = $params['data_fim'] ?? date('Y-m-t');
        
        $stmt = $this->db->prepare("
            SELECT fp.nome, fp.icone, COALESCE(SUM(r.valor), 0) as total,
                   COUNT(r.id) as quantidade
            FROM formas_pagamento fp
            LEFT JOIN receitas r ON fp.id = r.forma_pagamento_id AND r.data BETWEEN ? AND ?
            WHERE fp.ativa = 1
            GROUP BY fp.id
            ORDER BY total DESC
        ");
        $stmt->execute([$dataInicio, $dataFim]);
        $dados = $stmt->fetchAll();
        
        $total = array_sum(array_column($dados, 'total'));
        
        foreach ($dados as &$item) {
            $item['percentual'] = $total > 0 ? round(($item['total'] / $total) * 100, 1) : 0;
        }

        return $this->view->render($response, 'relatorios/receitas-forma-pagamento.twig', [
            'current_route' => 'relatorios',
            'dados' => $dados,
            'total' => $total,
            'filtros' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim
            ]
        ]);
    }

    public function balancoMensal(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        
        $ano = $params['ano'] ?? date('Y');
        
        $dados = [];
        $meses = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
        
        for ($m = 1; $m <= 12; $m++) {
            $mes = sprintf('%s-%02d', $ano, $m);
            
            $stmtReceitas = $this->db->prepare("
                SELECT COALESCE(SUM(valor), 0) as total 
                FROM receitas 
                WHERE strftime('%Y-%m', data) = ?
            ");
            $stmtReceitas->execute([$mes]);
            $receitas = (float) $stmtReceitas->fetchColumn();
            
            $stmtDespesas = $this->db->prepare("
                SELECT COALESCE(SUM(valor), 0) as total 
                FROM despesas 
                WHERE strftime('%Y-%m', data) = ?
            ");
            $stmtDespesas->execute([$mes]);
            $despesas = (float) $stmtDespesas->fetchColumn();
            
            $dados[] = [
                'mes' => $m,
                'label' => $meses[$m - 1],
                'receitas' => $receitas,
                'despesas' => $despesas,
                'saldo' => $receitas - $despesas
            ];
        }
        
        $totalReceitas = array_sum(array_column($dados, 'receitas'));
        $totalDespesas = array_sum(array_column($dados, 'despesas'));
        $saldoTotal = $totalReceitas - $totalDespesas;
        
        $anoAtual = (int) date('Y');
        $anos = range($anoAtual - 5, $anoAtual + 1);

        return $this->view->render($response, 'relatorios/balanco-mensal.twig', [
            'current_route' => 'relatorios',
            'dados' => $dados,
            'total_receitas' => $totalReceitas,
            'total_despesas' => $totalDespesas,
            'saldo_total' => $saldoTotal,
            'anos' => $anos,
            'filtros' => [
                'ano' => $ano
            ]
        ]);
    }
}

