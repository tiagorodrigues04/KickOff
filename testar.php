<?php
declare(strict_types=1);

// Testes de integração das funções PHP e do SQLite, sem alterar a base real.
// Executar: php testar.php
require_once __DIR__ . '/api/gestao.php';

function verificar(bool $condicao, string $descricao): void
{
    if (!$condicao) {
        throw new RuntimeException('Falhou: ' . $descricao);
    }
    echo '[OK] ' . $descricao . PHP_EOL;
}

function espera_erro(callable $acao, int $codigo, string $descricao): void
{
    try {
        $acao();
    } catch (ErroApi $erro) {
        verificar($erro->getCode() === $codigo, $descricao);
        return;
    }
    throw new RuntimeException('Falhou: ' . $descricao . ' (erro não devolvido)');
}

try {
    $bd = ligar_bd(':memory:');
    $campos = consultar_campos($bd);
    verificar(count($campos) === 8, 'Catálogo com 8 campos');
    $espacos = resumir_espacos($campos);
    verificar(count($espacos) === 5, 'Tabela com os cinco espaços do catálogo');
    verificar(min($espacos['N10']['precos']) === 39 && max($espacos['N10']['precos']) === 56,
        'Preços por espaço calculados com as tarifas de todos os campos');
    verificar(preco_cartao($campos[2]) === '30 – 50 € / hora', 'Intervalo de preços indicativos');
    verificar(preco_cartao($campos[0]) === '40 € / hora' && str_contains(nota_tarifas($campos[0]), '45 €'),
        'O cartão do N10 distingue as tarifas diurna e noturna');
    $data = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
    $antes = consultar_disponibilidade($bd, 4, $data);
    verificar(count($antes['semana']) === 7, 'Calendário de sete dias');
    $livres = array_values(array_diff($antes['horarios'], $antes['ocupados']));
    $reserva = [
        'campo' => 4, 'data' => $data, 'horario' => $livres[0],
        'nome' => 'Cliente Teste', 'email' => 'teste@example.invalid',
        'telemovel' => '912345678', 'jogadores' => 14
    ];
    espera_erro(fn() => registar_reserva($bd, array_merge($reserva, ['jogadores' => 1])), 400, 'Validação de jogadores');
    espera_erro(fn() => registar_reserva($bd, array_merge($reserva, ['email' => 'errado'])), 400, 'Validação de e-mail');
    espera_erro(fn() => registar_reserva($bd, array_merge($reserva, ['data' => '2000-01-01'])), 400, 'Datas passadas rejeitadas');
    $confirmada = registar_reserva($bd, $reserva);
    verificar($confirmada['id'] > 0 && $confirmada['preco'] === 56, 'Reserva e cálculo do preço');
    $depois = consultar_disponibilidade($bd, 4, $data);
    verificar(in_array($reserva['horario'], $depois['ocupados'], true), 'Horário reservado fica indisponível');
    verificar($depois['semana'][0]['livres'] === $antes['semana'][0]['livres'] - 1, 'Contagem de disponibilidade atualizada');
    espera_erro(fn() => registar_reserva($bd, $reserva), 409, 'Reserva duplicada rejeitada');
    // Dias futuros fixos na semana para cobrir as três tarifas em qualquer data de teste.
    $segunda = new DateTimeImmutable('next monday');
    $sabado = $segunda->modify('+5 days');
    $indoor = consultar_campo($bd, 1);
    verificar(preco_hora($indoor, $segunda, '17:00') === 40, 'Preço diurno antes das 18h00');
    verificar(preco_hora($indoor, $segunda, '18:00') === 45, 'Preço noturno a partir das 18h00');
    verificar(preco_hora(consultar_campo($bd, 3), $sabado, '10:00') === 50, 'Preço de fim de semana');
    verificar(in_array('23:00', horarios_do_dia($segunda), true), 'Última hora nos dias úteis');
    verificar(!in_array('22:00', horarios_do_dia($sabado), true), 'Fim de semana encerra às 22h00');
    espera_erro(fn() => ler_data('2030-02-30'), 400, 'Dia de calendário inexistente rejeitado');
    $fechado = array_merge($reserva, ['data' => $sabado->format('Y-m-d'), 'horario' => '22:00']);
    espera_erro(fn() => registar_reserva($bd, $fechado), 400, 'Reserva após o fecho rejeitada');

    $pesquisa = pesquisar_campos($bd, $data);
    verificar(count($pesquisa['campos']) === 8, 'Pesquisa dos oito campos');
    $porId = array_column($pesquisa['campos'], null, 'id');
    $horasCampo = array_column($porId[4]['livres'], 'hora');
    verificar(!in_array($livres[0], $horasCampo, true), 'Pesquisa exclui o horário reservado');
    verificar(in_array($livres[0], array_column($porId[1]['livres'], 'hora'), true), 'O mesmo horário continua livre noutro campo');
    $fimSemana = pesquisar_campos($bd, $sabado->format('Y-m-d'));
    verificar(!in_array('22:00', $fimSemana['horas'], true), 'Pesquisa respeita o fecho do fim de semana');
    $precos = array_column(pesquisar_campos($bd, $segunda->format('Y-m-d'))['campos'][0]['livres'], 'preco', 'hora');
    verificar($precos['17:00'] === 40 && $precos['18:00'] === 45, 'Preços da pesquisa coincidem com os da reserva');

    $contacto = ['nome' => 'Cliente Teste', 'email' => 'teste@example.invalid', 'assunto' => 'reservas', 'mensagem' => 'Mensagem de teste.'];
    espera_erro(fn() => registar_contacto($bd, array_merge($contacto, ['mensagem' => 'curta'])), 400, 'Validação de contacto');
    registar_contacto($bd, $contacto);
    verificar((int) $bd->query('SELECT COUNT(*) FROM reservas')->fetchColumn() === 1, 'Reserva guardada na base');
    verificar((int) $bd->query('SELECT COUNT(*) FROM contactos')->fetchColumn() === 1, 'Contacto guardado na base');

    // A reserva de visitante tem o mesmo e-mail da conta de teste.
    $dados = ['nome' => 'Cliente Teste', 'email' => 'teste@example.invalid',
              'senha' => 'exemplo-ficticio', 'confirmacao' => 'exemplo-ficticio'];
    espera_erro(fn() => criar_conta($bd, array_merge($dados, ['confirmacao' => 'outra'])), 400, 'Confirmação da palavra-passe');
    $id = criar_conta($bd, $dados);
    verificar(autenticar($bd, $dados) === $id, 'Registo e início de sessão');
    espera_erro(fn() => criar_conta($bd, array_merge($dados, ['email' => 'TESTE@example.invalid'])), 409, 'E-mail duplicado rejeitado');
    espera_erro(fn() => autenticar($bd, array_merge($dados, ['senha' => 'diferente'])), 401, 'Palavra-passe incorreta rejeitada');
    $_SESSION = ['utilizador_id' => $id];
    verificar(minhas_reservas($bd) === [], 'Reserva de visitante permanece independente');
    $nova = array_merge($reserva, ['horario' => $livres[1], 'contaEsperada' => $id]);
    $registo = registar_reserva($bd, $nova, conta_atual($bd));
    verificar(minhas_reservas($bd)[0]['estado'] === 'futuro', 'Jogo de amanhã apresentado como futuro');
    verificar(minhas_reservas($bd)[0]['data_sugerida'] === (new DateTimeImmutable($data))->modify('+7 days')->format('Y-m-d'), 'Repetir um jogo futuro na semana seguinte');
    verificar(proxima_data($segunda->modify('-21 days'), $segunda) === $segunda->modify('+7 days')->format('Y-m-d'), 'Jogo antigo sugere o mesmo dia da semana no futuro');
    verificar(array_column(minhas_reservas($bd), 'id') === [$registo['id']], 'Reserva no histórico da conta');
    $_SESSION['utilizador_id'] = criar_conta($bd, array_merge($dados, ['email' => 'outro@example.invalid']));
    verificar(minhas_reservas($bd) === [], 'Históricos independentes para duas contas');
    $outraHora = array_merge($nova, ['horario' => $livres[2]]);
    espera_erro(fn() => registar_reserva($bd, $outraHora, conta_atual($bd)), 409, 'Mudança de sessão exige nova confirmação');
    $_SESSION = [];
    espera_erro(fn() => minhas_reservas($bd), 401, 'Histórico pessoal exige início de sessão');
    // Confirmação de propriedade, mudança atómica e libertação de horário.
    $acao = ['id'=>$registo['id'], 'contaEsperada'=>$id, 'dataAnterior'=>$data, 'horaAnterior'=>$livres[1]];
    espera_erro(fn() => gerir_reserva($bd, $acao, true), 401, 'Cancelar exige uma sessão');
    $_SESSION['utilizador_id'] = $id + 1;
    espera_erro(fn() => gerir_reserva($bd, array_merge($acao, ['contaEsperada'=>$id+1]), true), 404, 'Só o titular pode cancelar');
    $_SESSION['utilizador_id'] = $id;
    $mudanca = $acao + ['data'=>$data, 'horario'=>$livres[0], 'preco'=>56];
    espera_erro(fn() => gerir_reserva($bd, $mudanca, false), 409, 'Remarcação para hora ocupada recusada');
    verificar(minhas_reservas($bd)[0]['horario'] === $livres[1], 'A reserva inicial mantém-se após conflito');
    $mudanca['horario'] = $livres[2];
    gerir_reserva($bd, $mudanca, false);
    verificar(minhas_reservas($bd)[0]['horario'] === $livres[2], 'Alteração mantém a referência da reserva');
    espera_erro(fn() => gerir_reserva($bd, $acao, true), 409, 'Alteração anterior detetada');
    $acao['horaAnterior'] = $livres[2];
    gerir_reserva($bd, $acao, true);
    verificar(minhas_reservas($bd)[0]['estado'] === 'cancelada', 'Histórico de cancelamentos individual');
    verificar(!in_array($livres[2], consultar_disponibilidade($bd, 4, $data)['ocupados']), 'Calendário liberta a hora');
    verificar(in_array($livres[2], array_column(pesquisar_campos($bd, $data)['campos'][3]['livres'], 'hora')), 'Pesquisa volta a incluir a hora livre');
    verificar(registar_reserva($bd, $outraHora, conta_atual($bd))['id'] > $registo['id'], 'Nova reserva para um horário cancelado');
    espera_erro(fn()=>gerir_reserva($bd,$acao,true),404,'Um cancelamento não se repete');
    $perfil = ['nome'=>'Nome Atualizado','email'=>$dados['email'],'contaEsperada'=>$id];
    verificar(guardar_perfil($bd, $perfil)['nome']==='Nome Atualizado','Edição do perfil');
    $perfil['email']='outroperfil@example.invalid';
    espera_erro(fn()=>guardar_perfil($bd,$perfil),400,'Alterar e-mail exige a palavra-passe');
    $perfil['senha']=$dados['senha'];
    verificar(guardar_perfil($bd,$perfil)['email']===$perfil['email'],'Atualização de e-mail confirmada');
    espera_erro(fn()=>guardar_perfil($bd,$perfil + ['foto'=>'nao-e-uma-foto']),400,'Formato de fotografia validado');

    $eventos = listar_torneios($bd);
    verificar(count($eventos) === 3 && $eventos[0]['aberto'], 'Três torneios de demonstração');
    $inscricao = ['equipa'=>'Águias FC', 'email'=>'teste@example.invalid', 'responsavel'=>'Cliente Teste', 'torneio'=>1];
    inscrever_equipa($bd, $inscricao);
    verificar(listar_torneios($bd)[0]['vagas'] === 7, 'A inscrição desconta uma vaga');
    espera_erro(fn()=>inscrever_equipa($bd, array_merge($inscricao,['equipa'=>'águias   fc','email'=>'x@example.invalid'])),409,'Nome de equipa duplicado');
    espera_erro(fn()=>inscrever_equipa($bd, array_merge($inscricao,['equipa'=>'Outra equipa'])),409,'E-mail duplicado no mesmo torneio');
    $bd->exec('UPDATE torneios SET capacidade=1 WHERE id=2');
    $inscricao['torneio']=2;
    inscrever_equipa($bd,$inscricao);
    verificar(!listar_torneios($bd)[1]['aberto'],'A última inscrição fecha o torneio');
    espera_erro(fn()=>inscrever_equipa($bd,$inscricao),409,'Não há inscrições adicionais quando a lotação se esgota');
    $bd->exec("UPDATE torneios SET inicio='2020-01-01 09:00:00' WHERE id=3");
    $inscricao['torneio']=3;
    espera_erro(fn()=>inscrever_equipa($bd,$inscricao),409,'Não se aceitam inscrições após o início');

    verificar(!$bd->query('PRAGMA foreign_key_check')->fetch(), 'Integridade das chaves estrangeiras');
    verificar($bd->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'Integridade da base SQLite');
    echo 'Todos os testes passaram.' . PHP_EOL;
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . PHP_EOL);
    exit(1);
}
