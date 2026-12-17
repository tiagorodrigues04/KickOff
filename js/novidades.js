"use strict";

// As animações são opcionais e nunca bloqueiam o acesso aos conteúdos.
if ("IntersectionObserver" in window && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
  const entrada = new IntersectionObserver(itens => {
    for (const item of itens) {
      if (!item.isIntersecting) continue;
      item.target.classList.add("entrar");
      entrada.unobserve(item.target);
    }
  });
  document.querySelectorAll(".torneio,.explorar-mapa,.mostruario,.contactos__grelha,.ficha-evento,.detalhe-campo").forEach(e => entrada.observe(e));
}

function ligarGaleria(galeria) {
  const imagens = Array.from(galeria.querySelectorAll("figure"));
  const janela = galeria.querySelector("dialog");
  let posicao = 0;
  let toque = 0;
  function mostrar(n) {
    posicao = (n + imagens.length) % imagens.length;
    imagens.forEach((fig, i) => { fig.hidden = posicao !== i; });
    const fig = imagens[posicao];
    const img = fig.querySelector("img");
    // O esquema local permanece visível até a fotografia estar pronta.
    if (img.dataset.foto && !img.dataset.pedida) {
      const foto = new Image();
      foto.referrerPolicy = "no-referrer";
      foto.onload = () => {
        img.src = foto.src;
        img.alt = img.dataset.titulo;
        fig.querySelector("strong").textContent = img.alt;
        fig.querySelector("small").hidden = true;
        fig.querySelector("a").hidden = false;
      };
      foto.onerror = () => { img.dataset.pedida = ""; };
      img.dataset.pedida = "1";
      foto.src = img.dataset.foto;
    }
    galeria.querySelector(".indice-foto").textContent = (posicao + 1) + " / " + imagens.length;
    for (const b of galeria.querySelectorAll(".visor button")) b.hidden = imagens.length < 2;
  }
  galeria.querySelector(".anterior-foto").onclick = () => mostrar(posicao-1);
  galeria.querySelector(".proxima-foto").onclick = () => mostrar(posicao+1);
  galeria.addEventListener("keydown", e => {
    if (janela.open) return;
    if (e.key === "ArrowRight") mostrar(posicao+1);
    if (e.key === "ArrowLeft") mostrar(posicao-1);
  });
  galeria.addEventListener("touchstart", e => { toque = e.touches[0].clientX; }, {passive:true});
  galeria.addEventListener("touchend", e => {
    const dx = toque - e.changedTouches[0].clientX;
    if (!janela.open && Math.abs(dx) > 60) mostrar(posicao + Math.sign(dx));
  });
  galeria.querySelector(".abrir-foto").onclick = () => {
    const original = imagens[posicao].querySelector("img");
    const imagem = janela.querySelector("img");
    imagem.referrerPolicy = "no-referrer";
    imagem.src = original.src;
    imagem.alt = original.alt;
    janela.showModal();
  };
  janela.querySelector("button").onclick = () => janela.close();
  galeria.addEventListener("verCampo", e => {
    const i = imagens.findIndex(fig => fig.dataset.campo === e.detail);
    if (i !== -1) mostrar(i);
  });
  mostrar(0);
}
document.querySelectorAll(".galeria").forEach(ligarGaleria);

for (const pino of document.querySelectorAll(".pino")) {
  pino.addEventListener("click", () => {
    for (const item of document.querySelectorAll(".pino")) {
      item.setAttribute("aria-pressed", String(item === pino));
      document.getElementById(item.getAttribute("aria-controls")).hidden = item !== pino;
    }
    const painel = document.getElementById(pino.getAttribute("aria-controls"));
    const id = painel.querySelector("[data-id]")?.dataset.id;
    document.querySelector(".galeria")?.dispatchEvent(new CustomEvent("verCampo", {detail:id}));
  });
}

function relogio(evento, t) {
  const segundos = Math.max(0, t.instante - Math.floor(Date.now()/1000));
  const pad = n => String(Math.floor(n)).padStart(2, "0");
  const aberto = t.aberto && segundos > 0;
  evento.querySelector("[data-relogio]").textContent = segundos ?
    Math.floor(segundos/86400) + " d " + pad(segundos/3600%24) + ":" + pad(segundos/60%60) + ":" + pad(segundos%60)
    : "Início ultrapassado";
  evento.querySelector("[data-vagas]").textContent = !segundos ? "Inscrições encerradas" :
    !t.vagas ? "Lotação esgotada" : t.vagas === 1 ? "Última vaga" : t.vagas + " vagas de " + t.capacidade;
  evento.querySelector("progress").value = t.capacidade - t.vagas;
  const link = evento.querySelector(".ver-evento");
  if (link) link.textContent = aberto ? "Inscrever equipa" : "Ver torneio";
  const botao = evento.querySelector("form button");
  if (botao) {
    botao.disabled = !aberto || botao.dataset.envio === "sim";
    botao.textContent = aberto ? "Confirmar inscrição" : "Inscrições encerradas";
  }
}

function prepararTorneios() {
  const cartoes = document.querySelectorAll("[data-evento]");
  if (!cartoes.length) return;
  let eventos = [];
  let pedido = 0;
  const form = document.getElementById("inscricao");
  const aviso = document.getElementById("mensagem-equipa");
  function desenhar() {
    for (const item of cartoes) {
      const torneio = eventos.find(t => t.id === Number(item.dataset.evento));
      if (torneio) relogio(item, torneio);
    }
  }
  async function atualizar() {
    const atual = ++pedido;
    try {
      const lista = await pedidoAPI("/api/torneios");
      if (atual !== pedido) return;
      eventos = lista;
      desenhar();
    } catch (e) {
      if (!eventos.length) {
        for (const item of cartoes) item.querySelector("[data-vagas]").textContent = "Vagas indisponíveis";
        if (aviso) { aviso.hidden = false; aviso.textContent = e.message; }
      }
    }
  }
  atualizar();
  setInterval(desenhar, 1000);
  setInterval(() => { if (!document.hidden) atualizar(); }, 30000);
  window.addEventListener("pageshow", e => { if (e.persisted) atualizar(); });
  canalConta?.addEventListener("message", e => { if (e.data === "inscricao") atualizar(); });
  form?.addEventListener("submit", async e => {
    e.preventDefault();
    const botao = form.querySelector("button");
    if (botao.disabled) return;
    botao.disabled = true;
    botao.dataset.envio = "sim";
    aviso.hidden = true;
    try {
      const dados = Object.fromEntries(new FormData(form));
      dados.torneio = Number(form.closest("[data-evento]").dataset.evento);
      const resposta = await pedidoAPI("/api/inscricoes", dados);
      form.hidden = true;
      aviso.classList.add("aviso--sucesso");
      aviso.textContent = "Equipa " + resposta.equipa + " inscrita. Referência EQ-" + resposta.id + ".";
      canalConta?.postMessage("inscricao");
    } catch (e) { aviso.textContent = e.message; }
    finally {
      aviso.hidden = false;
      botao.dataset.envio = "nao";
      await atualizar();
    }
  });
}
prepararTorneios();

// A caixa de impressão permite imprimir ou guardar o comprovativo em PDF.
function comprovativo(r) {
  const folha = document.createElement("section");
  folha.id = "comprovativo";
  for (const linha of ["KickOff · Reserva KO-" + r.id, r.campo,
      formatarData(r.data) + " às " + r.horario + " · 1 hora",
      r.jogadores + " jogadores", "Total de " + euros(r.preco),
      euros(r.preco / r.jogadores) + " por jogador", "Simulação académica. Sem cobrança ou validade comercial."]) {
    const p = document.createElement(folha.firstChild ? "p" : "h1");
    p.textContent = linha;
    folha.append(p);
  }
  document.getElementById("comprovativo")?.remove();
  document.body.append(folha);
  window.addEventListener("afterprint", () => folha.remove(), {once:true});
  window.print();
}
