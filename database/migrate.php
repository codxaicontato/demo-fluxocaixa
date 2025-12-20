<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/database.sqlite';
$schemaPath = __DIR__ . '/migrations.sql';

echo "=== FluxoCaixa - Migração do Banco de Dados ===\n\n";

try {
    if (!file_exists($schemaPath)) {
        throw new Exception("Arquivo de schema não encontrado: {$schemaPath}");
    }

    $pdo = new PDO("sqlite:{$dbPath}");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✓ Conexão com SQLite estabelecida\n";
    echo "✓ Banco de dados: {$dbPath}\n\n";

    $sql = file_get_contents($schemaPath);
    
    $pdo->exec($sql);
    
    echo "✓ Schema executado com sucesso!\n\n";

    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Tabelas criadas:\n";
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        echo "  - {$table} ({$count} registros)\n";
    }

    echo "\n✓ Migração concluída com sucesso!\n";
    
} catch (Exception $e) {
    echo "✗ Erro: " . $e->getMessage() . "\n";
    exit(1);
}

