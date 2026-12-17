<?php
declare(strict_types=1);

require_once __DIR__ . '/conta.php';

function exigir_cliente(PDO $bd, array $dados): array
{
    $cliente = conta_atual($bd);
    if (!$cliente) {
        throw new ErroApi('Inicia sessão para continuar.', 401);
    }
    if (($dados['contaEsperada'] ?? null) !== $cliente['id']) {
        throw new ErroApi('A conta mudou. Atualiza a página.', 409);
    }
    return $cliente;
}

function gerir_reserva(PDO $bd, array $dados, bool $cancelar): array
{
    $cliente = exigir_cliente($bd, $dados);
    $id = inteiro($dados['id'] ?? null, 'reserva', 1, PHP_INT_MAX);
    $pedido = $bd->prepare('SELECT * FROM reservas WHERE id=? AND utilizador_id=? AND cancelada_em IS NULL');
    $pedido->execute([$id, $cliente['id']]);
    $r = $pedido->fetch();
    if (!$r) {
        throw new ErroApi('Reserva indisponível nesta conta.', 404);
    }
    if (new DateTimeImmutable($r['data'].' '.$r['horario']) <= new DateTimeImmutable()) {
        throw new ErroApi('Só podes alterar ou cancelar jogos que ainda não começaram.', 409);
    }

    // Uma operação só tem efeito se a reserva ainda coincidir com a que o cliente viu.
    $condicao = ' WHERE id=? AND utilizador_id=? AND data=? AND horario=? AND cancelada_em IS NULL';
    if (!is_string($dados['dataAnterior'] ?? null) || !is_string($dados['horaAnterior'] ?? null)) {
        throw new ErroApi('Confirma o horário da reserva.', 400);
    }
    $valores = [$id, $cliente['id'], $dados['dataAnterior'], $dados['horaAnterior']];
    if ($cancelar) {
        $pedido = $bd->prepare('UPDATE reservas SET cancelada_em=CURRENT_TIMESTAMP' . $condicao);
        $pedido->execute($valores);
    } else {
        $dia = ler_data($dados['data'] ?? null);
        $hora = $dados['horario'] ?? null;
        if (!in_array($hora, horarios_do_dia($dia), true) ||
            ($r['data'] === $dados['data'] && $r['horario'] === $hora)) {
            throw new ErroApi('Escolhe um novo horário disponível.', 400);
        }
        $preco = preco_hora(consultar_campo($bd, (int) $r['campo_id']), $dia, $hora);
        if ($preco !== ($dados['preco'] ?? null)) {
            throw new ErroApi('O preço mudou. Volta a consultar a disponibilidade.', 409);
        }
        // Um único UPDATE conserva a reserva original se o novo horário já estiver ocupado.
        $pedido = $bd->prepare('UPDATE reservas SET data=?, horario=?, preco=?' . $condicao);
        try {
            $pedido->execute(array_merge([$dados['data'], $hora, $preco], $valores));
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE constraint')) {
                throw new ErroApi('Esse horário foi ocupado. A tua reserva mantém-se.', 409);
            }
            throw $e;
        }
    }
    if (!$pedido->rowCount()) {
        throw new ErroApi('A reserva foi atualizada entretanto. Atualiza a página.', 409);
    }
    return ['id' => $id, 'cancelada' => $cancelar];
}

function guardar_perfil(PDO $bd, array $dados): array
{
    $cliente = exigir_cliente($bd, $dados);
    $nome = texto($dados, 'nome', 3, 120);
    $email = strtolower(email_valido($dados));
    $foto = $dados['foto'] ?? null;
    if ($foto !== null) {
        if (!is_string($foto) || !str_starts_with($foto, 'data:image/jpeg;base64,') || strlen($foto) > 110000) {
            throw new ErroApi('Escolhe uma fotografia mais pequena.', 400);
        }
        $binario = base64_decode(substr($foto, 23), true);
        $info = $binario ? @getimagesizefromstring($binario) : false;
        if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] > 256 || $info[1] > 256) {
            throw new ErroApi('Fotografia inválida.', 400);
        }
    }
    if ($email !== $cliente['email']) {
        $pedido = $bd->prepare('SELECT senha_hash FROM utilizadores WHERE id=?');
        $pedido->execute([$cliente['id']]);
        if (!is_string($dados['senha'] ?? null) || !password_verify($dados['senha'], $pedido->fetchColumn())) {
            throw new ErroApi('Confirma a palavra-passe atual para alterar o e-mail.', 400);
        }
    }
    try {
        $bd->prepare('UPDATE utilizadores SET nome=?, email=?, foto=? WHERE id=?')
           ->execute([$nome, $email, $foto, $cliente['id']]);
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'UNIQUE constraint')) {
            throw new ErroApi('Este e-mail já está em uso.', 409);
        }
        throw $e;
    }
    return conta_atual($bd);
}

function listar_torneios(PDO $bd): array
{
    $eventos = $bd->query('SELECT t.*, c.nome AS campo, c.modalidade, c.espaco,
           t.capacidade - (SELECT COUNT(*) FROM inscricoes i WHERE i.torneio_id=t.id) AS vagas
           FROM torneios t JOIN campos c ON c.id=t.campo_id ORDER BY t.inicio')->fetchAll();
    foreach ($eventos as &$t) {
        $inicio = new DateTimeImmutable($t['inicio']);
        $t['instante'] = $inicio->getTimestamp();
        $t['aberto'] = $t['vagas'] > 0 && $t['instante'] > time();
        $t['data'] = $inicio->format('d/m/Y · H:i');
    }
    return $eventos;
}

function inscrever_equipa(PDO $bd, array $dados): array
{
    $id = inteiro($dados['torneio'] ?? null, 'torneio', 1, PHP_INT_MAX);
    $nome = texto($dados, 'responsavel', 3, 120);
    $email = strtolower(email_valido($dados));
    $equipa = preg_replace('/\s+/u', ' ', texto($dados, 'equipa', 2, 70));
    $chave = strtolower(strtr($equipa, [
        'Á'=>'á','À'=>'à','Ã'=>'ã','Â'=>'â','É'=>'é','Ê'=>'ê','Í'=>'í',
        'Ó'=>'ó','Õ'=>'õ','Ô'=>'ô','Ú'=>'ú','Ç'=>'ç'
    ]));
    // Verificar as vagas e inserir na mesma instrução, incluindo a última vaga.
    $pedido = $bd->prepare('INSERT INTO inscricoes (torneio_id, equipa, chave_equipa, responsavel, email)
        SELECT id, ?, ?, ?, ? FROM torneios WHERE id=? AND inicio>?
        AND capacidade > (SELECT COUNT(*) FROM inscricoes WHERE torneio_id=torneios.id)');
    try {
        $pedido->execute([$equipa, $chave, $nome, $email, $id, date('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'UNIQUE constraint')) {
            throw new ErroApi('Esta equipa ou e-mail já está inscrito neste torneio.', 409);
        }
        throw $e;
    }
    if (!$pedido->rowCount()) {
        throw new ErroApi('O torneio já não aceita inscrições.', 409);
    }
    return ['id' => (int) $bd->lastInsertId(), 'equipa' => $equipa];
}
