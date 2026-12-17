"use strict";

const buscar = id => document.getElementById(id);
function criarElemento(tag, classe, texto) {
  const elemento = document.createElement(tag);
  elemento.className = classe;
  if (texto != null) elemento.textContent = texto;
  return elemento;
}

function icone(nome) {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  const uso = document.createElementNS(svg.namespaceURI, "use");
  uso.setAttribute("href", "img/icones.svg#" + nome);
  svg.setAttribute("aria-hidden", "true");
  svg.setAttribute("class", "icone");
  svg.append(uso);
  return svg;
}

// A lista é local ao navegador, tal como a escolha de tema.
function lerFavoritos() {
  try {
    const ids = JSON.parse(localStorage.getItem("kickoff-favoritos") || "[]");
    return new Set(ids.filter(id => Number.isSafeInteger(id) && id > 0));
  } catch {
    return new Set();
  }
}

let favoritos = lerFavoritos();
let tempoAviso;
function avisar(mensagem) {
  const aviso = buscar("feedback");
  clearTimeout(tempoAviso);
  aviso.textContent = mensagem;
  aviso.hidden = false;
  tempoAviso = setTimeout(() => { aviso.hidden = true; }, 2500);
}

function sincronizarFavoritos() {
  document.querySelectorAll("[data-favorito]").forEach(botao => {
    const ativo = favoritos.has(Number(botao.dataset.favorito));
    botao.setAttribute("aria-pressed", String(ativo));
    botao.title = ativo ? "Retirar dos favoritos" : "Adicionar aos favoritos";
  });
  if (buscar("n-favoritos")) buscar("n-favoritos").textContent = favoritos.size;
  document.dispatchEvent(new Event("favoritosAlterados"));
}

function criarFavorito(id, nome) {
  const botao = criarElemento("button", "favorito circulo");
  botao.type = "button";
  botao.dataset.favorito = id;
  botao.setAttribute("aria-label", "Favorito · " + nome);
  botao.append(icone("coracao"));
  botao.addEventListener("click", () => {
    const retirar = favoritos.has(id);
    if (retirar) favoritos.delete(id);
    else favoritos.add(id);
    let mensagem = retirar ? "Campo removido dos favoritos." : "Campo adicionado aos favoritos.";
    try {
      localStorage.setItem("kickoff-favoritos", JSON.stringify([...favoritos]));
    } catch {
      mensagem = "A seleção só fica disponível nesta página.";
    }
    sincronizarFavoritos();
    avisar(mensagem);
  });
  return botao;
}

window.addEventListener("storage", evento => {
  if (evento.key === "kickoff-favoritos") {
    favoritos = lerFavoritos();
    sincronizarFavoritos();
  }
});

function ligacaoHora(id, dia, opcao, comPreco = false) {
  const link = criarElemento("a", "hora-livre", opcao.hora);
  link.href = "reservas.php?" + new URLSearchParams({campo: id, data: dia, hora: opcao.hora});
  const preco = opcao.preco + " €";
  link.setAttribute("aria-label", "Reservar às " + opcao.hora + " por " + preco);
  if (comPreco) link.append(criarElemento("small", "", preco));
  return link;
}

const ficha = buscar("ficha");
const diaFicha = buscar("dia-ficha");
let campoFicha;
let consultaFicha = 0;
async function atualizarFicha() {
  const pedido = ++consultaFicha;
  const dia = diaFicha.value;
  const estado = buscar("ficha-estado");
  const lista = buscar("ficha-horas");
  lista.replaceChildren();
  buscar("data-ficha-legivel").textContent = dia ? formatarData(dia) : "Escolher data";
  buscar("dia-anterior").disabled = !dia || dia <= diaFicha.min;
  buscar("dia-seguinte").disabled = !dia;
  if (!dia || !diaFicha.validity.valid) {
    estado.textContent = "Escolhe uma data a partir de hoje.";
    return;
  }
  estado.textContent = "A consultar os horários…";
  try {
    const resposta = await pedidoAPI("/api/pesquisa?data=" + encodeURIComponent(dia));
    if (pedido !== consultaFicha) return;
    const c = resposta.campos.find(campo => campo.id === campoFicha);
    const origem = c.preco_publicado ? "Preço publicado" : "Preço indicativo";
    buscar("ficha-modalidade").textContent = NOMES_MODALIDADE[c.modalidade] + " · " + origem + " por hora";
    estado.textContent = c.livres.length ? "Escolhe uma hora para reservar." : "Sem horários livres. Experimenta outro dia.";
    for (const opcao of c.livres) lista.append(ligacaoHora(c.id, dia, opcao, true));
  } catch (e) {
    if (pedido === consultaFicha) estado.textContent = e.message;
  }
}

function abrirFicha(id, nome, dia) {
  campoFicha = id;
  buscar("ficha-nome").textContent = nome;
  buscar("ficha-modalidade").textContent = "";
  diaFicha.value = dia;
  ficha.showModal();
  atualizarFicha();
}
buscar("fechar-ficha").addEventListener("click", () => ficha.close());
ficha.addEventListener("click", evento => {
  if (evento.target !== ficha) return;
  const caixa = ficha.getBoundingClientRect();
  if (evento.clientX < caixa.left || evento.clientX > caixa.right ||
      evento.clientY < caixa.top || evento.clientY > caixa.bottom) ficha.close();
});
diaFicha.addEventListener("change", atualizarFicha);
for (const seletor of [diaFicha, buscar("dia")]) {
  seletor?.addEventListener("click", () => {
    try { seletor.showPicker(); } catch { /* O seletor nativo continua disponível. */ }
  });
}
buscar("dia-anterior").addEventListener("click", () => { diaFicha.stepDown(); atualizarFicha(); });
buscar("dia-seguinte").addEventListener("click", () => { diaFicha.stepUp(); atualizarFicha(); });

// Começar pela ilustração local e substituir apenas se a fotografia abrir.
const capas = JSON.parse(buscar("capas").textContent);
function carregarCapa(img, id) {
  if (!capas[id]) return;
  const foto = new Image();
  foto.referrerPolicy = "no-referrer";
  foto.onload = () => {
    img.referrerPolicy = "no-referrer";
    img.src = foto.src;
    img.alt = "Vista do espaço · " + capas[id][1];
    img.classList.add("fotografia");
  };
  foto.src = capas[id][0];
}

function cartaoDisponivel(c, dia, hora) {
  const opcoes = hora ? c.livres.filter(l => l.hora === hora) : c.livres;
  const minimo = Math.min(...opcoes.map(l => l.preco));
  const artigo = criarElemento("article", "disponivel");
  const foto = criarElemento("div", "imagem-campo");
  const img = criarElemento("img", "");
  img.src = c.imagem;
  img.alt = "";
  carregarCapa(img, c.id);
  foto.append(img, criarElemento("span", "tipo-campo", NOMES_MODALIDADE[c.modalidade]), criarFavorito(c.id, c.nome));
  const corpo = criarElemento("div", "corpo-campo");
  const preco = criarElemento("p", "valor-campo");
  if (opcoes.some(l => l.preco !== minimo)) preco.append("Desde ");
  preco.append(criarElemento("strong", "", minimo + " €"), " / hora");
  if (!c.preco_publicado) preco.append(" · indicativo");
  const horas = criarElemento("div", "atalhos-horas");
  for (const opcao of opcoes.slice(0, 3)) horas.append(ligacaoHora(c.id, dia, opcao));
  const ver = criarElemento("button", "mais-horas", opcoes.length > 3 ? "+" + (opcoes.length - 3) : "Ver dia");
  ver.type = "button";
  ver.setAttribute("aria-label", "Consultar horários de " + c.nome);
  ver.addEventListener("click", () => abrirFicha(c.id, c.nome, dia));
  horas.append(ver);
  const titulo = criarElemento("h3", "");
  const link = criarElemento("a", "nome-campo", c.nome);
  link.href = "campo.php?id=" + c.id;
  titulo.append(link);
  corpo.append(titulo, preco, horas);
  artigo.append(foto, corpo);
  return artigo;
}

async function iniciarPesquisa(sessao) {
  const form = buscar("pesquisa");
  const dia = buscar("dia");
  const hora = buscar("hora");
  const modalidade = buscar("desporto");
  const resultados = buscar("resultados");
  const situacao = buscar("situacao");
  const anterior = buscar("anterior"), seguinte = buscar("seguinte");
  const botao = form.querySelector("button");
  let numero = 0;
  let dados = null;
  dia.min = sessao.hoje;
  dia.value = sessao.amanha;

  function setas() {
    anterior.disabled = resultados.scrollLeft < 2;
    seguinte.disabled = resultados.scrollLeft + resultados.clientWidth >= resultados.scrollWidth - 2;
    anterior.hidden = seguinte.hidden = resultados.scrollWidth <= resultados.clientWidth + 2;
  }
  function deslizar(sentido) {
    if (resultados.children.length < 2) return;
    const passo = resultados.children[1].offsetLeft - resultados.children[0].offsetLeft;
    resultados.scrollBy({left: sentido * passo});
  }
  anterior.addEventListener("click", () => deslizar(-1));
  seguinte.addEventListener("click", () => deslizar(1));
  resultados.addEventListener("scroll", setas, {passive: true});
  new ResizeObserver(setas).observe(resultados);

  function apresentar() {
    if (!dados || dados.data !== dia.value) return;
    const pesquisa = {dia: dia.value, hora: hora.value, modalidade: modalidade.value};
    const campos = dados.campos.filter(c =>
      (pesquisa.modalidade === "todos" || c.modalidade === pesquisa.modalidade) &&
      c.livres.some(l => !pesquisa.hora || l.hora === pesquisa.hora)
    );
    // Mostrar uma modalidade de cada vez na primeira fila de resultados gerais.
    const ordem = [1, 4, 6, 2, 5, 7, 3, 8];
    campos.sort((a,b) => ordem.indexOf(a.id) - ordem.indexOf(b.id));
    const quando = formatarData(pesquisa.dia) + (pesquisa.hora ? " às " + pesquisa.hora : "");
    const quantidade = campos.length === 1 ? "1 campo livre" : campos.length + " campos livres";
    const tipo = NOMES_MODALIDADE[pesquisa.modalidade];
    situacao.textContent = campos.length ? quantidade + (tipo ? " · " + tipo : "") + " · " + quando
      : "Não há campos livres para " + quando + ". Experimenta outro horário.";
    buscar("repor").hidden = campos.length > 0;
    const sugestoes = buscar("alternativas");
    sugestoes.replaceChildren();
    if (!campos.length && pesquisa.hora) {
      const horasLivres = new Set();
      for (const c of dados.campos) {
        if (pesquisa.modalidade === "todos" || c.modalidade === pesquisa.modalidade) {
          c.livres.forEach(l => horasLivres.add(l.hora));
        }
      }
      const distancia = h => Math.abs(parseInt(h, 10) - parseInt(pesquisa.hora, 10));
      for (const h of [...horasLivres].sort((a,b) => distancia(a)-distancia(b)).slice(0,3)) {
        const opcao = criarElemento("button", "hora-livre", "Ver às " + h);
        opcao.type = "button";
        opcao.onclick = () => { hora.value = h; apresentar(); };
        sugestoes.append(opcao);
      }
    }
    resultados.replaceChildren(...campos.map(c => cartaoDisponivel(c, pesquisa.dia, pesquisa.hora)));
    resultados.scrollTo({left: 0, behavior: "instant"});
    sincronizarFavoritos();
    setas();
  }

  async function consultar() {
    const pedido = ++numero;
    const data = dia.value;
    const anteriorHora = hora.value;
    dados = null;
    buscar("alternativas").replaceChildren();
    botao.disabled = true;
    hora.disabled = true;
    buscar("dia-legivel").textContent = data ? formatarData(data) : "Escolher data";
    if (!dia.validity.valid || data.length !== 10) {
      resultados.replaceChildren();
      situacao.textContent = "Escolhe uma data a partir de hoje.";
      buscar("repor").hidden = false;
      setas();
      dia.reportValidity();
      return;
    }
    if (resultados.dataset.dia !== data) {
      resultados.replaceChildren();
      situacao.textContent = "A consultar os horários…";
      buscar("repor").hidden = true;
      setas();
    }
    const prefixo = data === sessao.hoje ? "Hoje, " : data === sessao.amanha ? "Amanhã, " : "";
    buscar("dia-legivel").textContent = prefixo + new Date(data + "T12:00:00").toLocaleDateString("pt-PT",
       {day:"numeric", month:"short", year:data.slice(0,4) === sessao.hoje.slice(0,4) ? undefined : "numeric"});
    try {
      const resposta = await pedidoAPI("/api/pesquisa?data=" + encodeURIComponent(data));
      if (pedido !== numero) return;
      hora.replaceChildren(new Option("Qualquer hora", ""));
      for (const h of resposta.horas) hora.add(new Option(h, h));
      if (resposta.horas.includes(anteriorHora)) hora.value = anteriorHora;
      dados = resposta;
      resultados.dataset.dia = data;
      apresentar();
    } catch (e) {
      if (pedido === numero) {
        situacao.textContent = e.message;
        resultados.replaceChildren();
        buscar("repor").hidden = false;
        setas();
      }
    } finally {
      if (pedido === numero) {
        botao.disabled = false;
        hora.disabled = false;
      }
    }
  }
  // A data exige uma nova consulta. Os outros filtros usam a resposta do mesmo dia.
  dia.addEventListener("change", consultar);
  modalidade.addEventListener("change", apresentar);
  hora.addEventListener("change", apresentar);

  form.addEventListener("submit", async evento => {
    evento.preventDefault();
    await consultar();
    form.scrollIntoView({block: "start"});
  });
  buscar("repor").addEventListener("click", () => {
    modalidade.value = "todos";
    dia.value = sessao.amanha;
    hora.value = "";
    consultar();
  });
  document.addEventListener("atualizarPesquisa", consultar);
  await consultar();
}

// Atualizar a disponibilidade se houver uma reserva noutro separador.
function atualizarExploracao() {
  document.dispatchEvent(new Event("atualizarPesquisa"));
  if (ficha.open) atualizarFicha();
}
canalConta?.addEventListener("message", evento => {
  if (evento.data === "reserva") atualizarExploracao();
});
window.addEventListener("pageshow", evento => {
  if (!evento.persisted) return;
  favoritos = lerFavoritos();
  sincronizarFavoritos();
  atualizarExploracao();
});

async function prepararExploracao() {
  const lista = buscar("lista-campos");
  if (lista) {
    lista.querySelectorAll(".cartao").forEach(cartao => {
      const id = Number(cartao.dataset.id);
      const nome = cartao.querySelector("h3").textContent.replace(" ↗", "");
      carregarCapa(cartao.querySelector(".cartao__imagem img"), id);
      cartao.querySelector(".cartao__imagem").append(criarFavorito(id, nome));
      cartao.querySelector("[data-horarios]").addEventListener("click", async () => {
        try {
          const sessao = await pedidoAPI("/api/sessao");
          diaFicha.min = sessao.hoje;
          abrirFicha(id, nome, sessao.amanha);
        } catch (e) { avisar(e.message); }
      });
    });
    sincronizarFavoritos();
  }
  if (buscar("pesquisa")) {
    try {
      const sessao = await pedidoAPI("/api/sessao");
      diaFicha.min = sessao.hoje;
      await iniciarPesquisa(sessao);
    } catch (e) { buscar("situacao").textContent = e.message; }
  }
}

document.addEventListener("DOMContentLoaded", prepararExploracao);
document.querySelectorAll(".perguntar").forEach(link => {
  link.addEventListener("click", () => {
    const nome = link.closest(".torneio").querySelector("h3").textContent.trim();
    buscar("contacto-assunto").value = "torneios";
    const mensagem = buscar("contacto-mensagem");
    if (!mensagem.value.trim() || mensagem.value === mensagem.dataset.sugestao) {
      mensagem.value = "Gostava de receber mais informações sobre o evento “" + nome + "”.";
      mensagem.dataset.sugestao = mensagem.value;
    }
    mensagem.dispatchEvent(new Event("input", {bubbles:true}));
  });
});

document.querySelectorAll(".ver-no-mapa").forEach(botao => {
  botao.addEventListener("click", async () => {
    botao.disabled = true;
    try {
      const sessao = await pedidoAPI("/api/sessao");
      diaFicha.min = sessao.hoje;
      const nome = botao.dataset.nome || botao.parentElement.querySelector("a").textContent;
      abrirFicha(Number(botao.dataset.id), nome, sessao.amanha);
    } catch (e) { avisar(e.message); }
    finally { botao.disabled = false; }
  });
});
