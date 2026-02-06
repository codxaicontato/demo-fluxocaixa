#!/usr/bin/env php
<?php

/**
 * Script para aplicar migration de suporte ao Google OAuth
 */

$dbPath = __DIR__ . '/../database/database.sqlite';
$migrationFile = __DIR__ . '/../database/migrations/001_add_google_oauth_support.sql';

if (!file_exists($dbPath)) {
    echo "Banco de dados não encontrado em: {$dbPath}\n";
    echo "Execute 'php database/migrate.php' primeiro para criar o banco.\n";
    exit(1);
}

if (!file_exists($migrationFile)) {
    echo "Arquivo de migration não encontrado: {$migrationFile}\n";
    exit(1);
}

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Aplicando migration: 001_add_google_oauth_support.sql\n";
    
    $sql = file_get_contents($migrationFile);
    
    // Separar comandos SQL
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        fn($s) => !empty($s) && !str_starts_with($s, '--')
    );
    
    $pdo->beginTransaction();
    
    foreach ($statements as $statement) {
        if (empty(trim($statement))) continue;
        
        // Tratar comandos ALTER TABLE que podem já ter sido executados
        if (stripos($statement, 'ALTER TABLE') !== false) {
            try {
                $pdo->exec($statement);
                echo "✓ Executado: " . substr($statement, 0, 60) . "...\n";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'duplicate column name') !== false) {
                    echo "⊘ Já existe: " . substr($statement, 0, 60) . "...\n";
                } else {
                    throw $e;
                }
            }
        }
        // Tratar INSERTs que podem gerar conflito de chave única
        elseif (stripos($statement, 'INSERT INTO configuracoes') !== false) {
            try {
                $pdo->exec($statement);
                echo "✓ Executado: " . substr($statement, 0, 60) . "...\n";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
                    echo "⊘ Já existe: " . substr($statement, 0, 60) . "...\n";
                } else {
                    throw $e;
                }
            }
        }
        // Outros comandos
        else {
            $pdo->exec($statement);
            echo "✓ Executado: " . substr($statement, 0, 60) . "...\n";
        }
    }
    
    $pdo->commit();
    
    echo "\n✓ Migration aplicada com sucesso!\n";
    echo "\nATENÇÃO: Você precisa configurar as credenciais do Google OAuth:\n";
    echo "1. Acesse https://console.cloud.google.com/\n";
    echo "2. Crie um projeto (ou use um existente)\n";
    echo "3. Ative a API Google+ API\n";
    echo "4. Crie credenciais OAuth 2.0\n";
    echo "5. Configure a URL de redirecionamento: http://localhost:8090/auth/google/callback\n";
    echo "6. Atualize as configurações no banco:\n";
    echo "   UPDATE configuracoes SET valor='SEU_CLIENT_ID' WHERE chave='google_oauth_client_id';\n";
    echo "   UPDATE configuracoes SET valor='SEU_CLIENT_SECRET' WHERE chave='google_oauth_client_secret';\n";
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "\n✗ Erro ao aplicar migration: " . $e->getMessage() . "\n";
    exit(1);
}
