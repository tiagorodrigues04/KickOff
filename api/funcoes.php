<?php
declare(strict_types=1);

require_once __DIR__ . '/../database/ligacao.php';
require_once __DIR__ . '/../inc/catalogo.php';
date_default_timezone_set('Europe/Lisbon');

const HORARIOS = [
    '09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00',
    '17:00', '18:00', '19:00', '20:00', '21:00', '22:00', '23:00'
];

/** Erro de validação ou conflito que pode ser mostrado ao utilizador. */
class ErroApi extends RuntimeException {}

function ler_data($valor): DateTimeImmutable
{
    if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor)) {
        throw new ErroApi('Escolhe uma data válida.', 400);
    }
    $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    if ($dia === false || $dia->format('Y-m-d') !== $valor || $dia < new DateTimeImmutable('today')) {
        throw new ErroApi('Escolhe uma data de hoje ou posterior.', 400);
    }
    return $dia;
}

function inteiro($valor, string $campo, int $minimo, int $maximo): int
{
    if ((!is_int($valor) && !is_string($valor)) ||
        filter_var($valor, FILTER_VALIDATE_INT) === false) {
        throw new ErroApi('Verifica o campo ' . $campo . '.', 400);
    }
    $numero = (int) $valor;
    if ($numero < $minimo || $numero > $maximo) {
        throw new ErroApi('Verifica o campo ' . $campo . '.', 400);
    }
    return $numero;
}

function texto(array $dados, string $chave, int $minimo, int $maximo): string
{
    $valor = $dados[$chave] ?? '';
    if (!is_string($valor)) {
        throw new ErroApi('Verifica o campo ' . $chave . '.', 400);
    }
    $valor = trim($valor);
    // Conta caracteres Unicode, mesmo que a extensão mbstring não esteja ativa.
    $tamanho = preg_match_all('/./us', $valor);
    if ($tamanho === false || $tamanho < $minimo || $tamanho > $maximo) {
        throw new ErroApi('Verifica o campo ' . $chave . '.', 400);
    }
    return $valor;
}

function email_valido(array $dados): string
{
    $email = texto($dados, 'email', 5, 254);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new ErroApi('E-mail inválido.', 400);
    }
    return $email;
}

function horarios_do_dia(DateTimeImmutable $dia): array
{
    $agora = new DateTimeImmutable();
    $fimSemana = (int) $dia->format('N') >= 6;
    $resultado = [];
    foreach (HORARIOS as $hora) {
        $inicio = $dia->setTime((int) substr($hora, 0, 2), 0);
        if ((!$fimSemana || $hora < '22:00') && $inicio > $agora) {
            $resultado[] = $hora;
        }
    }
    return $resultado;
}

function consultar_campos(PDO $bd): array
{
    $campos = $bd->query('SELECT * FROM campos ORDER BY id')->fetchAll();
    foreach ($campos as &$campo) {
        foreach (['id', 'diurno', 'noturno', 'fim_semana', 'preco_publicado'] as $chave) {
            $campo[$chave] = (int) $campo[$chave];
        }
        $campo['imagem'] = detalhes_campo($campo['id'])['imagem'];
    }
    unset($campo);
    return $campos;
}

function consultar_campo(PDO $bd, int $id): array
{
    $pedido = $bd->prepare('SELECT * FROM campos WHERE id = ?');
    $pedido->execute([$id]);
    $campo = $pedido->fetch();
    if ($campo === false) {
        throw new ErroApi('Campo desconhecido.', 400);
    }
    return $campo;
}

function consultar_disponibilidade(PDO $bd, $campo, $data): array
{
    $id = inteiro($campo, 'campo', 1, PHP_INT_MAX);
    $dia = ler_data($data);
    consultar_campo($bd, $id);
    $fim = $dia->modify('+6 days')->format('Y-m-d');
    $pedido = $bd->prepare(
        'SELECT data, horario FROM reservas WHERE cancelada_em IS NULL AND campo_id = ? AND data BETWEEN ? AND ?'
    );
    $pedido->execute([$id, $dia->format('Y-m-d'), $fim]);

    $ocupados = [];
    foreach ($pedido->fetchAll() as $reserva) {
        $ocupados[$reserva['data']][] = $reserva['horario'];
    }

    $semana = [];
    $indisponiveis = [];
    for ($i = 0; $i < 7; $i++) {
        $d = $dia->modify('+' . $i . ' days');
        $chave = $d->format('Y-m-d');
        $livres = array_values(array_diff(horarios_do_dia($d), $ocupados[$chave] ?? []));
        $semana[] = ['data' => $chave, 'livres' => count($livres)];
        if ($i === 0) {
            $indisponiveis = array_values(array_diff(HORARIOS, $livres));
        }
    }
    return ['horarios' => HORARIOS, 'ocupados' => $indisponiveis, 'semana' => $semana];
}

function preco_hora(array $campo, DateTimeImmutable $dia, string $hora): int
{
    if ((int) $dia->format('N') >= 6) {
        return (int) $campo['fim_semana'];
    }
    return (int) ($hora >= '18:00' ? $campo['noturno'] : $campo['diurno']);
}

// A pesquisa consulta as reservas de todos os campos para um só dia.
function pesquisar_campos(PDO $bd, $data): array
{
    $dia = ler_data($data);
    $horas = horarios_do_dia($dia);
    $pedido = $bd->prepare('SELECT campo_id, horario FROM reservas WHERE cancelada_em IS NULL AND data = ?');
    $pedido->execute([$data]);
    $ocupados = [];
    foreach ($pedido as $reserva) {
        $ocupados[$reserva['campo_id']][] = $reserva['horario'];
    }

    $campos = consultar_campos($bd);
    foreach ($campos as $i => $campo) {
        $livres = array_diff($horas, $ocupados[$campo['id']] ?? []);
        $campos[$i]['livres'] = [];
        foreach ($livres as $hora) {
            $campos[$i]['livres'][] = [
                'hora' => $hora,
                'preco' => preco_hora($campo, $dia, $hora)
            ];
        }
    }
    return ['data' => $data, 'horas' => $horas, 'campos' => $campos];
}

function registar_reserva(PDO $bd, array $dados, ?array $conta = null): array
{
    // Se a sessão mudar noutro separador, pede nova confirmação dos dados.
    if (($dados['contaEsperada'] ?? null) !== ($conta['id'] ?? null)) {
        throw new ErroApi('A sessão mudou. Atualiza a página e confirma os dados.', 409);
    }
    if ($conta) {
        $dados['nome'] = $conta['nome'];
        $dados['email'] = $conta['email'];
    }
    $id = inteiro($dados['campo'] ?? null, 'campo', 1, PHP_INT_MAX);
    $dia = ler_data($dados['data'] ?? null);
    $hora = $dados['horario'] ?? null;
    $nome = texto($dados, 'nome', 3, 120);
    $email = email_valido($dados);
    $telemovel = preg_replace('/\s/u', '', texto($dados, 'telemovel', 9, 20));
    $jogadores = $dados['jogadores'] ?? null;
    if (!preg_match('/^[0-9]{9}$/D', $telemovel ?? '')) {
        throw new ErroApi('O telemóvel tem de ter 9 dígitos.', 400);
    }
    if (!is_int($jogadores) || $jogadores < 2 || $jogadores > 30) {
        throw new ErroApi('Indica um número inteiro de jogadores entre 2 e 30.', 400);
    }
    if (!is_string($hora) || !in_array($hora, horarios_do_dia($dia), true)) {
        throw new ErroApi('Escolhe um horário futuro e disponível.', 400);
    }
    $campo = consultar_campo($bd, $id);
    $preco = preco_hora($campo, $dia, $hora);
    $pedido = $bd->prepare(
        'INSERT INTO reservas (campo_id, data, horario, nome, email, telemovel, jogadores, preco, utilizador_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    try {
        $pedido->execute([$id, $dia->format('Y-m-d'), $hora, $nome, $email, $telemovel, $jogadores, $preco, $conta['id'] ?? null]);
    } catch (PDOException $erro) {
        // A restrição UNIQUE protege também contra pedidos simultâneos.
        if (strpos($erro->getMessage(), 'UNIQUE constraint failed') !== false) {
            throw new ErroApi('Esse horário já foi reservado. Escolhe outro.', 409);
        }
        throw $erro;
    }

    return [
        'id' => (int) $bd->lastInsertId(),
        'campo' => $campo['nome'],
        'data' => $dia->format('Y-m-d'),
        'horario' => $hora,
        'preco' => $preco
    ];
}

function registar_contacto(PDO $bd, array $dados): array
{
    $nome = texto($dados, 'nome', 3, 120);
    $email = email_valido($dados);
    $assunto = texto($dados, 'assunto', 1, 50);
    $mensagem = texto($dados, 'mensagem', 10, 2000);
    if (!in_array($assunto, ['reservas', 'torneios', 'precos', 'outro'], true)) {
        throw new ErroApi('Assunto inválido.', 400);
    }
    $pedido = $bd->prepare('INSERT INTO contactos (nome, email, assunto, mensagem) VALUES (?, ?, ?, ?)');
    $pedido->execute([$nome, $email, $assunto, $mensagem]);
    return ['mensagem' => 'Mensagem registada.'];
}
