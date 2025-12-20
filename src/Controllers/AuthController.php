<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class AuthController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash
    ) {}

    public function showLogin(Request $request, Response $response): Response
    {
        if (isset($_SESSION['user'])) {
            return $response
                ->withHeader('Location', '/dashboard')
                ->withStatus(302);
        }

        $params = $request->getQueryParams();
        $error = null;
        
        if (isset($params['timeout'])) {
            $error = 'Sua sessão expirou. Por favor, faça login novamente.';
        }

        return $this->view->render($response, 'auth/login.twig', [
            'error' => $error
        ]);
    }

    public function login(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $email = trim($data['email'] ?? '');
        $senha = $data['senha'] ?? '';

        if (empty($email) || empty($senha)) {
            return $this->view->render($response, 'auth/login.twig', [
                'error' => 'Preencha todos os campos.',
                'email' => $email
            ]);
        }

        $stmt = $this->db->prepare("
            SELECT u.*, p.nome as perfil_nome, p.permissoes 
            FROM usuarios u 
            JOIN perfis p ON u.perfil_id = p.id 
            WHERE u.email = ? AND u.ativo = 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($senha, $user['senha'])) {
            $this->logActivity(null, 'login_falhou', "Tentativa de login falhou para: {$email}");
            
            return $this->view->render($response, 'auth/login.twig', [
                'error' => 'E-mail ou senha inválidos.',
                'email' => $email
            ]);
        }

        $stmt = $this->db->prepare("UPDATE usuarios SET ultimo_acesso = datetime('now') WHERE id = ?");
        $stmt->execute([$user['id']]);

        $_SESSION['user'] = [
            'id' => $user['id'],
            'nome' => $user['nome'],
            'email' => $user['email'],
            'perfil_id' => $user['perfil_id'],
            'perfil_nome' => $user['perfil_nome'],
            'permissoes' => json_decode($user['permissoes'], true),
            'ultimo_acesso' => time()
        ];

        $this->logActivity($user['id'], 'login', 'Login realizado com sucesso');

        return $response
            ->withHeader('Location', '/dashboard')
            ->withStatus(302);
    }

    public function logout(Request $request, Response $response): Response
    {
        if (isset($_SESSION['user'])) {
            $this->logActivity($_SESSION['user']['id'], 'logout', 'Logout realizado');
        }

        unset($_SESSION['user']);
        session_destroy();

        return $response
            ->withHeader('Location', '/login')
            ->withStatus(302);
    }

    public function showPerfil(Request $request, Response $response): Response
    {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $usuario = $stmt->fetch();

        return $this->view->render($response, 'auth/perfil.twig', [
            'usuario' => $usuario
        ]);
    }

    public function updatePerfil(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $nome = trim($data['nome'] ?? '');
        $email = trim($data['email'] ?? '');

        if (empty($nome) || empty($email)) {
            $this->flash->addMessage('error', 'Preencha todos os campos obrigatórios.');
            return $response->withHeader('Location', '/perfil')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['user']['id']]);
        if ($stmt->fetch()) {
            $this->flash->addMessage('error', 'Este e-mail já está em uso.');
            return $response->withHeader('Location', '/perfil')->withStatus(302);
        }

        $stmt = $this->db->prepare("UPDATE usuarios SET nome = ?, email = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$nome, $email, $_SESSION['user']['id']]);

        $_SESSION['user']['nome'] = $nome;
        $_SESSION['user']['email'] = $email;

        $this->flash->addMessage('success', 'Perfil atualizado com sucesso!');
        $this->logActivity($_SESSION['user']['id'], 'perfil_atualizado', 'Perfil atualizado');

        return $response->withHeader('Location', '/perfil')->withStatus(302);
    }

    public function showAlterarSenha(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'auth/alterar-senha.twig');
    }

    public function alterarSenha(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $senhaAtual = $data['senha_atual'] ?? '';
        $novaSenha = $data['nova_senha'] ?? '';
        $confirmarSenha = $data['confirmar_senha'] ?? '';

        if (empty($senhaAtual) || empty($novaSenha) || empty($confirmarSenha)) {
            $this->flash->addMessage('error', 'Preencha todos os campos.');
            return $response->withHeader('Location', '/alterar-senha')->withStatus(302);
        }

        if ($novaSenha !== $confirmarSenha) {
            $this->flash->addMessage('error', 'A nova senha e a confirmação não coincidem.');
            return $response->withHeader('Location', '/alterar-senha')->withStatus(302);
        }

        if (strlen($novaSenha) < 6) {
            $this->flash->addMessage('error', 'A nova senha deve ter pelo menos 6 caracteres.');
            return $response->withHeader('Location', '/alterar-senha')->withStatus(302);
        }

        $stmt = $this->db->prepare("SELECT senha FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $user = $stmt->fetch();

        if (!password_verify($senhaAtual, $user['senha'])) {
            $this->flash->addMessage('error', 'Senha atual incorreta.');
            return $response->withHeader('Location', '/alterar-senha')->withStatus(302);
        }

        $novaSenhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE usuarios SET senha = ?, updated_at = datetime('now') WHERE id = ?");
        $stmt->execute([$novaSenhaHash, $_SESSION['user']['id']]);

        $this->flash->addMessage('success', 'Senha alterada com sucesso!');
        $this->logActivity($_SESSION['user']['id'], 'senha_alterada', 'Senha alterada');

        return $response->withHeader('Location', '/perfil')->withStatus(302);
    }

    private function logActivity(?int $userId, string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $acao, $descricao, $ip]);
    }
}

