<?php
declare(strict_types=1);

$pagina = 'conta';
$titulo = 'Área de cliente — KickOff';
$descricao = 'Cria a tua conta KickOff e consulta as tuas reservas de campos em Coimbra.';
require __DIR__ . '/inc/cabecalho.php';
?>
  <main id="conteudo" class="conta">
    <div class="container">
      <div id="estado-conta" role="status">A consultar a sessão…</div>
      <section id="acesso" class="acesso" hidden>
        <div class="acesso__capa">
          <h1>Área de cliente</h1>
          <p>Consulta os teus próximos jogos e o histórico de reservas.</p>
        </div>
        <div class="acesso__corpo">
          <div class="escolha-conta" aria-label="Acesso à conta" role="group">
            <button type="button" aria-pressed="true" id="modo-entrar">Iniciar sessão</button>
            <button type="button" aria-pressed="false" id="modo-registar">Criar conta</button>
          </div>
          <form id="form-conta" method="post">
            <div class="campo" id="grupo-nome" hidden>
              <label for="cliente-nome">Nome completo</label>
              <input id="cliente-nome" name="nome" autocomplete="name" minlength="3" maxlength="120" disabled required>
            </div>
            <div class="campo">
              <label for="cliente-email">E-mail</label>
              <input type="email" name="email" id="cliente-email" autocomplete="email" maxlength="254" required>
            </div>
            <div class="campo">
              <label for="cliente-senha">Palavra-passe</label>
              <input type="password" name="senha" id="cliente-senha" autocomplete="current-password" maxlength="72" required>
              <small id="ajuda-senha" hidden>Usa pelo menos 8 caracteres. O limite é de 72 bytes.</small>
            </div>
            <div class="campo" id="grupo-confirmacao" hidden>
              <label for="cliente-confirmacao">Confirmar palavra-passe</label>
              <input type="password" name="confirmacao" id="cliente-confirmacao" autocomplete="new-password" maxlength="72" disabled required>
            </div>
            <p id="erro-acesso" class="campo__erro" role="alert"></p>
            <button class="botao botao--largo" type="submit" id="enviar-conta" disabled>Iniciar sessão</button>
          </form>
          <a class="visita" href="reservas.php">Reservar como visitante</a>
        </div>
      </section>
      <section id="painel" hidden>
        <div class="perfil">
          <div class="iniciais" aria-hidden="true" id="iniciais"></div>
          <div class="identidade">
            <h1 id="nome-conta"></h1>
            <p id="email-conta"></p>
          </div>
          <button type="button" class="link-acao" id="editar-perfil">Editar perfil</button>
          <button type="button" class="botao botao--secundario" id="sair">Terminar sessão</button>
        </div>
        <dl id="estatisticas">
          <div><dt>Próximos jogos</dt><dd id="total-proximos">—</dd></div>
          <div><dt>Jogos realizados</dt><dd id="total-jogos">—</dd></div>
          <div><dt>Reservas canceladas</dt><dd id="total-canceladas">—</dd></div>
          <div><dt>Valor dos jogos realizados</dt><dd id="total-preco">—</dd></div>
        </dl>
        <p class="nota-estatisticas">Valor simulado dos campos por inteiro, sem cobranças. Exclui reservas futuras e canceladas.</p>
        <p id="aviso-gestao" class="aviso aviso--sucesso" role="status" hidden></p>
        <div class="topo-reservas">
          <h2>As minhas reservas</h2>
          <a class="botao" href="reservas.php">Reservar campo</a>
        </div>
        <div id="sem-reservas" hidden>
          <h3>Ainda não tens reservas nesta conta</h3>
          <p>As reservas que fizeres com sessão iniciada vão aparecer aqui.</p>
        </div>
        <div id="lista-pessoal" aria-live="polite"></div>
      </section>
    </div>
  </main>
  <?php require __DIR__ . '/inc/gestao.php'; ?>

<?php require __DIR__ . '/inc/rodape.php'; ?>
