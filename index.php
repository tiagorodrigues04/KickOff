<?php
declare(strict_types=1);

$pagina = 'index';
$titulo = 'KickOff — Reserva campos de futsal e futebol em Coimbra';
$descricao = 'Plataforma que junta os campos de futsal, futebol de 7 e futebol de 11 de vários espaços de Coimbra. Compara, consulta a disponibilidade e reserva online.';
require_once __DIR__ . '/api/gestao.php';
require_once __DIR__ . '/inc/galeria.php';
$bd = ligar_bd();
$torneios = listar_torneios($bd);
$campos = consultar_campos($bd);
require __DIR__ . '/inc/cabecalho.php';
?>
  <main id="conteudo">

    <section class="destaque" aria-labelledby="titulo-inicio">
      <img class="destaque__fundo" src="img/destaque.webp" fetchpriority="high" alt="">
      <div class="container destaque__conteudo">
        <p class="local"><svg class="icone i-local" aria-hidden="true"><use href="img/icones.svg#local"></use></svg> Coimbra, Portugal</p>
        <h1 id="titulo-inicio">Reserva, joga,<br><em>repete.</em></h1>
        <p>Encontra o campo certo para o teu próximo jogo.</p>
      </div>
    </section>
    <div class="container pesquisa">
      <form id="pesquisa" aria-label="Procurar campos livres">
        <label><svg class="icone i-campo" aria-hidden="true"><use href="img/icones.svg#campo"></use></svg><span>Modalidade</span>
          <select id="desporto">
            <option value="todos">Todas as modalidades</option>
            <option value="futsal">Futsal</option>
            <option value="futebol7">Futebol de 7</option>
            <option value="futebol11">Futebol de 11</option>
          </select><svg class="icone i-baixo" aria-hidden="true"><use href="img/icones.svg#baixo"></use></svg>
        </label>
        <label class="dia-pesquisa"><svg class="icone i-data" aria-hidden="true"><use href="img/icones.svg#data"></use></svg><span>Data</span>
          <span id="dia-legivel" aria-hidden="true">Escolher data</span>
          <input id="dia" type="date" required><svg class="icone i-baixo" aria-hidden="true"><use href="img/icones.svg#baixo"></use></svg>
        </label>
        <label><svg class="icone i-hora" aria-hidden="true"><use href="img/icones.svg#hora"></use></svg><span>Horário</span>
          <select id="hora"><option value="">Qualquer hora</option></select><svg class="icone i-baixo" aria-hidden="true"><use href="img/icones.svg#baixo"></use></svg>
        </label>
        <button type="submit" class="botao procurar" disabled><svg class="icone i-pesquisa" aria-hidden="true"><use href="img/icones.svg#pesquisa"></use></svg>Procurar campos</button>
      </form>
    </div>
    <section class="container descobrir" id="modalidades" aria-labelledby="titulo-resultados">
      <div class="linha-topo">
        <h2 id="titulo-resultados">Campos disponíveis</h2>
        <div class="acoes">
          <a href="campos.php">Ver todos <svg class="icone i-seta" aria-hidden="true"><use href="img/icones.svg#seta"></use></svg></a>
          <button type="button" aria-controls="resultados" id="anterior" class="circulo" aria-label="Campos anteriores"><svg class="icone i-tras" aria-hidden="true"><use href="img/icones.svg#tras"></use></svg></button>
          <button type="button" aria-controls="resultados" id="seguinte" class="circulo" aria-label="Campos seguintes"><svg class="icone i-frente" aria-hidden="true"><use href="img/icones.svg#frente"></use></svg></button>
        </div>
      </div>
      <p class="texto-suave" id="situacao" role="status">A consultar os horários…</p>
      <div id="resultados" role="region" aria-label="Campos e horários disponíveis" tabindex="0"></div>
      <div id="alternativas"></div>
      <button type="button" class="botao botao--secundario" id="repor" hidden>Ver todas as opções de amanhã</button>
    </section>

    <?php require __DIR__ . '/inc/torneios.php'; ?>
    <?php require __DIR__ . '/inc/espacos.php'; ?>

    <!-- ===================== CONTACTOS ===================== -->
    <section class="seccao seccao--alt" id="contactos">
      <div class="container">
        <div class="seccao__cabecalho"><h2>Contactos</h2></div>

        <div class="contactos__grelha">

          <div class="contactos__info">
            <div>
              <h3>Onde estamos</h3>
              <p>KickOff — plataforma de reservas<br>Coimbra</p>
            </div>
            <div>
              <h3>Telefone</h3>
              <p><a href="tel:+351239000000">239 000 000</a></p>
            </div>
            <div>
              <h3>E-mail</h3>
              <p><a href="mailto:geral@kickoff.pt">geral@kickoff.pt</a></p>
            </div>
            <div>
              <h3>Sugerir um espaço</h3>
              <p>Conheces outro campo em Coimbra? Envia a tua sugestão pelo formulário.</p>
            </div>
          </div>

          <form class="cartao" id="form-contacto" method="post" novalidate>
            <div class="cartao__corpo">
              <h3>Envia-nos uma mensagem</h3>

              <div class="aviso aviso--sucesso" id="contacto-sucesso" hidden role="status">
                <span><strong>Mensagem registada na base de dados.</strong> O envio de e-mails está desativado neste projeto académico.</span>
              </div>

              <div class="aviso" id="contacto-falha" role="alert" hidden></div>
              <div class="campo">
                <label for="contacto-nome">Nome *</label>
                <input type="text" id="contacto-nome" aria-describedby="erro-contacto-nome" name="nome" maxlength="120" placeholder="Nome completo" required>
                <span class="campo__erro" id="erro-contacto-nome" data-erro="contacto-nome"></span>
              </div>

              <div class="campo">
                <label for="contacto-email">E-mail *</label>
                <input type="email" id="contacto-email" aria-describedby="erro-contacto-email" name="email" maxlength="254" placeholder="exemplo@email.pt" required>
                <span class="campo__erro" id="erro-contacto-email" data-erro="contacto-email"></span>
              </div>

              <div class="campo">
                <label for="contacto-assunto">Assunto</label>
                <select id="contacto-assunto" name="assunto">
                  <option value="reservas">Reservas</option>
                  <option value="torneios">Torneios</option>
                  <option value="precos">Preços e sócios</option>
                  <option value="outro">Outro</option>
                </select>
              </div>

              <div class="campo">
                <label for="contacto-mensagem">Mensagem *</label>
                <textarea id="contacto-mensagem" aria-describedby="erro-contacto-mensagem" name="mensagem" maxlength="2000" placeholder="Escreve aqui a tua mensagem" required></textarea>
                <span class="campo__erro" id="erro-contacto-mensagem" data-erro="contacto-mensagem"></span>
              </div>

              <button class="botao botao--largo" type="submit">Enviar mensagem</button>
            </div>
          </form>

        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>
