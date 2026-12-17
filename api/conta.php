<?php
declare(strict_types=1);

require_once __DIR__ . '/funcoes.php';

function abrir_sessao(): void
{
    session_name('KICKOFF');
    session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
}

function criar_conta(PDO $bd, array $dados): int
{
    $nome = texto($dados, 'nome', 3, 120);
    $email = strtolower(email_valido($dados));
    $senha = $dados['senha'] ?? null;
    if (!is_string($senha) || preg_match_all('/./us', $senha) < 8 ||
        strlen($senha) > 72 || str_contains($senha, "\0")) {
        throw new ErroApi('Usa pelo menos 8 caracteres e até 72 bytes na palavra-passe.', 400);
    }
    if ($senha !== ($dados['confirmacao'] ?? null)) {
        throw new ErroApi('As palavras-passe não coincidem.', 400);
    }
    $pedido = $bd->prepare('INSERT INTO utilizadores (nome, email, senha_hash) VALUES (?, ?, ?)');
    try {
        $pedido->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
    } catch (PDOException $erro) {
        if (str_contains($erro->getMessage(), 'UNIQUE constraint failed')) {
            throw new ErroApi('Já existe uma conta com este e-mail. Inicia sessão.', 409);
        }
        throw $erro;
    }
    return (int) $bd->lastInsertId();
}

function autenticar(PDO $bd, array $dados): int
{
    $email = strtolower(email_valido($dados));
    $pedido = $bd->prepare('SELECT id, senha_hash FROM utilizadores WHERE email = ?');
    $pedido->execute([$email]);
    $conta = $pedido->fetch();
    $senha = $dados['senha'] ?? null;
    if (!$conta || !is_string($senha) || strlen($senha) > 72 ||
        str_contains($senha, "\0") || !password_verify($senha, $conta['senha_hash'])) {
        throw new ErroApi('O e-mail ou a palavra-passe estão incorretos.', 401);
    }
    return (int) $conta['id'];
}

function iniciar_sessao(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['utilizador_id' => $id];
}

function terminar_sessao(): void
{
    $_SESSION = [];
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
}

// A conta é determinada pela sessão do servidor. Não se aceita um ID para consultar reservas.
function conta_atual(PDO $bd): ?array
{
    if (!isset($_SESSION['utilizador_id'])) {
        return null;
    }
    $pedido = $bd->prepare('SELECT id, nome, email, foto FROM utilizadores WHERE id = ?');
    $pedido->execute([$_SESSION['utilizador_id']]);
    $conta = $pedido->fetch();
    if (!$conta) {
        unset($_SESSION['utilizador_id']);
        return null;
    }
    $conta['id'] = (int) $conta['id'];
    return $conta;
}

function proxima_data(DateTimeImmutable $jogo, DateTimeImmutable $agora): string
{
    // Propor o mesmo dia da semana, sempre depois de hoje e do jogo original.
    $base = max($jogo, $agora);
    return $base->modify('next ' . $jogo->format('l'))->format('Y-m-d');
}

function minhas_reservas(PDO $bd): array
{
    $conta = conta_atual($bd);
    if (!$conta) {
        throw new ErroApi('Inicia sessão para consultar as tuas reservas.', 401);
    }
    $pedido = $bd->prepare(
        'SELECT r.id, r.data, r.horario, r.cancelada_em, r.preco, r.jogadores, r.campo_id,
                c.nome AS campo, c.modalidade
         FROM reservas r JOIN campos c ON c.id = r.campo_id
         WHERE r.utilizador_id = ?
         ORDER BY r.data DESC, r.horario DESC, r.id DESC'
    );
    $pedido->execute([$conta['id']]);
    $reservas = $pedido->fetchAll();
    $agora = new DateTimeImmutable();
    foreach ($reservas as $i => $reserva) {
        $inicio = new DateTimeImmutable($reserva['data'] . ' ' . $reserva['horario']);
        $reservas[$i]['imagem'] = detalhes_campo((int) $reserva['campo_id'])['imagem'];
        $reservas[$i]['data_sugerida'] = proxima_data($inicio, $agora);
        if ($reserva['cancelada_em'] !== null) {
            $reservas[$i]['estado'] = 'cancelada';
        } elseif ($agora < $inicio) {
            $reservas[$i]['estado'] = 'futuro';
        } elseif ($agora < $inicio->modify('+1 hour')) {
            $reservas[$i]['estado'] = 'em_curso';
        } else {
            $reservas[$i]['estado'] = 'anterior';
        }
    }
    return $reservas;
}
