"use strict";

const formulario = document.querySelector(".formulario");
const resultado = document.querySelector("#resultado-cadastro");
const nascimento = formulario.elements.nascimento;
const pet = formulario.elements.pet;
const petEscolhido = new URLSearchParams(location.search).get("pet");
const botaoEnviar = formulario.querySelector('button[type="submit"]');
const botaoLimpar = formulario.querySelector('button[type="reset"]');
let enviando = false;
let requisicao = novaRequisicao();

function novaRequisicao() {
  return [...crypto.getRandomValues(new Uint8Array(16))]
    .map((byte) => byte.toString(16).padStart(2, "0")).join("");
}

if (petEscolhido && [...pet.options].some((opcao) => opcao.value === petEscolhido)) {
  pet.value = petEscolhido;
}

function atualizarLimiteNascimento() {
  const hoje = new Date();
  const ano = hoje.getFullYear() - 18;
  const mes = hoje.getMonth();
  const ultimoDiaDoMes = new Date(ano, mes + 1, 0).getDate();
  const dia = Math.min(hoje.getDate(), ultimoDiaDoMes);
  nascimento.max = [
    ano,
    String(mes + 1).padStart(2, "0"),
    String(dia).padStart(2, "0")
  ].join("-");
}

function cpfValido(valor) {
  if (!/^(?:\d{11}|\d{3}\.\d{3}\.\d{3}-\d{2})$/.test(valor)) return false;

  const digitos = [...valor.replace(/\D/g, "")].map(Number);
  if (digitos.every((digito) => digito === digitos[0])) return false;

  for (const tamanho of [9, 10]) {
    const soma = digitos.slice(0, tamanho).reduce(
      (total, digito, indice) => total + digito * (tamanho + 1 - indice), 0
    );
    if ((soma * 10) % 11 % 10 !== digitos[tamanho]) return false;
  }
  return true;
}

function mensagemDeErro(campo) {
  const valor = campo.value.trim();
  if (campo.validity.valueMissing || (campo.required && !valor)) {
    return campo.name === "termos"
      ? "Confirme que leu e concorda com o termo de adoção."
      : "Preencha este campo.";
  }

  switch (campo.name) {
    case "telefone":
      return /^[\d\s()+.-]+$/.test(valor) && /^\d{10,11}$/.test(valor.replace(/\D/g, ""))
        ? ""
        : "Informe um telefone com DDD e 10 ou 11 dígitos.";
    case "cpf":
      return !valor || cpfValido(valor) ? "" : "Informe um CPF válido.";
    case "email":
      return campo.validity.valid && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor)
        ? ""
        : "Informe um e-mail válido, como voce@email.com.";
    case "nascimento":
      return campo.validity.rangeOverflow
        ? "Você precisa ter pelo menos 18 anos completos."
        : campo.validity.valid ? "" : "Informe uma data de nascimento válida.";
    default:
      return campo.validity.valid ? "" : campo.validationMessage;
  }
}

const campos = [...formulario.elements].filter((campo) =>
  campo.willValidate && (campo.required || !["radio", "checkbox"].includes(campo.type))
);
const mensagens = new Map();

function validarCampo(campo) {
  const erro = mensagemDeErro(campo);
  mensagens.get(campo).textContent = erro;
  if (erro) {
    campo.setAttribute("aria-invalid", "true");
  } else {
    campo.removeAttribute("aria-invalid");
  }
  return !erro;
}

for (const campo of campos) {
  const mensagem = document.createElement("p");
  mensagem.className = "erro-campo";
  mensagem.id = "erro-" + campo.name + "-" + mensagens.size;
  mensagem.setAttribute("aria-live", "polite");
  campo.setAttribute("aria-describedby", mensagem.id);
  (campo.closest("label") || campo).after(mensagem);
  mensagens.set(campo, mensagem);
}

atualizarLimiteNascimento();
formulario.noValidate = true;

formulario.addEventListener("input", (evento) => {
  resultado.textContent = "";
  if (evento.target === nascimento) atualizarLimiteNascimento();
  if (mensagens.has(evento.target)) validarCampo(evento.target);
});

formulario.addEventListener("submit", async (evento) => {
  evento.preventDefault();
  if (enviando) return;
  atualizarLimiteNascimento();
  const invalidos = campos.filter((campo) => !validarCampo(campo));
  if (invalidos.length) {
    resultado.textContent = "Revise os campos indicados e tente novamente.";
    invalidos[0].focus();
    return;
  }
  const dados = new FormData(formulario);
  dados.set("requisicao", requisicao);
  enviando = true;
  botaoEnviar.disabled = true;
  botaoLimpar.disabled = true;
  formulario.setAttribute("aria-busy", "true");
  resultado.textContent = "Enviando seu pré-cadastro…";
  try {
    const sessao = await fetch(formulario.action, { credentials: "same-origin" });
    const token = await sessao.json();
    if (!sessao.ok || !token.csrf) throw new Error("Sessão indisponível");
    dados.set("csrf", token.csrf);
    const resposta = await fetch(formulario.action, {
      method: "POST", body: dados, credentials: "same-origin"
    });
    const conteudo = await resposta.json();
    if (!resposta.ok) {
      for (const [nome, erro] of Object.entries(conteudo.erros || {})) {
        const campo = campos.find((item) => item.name === nome);
        if (campo) {
          mensagens.get(campo).textContent = erro;
          campo.setAttribute("aria-invalid", "true");
        }
      }
      formulario.querySelector('[aria-invalid="true"]')?.focus();
      resultado.textContent = conteudo.mensagem || "Não foi possível salvar. Tente novamente.";
      return;
    }
    formulario.reset();
    resultado.textContent = conteudo.mensagem + " Protocolo " + conteudo.protocolo + ".";
  } catch {
    resultado.textContent = "Não foi possível confirmar o envio. Verifique sua conexão e tente novamente. Suas respostas continuam no formulário.";
  } finally {
    enviando = false;
    botaoEnviar.disabled = false;
    botaoLimpar.disabled = false;
    formulario.removeAttribute("aria-busy");
  }
});

formulario.addEventListener("reset", () => {
  requisicao = novaRequisicao();
  for (const [campo, mensagem] of mensagens) {
    campo.removeAttribute("aria-invalid");
    mensagem.textContent = "";
  }
  resultado.textContent = "";
});

botaoEnviar.disabled = false;
