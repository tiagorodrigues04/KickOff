"use strict";

const painelId = id => document.getElementById(id);
const gerir = painelId("gerir"), editar = painelId("editar");
const novoDia = painelId("novo-dia"), novaHora = painelId("nova-hora");
const confirmarAcao = painelId("acao-confirmar");
let contaAberta, jogo, cancelar, consulta = 0, fotoPerfil = null;
document.querySelectorAll("[data-fechar]").forEach(b => b.onclick = () => b.closest("dialog").close());

function resultadoGestao(mensagem) {
  const aviso = painelId("aviso-gestao");
  aviso.textContent = mensagem;
  aviso.hidden = false;
  aviso.scrollIntoView({block:"center"});
}

function gerirJogo(r, desistir) {
  ++consulta;
  jogo = r;
  cancelar = desistir;
  painelId("erro-gestao").textContent = "";
  painelId("acao-titulo").textContent = cancelar ? "Cancelar reserva?" : "Alterar horário";
  painelId("acao-jogo").textContent = "KO-" + r.id + " · " + r.campo + " · " + formatarData(r.data) + " às " + r.horario;
  painelId("remarcar").hidden = cancelar;
  painelId("explica-cancelamento").hidden = !cancelar;
  novoDia.disabled = novaHora.disabled = cancelar;
  confirmarAcao.classList.toggle("destrutivo",cancelar);
  confirmarAcao.textContent = cancelar ? "Sim, cancelar reserva" : "Confirmar alteração";
  confirmarAcao.disabled = !cancelar;
  gerir.showModal();
  if (!cancelar) {
    novoDia.value = r.data;
    carregarAlternativas();
  }
}

async function carregarAlternativas() {
  painelId("novo-dia-texto").textContent = novoDia.value ? formatarData(novoDia.value) : "Escolher data";
  const atual = ++consulta;
  confirmarAcao.disabled = novaHora.disabled = true;
  painelId("erro-gestao").textContent = "";
  painelId("novo-total").textContent = "";
  novaHora.replaceChildren(new Option("A procurar horários…",""));
  try {
    const sessao = await pedidoAPI("/api/sessao");
    if (consulta !== atual) return;
    novoDia.min = sessao.hoje;
    if (!novoDia.validity.valid) throw new Error("Escolhe uma data a partir de hoje.");
    const dados = await pedidoAPI("/api/pesquisa?data="+encodeURIComponent(novoDia.value));
    if (consulta !== atual) return;
    const livres = dados.campos.find(c => c.id === jogo.campo_id).livres;
    novaHora.replaceChildren(new Option(livres.length ? "Escolhe uma hora" : "Sem horários livres",""));
    for (const l of livres) {
      const o = new Option(l.hora+" · "+euros(l.preco),l.hora);
      o.dataset.preco = l.preco;
      novaHora.add(o);
    }
    novaHora.disabled = !livres.length;
  } catch (e) {
    if (consulta !== atual) return;
    novaHora.replaceChildren(new Option("Sem horários",""));
    painelId("erro-gestao").textContent = e.message;
  }
}
novoDia.onchange = carregarAlternativas;
novoDia.onclick = () => {
  try { novoDia.showPicker(); } catch { /* Usa o calendário do navegador. */ }
};
novaHora.onchange = () => {
  confirmarAcao.disabled = !novaHora.value;
  const preco = Number(novaHora.selectedOptions[0].dataset.preco);
  painelId("novo-total").textContent = novaHora.value ? "Novo total de " + euros(preco) +
      " · " + euros(preco/jogo.jogadores) + " por jogador." : "";
};

painelId("form-gestao").onsubmit = async e => {
  e.preventDefault();
  if (confirmarAcao.disabled) return;
  const dados = {id:jogo.id, contaEsperada:contaAberta.id, dataAnterior:jogo.data, horaAnterior:jogo.horario};
  if (!cancelar) {
    dados.data = novoDia.value;
    dados.horario = novaHora.value;
    dados.preco = Number(novaHora.selectedOptions[0].dataset.preco);
  }
  confirmarAcao.disabled = true;
  novoDia.disabled = novaHora.disabled = true;
  gerir.querySelectorAll("[data-fechar]").forEach(b => b.disabled = true);
  gerir.oncancel = evento => evento.preventDefault();
  try {
    await pedidoAPI(cancelar ? "/api/cancelar" : "/api/reagendar", dados);
    gerir.close();
    canalConta?.postMessage("reserva");
    await mostrarConta(contaAberta);
    resultadoGestao("Reserva KO-" + dados.id + (dados.horario ?
       " alterada para " + formatarData(dados.data) + " às " + dados.horario + "." : " cancelada. O horário voltou a ficar livre."));
  } catch (erro) {
    painelId("erro-gestao").textContent = erro.message;
    confirmarAcao.disabled = false;
  } finally {
    gerir.querySelectorAll("[data-fechar]").forEach(b => b.disabled = false);
    gerir.oncancel = null;
    novoDia.disabled = novaHora.disabled = cancelar;
  }
};

function preverFoto(foto) {
  fotoPerfil = foto;
  const img = painelId("prever-foto");
  img.hidden = painelId("retirar-foto").hidden = !foto;
  if (foto) img.src = foto;
  else img.removeAttribute("src");
}
const nomePerfil = painelId("editar-nome"), emailPerfil = painelId("editar-email");
const senhaPerfil = painelId("senha-atual"), escolherFoto = painelId("foto-perfil");
painelId("editar-perfil").onclick = () => {
  painelId("form-perfil").reset();
  painelId("erro-perfil").textContent = "";
  nomePerfil.value = contaAberta.nome;
  emailPerfil.value = contaAberta.email;
  emailPerfil.oninput();
  preverFoto(contaAberta.foto);
  editar.showModal();
};
emailPerfil.oninput = () => {
  senhaPerfil.required = emailPerfil.value.trim().toLowerCase() !== contaAberta.email;
  painelId("validar-edicao").hidden = !senhaPerfil.required;
};
painelId("retirar-foto").onclick = () => { escolherFoto.value = ""; preverFoto(null); };
escolherFoto.onchange = async () => {
  const ficheiro = escolherFoto.files[0];
  if (!ficheiro) return;
  painelId("gravar-perfil").disabled = true;
  painelId("erro-perfil").textContent = "";
  try {
    if (!["image/jpeg","image/png","image/webp"].includes(ficheiro.type) || ficheiro.size > 5000000) throw new Error();
    const foto = await createImageBitmap(ficheiro);
    const lado = Math.min(foto.width, foto.height);
    const tela = document.createElement("canvas");
    tela.width = tela.height = 192;
    tela.getContext("2d").drawImage(foto,(foto.width-lado)/2,(foto.height-lado)/2,lado,lado,0,0,192,192);
    foto.close();
    preverFoto(tela.toDataURL("image/jpeg",.85));
  } catch {
    escolherFoto.value = "";
    painelId("erro-perfil").textContent = "Escolhe uma imagem JPEG, PNG ou WebP até 5 MB.";
  } finally { painelId("gravar-perfil").disabled = false; }
};
painelId("form-perfil").onsubmit = async e => {
  e.preventDefault();
  painelId("gravar-perfil").disabled = true;
  try {
    const cliente = await pedidoAPI("/api/perfil", {nome:nomePerfil.value, email:emailPerfil.value,
      foto:fotoPerfil, senha:senhaPerfil.value, contaEsperada:contaAberta.id});
    editar.close();
    canalConta?.postMessage("sessao");
    await mostrarConta(cliente);
    resultadoGestao("Perfil atualizado.");
  } catch (erro) { painelId("erro-perfil").textContent = erro.message; }
  finally { painelId("gravar-perfil").disabled = false; }
};
