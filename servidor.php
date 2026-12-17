<?php
declare(strict_types=1);

/**
 * Router para o servidor de desenvolvimento integrado do PHP.
 * Executar a partir da raiz: php -S localhost:8000 servidor.php
 */
$caminho = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Executar as seis páginas públicas e proteger os restantes ficheiros PHP.
$paginas = ['/index.php', '/campos.php', '/reservas.php', '/conta.php', '/torneio.php', '/campo.php'];
if ($caminho === '/') {
    $caminho = '/index.php';
}
if (in_array($caminho, $paginas, true)) {
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . $caminho;
    exit;
}

// As ligações guardadas na versão anterior continuam a abrir o campo certo.
if (preg_match('~^/(index|campos|reservas|conta)\.html$~D', $caminho, $nome)) {
    $consulta = http_build_query($_GET);
    header('Location: /' . $nome[1] . '.php' . ($consulta === '' ? '' : '?' . $consulta), true, 302);
    exit;
}
if (preg_match('~^/(?:css|js|img)/[a-zA-Z0-9_.-]+$~D', $caminho) && is_file(__DIR__ . $caminho)) {
    return false;
}
if (strpos($caminho, '/api/') !== 0) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Página não encontrada.';
    exit;
}

require_once __DIR__ . '/api/gestao.php';

function responder(int $codigo, array $dados): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function corpo_json(): array
{
    $conteudo = file_get_contents('php://input', false, null, 0, 130001);
    if ($conteudo === false || strlen($conteudo) === 0 || strlen($conteudo) > 130000) {
        throw new ErroApi('Pedido inválido.', 400);
    }
    try {
        $dados = json_decode($conteudo, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $erro) {
        throw new ErroApi('JSON inválido.', 400);
    }
    if (!is_array($dados)) {
        throw new ErroApi('Pedido inválido.', 400);
    }
    return $dados;
}

try {
    $rotas = [
        '/api/torneios' => 'GET',
        '/api/inscricoes' => 'POST',
        '/api/cancelar' => 'POST',
        '/api/reagendar' => 'POST',
        '/api/perfil' => 'POST',
        '/api/campos' => 'GET',
        '/api/pesquisa' => 'GET',
        '/api/disponibilidade' => 'GET',
        '/api/reservas' => 'POST',
        '/api/contactos' => 'POST',
        '/api/sessao' => 'GET',
        '/api/registo' => 'POST',
        '/api/entrar' => 'POST',
        '/api/sair' => 'POST',
        '/api/minhas-reservas' => 'GET'
    ];
    if (!isset($rotas[$caminho])) {
        responder(404, ['erro' => 'Pedido desconhecido.']);
    } elseif ($rotas[$caminho] !== $metodo) {
        header('Allow: ' . $rotas[$caminho]);
        responder(405, ['erro' => 'Método não permitido.']);
    } else {
        if ($metodo === 'POST' && (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json'
            || ($_SERVER['HTTP_X_KICKOFF'] ?? '') !== '1')) {
            throw new ErroApi('Pedido inválido. Atualiza a página.', 403);
        }
        $bd = ligar_bd();
        abrir_sessao();
        switch ($caminho) {
            case '/api/sessao':
                // As datas do calendário seguem o mesmo fuso horário das reservas.
                $hoje = new DateTimeImmutable('today');
                responder(200, [
                    'conta' => conta_atual($bd),
                    'hoje' => $hoje->format('Y-m-d'),
                    'amanha' => $hoje->modify('+1 day')->format('Y-m-d')
                ]);
                break;
            case '/api/registo':
                iniciar_sessao(criar_conta($bd, corpo_json()));
                responder(201, ['conta' => conta_atual($bd)]);
                break;
            case '/api/entrar':
                iniciar_sessao(autenticar($bd, corpo_json()));
                responder(200, ['conta' => conta_atual($bd)]);
                break;
            case '/api/sair':
                terminar_sessao();
                responder(200, ['conta' => null]);
                break;
            case '/api/minhas-reservas':
                responder(200, minhas_reservas($bd));
                break;
            case '/api/torneios':
                responder(200, listar_torneios($bd));
                break;
            case '/api/inscricoes':
                responder(201, inscrever_equipa($bd, corpo_json()));
                break;
            case '/api/cancelar':
            case '/api/reagendar':
                responder(200, gerir_reserva($bd, corpo_json(), $caminho === '/api/cancelar'));
                break;
            case '/api/perfil':
                responder(200, guardar_perfil($bd, corpo_json()));
                break;
            case '/api/campos':
                responder(200, consultar_campos($bd));
                break;
            case '/api/pesquisa':
                responder(200, pesquisar_campos($bd, $_GET['data'] ?? null));
                break;
            case '/api/disponibilidade':
                responder(200, consultar_disponibilidade($bd, $_GET['campo'] ?? null, $_GET['data'] ?? null));
                break;
            case '/api/reservas':
                responder(201, registar_reserva($bd, corpo_json(), conta_atual($bd)));
                break;
            case '/api/contactos':
                responder(201, registar_contacto($bd, corpo_json()));
                break;
        }
    }
} catch (ErroApi $erro) {
    responder($erro->getCode(), ['erro' => $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    responder(500, ['erro' => 'Não foi possível aceder à base de dados. Verifica o terminal e a extensão pdo_sqlite.']);
}
