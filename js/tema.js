"use strict";

// Aplicar a escolha antes de desenhar a página evita um clarão ao navegar.
function aplicarTema(escuro) {
  document.documentElement.dataset.tema = escuro ? "escuro" : "claro";
  const botao = document.getElementById("tema");
  if (botao) {
    botao.setAttribute("aria-pressed", String(escuro));
    botao.title = escuro ? "Usar tema claro" : "Usar tema escuro";
  }
}

try {
  aplicarTema(localStorage.getItem("kickoff-tema") === "escuro");
} catch {
  aplicarTema(false);
}

document.addEventListener("DOMContentLoaded", () => {
  aplicarTema(document.documentElement.dataset.tema === "escuro");
  document.getElementById("tema").addEventListener("click", () => {
    aplicarTema(document.documentElement.dataset.tema !== "escuro");
    try {
      localStorage.setItem("kickoff-tema", document.documentElement.dataset.tema);
    } catch { /* O tema continua disponível nesta página. */ }
  });
});

window.addEventListener("storage", evento => {
  if (evento.key === "kickoff-tema") aplicarTema(evento.newValue === "escuro");
});
