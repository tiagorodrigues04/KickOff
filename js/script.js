/* ==========================================================================
   KickOff — script principal
   Desenvolvimento para a Web · ISCAC · 2026/2027

   1. Menu de navegação (telemóvel)
   2. Filtro dos campos
   3. Página de reservas (campos, horários, preço e validação)
   4. Formulário de contacto
   ========================================================================== */

"use strict";

/* ===================== 1. MENU DE NAVEGAÇÃO ===================== */
function iniciarMenu() {
  const botao = document.getElementById("menu-botao");
  const navegacao = document.getElementById("navegacao");
  if (!botao || !navegacao) return;

  function mostrarMenu(aberto) {
    botao.setAttribute("aria-expanded", String(aberto));
    botao.setAttribute("aria-label", aberto ? "Fechar menu de navegação" : "Abrir menu de navegação");
    navegacao.classList.toggle("aberta", aberto);
  }

  botao.addEventListener("click", () => mostrarMenu(botao.getAttribute("aria-expanded") !== "true"));
  navegacao.addEventListener("click", evento => {
    if (evento.target.closest("a")) mostrarMenu(false);
  });
  document.addEventListener("keydown", evento => {
    if (evento.key === "Escape" && navegacao.classList.contains("aberta")) {
      mostrarMenu(false);
      botao.focus();
    }
  });
  window.matchMedia("(min-width: 900px)").addEventListener("change", () => mostrarMenu(false));
}

/* ===================== 2. FILTRO DOS CAMPOS ===================== */
function iniciarFiltroCampos() {
  const lista = document.getElementById("lista-campos");
  if (!lista) return;

  const botoes = document.querySelectorAll(".filtros__botao");
  const cartoes = lista.querySelectorAll(".cartao");
  const contagem = document.getElementById("contagem");
  const semResultados = document.getElementById("sem-resultados");

  const pesquisaNome = document.getElementById("procurar-nome");
  const ordenar = document.getElementById("ordenar");
  const verFavoritos = document.getElementById("so-favoritos");
  let filtroAtivo = "todos";

  function normalizar(texto) {
    return texto.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
  }

  function aplicarFiltro(filtro) {
    filtroAtivo = filtro;
    const termo = normalizar(pesquisaNome.value);
    const soFavoritos = verFavoritos.getAttribute("aria-pressed") === "true";
    let visiveis = 0;
    for (const cartao of cartoes) {
      const tipoCerto = filtro === "todos" || cartao.dataset.modalidade === filtro;
      const corresponde = normalizar(cartao.querySelector("h3").textContent + " " +
        cartao.querySelector(".detalhes").textContent).includes(termo);
      const favorito = cartao.querySelector('[data-favorito][aria-pressed="true"]');
      cartao.hidden = !tipoCerto || !corresponde || (soFavoritos && !favorito);
      if (!cartao.hidden) visiveis++;
    }
    for (const botao of botoes) botao.setAttribute("aria-pressed", String(botao.dataset.filtro === filtro));
    contagem.textContent = visiveis === 1 ? "A mostrar 1 campo." : "A mostrar " + visiveis + " campos.";
    semResultados.hidden = visiveis > 0;
  }

  function ordenarCampos() {
    const ordenados = [...cartoes];
    if (ordenar.value === "preco") ordenados.sort((a,b) => a.dataset.preco - b.dataset.preco);
    if (ordenar.value === "nome") ordenados.sort((a,b) =>
      a.querySelector("h3").textContent.localeCompare(b.querySelector("h3").textContent, "pt"));
    lista.replaceChildren(...ordenados);
  }
  ordenar.addEventListener("change", ordenarCampos);
  pesquisaNome.addEventListener("input", () => aplicarFiltro(filtroAtivo));
  document.addEventListener("favoritosAlterados", () => aplicarFiltro(filtroAtivo));
  verFavoritos.addEventListener("click", () => {
    verFavoritos.setAttribute("aria-pressed", String(verFavoritos.getAttribute("aria-pressed") !== "true"));
    aplicarFiltro(filtroAtivo);
  });
  document.getElementById("limpar-filtros").addEventListener("click", () => {
    verFavoritos.setAttribute("aria-pressed", "false");
    pesquisaNome.value = "";
    ordenar.value = "normal";
    ordenarCampos();
    document.getElementById("todos").click();
    pesquisaNome.focus();
  });

  botoes.forEach(function (botao) {
    botao.addEventListener("click", function () {
      const filtro = botao.dataset.filtro;
      aplicarFiltro(filtro);
      const endereco = new URL(location.href);
      endereco.hash = filtro === "todos" ? "" : filtro;
      history.replaceState(null, "", endereco);
    });
  });

  // #futsal, #futebol7 ou #futebol11 no endereço aplicam logo o filtro correspondente
  const FILTROS_VALIDOS = ["futsal", "futebol7", "futebol11"];

  function filtroDaAncora() {
    const ancora = window.location.hash.replace("#", "");
    return FILTROS_VALIDOS.indexOf(ancora) !== -1 ? ancora : "todos";
  }

  aplicarFiltro(filtroDaAncora());

  // também reage quando só a âncora muda, sem recarregar a página
  window.addEventListener("hashchange", function () {
    aplicarFiltro(filtroDaAncora());
  });
}

/* ===================== 3. PÁGINA DE RESERVAS ===================== */

/* Pedidos à API do servidor local. Os erros são mostrados na interface. */
async function pedidoAPI(url, dados) {
  const opcoes = dados ? {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-KickOff": "1" },
    body: JSON.stringify(dados)
  } : {};
  let resposta;
  let resultado;
  try {
    resposta = await fetch(url, opcoes);
    resultado = await resposta.json();
  } catch {
    throw new Error("Não foi possível comunicar com o servidor PHP. Verifica a ligação e tenta novamente.");
  }
  if (!resposta.ok) throw new Error(resultado.erro || "Não foi possível concluir o pedido.");
  return resultado;
}

const NOMES_MODALIDADE = { futsal: "Futsal", futebol7: "Futebol de 7", futebol11: "Futebol de 11" };

function euros(valor) {
  return valor.toFixed(2).replace(".", ",") + " €";
}

function emailValido(input) {
  return input.validity.valid && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim());
}

function formatarData(valor) {
  return valor ? valor.split("-").reverse().join("/") : "—";
}

// Avisa os outros separadores do site quando muda a conta ou o histórico.
const canalConta = "BroadcastChannel" in window ? new BroadcastChannel("kickoff") : null;
canalConta?.addEventListener("message", evento => {
  const naConta = document.getElementById("form-conta");
  const nasReservas = document.getElementById("form-reserva");
  if (evento.data === "sessao" && (naConta || nasReservas)) location.reload();
  if (evento.data === "reserva" && document.getElementById("painel")?.hidden === false) location.reload();
});

function lerHistorico() {
  try {
    const dados = JSON.parse(localStorage.getItem("kickoff-reservas") || "[]");
    return Array.isArray(dados) ? dados.filter(r => r && typeof r.preco === "number" && typeof r.campo === "string") : [];
  } catch (erro) { return []; }
}

async function iniciarReservas() {
  const form = document.getElementById("form-reserva");
  if (!form) return;
  const elemento = id => document.getElementById(id);
  const modalidade = elemento("modalidade"), campo = elemento("campo"), data = elemento("data");
  const jogadores = elemento("jogadores"), horarios = elemento("horarios");
  const calendario = elemento("calendario"), sucesso = elemento("reserva-sucesso");
  const falha = elemento("reserva-falha"), confirmar = form.querySelector('button[type="submit"]');
  let conta = null;
  let ultimaReserva = null;
  let campos = [], horario = null, disponibilidade = null, numeroPedido = 0, aEnviar = false;

  function bloquearDados(bloquear) {
    form.querySelectorAll("fieldset").forEach(grupo => { grupo.disabled = bloquear; });
  }

  function mostrarFalha(mensagem) {
    falha.textContent = mensagem;
    falha.hidden = !mensagem;
  }
  function erro(id, mensagem) {
    const aviso = form.querySelector('[data-erro="' + id + '"]');
    if (aviso) aviso.textContent = mensagem;
    const controlo = id === "horario" ? horarios : elemento(id);
    controlo.classList.toggle("invalido", Boolean(mensagem));
    controlo.setAttribute("aria-invalid", String(Boolean(mensagem)));
  }
  function campoAtual() { return campos.find(c => String(c.id) === campo.value); }

  function preencherCampos(preferido) {
    campo.replaceChildren();
    campos.filter(c => c.modalidade === modalidade.value).forEach(c => {
      const opcao = document.createElement("option");
      opcao.value = c.id; opcao.textContent = c.nome;
      campo.appendChild(opcao);
    });
    if (preferido) campo.value = String(preferido);
  }

  function novaEscolha() {
    ultimaReserva = null;
    sucesso.hidden = true;
    mostrarFalha("");
    erro("horario", "");
  }

  function atualizarResumo() {
    const c = campoAtual();
    if (!c) return;
    // Depois de confirmar, mantém no resumo o preço e a hora gravados no servidor.
    const hora = ultimaReserva?.horario || horario;
    elemento("titulo-resumo").textContent = ultimaReserva ? "Reserva confirmada" : "Resumo da reserva";
    elemento("r-modalidade").textContent = NOMES_MODALIDADE[c.modalidade];
    elemento("r-espaco").textContent = c.espaco;
    elemento("r-campo").textContent = c.nome;
    elemento("r-data").textContent = formatarData(data.value);
    elemento("nota-preco").hidden = Boolean(c.preco_publicado);
    if (!hora) {
      elemento("r-horario").textContent = "—";
      elemento("r-preco").textContent = "—";
      elemento("r-total").textContent = "—";
      elemento("r-jogador").textContent = "Escolhe um horário para veres o preço.";
      return;
    }
    const fim = (Number(hora.slice(0, 2)) + 1) % 24;
    elemento("r-horario").textContent = hora + " – " + String(fim).padStart(2, "0") + ":00";
    const dia = new Date(data.value + "T12:00:00").getDay();
    const diaUtil = hora >= "18:00" ? c.noturno : c.diurno;
    const preco = ultimaReserva?.preco ?? (dia === 0 || dia === 6 ? c.fim_semana : diaUtil);
    const n = ultimaReserva?.jogadores ?? Number(jogadores.value);
    elemento("r-preco").textContent = euros(preco) + (c.preco_publicado ? "" : " *");
    elemento("r-total").textContent = euros(preco);
    elemento("r-jogador").textContent = Number.isInteger(n) && n >= 2 && n <= 30
      ? euros(preco / n) + " por jogador (" + n + " jogadores)"
      : "Indica entre 2 e 30 jogadores para dividir o total.";
  }

  function desenharHorarios() {
    horarios.replaceChildren();
    if (!disponibilidade) return;
    disponibilidade.horarios.forEach(h => {
      const botao = document.createElement("button");
      botao.type = "button"; botao.className = "horario"; botao.textContent = h;
      botao.disabled = disponibilidade.ocupados.includes(h);
      botao.setAttribute("aria-pressed", String(h === horario));
      if (botao.disabled) botao.setAttribute("aria-label", h + " — indisponível");
      botao.addEventListener("click", () => {
        novaEscolha();
        horario = h;
        confirmar.disabled = false;
        confirmar.textContent = "Confirmar reserva";
        horarios.querySelectorAll("button").forEach(b =>
          b.setAttribute("aria-pressed", String(b.textContent === horario)));
        atualizarResumo();
      });
      horarios.appendChild(botao);
    });
  }

  function desenharCalendario() {
    calendario.replaceChildren();
    disponibilidade.semana.forEach(d => {
      const botao = document.createElement("button");
      botao.type = "button"; botao.className = "dia-calendario";
      const diaSemana = document.createElement("strong");
      diaSemana.textContent = new Date(d.data + "T00:00:00").toLocaleDateString("pt-PT",
        { weekday: "short", day: "numeric", month: "numeric" });
      const livres = document.createElement("small");
      livres.textContent = d.livres === 1 ? "1 livre" : d.livres + " livres";
      botao.append(diaSemana, livres);
      botao.setAttribute("aria-pressed", String(d.data === data.value));
      botao.addEventListener("click", () => {
        data.value = d.data; mudarSelecao();
      });
      calendario.appendChild(botao);
    });
  }

  async function carregarDisponibilidade(horaPedida = null) {
    const atual = ++numeroPedido;
    horario = null; disponibilidade = null;
    horarios.setAttribute("aria-busy","true");
    horarios.textContent = "A consultar horários…"; calendario.replaceChildren();
    confirmar.disabled = true; atualizarResumo();
    if (!data.value || data.value < data.min || data.value.length !== 10) {
      erro("data", "Escolhe uma data válida de hoje em diante.");
      horarios.removeAttribute("aria-busy");
      horarios.textContent = "A aguardar uma data válida.";
      return;
    }
    try {
      const resultado = await pedidoAPI("/api/disponibilidade?" +
        new URLSearchParams({campo: campo.value, data: data.value}));
      if (atual !== numeroPedido) return; // ignora respostas de seleções anteriores
      disponibilidade = resultado;
      if (horaPedida) {
        if (resultado.horarios.includes(horaPedida) && !resultado.ocupados.includes(horaPedida)) {
          horario = horaPedida;
          atualizarResumo();
        } else {
          mostrarFalha("Essa hora já não está disponível. Escolhe outro horário livre.");
        }
      }
      desenharHorarios(); desenharCalendario();
      const esgotado = disponibilidade.semana[0].livres === 0;
      confirmar.disabled = aEnviar || (esgotado && !ultimaReserva);
      if (ultimaReserva) confirmar.textContent = "Nova reserva";
      else confirmar.textContent = esgotado ? "Sem horários livres" : "Confirmar reserva";
    } catch (e) {
      if (atual !== numeroPedido) return;
      horarios.textContent = "Não foi possível consultar os horários.";
      mostrarFalha(e.message);
    } finally {
      if (atual === numeroPedido) horarios.removeAttribute("aria-busy");
    }
  }

  function validar() {
    ["data", "horario", "nome", "email", "telemovel", "jogadores"].forEach(id => erro(id, ""));
    const erros = [];
    function verifica(verdade, id, mensagem) {
      if (!verdade) { erro(id, mensagem); erros.push(id); }
    }
    verifica(data.value && data.value >= data.min, "data", "Escolhe uma data de hoje ou posterior.");
    verifica(horario && disponibilidade && !disponibilidade.ocupados.includes(horario),
      "horario", "Escolhe um horário livre.");
    verifica(elemento("nome").value.trim().length >= 3, "nome", "Escreve o teu nome completo.");
    verifica(emailValido(elemento("email")),
      "email", "Escreve um endereço de e-mail válido.");
    verifica(/^[0-9]{9}$/.test(elemento("telemovel").value.replace(/\s/g, "")),
      "telemovel", "O telemóvel tem de ter 9 dígitos.");
    const n = Number(jogadores.value);
    verifica(Number.isInteger(n) && n >= 2 && n <= 30, "jogadores", "Indica um número inteiro entre 2 e 30.");
    return erros;
  }

  function mostrarHistorico() {
    if (conta) return;
    const lista = elemento("historico-reservas");
    lista.replaceChildren();
    const historico = lerHistorico();
    if (!historico.length) {
      lista.textContent = "Ainda não existem reservas confirmadas neste navegador.";
      return;
    }
    historico.forEach(r => {
      const li = document.createElement("li");
      li.textContent = "KO-" + r.id + " · " + r.campo + " · " + formatarData(r.data) + " às " + r.horario + " · " + euros(r.preco);
      lista.appendChild(li);
    });
  }

  function mudarSelecao() {
    novaEscolha();
    erro("data", "");
    carregarDisponibilidade();
  }

  const jogadoresPorModalidade = {futsal:10, futebol7:14, futebol11:22};
  modalidade.addEventListener("change", () => {
    preencherCampos();
    jogadores.value = jogadoresPorModalidade[modalidade.value];
    mudarSelecao();
  });
  campo.addEventListener("change", mudarSelecao);
  data.addEventListener("change", mudarSelecao);
  jogadores.addEventListener("input", atualizarResumo);
  document.querySelectorAll("[data-passo]").forEach(botao => {
    botao.addEventListener("click", () => {
      if (Number(botao.dataset.passo) > 0) jogadores.stepUp();
      else jogadores.stepDown();
      jogadores.dispatchEvent(new Event("input", { bubbles: true }));
    });
  });
  for (const id of ["nome", "email", "telemovel", "jogadores"]) {
    elemento(id).addEventListener("input", () => erro(id, ""));
  }
  window.addEventListener("storage", evento => {
    if (evento.key === "kickoff-reservas") mostrarHistorico();
  });

  form.addEventListener("submit", async evento => {
    evento.preventDefault();
    if (aEnviar || !disponibilidade || confirmar.disabled) return;
    if (ultimaReserva) {
      // Começar de novo não repete o pedido que já foi confirmado.
      mudarSelecao();
      modalidade.focus();
      modalidade.scrollIntoView({block: "center"});
      return;
    }
    sucesso.hidden = true; mostrarFalha("");
    const erros = validar();
    if (erros.length) {
      const primeiro = elemento(erros[0]) || horarios;
      primeiro.scrollIntoView({block: "center"});
      if (primeiro.focus) primeiro.focus({preventScroll: true});
      return;
    }
    aEnviar = true;
    confirmar.disabled = true;
    bloquearDados(true);
    try {
      const resultado = await pedidoAPI("/api/reservas", {
        campo: campo.value, data: data.value, horario, contaEsperada: conta ? conta.id : null,
        nome: elemento("nome").value.trim(), email: elemento("email").value.trim(),
        telemovel: elemento("telemovel").value, jogadores: Number(jogadores.value)
      });
      ultimaReserva = { ...resultado, jogadores: Number(jogadores.value) };
      sucesso.textContent = "Reserva académica registada! Referência KO-" + resultado.id +
        " · " + resultado.campo + " · " + formatarData(resultado.data) + " às " + resultado.horario +
        " · " + euros(resultado.preco) + ".";
      const imprimir = document.createElement("button");
      imprimir.type = "button";
      imprimir.className = "link-acao";
      imprimir.textContent = "Imprimir ou guardar PDF";
      const recibo = ultimaReserva;
      imprimir.onclick = () => comprovativo(recibo);
      sucesso.append(imprimir);
      sucesso.hidden = false;
      canalConta?.postMessage("reserva");
      if (conta) {
        const ver = document.createElement("a");
        ver.href = "conta.php";
        ver.textContent = "Ver as minhas reservas";
        sucesso.append(ver);
        elemento("telemovel").value = "";
      } else {
        try {
          const historico = lerHistorico();
          historico.unshift(resultado);
          localStorage.setItem("kickoff-reservas", JSON.stringify(historico.slice(0, 20)));
        } catch (e) { /* o servidor já confirmou a reserva */ }
        mostrarHistorico();
        ["nome", "email", "telemovel"].forEach(id => { elemento(id).value = ""; });
      }
      sucesso.scrollIntoView({block: "center"});
    } catch (e) {
      mostrarFalha(e.message);
      falha.focus();
    } finally {
      bloquearDados(false);
      aEnviar = false;
      await carregarDisponibilidade();
    }
  });

  elemento("limpar-historico").addEventListener("click", () => {
    try { localStorage.removeItem("kickoff-reservas"); mostrarHistorico(); }
    catch (e) { mostrarFalha("Não foi possível limpar o histórico local."); }
  });

  confirmar.disabled = true;
  bloquearDados(true);
  try {
    const sessao = await pedidoAPI("/api/sessao");
    conta = sessao.conta;
    data.min = sessao.hoje;
    data.value = sessao.amanha;
    elemento("reserva-conta").hidden = !conta;
    elemento("reserva-visitante").hidden = Boolean(conta);
    elemento("historico-visitante").hidden = Boolean(conta);
    if (conta) {
      for (const id of ["nome", "email"]) {
        elemento(id).value = conta[id];
        elemento(id).readOnly = true;
      }
    } else {
      mostrarHistorico();
    }
    campos = await pedidoAPI("/api/campos");
    const parametros = new URLSearchParams(location.search);
    const preferido = campos.find(c => String(c.id) === parametros.get("campo"));
    const diaPedido = parametros.get("data");
    if (preferido && diaPedido) {
      data.value = diaPedido;
      if (!data.value || data.value < data.min || data.value.length !== 10) {
        data.value = sessao.amanha;
        mostrarFalha("A data do pedido já não é válida. Confirma a nova data e o horário.");
      }
    }
    const numero = Number(parametros.get("jogadores"));
    if (preferido) jogadores.value = jogadoresPorModalidade[preferido.modalidade];
    if (preferido && Number.isInteger(numero) && numero >= 2 && numero <= 30) {
      jogadores.value = numero;
    }
    if (preferido) modalidade.value = preferido.modalidade;
    preencherCampos(preferido && preferido.id);
    bloquearDados(false);
    const horaPedida = preferido && data.value === diaPedido ? parametros.get("hora") : null;
    await carregarDisponibilidade(horaPedida);
  } catch (e) {
    mostrarFalha("Não foi possível carregar os campos. Inicia o servidor PHP no terminal e abre http://localhost:8000.");
  }
}

/* ===================== 4. FORMULÁRIO DE CONTACTO ===================== */
function iniciarContacto() {
  const form = document.getElementById("form-contacto");
  if (!form) return;
  const sucesso = document.getElementById("contacto-sucesso");
  const falha = document.getElementById("contacto-falha");
  const botao = form.querySelector('button[type="submit"]');
  form.addEventListener("input", evento => {
    sucesso.hidden = true;
    const aviso = form.querySelector('[data-erro="' + evento.target.id + '"]');
    if (!aviso) return;
    aviso.textContent = "";
    evento.target.classList.remove("invalido");
    evento.target.removeAttribute("aria-invalid");
  });

  form.addEventListener("submit", async evento => {
    evento.preventDefault();
    if (botao.disabled) return;
    sucesso.hidden = true; falha.hidden = true;
    let valido = true;
    const dados = Object.fromEntries(new FormData(form));
    function validar(id, condicao, mensagem) {
      const input = document.getElementById("contacto-" + id);
      input.setAttribute("aria-invalid", String(!condicao));
      input.classList.toggle("invalido", !condicao);
      form.querySelector('[data-erro="contacto-' + id + '"]').textContent = condicao ? "" : mensagem;
      if (!condicao) valido = false;
    }
    validar("nome", dados.nome.trim().length >= 3, "Escreve o teu nome completo.");
    validar("email", emailValido(document.getElementById("contacto-email")), "Escreve um e-mail válido.");
    validar("mensagem", dados.mensagem.trim().length >= 10, "A mensagem tem de ter pelo menos 10 caracteres.");
    if (!valido) {
      form.querySelector(".invalido").focus();
      return;
    }
    botao.disabled = true;
    try {
      await pedidoAPI("/api/contactos", dados);
      sucesso.hidden = false; form.reset();
      sucesso.scrollIntoView({block: "center"});
    } catch (e) { falha.textContent = e.message; falha.hidden = false; }
    finally { botao.disabled = false; }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  iniciarMenu();
  iniciarFiltroCampos();
  iniciarReservas();
  iniciarContacto();
});

// Ao voltar atrás, o navegador pode repor dados de uma sessão anterior.
window.addEventListener("pageshow", evento => {
  if (evento.persisted && (document.getElementById("form-conta") || document.getElementById("form-reserva"))) {
    location.reload();
  }
});
