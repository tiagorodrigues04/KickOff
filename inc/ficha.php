  <dialog id="ficha" aria-labelledby="ficha-nome">
    <div class="ficha-topo">
      <h2 id="ficha-nome"></h2>
      <button type="button" id="fechar-ficha" aria-label="Fechar" class="circulo" autofocus><svg class="icone i-fechar" aria-hidden="true"><use href="img/icones.svg#fechar"></use></svg></button>
    </div>
    <p class="texto-suave" id="ficha-modalidade"></p>
    <div class="ficha-dia">
      <button type="button" class="circulo" id="dia-anterior" aria-label="Dia anterior"><svg class="icone i-tras" aria-hidden="true"><use href="img/icones.svg#tras"></use></svg></button>
      <label for="dia-ficha" class="visualmente-escondido">Data dos horários</label>
      <div class="data-da-ficha">
        <span id="data-ficha-legivel" aria-hidden="true"></span>
        <svg class="icone" aria-hidden="true"><use href="img/icones.svg#data"></use></svg>
        <input type="date" id="dia-ficha" required>
      </div>
      <button type="button" class="circulo" id="dia-seguinte" aria-label="Dia seguinte"><svg class="icone i-frente" aria-hidden="true"><use href="img/icones.svg#frente"></use></svg></button>
    </div>
    <p role="status" id="ficha-estado"></p>
    <div id="ficha-horas"></div>
  </dialog>
  <div id="feedback" role="status" hidden></div>
