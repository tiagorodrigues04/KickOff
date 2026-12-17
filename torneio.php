<?php
declare(strict_types=1);
require_once __DIR__ . '/api/gestao.php';
$pagina = 'torneio';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$t = array_column(listar_torneios(ligar_bd()), null, 'id')[$id] ?? null;
if (!$t) {
    http_response_code(404);
}
$titulo = ($t['nome'] ?? 'Torneio indisponível') . ' — KickOff';
$descricao = 'Consulta os detalhes do torneio e inscreve a tua equipa.';
require __DIR__ . '/inc/cabecalho.php';
?>
<main id="conteudo" class="seccao container">
  <a href="index.php#torneios">← Todos os torneios</a>
  <?php if (!$t): ?>
    <h1>Torneio indisponível</h1>
  <?php else: ?>
  <div class="ficha-evento evento-<?= $id ?>" data-evento="<?= $id ?>">
    <section class="cartao">
      <div class="faixa-torneio">
        <span><?= escapar(MODALIDADES[$t['modalidade']]) ?></span>
        <h1><?= escapar($t['nome']) ?></h1>
        <time><?= escapar($t['data']) ?></time>
      </div>
      <div class="cartao__corpo">
        <div class="linha-topo"><b data-vagas><?= $t['aberto'] ? $t['vagas'] . ' vagas' : 'Inscrições encerradas' ?></b><small data-relogio></small></div>
        <progress aria-label="Equipas inscritas" max="<?= $t['capacidade'] ?>" value="<?= $t['capacidade']-$t['vagas'] ?>"></progress>
        <ul class="detalhes">
          <li><span>Local</span><a href="campo.php?id=<?= $t['campo_id'] ?>"><?= escapar($t['campo']) ?></a></li>
          <li><span>Formato</span><span><?= escapar($t['formato']) ?></span></li>
          <li><span>Equipas</span><span><?= $t['capacidade'] ?></span></li>
          <li><span>Preço por equipa</span><span><?= $t['preco'] ?> €</span></li>
        </ul>
        <p class="texto-suave">Simulação académica. Não há cobrança nem envio de e-mails.</p>
      </div>
    </section>
    <section class="caixa-inscricao">
      <h2>Inscrever equipa</h2>
      <form id="inscricao" method="post">
        <div class="campo"><label for="equipa">Nome da equipa</label><input id="equipa" name="equipa" required minlength="2" maxlength="70"></div>
        <div class="campo"><label for="responsavel">Responsável</label><input id="responsavel" name="responsavel" autocomplete="name" required minlength="3" maxlength="120"></div>
        <div class="campo"><label for="email-equipa">E-mail do responsável</label><input id="email-equipa" name="email" type="email" required maxlength="254" autocomplete="email"></div>
        <p class="texto-suave">Cada equipa e e-mail só podem ser inscritos uma vez por torneio.</p>
        <button class="botao botao--largo" type="submit" disabled>Confirmar inscrição</button>
      </form>
      <p class="aviso" id="mensagem-equipa" role="status" hidden></p>
    </section>
  </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/rodape.php'; ?>
