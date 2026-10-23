"use strict";

const grupos = [...document.querySelectorAll(".grupo-pets")];
const especie = document.querySelector("#filtro-especie");
const porte = document.querySelector("#filtro-porte");
const resultado = document.querySelector("#resultado-pets");
const modal = document.querySelector("#modal-pet");
const foto = modal.querySelector(".foto-pet img");
const titulo = document.querySelector("#titulo-modal-pet");
const historia = document.querySelector("#historia-pet");
const adotar = document.querySelector("#adotar-pet");
const posicao = document.querySelector("#posicao-foto");
const movimentoReduzido = matchMedia("(prefers-reduced-motion: reduce)");
let indiceAtual = 0;

const pets = grupos.flatMap((grupo) =>
  [...grupo.querySelectorAll(".grade-pets > li")].map((item) => ({
    grupo,
    item,
    foto: item.querySelector("img"),
    nome: item.querySelector("h4").textContent,
    historia: item.querySelector("template").content.textContent.trim(),
    link: item.querySelector("a")
  }))
);

function filtrarPets() {
  let quantidade = 0;
  for (const pet of pets) {
    const combinaEspecie = !especie.value || pet.grupo.dataset.especie === especie.value;
    const combinaPorte = !porte.value || pet.item.dataset.porte === porte.value;
    pet.item.hidden = !(combinaEspecie && combinaPorte);
    quantidade += Number(!pet.item.hidden);
  }

  for (const grupo of grupos) {
    grupo.hidden = !grupo.querySelector(".grade-pets > li:not([hidden])");
  }

  if (quantidade === 0) {
    resultado.textContent = "Nenhum pet combina com esses filtros.";
  } else {
    resultado.textContent = quantidade === 1
      ? "1 pet encontrado."
      : quantidade + " pets encontrados.";
  }
}

function mostrarPet(indice, animar = false) {
  indiceAtual = (indice + pets.length) % pets.length;
  const pet = pets[indiceAtual];
  const fotoAnimada = window.jQuery?.(foto);
  fotoAnimada?.stop(true, true);

  foto.src = pet.foto.src;
  foto.alt = pet.foto.alt;
  titulo.textContent = "História de " + pet.nome;
  historia.textContent = pet.historia;
  adotar.href = pet.link.href;
  adotar.textContent = pet.link.textContent;
  posicao.textContent = pet.nome + " · " + (indiceAtual + 1) + " de " + pets.length;

  if (fotoAnimada && animar && !movimentoReduzido.matches) {
    fotoAnimada.hide().fadeIn(250);
  }
}

for (const [indice, pet] of pets.entries()) {
  const botao = document.createElement("button");
  botao.type = "button";
  botao.className = "historia-pet";
  botao.textContent = "Ver história e fotos";
  botao.setAttribute("aria-label", "Ver história e fotos de " + pet.nome);
  botao.setAttribute("aria-haspopup", "dialog");
  botao.addEventListener("click", () => {
    mostrarPet(indice);
    modal.showModal();
  });
  pet.link.before(botao);
}

especie.addEventListener("change", filtrarPets);
porte.addEventListener("change", filtrarPets);
document.querySelector("#limpar-filtros").addEventListener("click", () => {
  especie.value = "";
  porte.value = "";
  filtrarPets();
});
document.querySelector("#foto-anterior").addEventListener("click", () => {
  mostrarPet(indiceAtual - 1, true);
});
document.querySelector("#proxima-foto").addEventListener("click", () => {
  mostrarPet(indiceAtual + 1, true);
});

filtrarPets();
document.querySelector("#filtros-pets").hidden = false;
