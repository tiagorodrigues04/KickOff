<?php
declare(strict_types=1);

// Cada página define o título, a descrição e a entrada ativa do menu.
function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$inicio = $pagina === 'index' ? '' : 'index.php';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escapar($titulo) ?></title>
  <meta name="description" content="<?= escapar($descricao) ?>">
  <meta name="author" content="Tiago Simões Rodrigues, Rodrigo Almeida Pedro">
  <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&display=swap">
  <script src="js/tema.js?v=7"></script>
  <link rel="stylesheet" href="css/estilo.css?v=7">
  <link rel="stylesheet" href="css/interacao.css?v=7">
  <link rel="stylesheet" href="css/novidades.css?v=7">
</head>
<body>

  <a class="visualmente-escondido" href="#conteudo">Saltar para o conteúdo principal</a>

  <header class="cabecalho">
    <div class="container cabecalho__interior">
      <a class="logo" href="index.php"<?= $pagina === 'index' ? ' aria-current="page"' : '' ?>>
        <img src="img/logo.svg" alt="Logótipo KickOff" width="38" height="38">
        <span>
          <span class="logo__texto">Kick<span>Off</span></span>
          <span class="logo__sub">FUTSAL · FUTEBOL</span>
        </span>
      </a>
      <button type="button" class="circulo" id="tema" aria-label="Modo escuro" aria-pressed="false" title="Modo escuro"><svg class="icone i-lua" aria-hidden="true"><use href="img/icones.svg#lua"></use></svg><svg class="icone i-sol" aria-hidden="true"><use href="img/icones.svg#sol"></use></svg></button>
      <button class="menu-botao" id="menu-botao" type="button"
              aria-expanded="false" aria-controls="navegacao" aria-label="Abrir menu de navegação">
        <span></span><span></span><span></span>
      </button>
      <nav class="navegacao" id="navegacao" aria-label="Navegação principal">
        <ul>
          <li><a href="index.php"<?= $pagina === 'index' ? ' aria-current="page"' : '' ?>>Início</a></li>
          <li><a href="campos.php"<?= $pagina === 'campos' ? ' aria-current="page"' : '' ?>>Campos</a></li>
          <li><a href="reservas.php"<?= $pagina === 'reservas' ? ' aria-current="page"' : '' ?>>Reservas</a></li>
          <li><a href="<?= $inicio ?>#torneios">Torneios</a></li>
          <li><a href="<?= $inicio ?>#espacos">Espaços</a></li>
          <li><a href="<?= $inicio ?>#contactos">Contactos</a></li>
          <li><a href="conta.php" class="aceder"<?= $pagina === 'conta' ? ' aria-current="page"' : '' ?>><svg class="icone i-conta" aria-hidden="true"><use href="img/icones.svg#conta"></use></svg>Área de cliente</a></li>
        </ul>
      </nav>
    </div>
  </header>
