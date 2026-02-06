<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;
use App\Services\GoogleOAuthService;

class AuthController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash,
        private GoogleOAuthService $googleOAuth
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

    public function googleLogin(Request $request, Response $response): Response
    {
        // Se já está autenticado, redirecionar para dashboard
        if (isset($_SESSION['user'])) {
            return $response
                ->withHeader('Location', '/dashboard')
                ->withStatus(302);
        }

        // Gerar estado CSRF
        $state = $this->googleOAuth->generateState();
        $_SESSION['oauth_state'] = $state;
        
        // Construir URL de autorização
        $authUrl = $this->googleOAuth->buildAuthorizationUrl($state);
        
        // Redirecionar para Google
        return $response
            ->withHeader('Location', $authUrl)
            ->withStatus(302);
    }

    public function googleCallback(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        
        // Verificar se houve erro (cancelamento)
        if (isset($params['error'])) {
            $this->flash->addMessage('info', 'Autenticação com Google cancelada.');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Validar presença do código
        if (!isset($params['code']) || !isset($params['state'])) {
            $this->flash->addMessage('error', 'Erro ao processar autenticação com Google.');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Validar estado CSRF
        $storedState = $_SESSION['oauth_state'] ?? '';
        unset($_SESSION['oauth_state']);

        if (!$this->googleOAuth->validateState($params['state'], $storedState)) {
            $this->flash->addMessage('error', 'Erro de segurança. Por favor, tente novamente.');
            $this->logActivity(null, 'google_oauth_csrf_fail', 'Falha na validação CSRF do Google OAuth');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Trocar código por token
        $tokenData = $this->googleOAuth->exchangeCodeForToken($params['code']);
        if (!$tokenData || !isset($tokenData['access_token'])) {
            $this->flash->addMessage('error', 'Erro ao conectar com o Google. Tente novamente mais tarde.');
            $this->logActivity(null, 'google_oauth_token_fail', 'Falha ao trocar código por token');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Obter dados do usuário
        $userData = $this->googleOAuth->getUserInfo($tokenData['access_token']);
        if (!$userData || !isset($userData['email']) || !isset($userData['id'])) {
            $this->flash->addMessage('error', 'Erro ao obter informações do Google. Tente novamente.');
            $this->logActivity(null, 'google_oauth_userinfo_fail', 'Falha ao obter informações do usuário');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Validar que o email está verificado
        if (!($userData['verified_email'] ?? false)) {
            $this->flash->addMessage('error', 'Seu e-mail do Google não está verificado. Por favor, verifique seu e-mail no Google e tente novamente.');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Buscar usuário pelo email
        $stmt = $this->db->prepare("
            SELECT u.*, p.nome as perfil_nome, p.permissoes 
            FROM usuarios u 
            JOIN perfis p ON u.perfil_id = p.id 
            WHERE u.email = ?
        ");
        $stmt->execute([$userData['email']]);
        $user = $stmt->fetch();

        // Se usuário não existe, criar automaticamente
        if (!$user) {
            try {
                $this->db->beginTransaction();

                // Criar novo usuário
                $stmt = $this->db->prepare("
                    INSERT INTO usuarios (nome, email, senha, perfil_id, google_id, ativo, ultimo_acesso, created_at, updated_at) 
                    VALUES (?, ?, ?, 2, ?, 1, datetime('now'), datetime('now'), datetime('now'))
                ");
                
                // Gerar senha aleatória (não será usada)
                $randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
                
                $stmt->execute([
                    $userData['name'] ?? $userData['email'],
                    $userData['email'],
                    $randomPassword,
                    $userData['id']
                ]);

                $userId = (int) $this->db->lastInsertId();

                // Buscar usuário recém-criado
                $stmt = $this->db->prepare("
                    SELECT u.*, p.nome as perfil_nome, p.permissoes 
                    FROM usuarios u 
                    JOIN perfis p ON u.perfil_id = p.id 
                    WHERE u.id = ?
                ");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();

                $this->db->commit();

                // Registrar atividade de cadastro
                $this->logActivity($userId, 'cadastro_google', 'Conta criada via Google OAuth');
                
                // Adicionar mensagem de boas-vindas
                $this->flash->addMessage('success', 'Bem-vindo ao FluxoCaixa! Sua conta foi criada com sucesso.');

            } catch (\Exception $e) {
                $this->db->rollBack();
                error_log('Erro ao criar usuário via Google: ' . $e->getMessage());
                $this->logActivity(null, 'google_oauth_create_fail', 'Erro ao criar usuário: ' . $e->getMessage());
                $this->flash->addMessage('error', 'Erro ao criar sua conta. Tente novamente ou entre em contato com o suporte.');
                return $response
                    ->withHeader('Location', '/login')
                    ->withStatus(302);
            }
        } else {
            // Atualizar google_id se necessário
            if (empty($user['google_id'])) {
                $stmt = $this->db->prepare("UPDATE usuarios SET google_id = ? WHERE id = ?");
                $stmt->execute([$userData['id'], $user['id']]);
            }
        }

        // Verificar se usuário está ativo
        if ($user['ativo'] != 1) {
            $this->flash->addMessage('error', 'Sua conta está inativa. Entre em contato com o administrador.');
            $this->logActivity($user['id'], 'login_google_conta_inativa', 'Tentativa de login com conta inativa');
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        // Atualizar último acesso
        $stmt = $this->db->prepare("UPDATE usuarios SET ultimo_acesso = datetime('now') WHERE id = ?");
        $stmt->execute([$user['id']]);

        // Criar sessão
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nome' => $user['nome'],
            'email' => $user['email'],
            'perfil_id' => $user['perfil_id'],
            'perfil_nome' => $user['perfil_nome'],
            'permissoes' => json_decode($user['permissoes'], true),
            'ultimo_acesso' => time()
        ];

        // Registrar login
        $this->logActivity($user['id'], 'login_google', 'Login realizado via Google OAuth');

        // Redirecionar para dashboard
        return $response
            ->withHeader('Location', '/dashboard')
            ->withStatus(302);
    }

    private function logActivity(?int $userId, string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $acao, $descricao, $ip]);
    }
}

