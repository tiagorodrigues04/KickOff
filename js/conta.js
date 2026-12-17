"use strict";

// O servidor identifica o cliente através da sessão PHP.
const obter = id => document.getElementById(id);
const formulario = obter("form-conta");
const enviar = obter("enviar-conta");
const erro = obter("erro-acesso");
let registo = false;

function escolherModo(criar) {
  registo = criar;
  erro.textContent = "";
  obter("modo-entrar").setAttribute("aria-pressed", String(!criar));
  obter("modo-registar").setAttribute("aria-pressed", String(criar));
  for (const campo of ["nome", "confirmacao"]) {
    obter("grupo-" + campo).hidden = !criar;
    obter("cliente-" + campo).disabled = !criar;
  }
  obter("ajuda-senha").hidden = !criar;
  obter("cliente-senha").autocomplete = criar ? "new-password" : "current-password";
  obter("cliente-senha").minLength = criar ? 8 : 1;
  obter("cliente-senha").value = "";
  obter("cliente-confirmacao").value = "";
  enviar.textContent = criar ? "Criar conta" : "Iniciar sessão";
}

function textoConta(tag, classe, texto) {
  const no = document.createElement(tag);
  no.className = classe;
  no.textContent = texto;
  return no;
}

function criarCartao(r) {
  const artigo = document.createElement("article");
  artigo.className = "jogo-cliente";
  const imagem = document.createElement("img");
  imagem.src = r.imagem;
  imagem.alt = "";
  const detalhes = document.createElement("div");
  const dia = new Date(r.data + "T12:00:00").toLocaleDateString("pt-PT",
    {day: "numeric", month: "long", year: "numeric"});
  detalhes.append(
    textoConta("small", "referencia", "KO-" + r.id + " · " + NOMES_MODALIDADE[r.modalidade]),
    textoConta("h3", "", r.campo),
    textoConta("p", "", dia + " às " + r.horario + " · " + r.jogadores + " jogadores")
  );
  const repetir = textoConta("a", "repetir", "Voltar a reservar");
  repetir.href = "reservas.php?" + new URLSearchParams({
    campo: r.campo_id, data: r.data_sugerida, hora: r.horario, jogadores: r.jogadores
  });
  repetir.setAttribute("aria-label", "Voltar a reservar " + r.campo + " para " +
    formatarData(r.data_sugerida) + " às " + r.horario);
  const acoes = textoConta("section","acoes-jogo","");
  acoes.append(repetir);
  function botaoAcao(label, acao) {
    const b = textoConta("button","link-acao",label);
    b.type = "button";
    b.addEventListener("click", acao);
    acoes.append(b);
  }
  if (r.estado === "futuro") {
    botaoAcao("Alterar horário", () => gerirJogo(r, false));
    botaoAcao("Cancelar", () => gerirJogo(r, true));
    acoes.lastElementChild.classList.add("cancelar");
  }
  if (r.estado !== "cancelada") botaoAcao("Comprovativo", () => comprovativo(r));
  else artigo.classList.add("cancelado");
  detalhes.append(acoes);
  const custo = document.createElement("div");
  custo.className = "custo";
  custo.append(textoConta("strong", "", euros(Number(r.preco))),
    textoConta("small", "", euros(r.preco / r.jogadores) + " por jogador"));
  artigo.append(imagem, detalhes, custo);
  return artigo;
}

async function mostrarConta(conta) {
  contaAberta = conta;
  const estado = obter("estado-conta");
  estado.textContent = "";
  obter("lista-pessoal").replaceChildren();
  obter("sem-reservas").hidden = true;
  obter("painel").hidden = !conta;
  obter("acesso").hidden = Boolean(conta);
  if (!conta) {
    escolherModo(false);
    enviar.disabled = false;
    return;
  }
  obter("nome-conta").textContent = conta.nome;
  obter("email-conta").textContent = conta.email;
  obter("iniciais").textContent = conta.nome.trim().split(/\s+/).slice(0, 2).map(p => p[0]).join("").toUpperCase();
  try {
    if (conta.foto) {
      const foto = document.createElement("img");
      foto.src = conta.foto;
      foto.alt = "";
      obter("iniciais").replaceChildren(foto);
    }
    const reservas = await pedidoAPI("/api/minhas-reservas");
    const realizados = reservas.filter(r => r.estado === "anterior");
    obter("total-jogos").textContent = realizados.length;
    obter("total-preco").textContent = euros(realizados.reduce((sum,r) => sum + r.preco, 0));
    obter("total-proximos").textContent = reservas.filter(r => r.estado === "futuro").length;
    obter("total-canceladas").textContent = reservas.filter(r => r.estado === "cancelada").length;
    obter("sem-reservas").hidden = reservas.length > 0;
    const grupos = [
      ['Em curso', reservas.filter(r => r.estado === 'em_curso')],
      ['Próximos jogos', reservas.filter(r => r.estado === 'futuro').reverse()],
      ['Jogos anteriores', realizados],
      ['Reservas canceladas', reservas.filter(r => r.estado === 'cancelada')]
    ];
    const lista = obter("lista-pessoal");
    for (const [titulo, jogos] of grupos) {
      if (!jogos.length) continue;
      lista.append(textoConta("h3", "grupo-jogos", titulo));
      jogos.forEach(r => lista.append(criarCartao(r)));
    }
  } catch (e) {
    estado.textContent = e.message;
  }
}

obter("modo-entrar").addEventListener("click", () => escolherModo(false));
obter("modo-registar").addEventListener("click", () => escolherModo(true));
formulario.addEventListener("submit", async evento => {
  evento.preventDefault();
  if (enviar.disabled) return;
  erro.textContent = "";
  const dados = Object.fromEntries(new FormData(formulario));
  if (registo && dados.senha !== dados.confirmacao) {
    erro.textContent = "As palavras-passe não coincidem.";
    obter("cliente-confirmacao").focus();
    return;
  }
  enviar.disabled = true;
  obter("modo-entrar").disabled = true;
  obter("modo-registar").disabled = true;
  try {
    const resultado = await pedidoAPI(registo ? "/api/registo" : "/api/entrar", dados);
    canalConta?.postMessage("sessao");
    formulario.reset();
    await mostrarConta(resultado.conta);
  } catch (e) {
    erro.textContent = e.message;
  } finally {
    obter("modo-entrar").disabled = false;
    obter("modo-registar").disabled = false;
    enviar.disabled = false;
  }
});

obter("sair").addEventListener("click", async () => {
  try {
    await pedidoAPI("/api/sair", {});
    canalConta?.postMessage("sessao");
    location.replace("conta.php");
  } catch (e) {
    obter("estado-conta").textContent = e.message;
  }
});

pedidoAPI("/api/sessao").then(dados => mostrarConta(dados.conta)).catch(() => {
  obter("estado-conta").textContent = "Não foi possível consultar a sessão. Verifica o servidor PHP e atualiza a página.";
});
