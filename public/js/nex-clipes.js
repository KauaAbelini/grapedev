/* =====================================================
   NEX — CLIPES DE ANIMAÇÃO
   O Nex executa ações completas no cenário (não só troca
   de expressão), escolhidas automaticamente pela conversa.

   Clipes:  despertar (touca + acender a luz) · luz · oleo
            andar · mochila · computador · acenar · comemorar
            dancar · confuso · dormir
   Uso manual:  NexClipes.tocar("oleo")
   Os clipes são só visuais: não param a fala, a legenda
   nem o reconhecimento de voz.
   ===================================================== */
(function () {
  "use strict";

  const reduzir = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const esperar = (ms) => new Promise((r) => setTimeout(r, reduzir ? Math.min(ms, 120) : ms));
  const P = () => window.NexPalco;
  let rodando = null;
  let tocaNaCabeca = null;

  /* ---------------- artes (SVG) ---------------- */
  const SVG = {
    touca: `<svg viewBox="0 0 200 170" class="nc-svg"><defs><linearGradient id="ncT" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#c084fc"/><stop offset="1" stop-color="#6d28d9"/></linearGradient></defs>
      <path d="M18 140 Q40 60 120 30 Q170 12 186 40 Q160 34 140 52 Q110 80 104 140 Z" fill="url(#ncT)" stroke="#2e1065" stroke-width="4"/>
      <path d="M12 136 Q100 116 112 140 Q104 166 60 164 Q14 162 12 136 Z" fill="#f5f3ff" stroke="#c4b5fd" stroke-width="3"/>
      <circle cx="186" cy="44" r="16" fill="#f5f3ff" stroke="#c4b5fd" stroke-width="3" class="nc-pompom"/>
      <circle cx="70" cy="90" r="6" fill="#facc15" opacity=".9"/><circle cx="110" cy="62" r="5" fill="#facc15" opacity=".9"/></svg>`,
    xicara: `<svg viewBox="0 0 120 120" class="nc-svg"><path d="M20 40 h64 v40 a22 22 0 0 1 -22 22 h-20 a22 22 0 0 1 -22 -22 z" fill="#f5f3ff" stroke="#c084fc" stroke-width="5"/>
      <path d="M84 50 q22 0 22 16 q0 16 -22 16" fill="none" stroke="#a855f7" stroke-width="6"/>
      <ellipse cx="52" cy="42" rx="32" ry="7" fill="#422006"/><ellipse cx="46" cy="41" rx="12" ry="2.5" fill="#fbbf24" opacity=".8"/>
      <text x="52" y="78" text-anchor="middle" font-family="Orbitron,sans-serif" font-size="13" font-weight="800" fill="#6d28d9">ÓLEO</text></svg>`,
    mochila: `<svg viewBox="0 0 140 150" class="nc-svg"><rect x="18" y="34" width="104" height="110" rx="26" fill="#14082c" stroke="#a855f7" stroke-width="4"/>
      <path class="nc-tampa" d="M22 60 Q70 6 118 60 Z" fill="#1f0e3d" stroke="#a855f7" stroke-width="4"/>
      <rect x="44" y="84" width="52" height="36" rx="10" fill="#1f0e3d" stroke="#22d3ee" stroke-width="3"/>
      <g fill="#c084fc"><circle cx="70" cy="96" r="4"/><circle cx="63" cy="103" r="4"/><circle cx="77" cy="103" r="4"/><circle cx="70" cy="110" r="4"/></g>
      <path d="M50 30 q20 -22 40 0" fill="none" stroke="#a855f7" stroke-width="5"/></svg>`,
    notebook: `<svg viewBox="0 0 200 130" class="nc-svg"><rect x="20" y="6" width="160" height="96" rx="10" fill="#0b0618" stroke="#a855f7" stroke-width="4"/>
      <g class="nc-codigo" fill="#22d3ee"><rect x="34" y="20" width="70" height="6" rx="3"/><rect x="34" y="34" width="110" height="6" rx="3" fill="#c084fc"/><rect x="46" y="48" width="84" height="6" rx="3"/><rect x="46" y="62" width="60" height="6" rx="3" fill="#4ade80"/><rect x="34" y="76" width="96" height="6" rx="3" fill="#c084fc"/></g>
      <path d="M4 108 h192 l-14 18 h-164 z" fill="#1f0e3d" stroke="#a855f7" stroke-width="4"/></svg>`,
    interruptor: `<svg viewBox="0 0 60 90" class="nc-svg"><rect x="4" y="4" width="52" height="82" rx="10" fill="#e9e3f7" stroke="#6d28d9" stroke-width="3"/><rect class="nc-tecla" x="18" y="20" width="24" height="24" rx="5" fill="#a855f7"/></svg>`,
  };

  /* ---------------- utilidades ---------------- */
  function els() { return P() && P().elementos ? P().elementos() : {}; }
  function corpo() { const a = els().ator; return a ? a.querySelector(".nx-body") : null; }

  /** Coloca uma arte presa ao corpo do Nex (posições em % do Nex). */
  function prop(nome, css) {
    const b = corpo();
    if (!b) return null;
    const el = document.createElement("div");
    el.className = "nc-prop nc-" + nome;
    el.innerHTML = SVG[nome];
    Object.assign(el.style, css);
    b.appendChild(el);
    return el;
  }
  /** Arte presa ao cenário (posições em % da câmera). */
  function propCena(nome, css) {
    const cam = els().cam;
    if (!cam) return null;
    const el = document.createElement("div");
    el.className = "nc-prop nc-" + nome;
    el.innerHTML = SVG[nome];
    Object.assign(el.style, css);
    cam.appendChild(el);
    return el;
  }
  const anim = (el, quadros, ms, extra) => (el && !reduzir ? el.animate(quadros, { duration: ms, easing: "cubic-bezier(.3,.7,.3,1)", fill: "forwards", ...extra }).finished.catch(() => {}) : Promise.resolve());
  const exp = (n, ms) => P() && P().expressao(n, ms);
  const fala = (t, ms) => P() && P().balao(t, ms || 2600);
  const emojis = (l) => P() && P().soltarEmojis(l);
  function ir(x, b, h) { const base = P().posBase(); P().posicionar({ x, b: b ?? base.b, h: h ?? base.h }, true); }
  function voltar() { P().posicionar(P().posBase(), true); }
  function classe(nome, ms) {
    const a = els().ator;
    if (!a) return;
    a.classList.add(nome);
    if (ms) setTimeout(() => a.classList.remove(nome), ms);
  }
  function clique() {
    try {
      const C = window.AudioContext || window.webkitAudioContext;
      const c = clique.ctx || (clique.ctx = new C());
      const o = c.createOscillator(), g = c.createGain();
      o.frequency.value = 1800;
      g.gain.setValueAtTime(0.12, c.currentTime);
      g.gain.exponentialRampToValueAtTime(0.001, c.currentTime + 0.06);
      o.connect(g).connect(c.destination);
      o.start(); o.stop(c.currentTime + 0.07);
    } catch (_) {}
  }

  /* ---------------- luz do quarto ---------------- */
  function luzOverlay() {
    const cam = els().cam;
    let l = cam && cam.querySelector(".nc-escuro");
    if (cam && !l) { l = document.createElement("div"); l.className = "nc-escuro"; cam.appendChild(l); }
    return l;
  }
  function apagarLuz(rapido) { const l = luzOverlay(); if (l) { l.classList.toggle("rapido", !!rapido); l.classList.add("on"); } }
  async function acenderLuz() {
    const l = luzOverlay();
    if (!l) return;
    l.classList.remove("rapido");
    // pisca como lâmpada acendendo
    for (const o of [0.2, 0.85, 0.1, 0.6, 0]) { l.style.opacity = o; await esperar(90); }
    l.classList.remove("on");
    l.style.opacity = "";
  }

  /* ---------------- touca ---------------- */
  function porTouca() {
    if (tocaNaCabeca && tocaNaCabeca.isConnected) return tocaNaCabeca;
    tocaNaCabeca = prop("touca", { left: "20%", top: "-11%", width: "62%" });
    return tocaNaCabeca;
  }
  async function tirarTouca() {
    const t = tocaNaCabeca;
    tocaNaCabeca = null;
    if (!t) return;
    await anim(t, [{ transform: "translate(0,0) rotate(0)" }, { transform: "translate(40%,-90%) rotate(35deg)", opacity: 1 }, { transform: "translate(160%,40%) rotate(120deg)", opacity: 0 }], 1100);
    t.remove();
  }

  /* =====================================================
     CLIPES
     ===================================================== */
  const CLIPES = {
    /* Despertar, parte 2 (já no palco): de touca, vai até o
       interruptor, acende a luz e tira a touca. */
    async luzDespertar() {
      apagarLuz(true);
      porTouca();
      exp("sono", 1400);
      await esperar(500);
      fala("Ah… deixa eu acender a luz 💡", 2400);
      ir(13);
      await esperar(1700);
      const sw = propCena("interruptor", { left: "5.5%", bottom: "46%", width: "2.6%" });
      classe("nc-alcance", 700);
      await esperar(420);
      clique();
      if (sw) sw.classList.add("ligado");
      await acenderLuz();
      exp("animado", 1200);
      emojis(["✨"]);
      await esperar(400);
      voltar();
      await esperar(900);
      await tirarTouca();
      setTimeout(() => sw && sw.remove(), 600);
    },

    async luz() {
      const escuro = luzOverlay().classList.contains("on");
      ir(13);
      await esperar(1700);
      const sw = propCena("interruptor", { left: "5.5%", bottom: "46%", width: "2.6%" });
      if (sw && !escuro) sw.classList.add("ligado");
      classe("nc-alcance", 700);
      await esperar(420);
      clique();
      if (escuro) { if (sw) sw.classList.add("ligado"); await acenderLuz(); fala("Pronto, luz acesa!", 2000); }
      else { if (sw) sw.classList.remove("ligado"); apagarLuz(); fala("Luz apagada. Clima de cinema 🍿", 2200); }
      await esperar(500);
      voltar();
      setTimeout(() => sw && sw.remove(), 1800);
    },

    /* Tomando óleo (em vez de café — é um robô!) */
    async oleo() {
      const x = prop("xicara", { left: "68%", top: "52%", width: "34%" });
      await anim(x, [{ opacity: 0, transform: "scale(.4)" }, { opacity: 1, transform: "scale(1)" }], 350);
      await esperar(300);
      await anim(x, [{ left: "68%", top: "52%", transform: "rotate(0)" }, { left: "42%", top: "19%", transform: "rotate(-30deg)" }], 900);
      const vapor = document.createElement("div");
      vapor.className = "nc-vapor";
      vapor.innerHTML = "<i></i><i></i><i></i>";
      x && x.appendChild(vapor);
      exp("fechado", 1500);
      await esperar(1500);
      await anim(x, [{ left: "42%", top: "19%", transform: "rotate(-30deg)" }, { left: "68%", top: "52%", transform: "rotate(0)" }], 800);
      exp("amor", 1600);
      fala("Ahh… óleo fresquinho! Energia 100% ⚡", 2600);
      emojis(["🛢️", "⚡"]);
      await esperar(1300);
      await anim(x, [{ opacity: 1 }, { opacity: 0, transform: "scale(.5)" }], 350);
      x && x.remove();
    },

    /* Andando pelo quarto com profundidade (perto/longe) */
    async andar() {
      const base = P().posBase();
      fala("Vou dar uma voltinha pelo quarto 🚶", 2200);
      P().posicionar({ x: 27, b: base.b + 12, h: base.h * 0.72 }, true); // fundo: menor
      exp("olhar_esq", 1800);
      await esperar(2100);
      P().posicionar({ x: 72, b: Math.max(4, base.b - 9), h: base.h * 1.18 }, true); // frente: maior
      exp("olhar_dir", 1800);
      await esperar(2200);
      voltar();
      await esperar(1700);
      exp("feliz");
    },

    /* Mexendo na mochila */
    async mochila() {
      const m = prop("mochila", { left: "82%", top: "60%", width: "34%" });
      await anim(m, [{ opacity: 0, transform: "translateY(30%)" }, { opacity: 1, transform: "none" }], 400);
      classe("nc-inclina", 2600);
      exp("concentrado", 2400);
      await esperar(500);
      const tampa = m && m.querySelector(".nc-tampa");
      if (tampa) tampa.animate([{ transform: "rotate(0)" }, { transform: "rotate(-35deg)" }], { duration: 400, fill: "forwards", transformOrigin: "22px 60px" });
      const itens = ["🔧", "💧", "🔋", "📡"];
      for (let i = 0; i < itens.length; i++) {
        const s = document.createElement("span");
        s.className = "nc-item";
        s.textContent = itens[i];
        s.style.setProperty("--dx", (i - 1.5) * 38 + "px");
        m && m.appendChild(s);
        await esperar(260);
      }
      await esperar(900);
      fala("Sempre levo minhas ferramentas do AquaFlow 🎒", 2800);
      exp("feliz");
      await esperar(1600);
      await anim(m, [{ opacity: 1 }, { opacity: 0, transform: "translateY(20%)" }], 400);
      m && m.remove();
    },

    /* Pesquisando no computador (notebook nas mãos) */
    async computador() {
      const n = prop("notebook", { left: "16%", top: "44%", width: "68%" });
      await anim(n, [{ opacity: 0, transform: "translateY(20%) scale(.8)" }, { opacity: 1, transform: "none" }], 400);
      exp("concentrado", 2600);
      classe("nc-digitando", 2600);
      await esperar(2600);
      exp("animado", 1200);
      await anim(n, [{ opacity: 1 }, { opacity: 0, transform: "translateY(20%) scale(.8)" }], 350);
      n && n.remove();
    },

    async acenar() {
      const mao = document.createElement("span");
      mao.className = "nc-mao";
      mao.textContent = "👋";
      corpo() && corpo().appendChild(mao);
      exp("piscadinha", 1600);
      classe("nc-balanca", 1600);
      await esperar(1700);
      mao.remove();
    },

    async comemorar() {
      classe("hop", 1800);
      exp("animado", 2000);
      emojis(["🎉", "✨", "💜"]);
      await esperar(1900);
    },

    async dancar() {
      fala("Solta o som! 🎶", 2200);
      classe("nc-danca", 4200);
      exp("feliz");
      for (let i = 0; i < 4; i++) { emojis([i % 2 ? "🎵" : "🎶"]); await esperar(1000); }
      await esperar(300);
    },

    async confuso() {
      classe("nc-inclina-cabeca", 2200);
      exp("pensando", 2400);
      emojis(["❓", "❔"]);
      await esperar(2300);
    },

    async dormir() {
      porTouca();
      exp("sono");
      fala("Uaaah… vou tirar um cochilo. É só me chamar! 😴", 3000);
      await esperar(1500);
      apagarLuz();
      emojis(["💤"]);
      // acorda sozinho na próxima interação
      const acordar = () => {
        document.removeEventListener("pointerdown", acordar);
        window.removeEventListener("nex-pergunta", acordar);
        exp("feliz");
        acenderLuz();
        tirarTouca();
      };
      document.addEventListener("pointerdown", acordar);
      window.addEventListener("nex-pergunta", acordar);
    },
  };

  /* ---------------- escolha automática ---------------- */
  // regras sem acento (o texto é normalizado antes); radicais pegam variações
  const REGRAS = [
    [/\b(dorm|boa noite|cochil|descans|soneca)/, "dormir"],
    [/\b(apag|acend|lig|deslig)\w*\b.*\b(luz|lampada)|\bluz\b/, "luz"],
    [/\b(cafe|oleo|bebe|bebid|cansad|energia|lanche|fome|xicara)/, "oleo"],
    [/\b(mochila|ferrament|kit\b|equipament|o que voce (tem|carrega|leva))/, "mochila"],
    [/\b(anda|caminh|passe|da uma volta|vem (ca|aqui)|explor)/, "andar"],
    [/\b(danc|musica|festa|som\b)/, "dancar"],
    [/\b(obrigad|valeu|parabens|incrivel|top\b|show\b|perfeito|amei|demais)/, "comemorar"],
    [/\b(computador|notebook|program|codigo|pesquis|procur|busca|google)/, "computador"],
    [/^(oi|ola|e ai|bom dia|boa tarde|tchau|ate logo|ate mais)\b/, "acenar"],
    [/\b(nao entendi|como assim|hein|confus)/, "confuso"],
  ];

  function escolher(texto) {
    const bruto = String(texto || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
    const t = bruto.replace(/^(ei |oi |ola )?nex[,!.\s]*/, "").trim();
    for (const [re, nome] of REGRAS) if (re.test(t)) return nome;
    if (/^(oi|ola|e ai)\b/.test(bruto)) return "acenar";
    return null;
  }

  async function tocar(nome) {
    if (!CLIPES[nome] || !P() || !els().ator) return false;
    if (rodando) return false;
    // eventos grandes (pesquisa, painel aberto) têm prioridade
    if (P().ocupado && P().ocupado() && !["luzDespertar", "acenar", "comemorar", "confuso"].includes(nome)) return false;
    rodando = nome;
    document.body.classList.add("nc-clipe", "nc-" + nome);
    try {
      P().marcarInteracao && P().marcarInteracao();
      await CLIPES[nome]();
    } catch (e) {
      console.warn("Clipe do Nex:", e);
    } finally {
      document.body.classList.remove("nc-clipe", "nc-" + nome);
      rodando = null;
    }
    return true;
  }

  /* ---------------- ganchos na página ---------------- */
  function ligar() {
    // 1) toda pergunta escolhe um clipe (sem atrapalhar a resposta)
    if (typeof window.responder === "function" && !window.responder.__clipes) {
      const original = window.responder;
      const novo = function (texto) {
        const t = texto || (document.getElementById("chatInput") || document.querySelector("textarea, input[type=text]") || {}).value || "";
        window.dispatchEvent(new Event("nex-pergunta"));
        const c = escolher(t);
        if (c) setTimeout(() => tocar(c), 250);
        return original.apply(this, arguments);
      };
      novo.__clipes = true;
      window.responder = novo;
    }

    // 2) despertar: no quarto escuro ele abre os olhos, a touca pula,
    //    e depois (já no palco) vai acender a luz enquanto fala.
    if (typeof window.acordarNex === "function" && !window.acordarNex.__clipes) {
      const acordarOriginal = window.acordarNex;
      const novo = async function () {
        if (typeof nexAwake !== "undefined" && nexAwake) return acordarOriginal.apply(this, arguments);
        await despertarNaCama();
        const r = acordarOriginal.apply(this, arguments);
        const esperarPalco = setInterval(() => {
          if (document.body.classList.contains("nx-on")) {
            clearInterval(esperarPalco);
            setTimeout(() => tocar("luzDespertar"), 200);
          }
        }, 100);
        setTimeout(() => clearInterval(esperarPalco), 6000);
        return r;
      };
      novo.__clipes = true;
      window.acordarNex = novo;
    }
  }

  /* Parte 1 do despertar, sobre a imagem do Nex dormindo (1672x940). */
  async function despertarNaCama() {
    const cena = document.querySelector(".scene");
    if (!cena || reduzir) return;
    const svg = document.createElement("div");
    svg.className = "nc-cama";
    svg.innerHTML = `
      <svg viewBox="0 0 1672 940" preserveAspectRatio="xMidYMid slice">
        <g class="nc-cama-touca" transform="translate(560 410) rotate(-38)">
          <g transform="scale(.62)">${SVG.touca.replace(/<svg[^>]*>|<\/svg>/g, "")}</g>
        </g>
        <g class="nc-cama-olhos">
          <ellipse cx="707" cy="566" rx="15" ry="20" transform="rotate(-35 707 566)"/>
          <ellipse cx="668" cy="607" rx="15" ry="20" transform="rotate(-35 668 607)"/>
        </g>
        <text class="nc-cama-exc" x="760" y="470">!</text>
      </svg>`;
    cena.appendChild(svg);
    await esperar(60);
    svg.classList.add("p1");           // olhos abrem + "!"
    await esperar(900);
    svg.classList.add("p2");           // touca pula e Nex levanta
    await esperar(800);
    svg.classList.add("p3");
    setTimeout(() => svg.remove(), 1600);
  }

  window.NexClipes = { tocar, escolher, lista: Object.keys(CLIPES) };

  // a página do Nex define responder/acordarNex no fim do carregamento
  if (document.readyState === "complete") ligar();
  else window.addEventListener("load", ligar);
})();
