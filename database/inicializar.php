<?php
declare(strict_types=1);

// Executar no terminal: php database/inicializar.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/ligacao.php';

try {
    $bd = ligar_bd();
    $total = $bd->query('SELECT COUNT(*) FROM campos')->fetchColumn();
    echo 'Base de dados SQLite pronta: database/kickoff.sqlite3' . PHP_EOL;
    echo 'Tabelas: campos, reservas, utilizadores, contactos, torneios e inscricoes.' . PHP_EOL;
    echo 'Campos no catálogo: ' . $total . PHP_EOL;
} catch (Throwable $erro) {
    fwrite(STDERR, 'Erro: ' . $erro->getMessage() . PHP_EOL);
    exit(1);
}
