<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class FormaPagamentoController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("SELECT * FROM formas_pagamento ORDER BY nome");
        $formasPagamento = $stmt->fetchAll();

        return $this->view->render($response, 'formas-pagamento/index.twig', [
            'current_route' => 'formas-pagamento',
            'formas_pagamento' => $formasPagamento
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'formas-pagamento/form.twig', [
            'current_route' => 'formas-pagamento',
            'forma_pagamento' => null,
            'action' => 'criar'
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $nome = trim($data['nome'] ?? '');
        $icone = $data['icone'] ?? 'fa-money-bill';
        $ativa = isset($data['ativa']) ? 1 : 0;

        if (empty($nome)) {
            $this->flash->addMessage('error', 'Preencha o nome da forma de pagamento.');
            return $response->withHeader('Location', '/formas-pagamento/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM formas_pagamento WHERE nome = ?");
        $stmt->execute([$nome]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Já existe uma forma de pagamento com este nome.');
            return $response->withHeader('Location', '/formas-pagamento/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("INSERT INTO formas_pagamento (nome, icone, ativa) VALUES (?, ?, ?)");
        $stmt->execute([$nome, $icone, $ativa]);

        $this->logActivity('forma_pagamento_criada', "Forma de pagamento criada: {$nome}");
        $this->flash->addMessage('success', 'Forma de pagamento criada com sucesso!');

        return $response->withHeader('Location', '/formas-pagamento')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        
        $stmt = $this->db->prepare("SELECT * FROM formas_pagamento WHERE id = ?");
        $stmt->execute([$id]);
        $formaPagamento = $stmt->fetch();

        if (!$formaPagamento) {
            $this->flash->addMessage('error', 'Forma de pagamento não encontrada.');
            return $response->withHeader('Location', '/formas-pagamento')->withStatus(302);
        }

        return $this->view->render($response, 'formas-pagamento/form.twig', [
            'current_route' => 'formas-pagamento',
            'forma_pagamento' => $formaPagamento,
            'action' => 'editar'
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = $request->getParsedBody();
        
        $nome = trim($data['nome'] ?? '');
        $icone = $data['icone'] ?? 'fa-money-bill';
        $ativa = isset($data['ativa']) ? 1 : 0;

        if (empty($nome)) {
            $this->flash->addMessage('error', 'Preencha o nome da forma de pagamento.');
            return $response->withHeader('Location', "/formas-pagamento/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM formas_pagamento WHERE nome = ? AND id != ?");
        $stmt->execute([$nome, $id]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Já existe uma forma de pagamento com este nome.');
            return $response->withHeader('Location', "/formas-pagamento/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("UPDATE formas_pagamento SET nome = ?, icone = ?, ativa = ? WHERE id = ?");
        $stmt->execute([$nome, $icone, $ativa, $id]);

        $this->logActivity('forma_pagamento_atualizada', "Forma de pagamento atualizada: {$nome}");
        $this->flash->addMessage('success', 'Forma de pagamento atualizada com sucesso!');

        return $response->withHeader('Location', '/formas-pagamento')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        $stmt = $this->db->prepare("SELECT nome FROM formas_pagamento WHERE id = ?");
        $stmt->execute([$id]);
        $formaPagamento = $stmt->fetch();

        if (!$formaPagamento) {
            $this->flash->addMessage('error', 'Forma de pagamento não encontrada.');
            return $response->withHeader('Location', '/formas-pagamento')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM receitas WHERE forma_pagamento_id = ?");
        $stmt->execute([$id]);
        $countReceitas = $stmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM despesas WHERE forma_pagamento_id = ?");
        $stmt->execute([$id]);
        $countDespesas = $stmt->fetchColumn();

        if ($countReceitas > 0 || $countDespesas > 0) {
            $this->flash->addMessage('error', 'Esta forma de pagamento possui lançamentos vinculados e não pode ser excluída.');
            return $response->withHeader('Location', '/formas-pagamento')->withStatus(302);
        }

        $stmt = $this->db->prepare("DELETE FROM formas_pagamento WHERE id = ?");
        $stmt->execute([$id]);

        $this->logActivity('forma_pagamento_excluida', "Forma de pagamento excluída: {$formaPagamento['nome']}");
        $this->flash->addMessage('success', 'Forma de pagamento excluída com sucesso!');

        return $response->withHeader('Location', '/formas-pagamento')->withStatus(302);
    }

    private function logActivity(string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user']['id'], $acao, $descricao, $ip]);
    }
}

