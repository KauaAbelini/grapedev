/* =====================================================
   NEX — PALCO, EVENTOS, TELA DIVIDIDA E VOZ
   Usa as funções da página do Nex (acordarNex, responder, nexAwake...).

   POSES EM IMAGEM
   Coloque as imagens do Nex em storage/expressoes/acoes/
   com o nome nex_<pose>.png (lista em POSES, logo abaixo).
   Só as que existirem são usadas; as outras continuam com o
   Nex padrão + olhos animados. Teste no console:
       NexPalco.pose("acenando", 2000)
   ===================================================== */
(function () {
  "use strict";

  const BASE_IMG = "../../storage/";
  const reduzir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const esperar = (ms) => new Promise((r) => setTimeout(r, reduzir ? Math.min(ms, 150) : ms));
  const $ = (sel, el) => (el || document).querySelector(sel);

  /* posições do Nex dentro do quarto (em % da imagem) */
  const POS = {
    casa: { x: 49, b: 19.5, h: 53 },
    mesa: { x: 48.7, b: 41.5, h: 21 },
  };

  const LEGENDAS = {
    pesquisa: ["bi-globe2", "Pesquisando na web"],
    pensando: ["bi-cpu", "Pensando"],
    dados: ["bi-bar-chart-line", "Consultando seu dashboard"],
    acao: ["bi-lightning-charge", "Executando"],
    conversa: ["bi-chat-heart", "Nex está ouvindo você"],
    erro: ["bi-exclamation-triangle", "Algo deu errado"],
  };

  let palco, cam, ator, costas, rosto, chao, holo, painel, portal, legenda, sprite;

  /* ---------------------------------------------------------
     POSES (imagens geradas do Nex fazendo cada ação)
  --------------------------------------------------------- */
  const POSES = [
    "acordando", "espreguicando", "acenando", "falando", "ouvindo", "pensando",
    "pesquisando", "analisando", "explicando", "apontando", "abrindo",
    "comemorando", "coracao", "surpreso", "triste", "entediado", "celular",
    "dormindo",
  ];
  const PASTA_POSES = BASE_IMG + "expressoes/acoes/";
  const SPRITE_PADRAO = BASE_IMG + "expressoes/Nex.png";
  const posesProntas = new Set();
  let poseAtual = null;
  let poseTimer = null;

  function carregarPoses() {
    POSES.forEach((nome) => {
      const img = new Image();
      img.onload = () => posesProntas.add(nome);
      img.src = PASTA_POSES + "nex_" + nome + ".png";
    });
  }

  /** Mostra uma pose em imagem. Sem "ms" ela fica até a próxima pose(null). */
  function pose(nome, ms) {
    if (!sprite) return false;
    clearTimeout(poseTimer);
    if (!nome || !posesProntas.has(nome)) {
      if (!nome && poseAtual) {
        poseAtual = null;
        trocarSprite(SPRITE_PADRAO, false);
      }
      return false;
    }
    if (poseAtual !== nome) {
      poseAtual = nome;
      trocarSprite(PASTA_POSES + "nex_" + nome + ".png", true);
    }
    if (ms) poseTimer = setTimeout(() => pose(null), ms);
    return true;
  }

  function trocarSprite(src, emPose) {
    ator.classList.add("nx-troca");
    setTimeout(() => {
      sprite.src = src;
      ator.classList.toggle("nx-pose-on", emPose);
      ator.classList.remove("nx-troca");
    }, 140);
  }
  let eventoAtual = null;
  let posAtual = POS.casa;
  let timerLimpar = null;

  /* ---------------------------------------------------------
     MONTAGEM
  --------------------------------------------------------- */
  function montar() {
    const cena = $(".scene");
    if (!cena || $(".nx-stage")) return;

    palco = document.createElement("div");
    palco.className = "nx-stage";
    palco.setAttribute("aria-hidden", "true");
    palco.innerHTML = `
      <div class="nx-cam">
        <img class="nx-bg" src="${BASE_IMG}images/fundo_nex.png" alt="" />
        <div class="nx-tint"></div>
        <div class="nx-monitor-glow"></div>
        <div class="nx-floor"></div>
        <div class="nx-holo">
          <div class="nx-holo-head"><span>NEX · PESQUISA WEB</span><span class="live">● AO VIVO</span></div>
          <div class="nx-query" id="nxQuery">...</div>
          <div class="nx-rows"><div class="nx-row"></div><div class="nx-row"></div><div class="nx-row"></div><div class="nx-row"></div></div>
          <div class="nx-sources" id="nxSources"></div>
          <i class="bi bi-globe2 nx-globe"></i>
        </div>
        <div class="nx-panels" id="nxPanels"></div>
        <div class="nx-portal"><div class="swirl"></div><div class="core"></div><div class="label" id="nxPortalLabel">Abrindo</div></div>
        <div class="nx-back" id="nxBack">
          <div class="nx-back-body">${window.NexArte ? NexArte.svgCostas() : ""}</div>
          <div class="nx-bubble" id="nxBubbleBack"></div>
        </div>
        <div class="nx-actor" id="nxActor">
          <div class="nx-body">
            <img class="nx-sprite" src="${BASE_IMG}expressoes/Nex.png" alt="" />
            ${window.NexArte ? NexArte.svgRosto() : ""}
            ${window.NexArte ? NexArte.htmlCelular() : ""}
            <div class="nx-bubble" id="nxBubble"></div>
            <div class="nx-shadow"></div>
            <div class="nx-halo"><div class="ring"></div><div class="ring r2"></div><div class="ring r3"></div></div>
            <div class="nx-waves"><span></span><span></span><span></span><span></span><span></span></div>
          </div>
        </div>
      </div>`;
    const ref = $("#nexScene");
    ref ? ref.after(palco) : cena.appendChild(palco);

    cam = $(".nx-cam", palco);
    ator = $("#nxActor", palco);
    costas = $("#nxBack", palco);
    rosto = $(".nx-face", palco);
    chao = $(".nx-floor", palco);
    holo = $(".nx-holo", palco);
    painel = $("#nxPanels", palco);
    portal = $(".nx-portal", palco);

    legenda = document.createElement("div");
    legenda.className = "nx-caption";
    document.body.appendChild(legenda);

    sprite = $(".nx-sprite", palco);
    carregarPoses();

    posicionar(POS.casa, false);

    // Quando a página marca o Nex como acordado, troca para o palco animado.
    const obs = new MutationObserver(() => {
      if (document.body.classList.contains("awake") && !document.body.classList.contains("nx-on")) {
        desligarAtivacao();
        setTimeout(() => {
          document.body.classList.add("nx-on");
          pose("acordando", 2600);
        }, 700);
      }
    });
    obs.observe(document.body, { attributes: true, attributeFilter: ["class"] });

    // "Estou ouvindo..." da página → ondas no palco
    const ouvindo = $("#listeningIndicator");
    if (ouvindo) {
      new MutationObserver(() => document.body.classList.toggle("nx-listening", ouvindo.classList.contains("active")))
        .observe(ouvindo, { attributes: true, attributeFilter: ["class"] });
    }


  }

  /* ---------------------------------------------------------
     MOVIMENTO
  --------------------------------------------------------- */
  function posicionar(p, andando) {
    posAtual = p;
    ator.style.setProperty("--x", p.x + "%");
    ator.style.setProperty("--b", p.b + "%");
    ator.style.setProperty("--h", p.h + "%");
    chao.style.setProperty("--fx", p.x + "%");
    chao.style.setProperty("--fy", 100 - p.b + "%");
    chao.style.setProperty("--fw", p.h * 0.64 + "%");
    if (andando && !reduzir && false) {
      ator.classList.add("walking");
      clearTimeout(ator._t);
      ator._t = setTimeout(() => ator.classList.remove("walking"), 1600);
    }
  }

  function posBase() {
    return POS.casa;
  }

  /* ---------------------------------------------------------
     EXPRESSÕES, BALÕES E POSES
  --------------------------------------------------------- */
  let expressaoBase = "feliz";
  let expressaoTimer = null;

  function expressao(nome, ms) {
    if (!rosto) return;
    clearTimeout(expressaoTimer);
    rosto.setAttribute("data-exp", nome || "feliz");
    if (ms) {
      expressaoTimer = setTimeout(() => rosto.setAttribute("data-exp", expressaoBase), ms);
    } else {
      expressaoBase = nome || "feliz";
    }
  }

  function piscar() {
    if (!rosto) return;
    const atual = rosto.getAttribute("data-exp") || "feliz";
    if (!["feliz", "concentrado", "surpreso", "olhar_esq", "olhar_dir", "pensando"].includes(atual)) return;
    rosto.setAttribute("data-exp", "fechado");
    setTimeout(() => {
      if (rosto.getAttribute("data-exp") === "fechado") rosto.setAttribute("data-exp", atual);
    }, 130);
  }

  // balões só com texto: emojis e símbolos soltos não aparecem mais na cabeça do Nex
  function balao(texto, ms, deCostas) {
    texto = String(texto || "").replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{2B00}-\u{2BFF}\uFE0F]/gu, "").trim();
    if (!texto || /^[!?.♪♫\s]*$/.test(texto) || /^z+$/i.test(texto)) return;
    const el = $(deCostas ? "#nxBubbleBack" : "#nxBubble");
    if (!el) return;
    el.textContent = texto;
    el.classList.add("show");
    clearTimeout(el._t);
    if (ms) el._t = setTimeout(() => el.classList.remove("show"), ms);
  }
  function esconderBaloes() {
    document.querySelectorAll(".nx-bubble").forEach((b) => b.classList.remove("show"));
  }

  function semTransicao(el, fn) {
    el.classList.add("nx-instant");
    fn();
    void el.offsetWidth;
    el.classList.remove("nx-instant");
  }

  function posicionarCostas(p, andando) {
    costas.style.setProperty("--x", p.x + "%");
    costas.style.setProperty("--b", p.b + "%");
    costas.style.setProperty("--h", p.h + "%");
    if (andando && !reduzir) {
      costas.classList.add("walking");
      clearTimeout(costas._t);
      costas._t = setTimeout(() => costas.classList.remove("walking"), 1600);
    }
  }

  function celular(ligar) {
    if (ligar && pose("celular")) {
      document.body.classList.remove("nx-phone-on");
      return;
    }
    if (!ligar && poseAtual === "celular") pose(null);
    document.body.classList.toggle("nx-phone-on", !!ligar);
    expressao(ligar ? "concentrado" : "feliz");
  }

  let naMesa = false;

  /* Antes ele virava de costas e andava até o computador.
     Agora fica no lugar: usa a pose "pesquisando" (se existir)
     ou só os olhos concentrados. */
  async function irParaMesa() {
    if (naMesa) return;
    naMesa = true;
    celular(false);
    esconderBaloes();
    if (!pose("pesquisando")) expressao("concentrado");
  }

  async function voltarDaMesa() {
    if (!naMesa) return;
    naMesa = false;
    document.body.classList.remove("nx-sitting", "nx-backview");
    if (poseAtual === "pesquisando") pose(null);
    expressao("feliz");
  }

  /* ---------------------------------------------------------
     VIDA PRÓPRIA (quando você fica um tempo sem interagir)
  --------------------------------------------------------- */
  let ultimaInteracao = Date.now();
  let ocio = "normal"; // normal | entediado | celular | pc | cochilando
  let ocioOcupado = false;

  function acordado() {
    return document.body.classList.contains("nx-on");
  }

  function podeFicarOcioso() {
    let ocupado = false;
    try { ocupado = processando || falando; } catch (_) {}
    return acordado() && !eventoAtual && !ocupado && !estaDocado() && !document.body.classList.contains("nx-speaking");
  }

  async function voltarDoOcio(rapido) {
    const estava = ocio;
    ocio = "normal";
    ultimaInteracao = Date.now();
    if (estava === "normal") return;
    ocioOcupado = true;
    esconderBaloes();
    document.body.classList.remove("nx-bored", "nx-dozing");
    if (estava === "entediado") pose(null);
    if (estava === "cochilando") {
      pose(null);
      expressao("surpreso", 700);
    } else if (estava === "celular") {
      celular(false);
      expressao("surpreso", 700);
      pose("surpreso", 700);
    }
    if (!rapido) {
      await esperar(estava === "celular" ? 700 : 0);
      if (!pose(estava === "cochilando" ? "espreguicando" : "acenando", 2000)) expressao("animado", 1400);
      balao(estava === "cochilando" ? "Opa! Cochilei..." : "Oi de novo!", 2200);
    }
    ocioOcupado = false;
  }

  function marcarInteracao() {
    ultimaInteracao = Date.now();
    if (ocio !== "normal" && !ocioOcupado && !eventoAtual) voltarDoOcio(false);
  }

  const FRASES_TEDIO = ["Hmm...", "Tem alguém aí?", "*bocejo*"];

  async function cicloOcio() {
    if (ocioOcupado) return;
    if (!podeFicarOcioso()) {
      if (eventoAtual || estaDocado()) ultimaInteracao = Date.now();
      return;
    }
    const parado = (Date.now() - ultimaInteracao) / 1000;

    if (ocio === "normal" && parado > 25) {
      ocio = "entediado";
      expressao("entediado");
      pose("entediado");
      document.body.classList.add("nx-bored");
      balao(FRASES_TEDIO[Math.floor(Math.random() * FRASES_TEDIO.length)], 3000);
    } else if (ocio === "entediado" && parado > 45) {
      ocio = "celular";
      document.body.classList.remove("nx-bored");
      celular(true);
    } else if (ocio === "celular" && parado > 120) {
      ocio = "cochilando";
      celular(false);
      if (!pose("dormindo")) expressao("sono");
      document.body.classList.add("nx-dozing");
    } else if (ocio === "normal" && Math.random() < 0.06) {
      // olhadinhas para os lados
      expressao(Math.random() < 0.5 ? "olhar_esq" : "olhar_dir", 1300);
    } else if (ocio === "entediado" && Math.random() < 0.08) {
      balao(FRASES_TEDIO[Math.floor(Math.random() * FRASES_TEDIO.length)], 2600);
    }
  }

  /* ---------------------------------------------------------
     EVENTOS
  --------------------------------------------------------- */
  function classificar(texto) {
    const t = String(texto || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
    if (/^(oi+|ola|e ai|eai|opa|bom dia|boa tarde|boa noite|tudo bem|tudo bom|obrigad|valeu|tchau|ate mais|kk+|haha|rs+|blz|beleza)\b/.test(t) || /\b(piada|me (faz|faca) rir|como (voce|vc) esta|quem e voce)\b/.test(t)) return "conversa";
    if (/\b(consumo|gast(o|ei|ando)|agua|vazament|sensor|leitura|litros?|meu dashboard|minha conta|meus locais|meu local|conta de agua|economi)/.test(t)) return "dados";
    if (/^(abr|abre|abrir|abra|mostr|me leva|leva|vai pr|ir pr|entra|acess|toca|coloca|pesquisa no youtube)/.test(t)) return "acao";
    if (/\b(grape ?dev|aqua ?flow|petcontrol|bem.?estar|nex|kaua|abelini|equipe|criador|te criou|te fez|te programou|tcc)\b/.test(t)) return "pensando";
    if (/\b(pesquis|procur|busca|noticia|hoje|agora|atual|ultim[oa]s?|preco|cotacao|dolar|clima|previsao|temperatura|quem (e|foi|ganhou|venceu|descobriu|inventou|criou)|quando (e|foi|sera|vai)|onde fica|lancamento|resultado|placar|jogo d[oa]|20[2-3][0-9])/.test(t)) return "pesquisa";
    return "pensando";
  }

  function mostrarLegenda(tipo, texto) {
    const [icone, frase] = LEGENDAS[tipo] || LEGENDAS.pensando;
    legenda.innerHTML = `<i class="bi ${icone}"></i><span>${texto || frase}</span><span class="dots"><span>.</span><span>.</span><span>.</span></span>`;
    legenda.classList.add("show");
  }

  function esconderLegenda() {
    legenda.classList.remove("show");
  }

  function limparClasses() {
    document.body.classList.remove("nx-ev-pesquisa", "nx-ev-pensando", "nx-ev-dados", "nx-ev-acao", "nx-ev-conversa", "nx-ev-erro", "nx-holo-on", "nx-found", "nx-at-desk");
    ator.classList.remove("lift", "hop");
  }

  function painelCarregando() {
    painel.innerHTML = ["Consumo no mês", "Gasto estimado", "Vazamentos", "Sensor"]
      .map((r) => `<div class="nx-panel loading"><small><i class="bi bi-hourglass-split"></i>${r}</small><strong></strong></div>`)
      .join("");
  }

  async function iniciar(tipo, texto) {
    ultimaInteracao = Date.now();
    clearTimeout(timerLimpar);
    limparClasses();
    eventoAtual = tipo;

    // se estava no PC e a pergunta é pesquisa, ele já está no lugar certo
    if (!(tipo === "pesquisa" && naMesa)) {
      await voltarDoOcio(true);
    } else {
      ocio = "normal";
      document.body.classList.remove("nx-dozing");
      esconderBaloes();
    }
    if (eventoAtual !== tipo) return;

    document.body.classList.add("nx-ev-" + tipo);
    mostrarLegenda(tipo);
    pose({ pensando: "pensando", dados: "analisando", acao: "apontando", conversa: "ouvindo" }[tipo] || null);

    if (tipo === "pesquisa") {
      $("#nxQuery").textContent = String(texto || "").slice(0, 80);
      $("#nxSources").innerHTML = "";
      if (!estaDocado()) {
        await irParaMesa();
        if (eventoAtual === "pesquisa") document.body.classList.add("nx-holo-on");
      } else {
        document.body.classList.add("nx-holo-on");
      }
    } else if (tipo === "pensando") {
      expressao("pensando");
    } else if (tipo === "dados") {
      expressao("concentrado");
      painelCarregando();
    } else if (tipo === "acao") {
      expressao("animado");
      $("#nxPortalLabel").textContent = "Preparando...";
    } else if (tipo === "conversa") {
      expressao(/obrigad|valeu|te amo|gosto de voce|legal|incrivel|lindo/i.test(String(texto).normalize("NFD").replace(/[̀-ͯ]/g, "")) ? "amor" : "feliz");
    }
  }

  // os emojis que subiam da cabeça do Nex foram removidos (mantido só para compatibilidade)
  function soltarEmojis() {}

  function agendarLimpeza(ms) {
    clearTimeout(timerLimpar);
    timerLimpar = setTimeout(() => {
      limparClasses();
      esconderLegenda();
      eventoAtual = null;
      expressao("feliz");
      if (!document.body.classList.contains("nx-speaking")) pose(null);
      ultimaInteracao = Date.now();
    }, ms);
  }

  /* chamado quando a resposta chega: termina a animação e libera o texto */
  async function concluir(dados) {
    const tipo = (dados && dados.evento) || eventoAtual || "pensando";

    if (tipo === "erro") {
      limparClasses();
      document.body.classList.add("nx-ev-erro");
      mostrarLegenda("erro");
      if (naMesa) await voltarDaMesa(true);
      expressao("triste", 2600);
      pose("triste", 2600);
      agendarLimpeza(1600);
      return;
    }

    if (eventoAtual === "pesquisa" || tipo === "pesquisa") {
      const fontes = (dados && dados.fontes) || [];
      const caixa = $("#nxSources");
      caixa.innerHTML = fontes.length
        ? fontes.slice(0, 3).map((f, i) => `<span style="animation-delay:${i * 0.12}s">${escapar(f.titulo)}</span>`).join("")
        : '<span>Resposta encontrada</span>';
      document.body.classList.add("nx-found", "nx-holo-on");
      mostrarLegenda("pesquisa", "Encontrei!");
      await esperar(1000);
      document.body.classList.remove("nx-holo-on", "nx-at-desk", "nx-ev-pesquisa");
      await voltarDaMesa(false);
      expressao("animado", 1200);
      pose("comemorando", 1800);
      agendarLimpeza(400);
      return;
    }

    if (tipo === "dados") {
      limparClasses();
      document.body.classList.add("nx-ev-dados");
      const itens = (dados && dados.painel) || null;
      if (itens && itens.length) {
        painel.innerHTML = itens
          .slice(0, 4)
          .map((p) => `<div class="nx-panel"><small><i class="bi ${escapar(p.icone || "bi-info-circle")}"></i>${escapar(p.rotulo)}</small><strong>${escapar(p.valor)}</strong></div>`)
          .join("");
      } else if (painel.querySelector(".loading")) {
        painel.innerHTML = "";
      }
      expressao("feliz");
      pose("explicando", itens ? 5000 : 1500);
      mostrarLegenda("dados", itens ? "Dados do seu dashboard" : "Pronto");
      agendarLimpeza(itens ? 9000 : 1200);
      return;
    }

    if (tipo === "acao") {
      limparClasses();
      document.body.classList.add("nx-ev-acao");
      const rot = dados && dados.acoes && dados.acoes[0] ? dados.acoes[0].rotulo : "Pronto";
      $("#nxPortalLabel").textContent = "Abrindo " + rot;
      mostrarLegenda("acao", "Abrindo " + rot);
      expressao("animado", 1800);
      pose("abrindo", 1800);
      await esperar(700);
      agendarLimpeza(1700);
      return;
    }

    if (tipo === "conversa") {
      limparClasses();
      const amor = rosto && rosto.getAttribute("data-exp") === "amor";
      expressao(amor ? "amor" : "piscadinha", 1600);
      pose(amor ? "coracao" : "acenando", 1800);
      agendarLimpeza(1800);
      return;
    }

    // pensando
    expressao("feliz");
    agendarLimpeza(250);
  }

  /* ---------------------------------------------------------
     FALA (chamado pela voz da página)
  --------------------------------------------------------- */
  function marcarFala(sim) {
    document.body.classList.toggle("nx-speaking", !!sim);
    if (sim && !eventoAtual) pose("falando");
    else if (!sim && poseAtual === "falando") pose(null);
    ultimaInteracao = Date.now();
  }
  function batida() {
    ator.classList.add("beat");
    clearTimeout(ator._b);
    ator._b = setTimeout(() => ator.classList.remove("beat"), 90);
  }

  /* ---------------------------------------------------------
     TELA DIVIDIDA
  --------------------------------------------------------- */
  /* A antiga tela dividida agora abre tudo na própria página,
     em tela cheia, com a ilha "Nex está ouvindo" no topo (nex-ilha.js). */
  function docar(url, rotulo) {
    if (window.NexIlha) NexIlha.abrir({ url, rotulo, interna: true });
  }
  function fecharDock() {
    if (window.NexIlha) NexIlha.fechar();
  }
  function modoMini() {}
  function estaDocado() {
    return !!(window.NexIlha && NexIlha.aberto());
  }

  function escapar(t) {
    const d = document.createElement("div");
    d.textContent = t == null ? "" : String(t);
    return d.innerHTML;
  }

  /* ---------------------------------------------------------
     VOZ: palavra de ativação "Nex" (estilo Alexa)
  --------------------------------------------------------- */
  const Rec = window.SpeechRecognition || window.webkitSpeechRecognition;
  let ouvinteAtivacao = null;
  let ativacaoLigada = false;
  let comandoPendente = "";

  function ligarAtivacao() {
    if (!Rec || ativacaoLigada) return;
    try {
      if (typeof nexAwake !== "undefined" && nexAwake) return;
    } catch (_) {}
    ouvinteAtivacao = new Rec();
    ouvinteAtivacao.lang = "pt-BR";
    ouvinteAtivacao.continuous = true;
    ouvinteAtivacao.interimResults = false;
    ouvinteAtivacao.onresult = (ev) => {
      for (let i = ev.resultIndex; i < ev.results.length; i++) {
        if (!ev.results[i].isFinal) continue;
        const dito = ev.results[i][0].transcript.trim();
        const m = dito.match(/\b(?:ei |hey |oi |ok |olá )?(nex|next|néx|nex+us?|neks|nexo)\b[\s,!.]*(.*)$/i);
        if (m) {
          comandoPendente = (m[2] || "").trim();
          desligarAtivacao();
          acordarPorVoz();
          return;
        }
      }
    };
    ouvinteAtivacao.onend = () => {
      ativacaoLigada = false;
      let dormindo = true;
      try { dormindo = !nexAwake; } catch (_) {}
      if (dormindo) setTimeout(ligarAtivacao, 400);
    };
    ouvinteAtivacao.onerror = (e) => {
      if (e.error === "not-allowed" || e.error === "service-not-allowed") {
        ativacaoLigada = true; // não insiste sem permissão
      }
    };
    try {
      ouvinteAtivacao.start();
      ativacaoLigada = true;
    } catch (_) {}
  }

  function desligarAtivacao() {
    if (ouvinteAtivacao) {
      ouvinteAtivacao.onend = null;
      try { ouvinteAtivacao.stop(); } catch (_) {}
    }
    ativacaoLigada = false;
  }

  function acordarPorVoz() {
    try {
      if (typeof acordarNex === "function") acordarNex();
    } catch (_) {}
    if (comandoPendente) {
      const cmd = comandoPendente;
      comandoPendente = "";
      // espera o Nex terminar de acordar e de cumprimentar
      setTimeout(() => {
        try { responder(cmd); } catch (_) {}
      }, 4200);
    }
  }

  function pararDeFalar() {
    if ("speechSynthesis" in window) window.speechSynthesis.cancel();
    if (window.__nexPararAudio) window.__nexPararAudio();
    marcarFala(false);
  }

  /* ---------------------------------------------------------
     COMANDOS LOCAIS (respondem na hora, sem servidor)
  --------------------------------------------------------- */
  // vozes masculinas do navegador (plano B quando a voz da IA falha)
  const VOZES_MASCULINAS = /antonio|daniel|ricardo|thiago|fabio|donato|julio|humberto|valerio|nicolau|male|masculin/i;
  const VOZES_FEMININAS = /francisca|thalita|luciana|maria|helena|vitoria|camila|raquel|female|feminin|leila|yara|manuela|elza|brenda|giovanna|leticia/i;
  // vozes masculinas da IA do Google (a principal)
  const VOZES_IA = [
    ["Charon", "calma e grave"],
    ["Orus", "firme"],
    ["Puck", "animada"],
    ["Iapetus", "clara"],
    ["Fenrir", "empolgada"],
    ["Algenib", "rouca"],
  ];

  function vozesPt() {
    if (!("speechSynthesis" in window)) return [];
    return window.speechSynthesis.getVoices().filter((v) => /^pt/i.test(v.lang));
  }

  // O Nex tem UMA voz só (Charon), não importa qual IA respondeu.
  function vozIA() { return "Charon"; }

  function trocarVoz() {
    try { localStorage.removeItem("nex-voz-ia"); } catch (_) {}
    return "Minha voz é uma só: essa aqui. Assim você sempre me reconhece.";
  }

  function comandoLocal(texto) {
    const t = String(texto || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
    if (/\b(fecha|fechar|feche|tira|sai|volta|voltar)\b.*\b(dashboard|painel|tela|aba|isso|site|pagina|video|janela|pra (voce|vc|ca))\b/.test(t) && estaDocado()) {
      fecharDock();
      return "Pronto, voltei pra cá.";
    }
    if (/\b(muda|mudar|troca|trocar|outra)\b.*\bvoz\b/.test(t)) {
      return trocarVoz();
    }
    if (/^(para|pare|silencio|chega|cala)\b/.test(t)) {
      pararDeFalar();
      return "";
    }
    return null;
  }

  /* ---------------------------------------------------------
     INÍCIO
  --------------------------------------------------------- */
  function iniciarTudo() {
    montar();
    expressao("feliz");
    setInterval(() => { if (Math.random() < 0.55) piscar(); }, 2600);
    setInterval(cicloOcio, 1000);
    ["pointerdown", "keydown", "wheel", "touchstart"].forEach((ev) => document.addEventListener(ev, marcarInteracao, { passive: true }));
    let ultimoMov = 0;
    document.addEventListener("pointermove", () => {
      const agora = Date.now();
      if (agora - ultimoMov > 400) { ultimoMov = agora; marcarInteracao(); }
    }, { passive: true });
    ligarAtivacao();
    // alguns navegadores só liberam o microfone depois de um clique
    document.addEventListener("pointerdown", function primeiro() {
      document.removeEventListener("pointerdown", primeiro);
      ligarAtivacao();
    });
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") pararDeFalar();
    });
  }

  window.NexPalco = {
    // usados pelos clipes de animação (nex-clipes.js)
    posicionar,
    posBase,
    soltarEmojis,
    POS,
    elementos: () => ({ palco, cam, ator, chao }),
    ocupado: () => !!eventoAtual || estaDocado(),
    pose,
    poses: () => Array.from(posesProntas),
    expressao,
    balao,
    // só para testes: simula X segundos sem interação
    _simularOcio(seg) { ultimaInteracao = Date.now() - seg * 1000; },
    marcarInteracao,
    classificar,
    iniciar,
    concluir,
    falando: marcarFala,
    batida,
    docar,
    fecharDock,
    modoMini,
    estaDocado,
    comandoLocal,
    pararDeFalar,
    vozIA,
    vozPreferida() {
      const vozes = vozesPt();
      const masc = vozes.filter((v) => VOZES_MASCULINAS.test(v.name));
      return (
        masc.find((v) => /natural|online/i.test(v.name)) ||
        masc[0] ||
        vozes.find((v) => !VOZES_FEMININAS.test(v.name) && /pt-BR/i.test(v.lang)) ||
        null
      );
    },
    vozEhMasculina(v) { return !!v && VOZES_MASCULINAS.test(v.name); },
  };

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", iniciarTudo);
  else iniciarTudo();
})();
