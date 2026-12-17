<?php
$locais = [
    'N10' => ['N10',73,16],
    'CF Santa Clara' => ['Santa Clara',54,85],
    'Estádio Universitário' => ['Estádio UC',72,61],
    'Academia Briosa XXI' => ['Briosa XXI',41,30],
    'A. R. Casaense' => ['Casaense',19,63]
];
?>
<section class="seccao" id="espacos">
  <div class="container">
    <div class="seccao__cabecalho">
      <h2>Onde vamos jogar?</h2>
      <a href="campos.php">Ver todos os campos →</a>
    </div>
    <p class="texto-suave">Escolhe um dos cinco espaços para consultar os campos, os preços e os horários.</p>
    <div class="explorar-mapa">
      <div class="planta" role="group" aria-label="Mapa esquemático dos espaços de Coimbra">
        <?php $n = 0; foreach ($locais as $nome => [$curto, $x, $y]): ?>
          <button type="button" class="pino" style="left:<?= $x ?>%;top:<?= $y ?>%" aria-controls="lugar-<?= $n ?>"
            aria-label="<?= escapar($nome) ?>" aria-pressed="<?= $n === 0 ? 'true' : 'false' ?>">
            <span><?= ++$n ?></span><?= escapar($curto) ?>
          </button>
        <?php endforeach; ?>
        <small>Mapa esquemático · sem escala</small>
      </div>
      <div class="info-mapa" aria-live="polite">
        <?php $n = 0; foreach ($locais as $nome => [$curto]):
            $lista = array_filter($campos, fn($c) => $c['espaco'] === $nome);
        ?>
          <section id="lugar-<?= $n ?>" <?= $n++ ? 'hidden' : '' ?>>
            <p class="sobretitulo">Coimbra · <?= count($lista) === 1 ? '1 campo' : count($lista).' campos' ?></p>
            <h3><?= escapar($nome) ?></h3>
            <?php foreach ($lista as $c): ?>
            <div class="opcao-mapa">
              <a href="campo.php?id=<?= $c['id'] ?>"><?= escapar($c['nome']) ?></a>
              <span><?= escapar(preco_cartao($c)) ?><?= $c['preco_publicado'] ? '' : ' · indicativo' ?></span>
              <button type="button" class="ver-no-mapa" data-id="<?= $c['id'] ?>">Horários →</button>
            </div>
            <?php endforeach; ?>
            <a class="direcoes" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($nome.' futebol Coimbra Portugal') ?>" target="_blank" rel="noopener noreferrer">Procurar no Google Maps ↗</a>
          </section>
        <?php endforeach; ?>
      </div>
    </div>
    <p class="texto-suave">Jogos das 9h00 às 13h00 e das 14h00 à meia-noite. Ao fim de semana, o último jogo termina às 22h00.</p>
    <div class="mostruario">
      <div><p class="sobretitulo">Galeria</p><h2>Conhece os espaços</h2>
        <p>Passa pelas imagens dos campos de Coimbra. As fotografias identificam a fonte e as ilustrações mostram o esquema de cada campo.</p>
        <a class="botao botao--secundario" href="campos.php">Comparar campos →</a>
      </div>
      <?php galeria($campos); ?>
    </div>
  </div>
</section>
