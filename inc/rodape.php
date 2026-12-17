  <footer class="rodape">
    <div class="container">
      <div class="rodape__grelha">
        <div>
          <span class="logo__texto">Kick<span>Off</span></span>
          <p style="margin-top:10px">Os campos de futsal e futebol de Coimbra num só sítio. Compara preços, vê a disponibilidade e reserva online.</p>
        </div>
        <div>
          <h3>Contactos</h3>
          <ul class="rodape__lista">
            <li>KickOff · Coimbra</li>
            <li><a href="tel:+351239000000">239 000 000</a></li>
            <li><a href="mailto:geral@kickoff.pt">geral@kickoff.pt</a></li>
          </ul>
        </div>
        <div>
          <h3>Ligações</h3>
          <ul class="rodape__lista">
            <li><a href="index.php">Início</a></li>
            <li><a href="campos.php">Campos</a></li>
            <li><a href="reservas.php">Reservas</a></li>
            <li><a href="<?= $inicio ?>#torneios">Torneios</a></li>
            <li><a href="<?= $inicio ?>#espacos">Espaços</a></li>
            <li><a href="conta.php">Área de cliente</a></li>
          </ul>
        </div>
        <div>
          <h3>Espaços</h3>
          <ul class="rodape__lista">
            <li>N10</li>
            <li>Pavilhão do CF Santa Clara</li>
            <li>Estádio Universitário de Coimbra</li>
            <li>Academia Briosa XXI</li>
            <li>A. R. Casaense</li>
          </ul>
        </div>
      </div>
      <p class="rodape__nota">
        <strong>Projeto académico.</strong> Os espaços desportivos mencionados existem, mas o KickOff
        não tem qualquer ligação a eles. A disponibilidade e as reservas são registadas apenas no protótipo académico e,
        tirando as do N10, as tabelas de preços são indicativas. Confirma sempre os valores
        junto de cada espaço. As fotografias externas são do N10, zerozero e Brucki. Consulta a fonte de cada imagem na galeria do respetivo espaço.
      </p>
      <p class="rodape__fim">© <?= date('Y') ?> KickOff · Projeto académico de Desenvolvimento para a Web · ISCAC</p>
    </div>
  </footer>
  <?php if ($pagina === 'index' || $pagina === 'campos') {
      require __DIR__ . '/ficha.php';
  } ?>
  <?php if ($pagina === 'index' || $pagina === 'campos'):
      require_once __DIR__ . '/galeria.php';
      $capas = [];
      foreach (fotos_espacos() as [$campoFoto, $nomeFoto, $urlFoto]) {
          $capas[$campoFoto] ??= [$urlFoto, $nomeFoto];
      }
  ?>
    <script type="application/json" id="capas"><?= json_encode($capas, JSON_HEX_TAG) ?></script>
  <?php endif; ?>
  <script src="js/script.js?v=7"></script>
  <script src="js/novidades.js?v=7"></script>
  <?php if ($pagina === 'index' || $pagina === 'campos'): ?>
    <script src="js/explorar.js?v=7"></script>
  <?php elseif ($pagina === 'conta'): ?>
    <script src="js/gestao.js?v=7"></script>
    <script src="js/conta.js?v=7"></script>
  <?php endif; ?>
</body>
</html>
