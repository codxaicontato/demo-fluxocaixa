<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use PDO;
use App\Services\Flash;

class ConfiguracaoController
{
    public function __construct(
        private Twig $view,
        private PDO $db,
        private Flash $flash
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("SELECT * FROM configuracoes");
        $rows = $stmt->fetchAll();
        
        $configuracoes = [];
        foreach ($rows as $row) {
            $configuracoes[$row['chave']] = $row['valor'];
        }
        
        $dbPath = realpath(__DIR__ . '/../../database/database.sqlite');
        $dbSize = file_exists($dbPath) ? filesize($dbPath) : 0;
        
        $stats = [
            'total_usuarios' => $this->db->query("SELECT COUNT(*) FROM usuarios")->fetchColumn(),
            'total_categorias' => $this->db->query("SELECT COUNT(*) FROM categorias")->fetchColumn(),
            'total_receitas' => $this->db->query("SELECT COUNT(*) FROM receitas")->fetchColumn(),
            'total_despesas' => $this->db->query("SELECT COUNT(*) FROM despesas")->fetchColumn(),
            'db_size' => $this->formatBytes($dbSize),
            'db_path' => $dbPath
        ];

        return $this->view->render($response, 'configuracoes/index.twig', [
            'current_route' => 'configuracoes',
            'configuracoes' => $configuracoes,
            'stats' => $stats
        ]);
    }

    public function update(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $configs = [
            'nome_empresa' => trim($data['nome_empresa'] ?? ''),
            'moeda' => $data['moeda'] ?? 'BRL',
            'formato_data' => $data['formato_data'] ?? 'd/m/Y',
            'tema' => $data['tema'] ?? 'light'
        ];

        foreach ($configs as $chave => $valor) {
            $stmt = $this->db->prepare("
                INSERT OR REPLACE INTO configuracoes (id, chave, valor, updated_at) 
                VALUES (
                    (SELECT id FROM configuracoes WHERE chave = ?),
                    ?, ?, datetime('now')
                )
            ");
            $stmt->execute([$chave, $chave, $valor]);
        }

        $this->logActivity('configuracoes_atualizadas', 'Configurações do sistema atualizadas');
        $this->flash->addMessage('success', 'Configurações salvas com sucesso!');

        return $response->withHeader('Location', '/configuracoes')->withStatus(302);
    }

    public function backup(Request $request, Response $response): Response
    {
        $dbPath = __DIR__ . '/../../database/database.sqlite';
        
        if (!file_exists($dbPath)) {
            $this->flash->addMessage('error', 'Banco de dados não encontrado.');
            return $response->withHeader('Location', '/configuracoes')->withStatus(302);
        }

        $filename = 'fluxocaixa_backup_' . date('Y-m-d_H-i-s') . '.sqlite';
        
        $this->logActivity('backup', 'Backup do banco de dados realizado');

        $stream = fopen($dbPath, 'rb');
        $response = $response
            ->withHeader('Content-Type', 'application/octet-stream')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withHeader('Content-Length', (string) filesize($dbPath))
            ->withHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->withHeader('Pragma', 'no-cache')
            ->withHeader('Expires', '0');
        
        $response->getBody()->write(file_get_contents($dbPath));
        
        return $response;
    }

    public function logs(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        $totalStmt = $this->db->query("SELECT COUNT(*) FROM logs_atividades");
        $total = (int) $totalStmt->fetchColumn();
        $totalPages = ceil($total / $limit);
        
        $stmt = $this->db->prepare("
            SELECT l.*, u.nome as usuario_nome 
            FROM logs_atividades l 
            LEFT JOIN usuarios u ON l.usuario_id = u.id 
            ORDER BY l.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $logs = $stmt->fetchAll();

        return $this->view->render($response, 'configuracoes/logs.twig', [
            'current_route' => 'configuracoes',
            'logs' => $logs,
            'pagination' => [
                'current' => $page,
                'total' => $totalPages,
                'total_records' => $total
            ]
        ]);
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    private function logActivity(string $acao, string $descricao): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("INSERT INTO logs_atividades (usuario_id, acao, descricao, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user']['id'], $acao, $descricao, $ip]);
    }
}

