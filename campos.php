<?php
declare(strict_types=1);

$pagina = 'campos';
$titulo = 'Campos — KickOff';
$descricao = 'Compara os campos de futsal, futebol de 7 e futebol de 11 de Coimbra por piso, zona e preço por hora.';

require_once __DIR__ . '/api/funcoes.php';
try {
    $campos = consultar_campos(ligar_bd());
    $espacos = resumir_espacos($campos);
} catch (Throwable $erro) {
    error_log($erro->getMessage());
    http_response_code(500);
    require __DIR__ . '/inc/cabecalho.php';
    echo '<main id="conteudo" class="container seccao"><h1>Campos em Coimbra</h1>
          <p role="alert">Não foi possível carregar o catálogo. Verifica a ligação ao SQLite e volta a tentar.</p></main>';
    require __DIR__ . '/inc/rodape.php';
    exit;
}
require __DIR__ . '/inc/cabecalho.php';
?>
  <main id="conteudo">

    <div class="pagina-topo">
      <div class="container">
        <p class="migalhas">
          <a href="index.php">Início</a> &rsaquo; <span aria-current="page">Campos</span>
        </p>
        <h1>Campos em Coimbra</h1>
        <p><?= count($campos) ?> campos de futsal, futebol de 7 e futebol de 11, em <?= count($espacos) ?> espaços da cidade.
           Usa os filtros para veres só a modalidade que te interessa.</p>
      </div>
    </div>

    <!-- ===================== LISTA DE CAMPOS ===================== -->
    <section class="seccao">
      <div class="container">

        <h2 class="visualmente-escondido">Lista de campos</h2>

        <div class="ferramentas">
          <label class="nome-filtro"><svg class="icone i-pesquisa" aria-hidden="true"><use href="img/icones.svg#pesquisa"></use></svg><input type="search" id="procurar-nome" placeholder="Pesquisar por nome ou zona" aria-label="Pesquisar por nome ou zona"></label>
          <select id="ordenar" aria-label="Ordenar campos">
            <option value="normal">Ordem original</option>
            <option value="preco">Preço mínimo crescente</option>
            <option value="nome">Nome de A a Z</option>
          </select>
          <button type="button" id="so-favoritos" aria-pressed="false"><svg class="icone i-coracao" aria-hidden="true"><use href="img/icones.svg#coracao"></use></svg>Favoritos <span id="n-favoritos">0</span></button>
        </div>
        <div class="filtros" role="group" aria-label="Filtrar campos por modalidade">
          <button class="filtros__botao" id="todos"     type="button" data-filtro="todos"     aria-pressed="true">Todos</button>
          <button class="filtros__botao" id="futsal"    type="button" data-filtro="futsal"    aria-pressed="false">Futsal</button>
          <button class="filtros__botao" id="futebol7"  type="button" data-filtro="futebol7"  aria-pressed="false">Futebol de 7</button>
          <button class="filtros__botao" id="futebol11" type="button" data-filtro="futebol11" aria-pressed="false">Futebol de 11</button>
        </div>

        <p class="resultado-contagem" id="contagem" role="status">A mostrar <?= count($campos) ?> campos.</p>

        <div class="grelha grelha--3" id="lista-campos">

          <?php foreach ($campos as $campo):
              $id = $campo['id'];
              $detalhes = detalhes_campo($id);
              $nota = nota_tarifas($campo);
          ?>
          <article class="cartao" data-id="<?= $id ?>" data-preco="<?= min(tarifas($campo)) ?>"
                   data-modalidade="<?= escapar($campo['modalidade']) ?>">
            <div class="cartao__imagem">
              <a class="ver-detalhe" href="campo.php?id=<?= $id ?>" aria-label="Ver detalhes de <?= escapar($campo['nome']) ?>">Ver campo ↗</a>
              <img src="<?= escapar($campo['imagem']) ?>" alt="Ilustração do <?= escapar($campo['nome']) ?>" width="400" height="240" loading="lazy">
            </div>
            <div class="cartao__corpo">
              <div class="cartao__etiquetas">
                <span class="etiqueta"><?= escapar(MODALIDADES[$campo['modalidade']]) ?></span>
                <?php if ($campo['preco_publicado']): ?>
                  <span class="etiqueta etiqueta--fonte">preço publicado</span>
                <?php else: ?>
                  <span class="etiqueta etiqueta--aviso">preço indicativo</span>
                <?php endif; ?>
              </div>
              <h3><a class="nome-campo" href="campo.php?id=<?= $id ?>"><?= escapar($campo['nome']) ?> ↗</a></h3>
              <p class="cartao__texto"><?= escapar($detalhes['descricao']) ?></p>
              <ul class="detalhes">
                <li><span>Piso</span><span><?= escapar($detalhes['piso']) ?></span></li>
                <li><span>Espaço</span><span><?= escapar($detalhes['ambiente']) ?></span></li>
                <li><span>Zona</span><span><?= escapar($detalhes['zona']) ?></span></li>
                <li><span>Modalidade</span><span><?= escapar(desporto($campo)) ?></span></li>
              </ul>
              <p class="cartao__preco"><?= escapar(preco_cartao($campo)) ?>
                <?php if ($nota !== ''): ?><span class="preco-nota"><?= escapar($nota) ?></span><?php endif; ?>
              </p>
              <div class="acoes-campo">
                <button class="botao botao--secundario" type="button" data-horarios="<?= $id ?>">Ver horários</button>
                <a class="botao" href="reservas.php?campo=<?= $id ?>">Reservar</a>
              </div>
            </div>
          </article>
          <?php endforeach; ?>
        </div>

        <p class="aviso" id="sem-resultados" hidden>
          Não há campos para esta pesquisa. <button id="limpar-filtros" type="button">Limpar filtros</button>
        </p>

      </div>
    </section>

    <!-- ===================== PREÇOS ===================== -->
    <section class="seccao seccao--alt" id="precos">
      <div class="container">
        <div class="seccao__cabecalho">
          <h2>Tabela de preços</h2>
          <p class="cartao__texto">Valores por hora, por espaço.</p>
        </div>

        <div class="tabela-envolve" role="region" aria-label="Preços por espaço" tabindex="0">
          <table>
            <caption>Espaços, modalidades e preço por hora de aluguer</caption>
            <thead>
              <tr>
                <th scope="col">Espaço</th>
                <th scope="col">Modalidades</th>
                <th scope="col">Piso</th>
                <th scope="col">Preço / hora</th>
                <th scope="col">Origem do preço</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($espacos as $nome => $dados):
                  $minimo = min($dados['precos']);
                  $maximo = max($dados['precos']);
              ?>
              <tr>
                <th scope="row"><?= escapar((string) $nome) ?></th>
                <td><?= escapar(implode(' e ', array_unique($dados['desportos']))) ?></td>
                <td><?= escapar(implode(' e ', array_unique($dados['pisos']))) ?></td>
                <td class="preco-hora"><?= $minimo ?> €<?= $minimo === $maximo ? '' : ' – ' . $maximo . ' €' ?></td>
                <td><?= escapar(origem_precos($dados['publicados'], (string) $nome)) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <p class="aviso" style="margin-top:18px">
          <span aria-hidden="true">ℹ</span>
          <span>A tarifa noturna começa às 18h00. Ao sábado e ao domingo aplica-se a tarifa de fim de semana durante todo o dia. Escolhe o campo e a hora para consultar o total.</span>
        </p>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>
