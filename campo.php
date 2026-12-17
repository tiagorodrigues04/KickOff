<?php
declare(strict_types=1);
require_once __DIR__ . '/api/funcoes.php';
require_once __DIR__ . '/inc/galeria.php';
$pagina = 'campos';
$campos = consultar_campos(ligar_bd());
$porId = array_column($campos, null, 'id');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$c = $porId[$id] ?? null;
if (!$c) {
    http_response_code(404);
}
$titulo = ($c['nome'] ?? 'Campo indisponível').' — KickOff';
$descricao = 'Consulta o piso, as tarifas, as imagens e a disponibilidade deste campo.';
require __DIR__ . '/inc/cabecalho.php';
?>
<main id="conteudo" class="container seccao">
  <a href="campos.php">← Todos os campos</a>
  <?php if (!$c): ?>
    <h1>Campo indisponível</h1>
  <?php else: $d = detalhes_campo($id); ?>
    <div class="detalhe-campo">
      <?php galeria($campos, $id); ?>
      <div class="apresentacao">
        <p class="sobretitulo"><?= escapar(desporto($c).' · '.$d['zona']) ?></p>
        <h1><?= escapar($c['nome']) ?></h1>
        <p><?= escapar($d['descricao']) ?></p>
        <ul class="detalhes">
          <li><span>Piso</span><strong><?= escapar($d['piso']) ?></strong></li>
          <li><span>Espaço</span><strong><?= escapar($d['ambiente']) ?></strong></li>
          <li><span>Até às 18h00</span><strong><?= $c['diurno'] ?> €/hora</strong></li>
          <li><span>A partir das 18h00</span><strong><?= $c['noturno'] ?> €/hora</strong></li>
          <li><span>Fim de semana</span><strong><?= $c['fim_semana'] ?> €/hora</strong></li>
        </ul>
        <p class="texto-suave"><?= $c['preco_publicado'] ? 'Preço publicado.' : 'Valores indicativos.' ?> Reserva académica, sem cobrança.</p>
        <div class="acoes-campo">
          <button type="button" class="botao botao--secundario ver-no-mapa" data-id="<?= $id ?>" data-nome="<?= escapar($c['nome']) ?>">Ver horários</button>
          <a class="botao" href="reservas.php?campo=<?= $id ?>">Reservar</a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/rodape.php'; ?>
