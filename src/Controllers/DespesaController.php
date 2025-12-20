<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class DespesaController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        
        $dataInicio = $params['data_inicio'] ?? date('Y-m-01');
        $dataFim = $params['data_fim'] ?? date('Y-m-t');
        $categoriaId = $params['categoria_id'] ?? '';
        $formaPagamentoId = $params['forma_pagamento_id'] ?? '';
        $status = $params['status'] ?? '';
        $busca = trim($params['busca'] ?? '');
        
        $sql = "
            SELECT d.*, c.nome as categoria_nome, c.cor as categoria_cor, 
                   fp.nome as forma_pagamento_nome, u.nome as usuario_nome
            FROM despesas d
            JOIN categorias c ON d.categoria_id = c.id
            JOIN formas_pagamento fp ON d.forma_pagamento_id = fp.id
            JOIN usuarios u ON d.usuario_id = u.id
            WHERE d.data BETWEEN ? AND ?
        ";
        $bindings = [$dataInicio, $dataFim];
        
        if ($categoriaId) {
            $sql .= " AND d.categoria_id = ?";
            $bindings[] = $categoriaId;
        }
        
        if ($formaPagamentoId) {
            $sql .= " AND d.forma_pagamento_id = ?";
            $bindings[] = $formaPagamentoId;
        }
        
        if ($status === 'pendente') {
            $sql .= " AND d.pago = 0";
        } elseif ($status === 'pago') {
            $sql .= " AND d.pago = 1";
        }
        
        if ($busca) {
            $sql .= " AND d.descricao LIKE ?";
            $bindings[] = "%{$busca}%";
        }
        
        $sql .= " ORDER BY d.data DESC, d.id DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindings);
        $despesas = $stmt->fetchAll();
        
        $total = array_sum(array_column($despesas, 'valor'));
        $totalPago = array_sum(array_map(fn($d) => $d['pago'] ? $d['valor'] : 0, $despesas));
        $totalPendente = $total - $totalPago;
        
        $categorias = $this->db->query("SELECT * FROM categorias WHERE tipo = 'despesa' AND ativa = 1 ORDER BY nome")->fetchAll();
        $formasPagamento = $this->db->query("SELECT * FROM formas_pagamento WHERE ativa = 1 ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'despesas/index.twig', [
            'current_route' => 'despesas',
            'despesas' => $despesas,
            'total' => $total,
            'total_pago' => $totalPago,
            'total_pendente' => $totalPendente,
            'categorias' => $categorias,
            'formas_pagamento' => $formasPagamento,
            'filtros' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
                'categoria_id' => $categoriaId,
                'forma_pagamento_id' => $formaPagamentoId,
                'status' => $status,
                'busca' => $busca
            ]
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        $categorias = $this->db->query("SELECT * FROM categorias WHERE tipo = 'despesa' AND ativa = 1 ORDER BY nome")->fetchAll();
        $formasPagamento = $this->db->query("SELECT * FROM formas_pagamento WHERE ativa = 1 ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'despesas/form.twig', [
            'current_route' => 'despesas',
            'despesa' => null,
            'categorias' => $categorias,
            'formas_pagamento' => $formasPagamento,
            'action' => 'criar'
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $descricao = trim($data['descricao'] ?? '');
        $valor = str_replace(['.', ','], ['', '.'], $data['valor'] ?? '0');
        $valor = (float) $valor;
        $dataLanc = $data['data'] ?? date('Y-m-d');
        $dataVencimento = $data['data_vencimento'] ?? null;
        $categoriaId = (int) ($data['categoria_id'] ?? 0);
        $formaPagamentoId = (int) ($data['forma_pagamento_id'] ?? 0);
        $observacao = trim($data['observacao'] ?? '');
        $pago = isset($data['pago']) ? 1 : 0;
        $dataPagamento = $pago && !empty($data['data_pagamento']) ? $data['data_pagamento'] : null;

        if (empty($descricao) || $valor <= 0 || $categoriaId === 0 || $formaPagamentoId === 0) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', '/despesas/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("
            INSERT INTO despesas (descricao, valor, data, data_vencimento, categoria_id, forma_pagamento_id, usuario_id, observacao, pago, data_pagamento) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$descricao, $valor, $dataLanc, $dataVencimento, $categoriaId, $formaPagamentoId, $_SESSION['user']['id'], $observacao, $pago, $dataPagamento]);

        $this->logActivity('despesa_criada', "Despesa criada: {$descricao} - R$ " . number_format($valor, 2, ',', '.'));
        $this->flash->addMessage('success', 'Despesa cadastrada com sucesso!');

        return $response->withHeader('Location', '/despesas')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        
        $stmt = $this->db->prepare("SELECT * FROM despesas WHERE id = ?");
        $stmt->execute([$id]);
        $despesa = $stmt->fetch();

        if (!$despesa) {
            $this->flash->addMessage('error', 'Despesa não encontrada.');
            return $response->withHeader('Location', '/despesas')->withStatus(302);
        }

        $categorias = $this->db->query("SELECT * FROM categorias WHERE tipo = 'despesa' AND ativa = 1 ORDER BY nome")->fetchAll();
        $formasPagamento = $this->db->query("SELECT * FROM formas_pagamento WHERE ativa = 1 ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'despesas/form.twig', [
            'current_route' => 'despesas',
            'despesa' => $despesa,
            'categorias' => $categorias,
            'formas_pagamento' => $formasPagamento,
            'action' => 'editar'
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = $request->getParsedBody();
        
        $descricao = trim($data['descricao'] ?? '');
        $valor = str_replace(['.', ','], ['', '.'], $data['valor'] ?? '0');
        $valor = (float) $valor;
        $dataLanc = $data['data'] ?? date('Y-m-d');
        $dataVencimento = $data['data_vencimento'] ?? null;
        $categoriaId = (int) ($data['categoria_id'] ?? 0);
        $formaPagamentoId = (int) ($data['forma_pagamento_id'] ?? 0);
        $observacao = trim($data['observacao'] ?? '');
        $pago = isset($data['pago']) ? 1 : 0;
        $dataPagamento = $pago && !empty($data['data_pagamento']) ? $data['data_pagamento'] : null;

        if (empty($descricao) || $valor <= 0 || $categoriaId === 0 || $formaPagamentoId === 0) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', "/despesas/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("
            UPDATE despesas 
            SET descricao = ?, valor = ?, data = ?, data_vencimento = ?, categoria_id = ?, forma_pagamento_id = ?, observacao = ?, pago = ?, data_pagamento = ?, updated_at = datetime('now')
            WHERE id = ?
        ");
        $stmt->execute([$descricao, $valor, $dataLanc, $dataVencimento, $categoriaId, $formaPagamentoId, $observacao, $pago, $dataPagamento, $id]);

        $this->logActivity('despesa_atualizada', "Despesa atualizada: {$descricao}");
        $this->flash->addMessage('success', 'Despesa atualizada com sucesso!');

        return $response->withHeader('Location', '/despesas')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        $stmt = $this->db->prepare("SELECT descricao FROM despesas WHERE id = ?");
        $stmt->execute([$id]);
        $despesa = $stmt->fetch();

        if (!$despesa) {
            $this->flash->addMessage('error', 'Despesa não encontrada.');
            return $response->withHeader('Location', '/despesas')->withStatus(302);
        }

        $stmt = $this->db->prepare("DELETE FROM despesas WHERE id = ?");
        $stmt->execute([$id]);

        $this->logActivity('despesa_excluida', "Despesa excluída: {$despesa['descricao']}");
        $this->flash->addMessage('success', 'Despesa excluída com sucesso!');

        return $response->withHeader('Location', '/despesas')->withStatus(302);
    }

    public function marcarPago(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        $stmt = $this->db->prepare("SELECT descricao, pago FROM despesas WHERE id = ?");
        $stmt->execute([$id]);
        $despesa = $stmt->fetch();

        if (!$despesa) {
            $this->flash->addMessage('error', 'Despesa não encontrada.');
            return $response->withHeader('Location', '/despesas')->withStatus(302);
        }

        $novoPago = $despesa['pago'] ? 0 : 1;
        $dataPagamento = $novoPago ? date('Y-m-d') : null;

        $stmt = $this->db->prepare("UPDATE despesas SET pago = ?, data_pagamento = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$novoPago, $dataPagamento, $id]);

        $statusText = $novoPago ? 'paga' : 'pendente';
        $this->logActivity('despesa_status', "Despesa marcada como {$statusText}: {$despesa['descricao']}");
        $this->flash->addMessage('success', "Despesa marcada como {$statusText}!");

        $referer = $_SERVER['HTTP_REFERER'] ?? '/despesas';
        return $response->withHeader('Location', $referer)->withStatus(302);
    }

    private function logActivity(string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user']['id'], $acao, $descricao, $ip]);
    }
}

