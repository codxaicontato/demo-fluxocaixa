<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class UsuarioController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("
            SELECT u.*, p.nome as perfil_nome 
            FROM usuarios u 
            JOIN perfis p ON u.perfil_id = p.id 
            ORDER BY u.nome
        ");
        $usuarios = $stmt->fetchAll();

        return $this->view->render($response, 'usuarios/index.twig', [
            'current_route' => 'usuarios',
            'usuarios' => $usuarios
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        $perfis = $this->db->query("SELECT * FROM perfis ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'usuarios/form.twig', [
            'current_route' => 'usuarios',
            'perfis' => $perfis,
            'usuario' => null,
            'action' => 'criar'
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $nome = trim($data['nome'] ?? '');
        $email = trim($data['email'] ?? '');
        $senha = $data['senha'] ?? '';
        $perfilId = (int) ($data['perfil_id'] ?? 0);
        $ativo = isset($data['ativo']) ? 1 : 0;

        if (empty($nome) || empty($email) || empty($senha) || $perfilId === 0) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', '/usuarios/criar')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Este e-mail já está em uso.');
            return $response->withHeader('Location', '/usuarios/criar')->withStatus(302);
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("
            INSERT INTO usuarios (nome, email, senha, perfil_id, ativo) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nome, $email, $senhaHash, $perfilId, $ativo]);

        $this->logActivity('usuario_criado', "Usuário criado: {$nome}");
        $this->flash->addMessage('success', 'Usuário criado com sucesso!');

        return $response->withHeader('Location', '/usuarios')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $this->flash->addMessage('error', 'Usuário não encontrado.');
            return $response->withHeader('Location', '/usuarios')->withStatus(302);
        }

        $perfis = $this->db->query("SELECT * FROM perfis ORDER BY nome")->fetchAll();

        return $this->view->render($response, 'usuarios/form.twig', [
            'current_route' => 'usuarios',
            'perfis' => $perfis,
            'usuario' => $usuario,
            'action' => 'editar'
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $data = $request->getParsedBody();
        
        $nome = trim($data['nome'] ?? '');
        $email = trim($data['email'] ?? '');
        $senha = $data['senha'] ?? '';
        $perfilId = (int) ($data['perfil_id'] ?? 0);
        $ativo = isset($data['ativo']) ? 1 : 0;

        if (empty($nome) || empty($email) || $perfilId === 0) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', "/usuarios/{$id}/editar")->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Este e-mail já está em uso.');
            return $response->withHeader('Location', "/usuarios/{$id}/editar")->withStatus(302);
        }

        if (!empty($senha)) {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
                UPDATE usuarios 
                SET nome = ?, email = ?, senha = ?, perfil_id = ?, ativo = ?, updated_at = datetime('now')
                WHERE id = ?
            ");
            $stmt->execute([$nome, $email, $senhaHash, $perfilId, $ativo, $id]);
        } else {
            $stmt = $this->db->prepare("
                UPDATE usuarios 
                SET nome = ?, email = ?, perfil_id = ?, ativo = ?, updated_at = datetime('now')
                WHERE id = ?
            ");
            $stmt->execute([$nome, $email, $perfilId, $ativo, $id]);
        }

        $this->logActivity('usuario_atualizado', "Usuário atualizado: {$nome}");
        $this->flash->addMessage('success', 'Usuário atualizado com sucesso!');

        return $response->withHeader('Location', '/usuarios')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        if ($id === $_SESSION['user']['id']) {
            $this->flash->addMessage('error', 'Você não pode excluir seu próprio usuário.');
            return $response->withHeader('Location', '/usuarios')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT nome FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $this->flash->addMessage('error', 'Usuário não encontrado.');
            return $response->withHeader('Location', '/usuarios')->withStatus(302);
        }

        $stmt = $this->db->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);

        $this->logActivity('usuario_excluido', "Usuário excluído: {$usuario['nome']}");
        $this->flash->addMessage('success', 'Usuário excluído com sucesso!');

        return $response->withHeader('Location', '/usuarios')->withStatus(302);
    }

    public function toggleStatus(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];

        if ($id === $_SESSION['user']['id']) {
            $this->flash->addMessage('error', 'Você não pode desativar seu próprio usuário.');
            return $response->withHeader('Location', '/usuarios')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT ativo, nome FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $this->flash->addMessage('error', 'Usuário não encontrado.');
            return $response->withHeader('Location', '/usuarios')->withStatus(302);
        }

        $novoStatus = $usuario['ativo'] ? 0 : 1;
        $stmt = $this->db->prepare("UPDATE usuarios SET ativo = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$novoStatus, $id]);

        $statusText = $novoStatus ? 'ativado' : 'desativado';
        $this->logActivity('usuario_status', "Usuário {$statusText}: {$usuario['nome']}");
        $this->flash->addMessage('success', "Usuário {$statusText} com sucesso!");

        return $response->withHeader('Location', '/usuarios')->withStatus(302);
    }

    private function logActivity(string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user']['id'], $acao, $descricao, $ip]);
    }
}

