<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class ReceitaController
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
        $busca = trim($params['busca'] ?? '');
        
        $sql = "
            SELECT r.*, c.nome as categoria_nome, c.cor as categoria_cor, 
                   fp.nome as forma_pagamento_nome, u.nome as usuario_nome
            FROM receitas r
            JOIN categorias c ON r.categoria_id = c.id
            JOIN formas_pagamento fp ON r.forma_pagamento_id = fp.id
            JOIN usuarios u ON r.usuario_id = u.id
            WHERE r.data BETWEEN ? AND ?
        ";
        $bindings = [$dataInicio, $dataFim];
        
        if ($categoriaId) {
            $sql .= " AND r.categoria_id = ?";
            $bindings[] = $categoriaId;
        }
        
        if ($formaPagamentoId) {
            $sql .= " AND r.forma_pagamento_id = ?";
            $bindings[] = $formaPagamentoId;
        }
        
        if ($busca) {
            $sql .= " AND r.descricao LIKE ?";
            $bindings[] = "%{$busca}%";
        }
        
        $sql .= " ORDER BY r.data DESC, r.id DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindings);
        $receitas = $stmt->fetchAll();
        
        $total = array_sum(array_column($receitas, 'valor'));
        
        $categorias = $this->db->query("SELECT * FROM categorias WHERE tipo = 'receita' AND ativa = 1 ORDER BY nome")->fetchAll();
        $formasPagamento = $this->db->query("SELECT * FROM formas_pagamento WHERE ativa = 1 ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'receitas/index.twig', [
            'current_route' => 'receitas',
            'receitas' => $receitas,
            'total' => $total,
            'categorias' => $categorias,
            'formas_pagamento' => $formasPagamento,
            'filtros' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
                'categoria_id' => $categoriaId,
                'forma_pagamento_id' => $formaPagamentoId,
                'busca' => $busca
            ]
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        $categorias = $this->db->query("SELECT * FROM categorias WHERE tipo = 'receita' AND ativa = 1 ORDER BY nome")->fetchAll();
        $formasPagamento = $this->db->query("SELECT * FROM formas_pagamento WHERE ativa = 1 ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'receitas/form.twig', [
            'current_route' => 'receitas',
            'receita' => null,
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
        $categoriaId = (int) ($data['categoria_id'] ?? 0);
        $formaPagamentoId = (int) ($data['forma_pagamento_id'] ?? 0);
        $observacao = trim($data['observacao'] ?? '');

        if (empty($descricao) || $valor <= 0 || $categoriaId === 0 || $formaPagamentoId === 0) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', '/receitas/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("
            INSERT INTO receitas (descricao, valor, data, categoria_id, forma_pagamento_id, usuario_id, observacao) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$descricao, $valor, $dataLanc, $categoriaId, $formaPagamentoId, $_SESSION['user']['id'], $observacao]);

        $this->logActivity('receita_criada', "Receita criada: {$descricao} - R$ " . number_format($valor, 2, ',', '.'));
        $this->flash->addMessage('success', 'Receita cadastrada com sucesso!');

        return $response->withHeader('Location', '/receitas')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        
        $stmt = $this->db->prepare("SELECT * FROM receitas WHERE id = ?");
        $stmt->execute([$id]);
        $receita = $stmt->fetch();

        if (!$receita) {
            $this->flash->addMessage('error', 'Receita não encontrada.');
            return $response->withHeader('Location', '/receitas')->withStatus(302);
        }

        $categorias = $this->db->query("SELECT * FROM categorias WHERE tipo = 'receita' AND ativa = 1 ORDER BY nome")->fetchAll();
        $formasPagamento = $this->db->query("SELECT * FROM formas_pagamento WHERE ativa = 1 ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'receitas/form.twig', [
            'current_route' => 'receitas',
            'receita' => $receita,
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
        $categoriaId = (int) ($data['categoria_id'] ?? 0);
        $formaPagamentoId = (int) ($data['forma_pagamento_id'] ?? 0);
        $observacao = trim($data['observacao'] ?? '');

        if (empty($descricao) || $valor <= 0 || $categoriaId === 0 || $formaPagamentoId === 0) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', "/receitas/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("
            UPDATE receitas 
            SET descricao = ?, valor = ?, data = ?, categoria_id = ?, forma_pagamento_id = ?, observacao = ?, updated_at = datetime('now')
            WHERE id = ?
        ");
        $stmt->execute([$descricao, $valor, $dataLanc, $categoriaId, $formaPagamentoId, $observacao, $id]);

        $this->logActivity('receita_atualizada', "Receita atualizada: {$descricao}");
        $this->flash->addMessage('success', 'Receita atualizada com sucesso!');

        return $response->withHeader('Location', '/receitas')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        $stmt = $this->db->prepare("SELECT descricao FROM receitas WHERE id = ?");
        $stmt->execute([$id]);
        $receita = $stmt->fetch();

        if (!$receita) {
            $this->flash->addMessage('error', 'Receita não encontrada.');
            return $response->withHeader('Location', '/receitas')->withStatus(302);
        }

        $stmt = $this->db->prepare("DELETE FROM receitas WHERE id = ?");
        $stmt->execute([$id]);

        $this->logActivity('receita_excluida', "Receita excluída: {$receita['descricao']}");
        $this->flash->addMessage('success', 'Receita excluída com sucesso!');

        return $response->withHeader('Location', '/receitas')->withStatus(302);
    }

    private function logActivity(string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user']['id'], $acao, $descricao, $ip]);
    }
}

