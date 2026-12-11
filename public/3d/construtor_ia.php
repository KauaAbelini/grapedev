<?php
/* AquaFlow — Construtor 3D com IA (aberto pelo botão "IA" do dashboard) */
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../../backend/auth/login.php?redirect=' . urlencode('/grapedev/public/3d/construtor_ia.php'));
    exit;
}
$nome = htmlspecialchars(explode(' ', (string) ($_SESSION['usuario_nome'] ?? 'você'))[0], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>AquaFlow · Construtor 3D com IA</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
<link rel="stylesheet" href="../css/construtor-ia.css?v=8" />
<script type="importmap">
  { "imports": {
      "three": "https://cdn.jsdelivr.net/npm/three@0.161.0/build/three.module.js",
      "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.161.0/examples/jsm/"
  } }
</script>
</head>
<body>
<div class="ci">
  <!-- painel da conversa -->
  <aside class="ci-painel">
    <header class="ci-topo">
      <a class="ci-voltar" href="../../backend/dashboard/dashboard.php" title="Voltar ao dashboard"><i class="bi bi-arrow-left"></i></a>
      <div>
        <span class="ci-selo"><i class="bi bi-stars"></i> IA · AquaFlow</span>
        <h1>Construtor 3D</h1>
      </div>
    </header>

    <div class="ci-conversa" id="conversa">
      <div class="ci-msg ia">
        Oi, <?= $nome ?>! Descreva o imóvel do jeito que quiser: andares, quartos, garagem, piscina, estilo, cores…
        Eu monto o modelo 3D e marco os pontos de água. Depois é só pedir mudanças.
      </div>
    </div>

    <div class="ci-exemplos" id="exemplos">
      <button type="button">Casa moderna de dois andares, fachada de vidro, 3 quartos sendo uma suíte, garagem para 2 carros, piscina nos fundos e varanda</button>
      <button type="button">Casa térrea rústica, 2 quartos, telhado de telha, jardim grande</button>
      <button type="button">Prédio comercial de 5 andares com loja no térreo</button>
    </div>

    <form class="ci-form" id="form">
      <textarea id="descricao" rows="3" maxlength="1200" placeholder="Ex.: casa minimalista branca de 2 andares com 3 quartos e piscina…" required></textarea>
      <div class="ci-form-acoes">
        <button type="button" class="ci-novo" id="novo" title="Começar um modelo do zero"><i class="bi bi-plus-lg"></i> Novo</button>
        <button type="submit" class="ci-gerar" id="gerar"><i class="bi bi-magic"></i> <span>Gerar modelo</span></button>
      </div>
    </form>

    <section class="ci-salvos">
      <h2><i class="bi bi-folder2-open"></i> Meus modelos</h2>
      <ul id="salvos"><li class="vazio">Nenhum modelo salvo ainda.</li></ul>
    </section>
  </aside>

  <!-- visualizador -->
  <main class="ci-palco">
    <div id="cena3d" class="ci-cena"></div>

    <div class="ci-vazio" id="vazio">
      <i class="bi bi-house-heart"></i>
      <strong>Seu imóvel aparece aqui</strong>
      <span>Descreva ao lado e clique em “Gerar modelo”.</span>
    </div>

    <div class="ci-carregando" id="carregando" hidden>
      <div class="ci-gota"></div>
      <strong>A IA está projetando…</strong>
      <span id="carregandoTxt">lendo sua descrição</span>
    </div>

    <div class="ci-resumo" id="resumo" hidden></div>

    <div class="ci-barra" id="barra" hidden>
      <div class="ci-grupo" id="andaresBtns"></div>
      <button type="button" id="btnRaio" class="ci-raio" title="Raio-X: ver o encanamento, os pontos de água e os vazamentos"><i class="bi bi-radioactive"></i> Raio-X</button>
      <button type="button" id="btnVazar" title="Simular um vazamento (clique de novo para trocar o ponto)" hidden><i class="bi bi-exclamation-triangle"></i> Simular vazamento</button>
      <button type="button" id="btnPontos" class="on" title="Mostrar/ocultar pontos de água"><i class="bi bi-droplet-half"></i> Pontos de água</button>
      <button type="button" id="btnGirar" class="on" title="Girar sozinho"><i class="bi bi-arrow-repeat"></i></button>
      <button type="button" id="btnFoto" title="Baixar imagem"><i class="bi bi-camera"></i></button>
      <button type="button" id="btnSalvar" class="ci-salvar"><i class="bi bi-cloud-arrow-up"></i> Salvar</button>
    </div>

    <div class="ci-legenda" id="legenda" hidden>
      <strong><i class="bi bi-radioactive"></i> Raio-X</strong>
      <span><i style="background:#22d3ee"></i> Entrada → caixa d'água</span>
      <span><i style="background:#38bdf8"></i> Distribuição</span>
      <span><i style="background:#ff4d6d"></i> Vazamento</span>
      <small id="legendaVaz">Procurando vazamentos…</small>
    </div>

    <div class="ci-ponto" id="ponto" hidden>
      <button type="button" class="ci-x" id="pontoFechar" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
      <span class="ci-ponto-tag"><i class="bi bi-droplet-fill"></i> Ponto de água</span>
      <strong id="pontoNome">Cozinha</strong>
      <span class="ci-alerta" id="pontoAlerta" hidden><i class="bi bi-exclamation-triangle-fill"></i> Vazamento neste ponto</span>
      <p id="pontoTxt">Aqui entra um sensor de fluxo do AquaFlow para medir o consumo deste ponto.</p>
      <a href="../../backend/dashboard/dispositivos.php" class="ci-link">Ver meus dispositivos <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="ci-toast" id="toast" hidden></div>
  </main>
</div>

<script type="module">
import { criarVisualizador } from "../js/construtor-ia.js?v=9";

const API = "../../backend/api/ia_construtor.php";
const $ = (id) => document.getElementById(id);
const el = { conversa: $("conversa"), form: $("form"), desc: $("descricao"), gerar: $("gerar"), carregando: $("carregando"),
  carregandoTxt: $("carregandoTxt"), vazio: $("vazio"), resumo: $("resumo"), barra: $("barra"), andaresBtns: $("andaresBtns"),
  salvos: $("salvos"), ponto: $("ponto") };

let ficha = null, modeloId = 0, historico = [], v = null;

function visualizador() {
  if (!v) v = criarVisualizador($("cena3d"), mostrarPonto);
  return v;
}

function msg(texto, quem = "ia", extra = "") {
  const d = document.createElement("div");
  d.className = "ci-msg " + quem;
  d.textContent = texto;
  if (extra) { const s = document.createElement("small"); s.textContent = extra; d.appendChild(s); }
  el.conversa.appendChild(d);
  el.conversa.scrollTop = el.conversa.scrollHeight;
}

function toast(t) {
  const e = $("toast"); e.textContent = t; e.hidden = false;
  clearTimeout(toast.t); toast.t = setTimeout(() => (e.hidden = true), 2600);
}

const FRASES = ["lendo sua descrição", "distribuindo os cômodos", "levantando as paredes", "colocando o telhado", "marcando os pontos de água"];

async function gerar(texto) {
  el.gerar.disabled = true;
  el.carregando.hidden = false; el.vazio.hidden = true;
  let i = 0; const tim = setInterval(() => (el.carregandoTxt.textContent = FRASES[++i % FRASES.length]), 1400);
  msg(texto, "eu");
  try {
    const r = await fetch(API, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ acao: "gerar", descricao: texto, ficha }) });
    const j = await r.json();
    if (!j.sucesso) throw new Error(j.mensagem || "Não consegui gerar.");
    const primeira = !ficha;
    ficha = j.ficha;
    historico.push(texto);
    mostrarModelo(!primeira);
    msg(j.resposta, "ia", j.fonte ? "gerado por " + j.fonte : "");
    el.desc.placeholder = "Peça uma mudança: “adiciona uma piscina”, “garagem para 3 carros”, “fachada azul”…";
    $("exemplos").hidden = true;
  } catch (e) {
    msg("Ops: " + e.message, "ia erro");
  } finally {
    clearInterval(tim);
    el.carregando.hidden = true; el.gerar.disabled = false;
  }
}

function mostrarModelo(manterCamera) {
  const u = visualizador().mostrar(ficha, { manterCamera });
  if (raioOn) $("btnVazar").classList.remove("on");
  el.vazio.hidden = true; el.barra.hidden = false; el.resumo.hidden = false;
  const f = ficha;
  const itens = [
    f.nome,
    f.andares + (f.andares > 1 ? " andares" : " andar"),
    f.tipo === "casa" ? f.quartos + " quartos" + (f.suites ? ` (${f.suites} suíte${f.suites > 1 ? "s" : ""})` : "") : null,
    f.garagem_vagas && f.tipo === "casa" ? f.garagem_vagas + " vaga" + (f.garagem_vagas > 1 ? "s" : "") : null,
    f.piscina ? "piscina" : null,
    u.pontos.length + " pontos de água",
  ].filter(Boolean);
  el.resumo.innerHTML = itens.map((t, k) => `<span${k === 0 ? ' class="nome"' : ""}>${t.replace(/[<>&]/g, "")}</span>`).join("");
  // botões de andar ("ver por dentro")
  el.andaresBtns.innerHTML = "";
  const botao = (rot, val) => {
    const b = document.createElement("button"); b.type = "button"; b.textContent = rot;
    if (val === null) b.classList.add("on");
    b.onclick = () => { visualizador().verDentro(val); [...el.andaresBtns.children].forEach((x) => x.classList.toggle("on", x === b)); };
    el.andaresBtns.appendChild(b);
  };
  botao("Fachada", null);
  for (let a = 0; a < f.andares; a++) botao(a === 0 ? "Térreo" : a + "º andar", a);
}

function mostrarPonto(p) {
  $("pontoNome").textContent = p.nome;
  $("pontoTxt").textContent = p.tipo === "piscina" ? "Piscinas perdem muita água por vazamento e evaporação: um sensor aqui avisa na hora."
    : p.tipo === "caixa" ? "Medir a saída da caixa d'água mostra o consumo total do imóvel."
    : p.tipo === "entrada" ? "No hidrômetro fica a válvula inteligente, que corta a água se houver vazamento."
    : "Aqui entra um sensor de fluxo do AquaFlow para medir o consumo deste ponto.";
  $("pontoAlerta").hidden = !p.vazando;
  el.ponto.hidden = false;
}
$("pontoFechar").onclick = () => (el.ponto.hidden = true);

el.form.addEventListener("submit", (e) => {
  e.preventDefault();
  const t = el.desc.value.trim();
  if (t.length < 3) return;
  el.desc.value = "";
  gerar(t);
});
el.desc.addEventListener("keydown", (e) => { if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); el.form.requestSubmit(); } });
document.querySelectorAll("#exemplos button").forEach((b) => (b.onclick = () => { el.desc.value = b.textContent; el.desc.focus(); }));
$("novo").onclick = () => { ficha = null; modeloId = 0; historico = []; msg("Beleza, começando um modelo novo. Me descreve como ele vai ser!"); el.desc.focus(); };

let pontosOn = true, girarOn = true, raioOn = false;
async function vazamentosReais() {
  try {
    const j = await (await fetch(API + "?acao=vazamentos")).json();
    return j.sucesso ? j.vazamentos : [];
  } catch (_) { return []; }
}
$("btnRaio").onclick = async (e) => {
  raioOn = !raioOn;
  e.currentTarget.classList.toggle("on", raioOn);
  $("btnVazar").hidden = !raioOn;
  $("legenda").hidden = !raioOn;
  [...el.andaresBtns.children].forEach((x, i) => x.classList.toggle("on", raioOn ? false : i === 0));
  visualizador().raioX(raioOn);
  if (!raioOn) { visualizador().pararSimulacao(); $("btnVazar").classList.remove("on"); return; }
  const lista = await vazamentosReais();
  const marcados = visualizador().vazamentosReais(lista);
  $("legendaVaz").textContent = marcados.length
    ? "Vazamento ativo: " + marcados.join(", ")
    : lista.length ? "Há vazamentos no seu imóvel, mas em cômodos que este modelo não tem." : "Nenhum vazamento ativo no seu imóvel.";
};
$("btnVazar").onclick = (e) => {
  const nome = visualizador().simularVazamento();
  e.currentTarget.classList.add("on");
  if (nome) toast("Simulando vazamento: " + nome);
};
$("btnPontos").onclick = (e) => { pontosOn = !pontosOn; visualizador().pontosVisiveis(pontosOn); e.currentTarget.classList.toggle("on", pontosOn); };
$("btnGirar").onclick = (e) => { girarOn = !girarOn; visualizador().girar(girarOn); e.currentTarget.classList.toggle("on", girarOn); };
$("btnFoto").onclick = () => { const a = document.createElement("a"); a.href = visualizador().foto(); a.download = (ficha?.nome || "modelo") + ".png"; a.click(); };
$("btnSalvar").onclick = async () => {
  if (!ficha) return;
  const r = await fetch(API, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ acao: "salvar", ficha, id: modeloId, descricao: historico.join("\n") }) });
  const j = await r.json();
  if (j.sucesso) { modeloId = j.id; toast("Modelo salvo!"); listar(); } else toast(j.mensagem || "Não consegui salvar.");
};

async function listar() {
  try {
    const j = await (await fetch(API + "?acao=listar")).json();
    if (!j.sucesso) return;
    el.salvos.innerHTML = j.modelos.length ? "" : '<li class="vazio">Nenhum modelo salvo ainda.</li>';
    j.modelos.forEach((m) => {
      const li = document.createElement("li");
      const b = document.createElement("button"); b.type = "button";
      b.innerHTML = `<i class="bi bi-house"></i><span></span><small>${m.quando}</small>`;
      b.querySelector("span").textContent = m.nome;
      b.onclick = () => abrir(m.id);
      const x = document.createElement("button"); x.type = "button"; x.className = "ci-del"; x.title = "Excluir"; x.innerHTML = '<i class="bi bi-trash3"></i>';
      x.onclick = async () => { if (!confirm("Excluir “" + m.nome + "”?")) return; await fetch(API, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ acao: "excluir", id: m.id }) }); if (modeloId === m.id) modeloId = 0; listar(); };
      li.append(b, x); el.salvos.appendChild(li);
    });
  } catch (_) {}
}
async function abrir(id) {
  const j = await (await fetch(API + "?acao=abrir&id=" + id)).json();
  if (!j.sucesso) return toast(j.mensagem);
  ficha = j.ficha; modeloId = j.id; historico = j.descricao ? j.descricao.split("\n") : [];
  mostrarModelo(false);
  msg("Abri o modelo “" + ficha.nome + "”. Pode pedir mudanças!");
  $("exemplos").hidden = true;
}
listar();
</script>
</body>
</html>
