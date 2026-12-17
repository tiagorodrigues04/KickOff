<dialog id="gerir" aria-labelledby="acao-titulo">
  <form id="form-gestao" method="post">
    <div class="ficha-topo"><h2 id="acao-titulo"></h2>
      <button type="button" class="circulo" data-fechar aria-label="Fechar" autofocus>×</button>
    </div>
    <p id="acao-jogo"></p>
    <div id="remarcar">
      <div class="campo"><label for="novo-dia">Nova data</label>
        <div class="dia-novo"><span aria-hidden="true" id="novo-dia-texto"></span>
          <svg class="icone" aria-hidden="true"><use href="img/icones.svg#data"></use></svg>
          <input type="date" id="novo-dia" required></div>
      </div>
      <div class="campo"><label for="nova-hora">Novo horário e preço</label>
        <select id="nova-hora" required></select>
      </div>
      <p class="texto-suave" id="novo-total"></p>
    </div>
    <p id="explica-cancelamento">O horário volta a ficar livre e a reserva fica no histórico de cancelamentos.</p>
    <p role="alert" class="campo__erro" id="erro-gestao"></p>
    <div class="acoes-dialogo">
      <button type="button" class="botao botao--secundario" data-fechar>Voltar</button>
      <button type="submit" class="botao" id="acao-confirmar"></button>
    </div>
  </form>
</dialog>
<dialog id="editar" aria-labelledby="editar-titulo">
  <form id="form-perfil" method="post">
    <div class="ficha-topo"><h2 id="editar-titulo">Editar perfil</h2>
      <button type="button" class="circulo" data-fechar aria-label="Fechar">×</button>
    </div>
    <div class="campo">
      <label for="foto-perfil">Fotografia de perfil</label>
      <img id="prever-foto" hidden width="72" height="72" alt="Pré-visualização">
      <input type="file" id="foto-perfil" accept="image/png,image/jpeg,image/webp">
      <button type="button" id="retirar-foto" class="link-acao">Remover fotografia</button>
    </div>
    <div class="campo"><label for="editar-nome">Nome</label><input id="editar-nome" minlength="3" maxlength="120" required autocomplete="name"></div>
    <div class="campo"><label for="editar-email">E-mail</label><input type="email" id="editar-email" maxlength="254" required autocomplete="email"></div>
    <div class="campo" hidden id="validar-edicao"><label for="senha-atual">Palavra-passe atual para alterar o e-mail</label><input id="senha-atual" type="password" autocomplete="current-password"></div>
    <p role="alert" class="campo__erro" id="erro-perfil"></p>
    <button class="botao" id="gravar-perfil">Guardar alterações</button>
  </form>
</dialog>
