<?php
declare(strict_types=1);

// As fotografias são carregadas dos sites de origem e têm crédito próprio.
// O projeto inclui ilustrações locais para o caso de as fotos estarem indisponíveis.
function fotos_espacos(): array
{
    $n10 = 'https://www.n10.pt/uploads/photo/photo/';
    $origem = 'https://www.n10.pt/aluguer_campos';
    $blog = 'https://brucki.blogspot.com/2013/01/estadio-universitario-de-coimbra.html';
    return [
        [1,'N10 · Campo coberto', $n10.'16/large_14633358_1199378666775348_6425216611299065351_o.jpg','N10',$origem],
        [4,'N10 · Vista do campo exterior', $n10.'17/large_14352035_1174405672605981_5589795300728457909_o.jpg','N10',$origem],
        [5,'Estádio Universitário · Campo n.º 2','https://www.zerozero.pt/img/estadios/847/1028847_ori_estadio_universitario_de_coimbra_campo_n_2.jpg','zerozero','https://www.zerozero.pt/foto.php?id=1028847'],
        [6,'Estádio Universitário · Bancada e pista','https://2.bp.blogspot.com/-5HK4S1xepAQ/UQel_LKYBUI/AAAAAAABKAY/5fdatNkv7OE/s1600/DSC02930.jpg','Brucki, 2013',$blog],
        [7,'Academia Briosa XXI · Vista do complexo','https://www.zerozero.pt/img/estadios/358/591358_ori_academia_briosa_xxi.jpg','zerozero','https://www.zerozero.pt/foto.php?id=591358'],
        [8,'Complexo Desportivo do Casaense','https://www.zerozero.pt/img/estadios/230/117230_ori_complexo_desportivo_do_casaense.jpg','zerozero','https://www.zerozero.pt/foto.php?id=117230'],
        [1,'N10 · Relvado interior', $n10.'28/large_N10_2_campo.jpg','N10',$origem],
        [6,'Estádio Universitário · Pista de atletismo','https://3.bp.blogspot.com/-MH9Prkk9pQo/UQel93HmcxI/AAAAAAABKAM/ZQ507BsiS_I/s1600/DSC02924.jpg','Brucki, 2013',$blog],
        [1,'N10 · Campos cobertos', $n10.'29/large_n10_campos_FB.jpg','N10',$origem],
    ];
}

function galeria(array $campos, ?int $escolhido = null): void
{
    $lista = array_column($campos, null, 'id');
    $fotos = fotos_espacos();
    foreach ($campos as $campo) {
        $id = $campo['id'];
        if (!in_array($id, array_column($fotos, 0), true)) {
            $fotos[] = [$id, $campo['nome'], $campo['imagem'], 'KickOff', ''];
        }
    }
    if ($escolhido !== null) {
        $espaco = $lista[$escolhido]['espaco'];
        $fotos = array_values(array_filter($fotos, fn($f) => ($lista[$f[0]]['espaco'] ?? '') === $espaco));
        usort($fotos, fn($a, $b) => ($b[0] === $escolhido) <=> ($a[0] === $escolhido));
    }
?>
  <div class="galeria" tabindex="0" role="region" aria-label="Galeria dos espaços">
    <div class="visor">
      <?php foreach ($fotos as $n => [$id, $nome, $url, $autor, $origem]):
          if (!isset($lista[$id])) continue;
          $c = $lista[$id];
      ?>
        <figure class="foto" data-campo="<?= $id ?>" <?= $n ? 'hidden' : '' ?>>
          <img src="<?= escapar($c['imagem']) ?>" alt="Ilustração de <?= escapar($c['nome']) ?>"
               data-foto="<?= $origem ? escapar($url) : '' ?>" data-titulo="<?= escapar($nome) ?>"
               referrerpolicy="no-referrer">
          <figcaption>
            <strong><?= escapar($c['nome']) ?></strong>
            <small>Ilustração KickOff</small>
            <?php if ($origem): ?>
              <a hidden target="_blank" rel="noopener noreferrer" href="<?= escapar($origem) ?>">Foto de <?= escapar($autor) ?> ↗</a>
            <?php endif; ?>
          </figcaption>
        </figure>
      <?php endforeach; ?>
      <button class="circulo anterior-foto" aria-label="Imagem anterior" type="button">‹</button>
      <button class="circulo proxima-foto" aria-label="Imagem seguinte" type="button">›</button>
    </div>
    <div class="barra-foto"><span role="status" class="indice-foto"></span>
      <button type="button" class="abrir-foto">Ampliar imagem ↗</button>
    </div>
    <dialog aria-label="Imagem ampliada" class="ampliada">
      <button type="button" class="circulo" aria-label="Fechar imagem" autofocus>×</button>
      <img alt="">
    </dialog>
  </div>
<?php
}
