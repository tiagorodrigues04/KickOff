<?php
declare(strict_types=1);

/**
 * Ligação PDO à base de dados SQLite.
 * A primeira ligação cria as tabelas e os oito campos do catálogo.
 */
function ligar_bd(?string $ficheiro = null): PDO
{
    $ficheiro = $ficheiro ?? __DIR__ . '/kickoff.sqlite3';
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('Ativa a extensão pdo_sqlite no ficheiro php.ini.');
    }
    $bd = new PDO('sqlite:' . $ficheiro);
    $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $bd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $bd->exec('PRAGMA foreign_keys = ON');
    $bd->exec('PRAGMA busy_timeout = 5000');
    if ((int) $bd->query('PRAGMA user_version')->fetchColumn() >= 3) {
        return $bd;
    }
    $esquema = file_get_contents(__DIR__ . '/esquema.sql');
    if ($esquema === false) {
        throw new RuntimeException('Não foi possível ler o esquema SQL.');
    }

    $bd->beginTransaction();
    try {
        // Na versão anterior o horário era único mesmo após cancelamento.
        // Recriar apenas essa tabela para passar a usar um índice parcial.
        $colunas = $bd->query('PRAGMA table_info(reservas)')->fetchAll(PDO::FETCH_COLUMN, 1);
        $migrar = $colunas && !in_array('cancelada_em', $colunas, true);
        if ($migrar) {
            $bd->exec('ALTER TABLE reservas RENAME TO reservas_antigas');
        }
        $bd->exec($esquema);
        if ($migrar) {
            $conta = in_array('utilizador_id', $colunas, true) ? 'utilizador_id' : 'NULL';
            $dados = 'id, campo_id, data, horario, nome, email, telemovel, jogadores, preco, criada_em';
            $bd->exec("INSERT INTO reservas ($dados, utilizador_id)
                       SELECT $dados, $conta FROM reservas_antigas");
            $bd->exec('DROP TABLE reservas_antigas');
        }
        $perfil = $bd->query('PRAGMA table_info(utilizadores)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('foto', $perfil, true)) {
            $bd->exec('ALTER TABLE utilizadores ADD COLUMN foto TEXT');
        }
        $bd->exec('CREATE INDEX IF NOT EXISTS idx_reservas_cliente ON reservas(utilizador_id, data, horario)');
        criar_torneios_exemplo($bd);
        if ($bd->query('PRAGMA foreign_key_check')->fetch()) {
            throw new RuntimeException('Ligação inválida entre registos. Atualização anulada.');
        }
        $bd->exec('PRAGMA user_version = 3');
        $bd->commit();
    } catch (Throwable $erro) {
        $bd->rollBack();
        throw $erro;
    }
    return $bd;
}

// As datas de demonstração são definidas uma vez e conservadas entre reinícios.
function criar_torneios_exemplo(PDO $bd): void
{
    $sabado = new DateTimeImmutable('next saturday 10:00', new DateTimeZone('Europe/Lisbon'));
    $eventos = [
        [1, 'Taça de Futsal', 3, 'Grupos e eliminatórias', 8, 80],
        [2, 'Liga Universitária', 4, 'Campeonato', 12, 120],
        [3, 'Taça do Mondego', 6, 'Eliminatórias', 8, 200]
    ];
    $pedido = $bd->prepare('INSERT OR IGNORE INTO torneios
        (id, nome, campo_id, formato, capacidade, preco, inicio) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($eventos as $i => $torneio) {
        $semanas = 1 + 2 * $i;
        $torneio[] = $sabado->modify("+$semanas weeks")->format('Y-m-d H:i:s');
        $pedido->execute($torneio);
    }
}
