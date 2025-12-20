<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class CategoriaController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $tipo = $params['tipo'] ?? '';
        
        $sql = "SELECT * FROM categorias WHERE 1=1";
        $bindings = [];
        
        if ($tipo) {
            $sql .= " AND tipo = ?";
            $bindings[] = $tipo;
        }
        
        $sql .= " ORDER BY tipo, nome";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindings);
        $categorias = $stmt->fetchAll();

        return $this->view->render($response, 'categorias/index.twig', [
            'current_route' => 'categorias',
            'categorias' => $categorias,
            'filtro_tipo' => $tipo
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'categorias/form.twig', [
            'current_route' => 'categorias',
            'categoria' => null,
            'action' => 'criar'
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $nome = trim($data['nome'] ?? '');
        $tipo = $data['tipo'] ?? '';
        $cor = $data['cor'] ?? '#c9a86c';
        $icone = $data['icone'] ?? 'fa-tag';
        $ativa = isset($data['ativa']) ? 1 : 0;

        if (empty($nome) || empty($tipo)) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', '/categorias/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM categorias WHERE nome = ? AND tipo = ?");
        $stmt->execute([$nome, $tipo]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Já existe uma categoria com este nome.');
            return $response->withHeader('Location', '/categorias/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("INSERT INTO categorias (nome, tipo, cor, icone, ativa) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nome, $tipo, $cor, $icone, $ativa]);

        $this->logActivity('categoria_criada', "Categoria criada: {$nome}");
        $this->flash->addMessage('success', 'Categoria criada com sucesso!');

        return $response->withHeader('Location', '/categorias')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        
        $stmt = $this->db->prepare("SELECT * FROM categorias WHERE id = ?");
        $stmt->execute([$id]);
        $categoria = $stmt->fetch();

        if (!$categoria) {
            $this->flash->addMessage('error', 'Categoria não encontrada.');
            return $response->withHeader('Location', '/categorias')->withStatus(302);
        }

        return $this->view->render($response, 'categorias/form.twig', [
            'current_route' => 'categorias',
            'categoria' => $categoria,
            'action' => 'editar'
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = $request->getParsedBody();
        
        $nome = trim($data['nome'] ?? '');
        $tipo = $data['tipo'] ?? '';
        $cor = $data['cor'] ?? '#c9a86c';
        $icone = $data['icone'] ?? 'fa-tag';
        $ativa = isset($data['ativa']) ? 1 : 0;

        if (empty($nome) || empty($tipo)) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', "/categorias/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM categorias WHERE nome = ? AND tipo = ? AND id != ?");
        $stmt->execute([$nome, $tipo, $id]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Já existe uma categoria com este nome.');
            return $response->withHeader('Location', "/categorias/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("UPDATE categorias SET nome = ?, tipo = ?, cor = ?, icone = ?, ativa = ? WHERE id = ?");
        $stmt->execute([$nome, $tipo, $cor, $icone, $ativa, $id]);

        $this->logActivity('categoria_atualizada', "Categoria atualizada: {$nome}");
        $this->flash->addMessage('success', 'Categoria atualizada com sucesso!');

        return $response->withHeader('Location', '/categorias')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        $stmt = $this->db->prepare("SELECT nome FROM categorias WHERE id = ?");
        $stmt->execute([$id]);
        $categoria = $stmt->fetch();

        if (!$categoria) {
            $this->flash->addMessage('error', 'Categoria não encontrada.');
            return $response->withHeader('Location', '/categorias')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM receitas WHERE categoria_id = ?");
        $stmt->execute([$id]);
        $countReceitas = $stmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM despesas WHERE categoria_id = ?");
        $stmt->execute([$id]);
        $countDespesas = $stmt->fetchColumn();

        if ($countReceitas > 0 || $countDespesas > 0) {
            $this->flash->addMessage('error', 'Esta categoria possui lançamentos vinculados e não pode ser excluída.');
            return $response->withHeader('Location', '/categorias')->withStatus(302);
        }

        $stmt = $this->db->prepare("DELETE FROM categorias WHERE id = ?");
        $stmt->execute([$id]);

        $this->logActivity('categoria_excluida', "Categoria excluída: {$categoria['nome']}");
        $this->flash->addMessage('success', 'Categoria excluída com sucesso!');

        return $response->withHeader('Location', '/categorias')->withStatus(302);
    }

    private function logActivity(string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user']['id'], $acao, $descricao, $ip]);
    }
}

