<section class="seccao seccao--alt" id="torneios">
  <div class="container">
    <div class="seccao__cabecalho">
      <h2>Torneios</h2>
      <p class="cartao__texto">Calendário académico · inscrições simuladas</p>
    </div>
    <div class="grelha grelha--3">
      <?php foreach ($torneios as $t): ?>
      <article class="cartao torneio evento-<?= $t['id'] ?>" data-evento="<?= $t['id'] ?>">
        <div class="faixa-torneio">
          <span><?= escapar(MODALIDADES[$t['modalidade']]) ?></span>
          <h3><?= escapar($t['nome']) ?></h3>
          <time><?= escapar($t['data']) ?></time>
        </div>
        <div class="cartao__corpo">
          <div class="linha-topo"><b data-vagas><?= $t['aberto'] ? $t['vagas'] . ' vagas' : 'Inscrições encerradas' ?></b><small data-relogio></small></div>
          <progress aria-label="Equipas inscritas" max="<?= $t['capacidade'] ?>" value="<?= $t['capacidade']-$t['vagas'] ?>"></progress>
          <ul class="detalhes">
            <li><span>Local</span><span><?= escapar($t['espaco']) ?></span></li>
            <li><span>Formato</span><span><?= escapar($t['formato']) ?></span></li>
            <li><span>Inscrição</span><span><?= $t['preco'] ?> € por equipa</span></li>
          </ul>
          <a class="botao ver-evento" href="torneio.php?id=<?= $t['id'] ?>"><?= $t['aberto'] ? 'Inscrever equipa' : 'Ver torneio' ?></a>
          <a class="perguntar" href="#contactos">Pedir informações →</a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
