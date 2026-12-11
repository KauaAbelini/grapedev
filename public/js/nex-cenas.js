/* =====================================================
   NEX — CENAS (as imagens do Nex no quarto dele)

   1) PRIMEIRA VEZ do usuário com o Nex:
      aparece o Nex de apresentação com "Bem-vindo" e depois
      a cena pula para ele dormindo.
   2) TODA VEZ que abre: o Nex está DORMINDO. Ao bater palma
      (ou digitar), aparece ele ACORDANDO (com ou sem celular)
      e depois UMA CENA, diferente a cada conversa: café, filme,
      varanda ou relaxando no quarto cheio de robôs.
   3) CELULAR x VOZ:
      - conversando pelo celular (chat digitado / celular aberto
        / site aberto num celular) -> só imagens com celular
      - conversando por voz -> imagens sem celular
   4) Quando o Nex fica parado (vida própria), as cenas
      aparecem por cima do quarto: filme, café, varanda,
      computador e dormindo.

   As imagens ficam em storage/expressoes/.
   Teste no console:  NexCenas.mostrar("cafe")  /  NexCenas.esconder()
   Para ver a apresentação de novo: NexCenas.resetarPrimeiraVez()
   ===================================================== */
(function () {
  "use strict";

  const PASTA = "../../storage/expressoes/";
  const img = (nome) => PASTA + encodeURI(nome);
  const CHAVE_CONHECEU = "nex_ja_conheceu";
  const CHAVE_ULTIMA = "nex_ultima_cena";
  const reduzir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  const IMG = {
    apresentacao: "nex_apresentação.png",
    dormindo: "nex_dormindo (2).png",
    acordando: { voz: "nex_acordando.png", celular: "nex_acordando_celular.png" },
  };

  /* cenas de abertura (uma diferente a cada conversa) e de "vida própria" */
  const CENAS = {
    cafe: { voz: "nex_cafe.png", celular: "nex_cafe_e_celular.png", status: "Nex está tomando um café",
      fala: "Bom dia! Deixa eu pegar meu café... Pronto! No que eu posso ajudar?" },
    varanda: { voz: "nex_varanda.png", celular: "nex_varanda_celular.png", status: "Nex está na varanda olhando a cidade",
      fala: "Ah, oi! Acordei e fui pegar um ar na varanda. O que manda?" },
    filme: { voz: "nex_FILME.png", celular: "filme_celular.png", status: "Nex está vendo um filme",
      fala: "Opa, acordei! Ia começar um filme, mas pode falar: como posso ajudar?" },
    pc: { voz: "nex_na_cadeira_pc.png", status: "Nex está no computador",
      fala: "Oi! Tava aqui mexendo no computador. Me fala, o que você precisa?" },
    mascotes: { voz: "nex_com_mascostes.png", status: "Nex está relaxando no quarto com os robôs",
      fala: "E aí! Acordei e já vim relaxar aqui com os robôs. Bora conversar?" },
    boasvindas: { voz: "Nex_boas_vindas.png", status: "Nex está te esperando",
      fala: "Que bom te ver de novo! Como posso ajudar hoje?" },
    dormindo: { voz: IMG.dormindo, status: "Nex está dormindo...",
      fala: "Ah... olá! Deixa só eu acender a luz... Pronto! Como posso ajudar você?" },
  };
  // cenas que aparecem DEPOIS de acordar (uma por conversa, em rodízio)
  const ROTACAO = ["cafe", "filme", "varanda", "mascotes"];

  /* ---------------- celular x voz ---------------- */
  const aparelhoCelular = window.matchMedia("(max-width: 760px), (pointer: coarse)").matches;
  let ultimaEntrada = null; // "voz" | "texto"

  function modo() {
    const tel = document.getElementById("phone");
    if (tel && tel.classList.contains("open")) return "celular";
    if (document.body.classList.contains("nxi-celular-aberto")) return "celular";
    if (ultimaEntrada === "voz") return "voz";
    if (ultimaEntrada === "texto") return "celular";
    return aparelhoCelular ? "celular" : "voz";
  }

  function arquivo(cena, m) {
    const c = CENAS[cena];
    if (!c) return null;
    return (m === "celular" && c.celular) || c.voz;
  }

  const ler = (k) => { try { return localStorage.getItem(k); } catch (_) { return null; } };
  const gravar = (k, v) => { try { localStorage.setItem(k, v); } catch (_) {} };

  /* ---------------- ao abrir: sempre dormindo ---------------- */
  const primeiraVez = ler(CHAVE_CONHECEU) !== "1";
  const cenaAbertura = "dormindo";

  /* a cena depois de acordar: a próxima do rodízio (decidida na hora,
     porque só aí se sabe se a conversa é pelo celular ou por voz) */
  let cenaDepois = null;
  function escolherCenaDepois() {
    if (cenaDepois) return cenaDepois;
    const m = modo();
    // pelo celular só entram as cenas que têm versão com celular
    const opcoes = ROTACAO.filter((id) => m !== "celular" || CENAS[id].celular);
    const ultima = ler(CHAVE_ULTIMA);
    cenaDepois = opcoes[(opcoes.indexOf(ultima) + 1) % opcoes.length];
    gravar(CHAVE_ULTIMA, cenaDepois);
    return cenaDepois;
  }

  /* ---------------- estilo ---------------- */
  const css = document.createElement("style");
  css.textContent = `
  .nxc-camada{position:absolute;inset:0;z-index:2;pointer-events:none;opacity:0;transition:opacity .8s ease}
  .nxc-camada.on{opacity:1}
  .nxc-camada img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center;transition:opacity .6s ease}
  .nxc-camada img.sai{opacity:0}
  body:not(.awake).nxc-acordado-antes .sleep-darkness{opacity:.35}
  .nxc-intro{position:fixed;inset:0;z-index:1200;display:grid;place-items:center;background:#05020d;cursor:pointer;transition:opacity 1s ease,visibility 0s linear 1s}
  .nxc-intro.sai{opacity:0;visibility:hidden}
  .nxc-intro img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;animation:nxcZoom 6s ease-out forwards}
  .nxc-intro::after{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at center,transparent 35%,rgba(5,2,13,.75) 100%)}
  .nxc-bv{position:relative;z-index:1;text-align:center;margin-top:-34vh;pointer-events:none}
  .nxc-bv h1{margin:0;font:400 clamp(64px,11vw,170px)/.9 "Bebas Neue","Orbitron",sans-serif;letter-spacing:.06em;color:#fff;
    text-shadow:0 0 18px #a855f7,0 0 46px #7c3aed,0 0 90px rgba(34,211,238,.6);animation:nxcEntra 1.1s cubic-bezier(.2,.9,.3,1.2) .3s both}
  .nxc-bv p{margin:10px 0 0;font:700 clamp(14px,1.6vw,20px) "Orbitron","Nunito",sans-serif;letter-spacing:.35em;color:#cffafe;
    text-shadow:0 0 12px rgba(34,211,238,.9);animation:nxcEntra 1s ease 1s both}
  .nxc-pular{position:absolute;right:22px;bottom:22px;z-index:1;padding:9px 16px;border-radius:999px;border:1px solid rgba(192,132,252,.5);
    background:rgba(10,4,24,.7);color:#e9d5ff;font:800 12px "Nunito",sans-serif}
  @keyframes nxcZoom{from{transform:scale(1.08)}to{transform:scale(1)}}
  @keyframes nxcEntra{from{opacity:0;transform:translateY(30px) scale(.9);filter:blur(8px)}to{opacity:1;transform:none;filter:none}}
  @media (prefers-reduced-motion:reduce){.nxc-intro img,.nxc-bv h1,.nxc-bv p{animation:none!important}}`;
  document.head.appendChild(css);

  /* ---------------- camada de cena por cima do quarto ---------------- */
  let camada, camadaImg, cenaAtual = null, esconderTimer = null;

  function montarCamada() {
    if (camada) return;
    const palco = document.querySelector(".scene");
    if (!palco) return;
    camada = document.createElement("div");
    camada.className = "nxc-camada";
    camada.setAttribute("aria-hidden", "true");
    camadaImg = document.createElement("img");
    camadaImg.alt = "";
    camada.appendChild(camadaImg);
    palco.appendChild(camada);
  }

  function trocarImg(src) {
    if (!camadaImg) return;
    if (camadaImg.getAttribute("src") === src) return;
    if (!camada.classList.contains("on")) { camadaImg.src = src; return; }
    camadaImg.classList.add("sai");
    setTimeout(() => { camadaImg.src = src; camadaImg.classList.remove("sai"); }, reduzir ? 0 : 300);
  }

  function srcDe(cena) {
    return cena === "acordando" ? img(IMG.acordando[modo()]) : img(arquivo(cena, modo()) || IMG.dormindo);
  }

  /** Mostra uma cena (cafe, varanda, filme, pc, mascotes, boasvindas, dormindo, acordando). */
  function mostrar(cena, ms) {
    montarCamada();
    if (!camada) return;
    clearTimeout(esconderTimer);
    cenaAtual = cena;
    trocarImg(srcDe(cena));
    camada.classList.add("on");
    if (ms) esconderTimer = setTimeout(esconder, ms);
  }

  function esconder() {
    clearTimeout(esconderTimer);
    cenaAtual = null;
    if (camada) camada.classList.remove("on");
  }

  /* quando muda entre celular e voz, a cena na tela acompanha */
  function atualizarModo() {
    document.body.classList.toggle("nxc-modo-celular", modo() === "celular");
    if (cenaAtual) trocarImg(srcDe(cenaAtual));
  }

  /* ---------------- vida própria do Nex (classes do nex-eventos.js) ---------------- */
  const sorteia = (lista) => lista[Math.floor(Math.random() * lista.length)];
  let ocioCena = null;

  function acompanharOcio() {
    const b = document.body.classList;
    let alvo = null;
    if (b.contains("nx-dozing")) alvo = "dormindo";
    else if (b.contains("nx-phone-on")) alvo = ocioCena && ocioCena.grupo === "celular" ? ocioCena.cena : sorteia(modo() === "celular" ? ["cafe", "varanda"] : ["cafe", "varanda", "pc"]);
    else if (b.contains("nx-bored")) alvo = ocioCena && ocioCena.grupo === "tedio" ? ocioCena.cena : sorteia(modo() === "celular" ? ["filme"] : ["filme", "mascotes"]);

    if (!alvo) {
      if (ocioCena) { ocioCena = null; esconder(); }
      return;
    }
    const grupo = b.contains("nx-dozing") ? "sono" : b.contains("nx-phone-on") ? "celular" : "tedio";
    if (!ocioCena || ocioCena.cena !== alvo) {
      ocioCena = { cena: alvo, grupo };
      mostrar(alvo);
    }
  }

  /* ---------------- apresentação inicial ---------------- */
  function cenaInicial() {
    const cena = document.getElementById("nexScene");
    if (!cena) return;
    const src = img(arquivo(cenaAbertura, modo()) || IMG.dormindo);
    cena.src = src;
    cena.alt = CENAS[cenaAbertura].status;
    document.body.classList.toggle("nxc-acordado-antes", cenaAbertura !== "dormindo");
    const st = document.getElementById("wakeStatusText");
    if (st) st.textContent = CENAS[cenaAbertura].status;
  }

  function introPrimeiraVez() {
    const el = document.createElement("div");
    el.className = "nxc-intro";
    el.setAttribute("role", "dialog");
    el.setAttribute("aria-label", "Bem-vindo ao Nex");
    el.innerHTML = `
      <img src="${img(IMG.apresentacao)}" alt="O Nex se apresentando" />
      <div class="nxc-bv"><h1>Bem-vindo</h1><p>EU SOU O NEX</p></div>
      <button type="button" class="nxc-pular">Pular <i class="bi bi-chevron-right"></i></button>`;
    document.body.appendChild(el);
    gravar(CHAVE_CONHECEU, "1");
    let saiu = false;
    const sair = () => {
      if (saiu) return;
      saiu = true;
      el.classList.add("sai"); // revela o Nex dormindo por baixo
      setTimeout(() => el.remove(), 1100);
    };
    el.addEventListener("click", sair);
    setTimeout(sair, reduzir ? 2500 : 5200);
    // se o Nex acordar durante a apresentação, sai na hora
    new MutationObserver(() => { if (document.body.classList.contains("awake")) sair(); })
      .observe(document.body, { attributes: true, attributeFilter: ["class"] });
  }

  /* ---------------- acordar ---------------- */
  let jaAcordou = false;
  function aoAcordar() {
    if (jaAcordou || !document.body.classList.contains("awake")) return;
    jaAcordou = true;
    document.body.classList.remove("nxc-acordado-antes");
    const depois = escolherCenaDepois();
    // 1) acordando (com ou sem celular)  2) a cena da vez  3) volta ao quarto
    mostrar("acordando");
    setTimeout(() => mostrar(depois, reduzir ? 3000 : 7000), reduzir ? 1200 : 2600);
  }

  /* ---------------- entradas: voz x texto ---------------- */
  function entrada(tipo) {
    if (tipo !== "voz" && tipo !== "texto") return;
    if (ultimaEntrada === tipo) return;
    ultimaEntrada = tipo;
    atualizarModo();
  }

  document.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && /INPUT|TEXTAREA/.test(e.target.tagName)) entrada("texto");
  }, true);
  document.addEventListener("submit", () => entrada("texto"), true);
  document.addEventListener("click", (e) => {
    if (e.target.closest && e.target.closest("#sendButton, .nxi-enviar, .suggestion")) entrada("texto");
  }, true);

  function iniciar() {
    montarCamada();
    cenaInicial();
    if (primeiraVez) introPrimeiraVez();
    new MutationObserver(() => { aoAcordar(); acompanharOcio(); atualizarModoSeMudou(); })
      .observe(document.body, { attributes: true, attributeFilter: ["class"] });
    const tel = document.getElementById("phone");
    if (tel) new MutationObserver(atualizarModo).observe(tel, { attributes: true, attributeFilter: ["class"] });
    atualizarModo();
  }

  let modoAnterior = null;
  function atualizarModoSeMudou() {
    const m = modo();
    if (m !== modoAnterior) { modoAnterior = m; atualizarModo(); }
  }

  window.NexCenas = {
    mostrar, esconder, entrada, modo,
    status: () => CENAS[cenaAbertura].status,
    falaAcordar: () => CENAS[escolherCenaDepois()].fala,
    imgAcordando: () => img(IMG.acordando[modo()]),
    resetarPrimeiraVez: () => { try { localStorage.removeItem(CHAVE_CONHECEU); } catch (_) {} },
  };

  // a imagem certa já entra antes da página terminar de carregar (sem piscar o Nex dormindo)
  if (document.getElementById("nexScene")) cenaInicial();
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", iniciar);
  else iniciar();
})();
