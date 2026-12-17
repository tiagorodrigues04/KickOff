<?php
declare(strict_types=1);

$pagina = 'reservas';
$titulo = 'Reservas — KickOff';
$descricao = 'Reserva online um campo de futsal, futebol de 7 ou futebol de 11 em Coimbra. Escolhe o espaço, a data e o horário e vê logo quanto paga cada jogador.';
require __DIR__ . '/inc/cabecalho.php';
?>
  <main id="conteudo">

    <div class="pagina-topo">
      <div class="container">
        <p class="migalhas">
          <a href="index.php">Início</a> &rsaquo; <span aria-current="page">Reservas</span>
        </p>
        <h1>Reservar campo</h1>
        <p>Escolhe a modalidade, o campo e o horário e preenche os teus dados.
           O preço é calculado automaticamente à medida que fazes as escolhas.</p>
      </div>
    </div>

    <section class="seccao">
      <div class="container">

        <div class="aviso aviso--sucesso" id="reserva-sucesso" hidden role="status">
          <span aria-hidden="true">✓</span>
          <span>Reserva registada.</span>
        </div>

        <div class="aviso" id="reserva-falha" role="alert" tabindex="-1" hidden></div>
        <form id="form-reserva" method="post" novalidate>
          <div class="reserva-layout">

            <!-- ---------- coluna do formulário ---------- -->
            <div>

              <p class="aviso">
                <span aria-hidden="true">ℹ</span>
                <span>Os horários a cinzento estão indisponíveis (reservados, encerrados ou passados). Escolhe um horário livre. As reservas são académicas.</span>
              </p>

              <fieldset>
                <legend>1. Modalidade e campo</legend>
                <div class="form-linha">
                  <div class="campo">
                    <label for="modalidade">Modalidade *</label>
                    <select id="modalidade" name="modalidade" required>
                      <option value="futsal">Futsal</option>
                      <option value="futebol7">Futebol de 7</option>
                      <option value="futebol11">Futebol de 11</option>
                    </select>
                  </div>
                  <div class="campo">
                    <label for="campo">Campo *</label>
                    <select id="campo" name="campo" required></select>
                  </div>
                </div>
              </fieldset>

              <fieldset>
                <legend>2. Data e horário</legend>

                <div class="campo">
                  <label for="data">Data *</label>
                  <input type="date" id="data" aria-describedby="erro-data" name="data" required>
                  <span class="campo__erro" id="erro-data" data-erro="data"></span>
                </div>

                <div class="campo">
                  <span class="campo__ajuda">Disponibilidade para 7 dias a partir da data escolhida</span>
                  <div class="calendario" id="calendario"></div>
                </div>
                <div class="campo">
                  <span class="campo__ajuda" id="rotulo-horarios">Horário *</span>
                  <div class="horarios" id="horarios" aria-describedby="erro-horario" tabindex="-1" role="group" aria-labelledby="rotulo-horarios"></div>
                  <span class="campo__erro" id="erro-horario" data-erro="horario"></span>
                  <div class="legenda">
                    <span><i class="livre"></i> Livre</span>
                    <span><i class="ocupado"></i> Indisponível</span>
                    <span><i class="escolhido"></i> Selecionado</span>
                  </div>
                </div>
              </fieldset>

              <fieldset>
                <legend>3. Os teus dados</legend>
                <p id="reserva-conta" hidden>Esta reserva ficará em <a href="conta.php">As minhas reservas</a>.</p>
                <p id="reserva-visitante" hidden>Estás a reservar como visitante. <a href="conta.php">Inicia sessão</a> para guardar a reserva na tua conta.</p>

                <div class="form-linha">
                  <div class="campo">
                    <label for="nome">Nome *</label>
                    <input type="text" id="nome" aria-describedby="erro-nome" name="nome" maxlength="120" placeholder="Nome completo" required>
                    <span class="campo__erro" id="erro-nome" data-erro="nome"></span>
                  </div>
                  <div class="campo">
                    <label for="email">E-mail *</label>
                    <input type="email" id="email" aria-describedby="erro-email" name="email" maxlength="254" placeholder="exemplo@email.pt" required>
                    <span class="campo__erro" id="erro-email" data-erro="email"></span>
                  </div>
                </div>

                <div class="form-linha">
                  <div class="campo">
                    <label for="telemovel">Telemóvel *</label>
                    <input type="tel" id="telemovel" aria-describedby="erro-telemovel" name="telemovel" maxlength="20" placeholder="912 345 678"
                           inputmode="numeric" required>
                    <span class="campo__erro" id="erro-telemovel" data-erro="telemovel"></span>
                  </div>
                  <div class="campo">
                    <label for="jogadores">N.º de jogadores *</label>
                    <div class="contador-jogadores">
                      <button type="button" data-passo="-1" aria-label="Menos um jogador">−</button>
                      <input type="number" id="jogadores" aria-describedby="erro-jogadores" name="jogadores" value="10" min="2" max="30" required>
                      <button type="button" data-passo="1" aria-label="Mais um jogador">+</button>
                    </div>
                    <span class="campo__erro" id="erro-jogadores" data-erro="jogadores"></span>
                  </div>
                </div>
              </fieldset>

              <div class="cartao">
                <div class="cartao__corpo">
                  <h3>Informações úteis</h3>
                  <ul class="detalhes">
                    <li><span>Reserva</span><span>Simulação académica</span></li>
                    <li><span>Pagamento</span><span>Sem cobrança</span></li>
                    <li><span>Confirmação</span><span>Referência no ecrã</span></li>
                    <li><span>Duração</span><span>1 hora por reserva</span></li>
                  </ul>
                </div>
              </div>

            </div>

            <!-- ---------- coluna do resumo ---------- -->
            <aside class="reserva-layout__lado" aria-label="Resumo da reserva">
              <div class="resumo">
                <h2 id="titulo-resumo">Resumo da reserva</h2>
                <ul class="detalhes">
                  <li><span>Modalidade</span><span id="r-modalidade">Futsal</span></li>
                  <li><span>Espaço</span><span id="r-espaco">N10</span></li>
                  <li><span>Campo</span><span id="r-campo">N10 · Campo indoor</span></li>
                  <li><span>Data</span><span id="r-data">—</span></li>
                  <li><span>Horário</span><span id="r-horario">—</span></li>
                  <li><span>Preço por hora</span><span id="r-preco">—</span></li>
                </ul>
                <p class="resumo__total">
                  <span>Total</span>
                  <span id="r-total">—</span>
                </p>
                <p class="resumo__jogador" id="r-jogador">Escolhe um horário para veres o preço.</p>
                <p class="resumo__fonte" id="nota-preco" hidden>* Preço indicativo, para efeitos deste projeto.</p>
                <button class="botao botao--largo" type="submit" disabled>Confirmar reserva</button>
              </div>
            </aside>

          </div>
        </form>
        <section class="cartao historico" id="historico-visitante" hidden>
          <div class="cartao__corpo">
            <h2>Reservas de visitante</h2>
            <p class="cartao__texto">As últimas 20 reservas de visitante ficam visíveis neste navegador. Limpar a lista não cancela as reservas.</p>
            <ul id="historico-reservas" class="historico__lista" aria-live="polite"></ul>
            <button type="button" class="botao botao--secundario" id="limpar-historico">Limpar histórico local</button>
          </div>
        </section>

      </div>
    </section>

  </main>

<?php require __DIR__ . '/inc/rodape.php'; ?>
