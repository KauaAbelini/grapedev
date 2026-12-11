/* =====================================================
   NEX APRESENTA A GRAPEDEV — vídeo institucional
   Desenhado em <canvas> e narrado com a voz do Nex
   (a mesma do site: backend/nex/api/nex_voz.php).

   - Legendas queimadas no vídeo (botão CC liga/desliga)
   - Capítulos clicáveis
   - "Baixar vídeo": grava tudo em .webm (imagem + voz)

   Uso: <div id="nexVideo"></div> + <script src="../js/nex-video.js"></script>
   ===================================================== */
(function () {
  "use strict";

  const raiz = document.getElementById("nexVideo");
  if (!raiz) return;

  const W = 1280, H = 720;
  const ST = "../../storage/";
  const VOZ_URL = "../../backend/nex/api/nex_voz.php";
  const VOZ = "Charon"; // mesma voz masculina usada pelo Nex no site

  /* ---------------- cores ---------------- */
  const ROXO = "#a855f7", ROXO2 = "#7c3aed", LILAS = "#e9d5ff";
  const AZUL = "#1e6bff", AZUL2 = "#38bdf8", CIANO = "#22d3ee";
  const BRANCO = "#f5f3ff", CINZA = "#b8b3cc";

  /* ---------------- imagens ---------------- */
  const FONTES_IMG = {
    nex: "expressoes/Nex.png",
    dormindo: "expressoes/nex_dormindo (2).png",
    acordando: "expressoes/nex_acordando.png",
    boasvindas: "expressoes/Nex_boas_vindas.png",
    apresentacao: "expressoes/nex_apresentação.png",
    mascotes: "expressoes/nex_com_mascostes.png",
    pc: "expressoes/nex_na_cadeira_pc.png",
    varanda: "expressoes/nex_varanda.png",
    cafe: "expressoes/nex_cafe.png",
    filme: "expressoes/nex_FILME.png",
    sistema: "images/Sistema inteligente de monitorização da água.png",
    painel: "images/aquaflow_capa_projetos.png",
    quarto: "images/nex_quarto.jpg",
    uva: "images/icone_uva_sem_fundo.png",
    aqua: "images/aquaflow_logo.png",
    bem: "images/bemestar_logo.png",
    pet: "images/petcontrol_logo.png",
    kaua: "images/kaua.png",
    rafael: "images/rafael.png",
    vitoria: "images/vitoria3.png",
    guilherme: "images/guilherme.png",
    marcelo: "images/marcelin.png",
  };
  const IMG = {};

  function carregarImagens() {
    return Promise.all(
      Object.keys(FONTES_IMG).map(
        (k) =>
          new Promise((ok) => {
            const im = new Image();
            im.onload = () => { IMG[k] = im; ok(); };
            im.onerror = () => ok();
            im.src = ST + encodeURI(FONTES_IMG[k]);
          })
      )
    );
  }

  /* =====================================================
     ROTEIRO
     Dados com fonte:
       - Instituto Trata Brasil, Estudo de Perdas de Água 2025
         (base SINISA 2023): 40,31% de perdas; ~6.346 piscinas
         olímpicas por dia; meta de 25% (Portaria 490/2021).
       - Sabesp: torneira pingando ~46 L/dia; furo de 2 mm no
         cano até ~3.200 L/dia.
     ===================================================== */
  const CENAS = [
    {
      cap: "Despertar",
      min: 9,
      atraso: 3.0, // primeiro ele acorda, depois começa a falar
      fala: "Oi, eu sou o Nex, o assistente virtual da GrapeDev. Hoje eu vou te mostrar quem somos e o que a gente criou.",
      desenhar: cenaDespertar,
    },
    {
      cap: "A GrapeDev",
      min: 9,
      fala: "A GrapeDev nasceu como projeto de TCC de cinco estudantes: Kauã, Rafael, Vitória, Guilherme e Marcelo. O nosso lema é: inovando hoje, criando o amanhã.",
      desenhar: cenaGrapeDev,
    },
    {
      cap: "O foco",
      min: 6,
      fala: "O nosso foco é o AquaFlow, que tem até uma cidade 3D interativa. E, claro, tem eu, pra te ajudar a usar tudo isso.",
      desenhar: cenaProjetos,
    },
    {
      cap: "O problema",
      min: 11,
      fala: "Mas o nosso projeto principal nasceu de um problema real. Segundo o Instituto Trata Brasil, o país perde mais de quarenta por cento da água tratada antes de ela chegar às torneiras. É como jogar fora mais de seis mil piscinas olímpicas por dia.",
      desenhar: cenaProblema,
    },
    {
      cap: "Dentro de casa",
      min: 10,
      fala: "E o desperdício também acontece dentro de casa. Segundo a Sabesp, uma torneira pingando perde cerca de quarenta e seis litros por dia. E um furo de dois milímetros no cano pode chegar a três mil e duzentos litros.",
      desenhar: cenaCasa,
    },
    {
      cap: "AquaFlow",
      min: 9,
      fala: "Foi por isso que criamos o AquaFlow. Sensores de fluxo ligados a um ESP32 medem a água em tempo real e enviam os dados para o nosso servidor.",
      desenhar: cenaAquaFlow,
    },
    {
      cap: "Dashboard e app",
      min: 10,
      fala: "No dashboard e no aplicativo, você acompanha o consumo, recebe alertas de possíveis vazamentos e pode fechar a válvula a distância, de onde estiver.",
      desenhar: cenaDashboard,
    },
    {
      cap: "Final",
      min: 8,
      fala: "AquaFlow: cada gota conta. Obrigado por assistir! E se quiser falar comigo, é só chamar: Nex!",
      desenhar: cenaFinal,
    },
  ];

  /* =====================================================
     MONTAGEM DO PLAYER
     ===================================================== */
  raiz.classList.add("nv");
  raiz.innerHTML = `
    <div class="nv-tela">
      <canvas width="${W}" height="${H}" aria-label="Vídeo: Nex apresenta a GrapeDev"></canvas>
      <button class="nv-capa" type="button" aria-label="Assistir ao vídeo">
        <span class="nv-play"><i class="bi bi-play-fill"></i></span>
        <span class="nv-capa-txt">Assistir · O Nex apresenta a GrapeDev</span>
        <span class="nv-capa-sub">≈ 1 min 30 s · com voz e legendas</span>
      </button>
      <div class="nv-carregando" hidden><span class="nv-spin"></span><span class="nv-carregando-txt">Preparando a voz do Nex…</span></div>
      <div class="nv-gravando" hidden><span class="nv-rec"></span> GRAVANDO · <span class="nv-rec-pct">0%</span></div>
    </div>
    <div class="nv-barra">
      <button type="button" class="nv-btn nv-tocar" title="Tocar / pausar"><i class="bi bi-play-fill"></i></button>
      <button type="button" class="nv-btn nv-reiniciar" title="Recomeçar"><i class="bi bi-arrow-counterclockwise"></i></button>
      <div class="nv-linha" title="Capítulos"></div>
      <span class="nv-tempo">0:00</span>
      <button type="button" class="nv-btn nv-cc ativo" title="Legendas"><i class="bi bi-badge-cc"></i></button>
      <button type="button" class="nv-btn nv-som" title="Som"><i class="bi bi-volume-up"></i></button>
      <button type="button" class="nv-btn nv-cheia" title="Tela cheia"><i class="bi bi-arrows-fullscreen"></i></button>
      <button type="button" class="nv-btn nv-baixar" title="Baixar o vídeo (.webm)"><i class="bi bi-download"></i><span>Baixar</span></button>
    </div>
    <p class="nv-fontes">Fontes dos dados: Instituto Trata Brasil — <i>Estudo de Perdas de Água 2025</i> (base SINISA 2023);
      Sabesp — estimativas de desperdício em vazamentos domésticos.</p>`;

  const canvas = raiz.querySelector("canvas");
  let ctx = canvas.getContext("2d");
  const ctxTela = ctx;
  // tela de apoio para a transição suave (uma cena se dissolve na outra)
  const apoio = document.createElement("canvas"); apoio.width = W; apoio.height = H;
  const ctxApoio = apoio.getContext("2d");
  const $ = (s) => raiz.querySelector(s);
  const capa = $(".nv-capa"), carregando = $(".nv-carregando"), carregandoTxt = $(".nv-carregando-txt");
  const gravandoEl = $(".nv-gravando"), recPct = $(".nv-rec-pct");
  const bTocar = $(".nv-tocar"), bReiniciar = $(".nv-reiniciar"), bCC = $(".nv-cc"), bSom = $(".nv-som");
  const bCheia = $(".nv-cheia"), bBaixar = $(".nv-baixar"), linha = $(".nv-linha"), tempoEl = $(".nv-tempo");

  CENAS.forEach((c, i) => {
    const s = document.createElement("button");
    s.type = "button";
    s.className = "nv-seg";
    s.innerHTML = `<span class="nv-seg-fill"></span><span class="nv-seg-nome">${c.cap}</span>`;
    s.title = c.cap;
    s.addEventListener("click", () => irPara(i));
    linha.appendChild(s);
  });
  const segs = Array.from(linha.children);

  /* =====================================================
     ÁUDIO (voz do Nex)
     ===================================================== */
  const audio = new Audio();
  audio.preload = "auto";
  let actx = null, analisador = null, destinoGravacao = null, dadosOnda = null;
  let vozes = []; // [{url, dur}] por cena
  let vozIA = true;
  let mudo = false;

  function prepararAudioContext() {
    if (actx) return;
    const AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return;
    actx = new AC();
    const fonte = actx.createMediaElementSource(audio);
    analisador = actx.createAnalyser();
    analisador.fftSize = 512;
    dadosOnda = new Uint8Array(analisador.fftSize);
    destinoGravacao = actx.createMediaStreamDestination();
    fonte.connect(analisador);
    analisador.connect(actx.destination);
    analisador.connect(destinoGravacao);
  }

  function pedirVoz(texto) {
    const ctrl = new AbortController();
    const t = setTimeout(() => ctrl.abort(), 30000);
    return fetch(VOZ_URL, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ texto, voz: VOZ }),
      signal: ctrl.signal,
    })
      .then((r) => {
        clearTimeout(t);
        if (!r.ok || !/audio/.test(r.headers.get("Content-Type") || "")) {
          const e = new Error("sem voz");
          e.limite = r.status === 429;
          throw e;
        }
        return r.blob();
      })
      .then(
        (b) =>
          new Promise((ok, erro) => {
            const url = URL.createObjectURL(b);
            const a = new Audio();
            a.preload = "metadata";
            a.onloadedmetadata = () => ok({ url, dur: isFinite(a.duration) ? a.duration : 6 });
            a.onerror = () => erro(new Error("áudio inválido"));
            a.src = url;
          })
      );
  }

  /* Pede as falas UMA POR VEZ (antes eram 8 ao mesmo tempo e o limite
     grátis do Gemini recusava todas). Depois da primeira vez elas ficam
     guardadas no servidor (cache_voz) e o vídeo já começa com a voz pronta. */
  const espera = (ms) => new Promise((ok) => setTimeout(ok, ms));
  async function pedirVozComCalma(texto) {
    for (let tentativa = 0; tentativa < 3; tentativa++) {
      try {
        return await pedirVoz(texto);
      } catch (e) {
        if (!e.limite || tentativa === 2) throw e;
        carregandoTxt.textContent = "A IA pediu um tempinho… tentando de novo";
        await espera(7000 * (tentativa + 1));
      }
    }
  }

  let vozesProntas = null;
  function prepararVozes() {
    if (vozesProntas) return vozesProntas;
    vozesProntas = (async () => {
      const lista = [];
      try {
        for (let i = 0; i < CENAS.length; i++) {
          carregandoTxt.textContent = `Preparando a voz do Nex… ${i + 1}/${CENAS.length}`;
          lista.push(await pedirVozComCalma(CENAS[i].fala));
        }
        vozes = lista;
        vozIA = true;
      } catch (_) {
        // Sem chave ou sem limite: usa a melhor voz do navegador em TODAS as cenas
        // (misturar duas vozes no mesmo vídeo fica estranho).
        lista.forEach((v) => v && v.url && URL.revokeObjectURL(v.url));
        vozIA = false;
        vozes = CENAS.map((c) => ({ url: null, dur: estimarDuracao(c.fala) }));
      }
    })();
    return vozesProntas;
  }

  function estimarDuracao(t) {
    return t.split(/\s+/).length / 2.55 + 0.6;
  }

  /* Escolhe a voz mais natural instalada: as "Natural/Online" do Edge
     (Antonio, Donato, Fabio...) são vozes neurais e soam como gente. */
  function melhorVozNavegador() {
    const todas = speechSynthesis.getVoices();
    const br = todas.filter((v) => /pt[-_]BR/i.test(v.lang));
    const pt = br.length ? br : todas.filter((v) => /^pt/i.test(v.lang));
    const MASC = /antonio|ant[oô]nio|donato|fabio|f[aá]bio|humberto|julio|j[uú]lio|nicolau|valerio|val[eé]rio|daniel|ricardo|felipe|thiago|male|masculin/i;
    const natural = (v) => /natural|online|neural/i.test(v.name);
    return (
      pt.find((v) => natural(v) && MASC.test(v.name)) ||
      pt.find((v) => natural(v)) ||
      pt.find((v) => MASC.test(v.name)) ||
      pt.find((v) => /google/i.test(v.name)) ||
      pt[0] || null
    );
  }
  if ("speechSynthesis" in window) speechSynthesis.getVoices(); // carrega a lista cedo

  function vozNavegador(texto, aoTerminar, aoAvancar) {
    if (!("speechSynthesis" in window)) { aoTerminar && aoTerminar(true); return; }
    speechSynthesis.cancel();
    // fala frase por frase: o Chrome corta falas longas (mais de ~15 s) no meio
    const frases = texto.match(/[^.!?]+[.!?]?/g).map((f) => f.trim()).filter(Boolean);
    const voz = melhorVozNavegador();
    let inicio = 0;
    frases.forEach((f, n) => {
      const u = new SpeechSynthesisUtterance(f);
      const base = texto.indexOf(f, inicio);
      inicio = base + f.length;
      u.lang = "pt-BR";
      u.voice = voz;
      u.pitch = 1;
      u.rate = 1;
      u.volume = mudo ? 0 : 1;
      u.onstart = () => aoAvancar && aoAvancar(clamp(base / texto.length, 0, 1));
      u.onboundary = (e) => aoAvancar && aoAvancar(clamp((base + e.charIndex) / texto.length, 0, 1));
      if (n === frases.length - 1) { u.onend = () => aoTerminar && aoTerminar(); }
      u.onerror = (e) => { if (e.error !== "interrupted" && e.error !== "canceled") aoTerminar && aoTerminar(); };
      speechSynthesis.speak(u);
    });
  }


  /* =====================================================
     RELÓGIO / CONTROLE
     ===================================================== */
  const ATRASO_FALA = 0.25;  // s antes do Nex começar a falar em cada cena
  const FOLGA_FIM = 0.45;    // s depois da fala antes da próxima cena (fala mais corrida)

  let cena = 0, t = 0, tocando = false, ultimoQuadro = 0, falou = false, iniciado = false;
  /* A VOZ manda no relógio: a cena só termina quando a fala acaba de verdade
     (antes o vídeo contava o tempo sozinho e cortava a fala no meio). */
  let falaTerminou = false, fimFalaT = 0, progressoFala = -1, idFala = 0, esperaFala = 0;
  const atrasoCena = (i) => (CENAS[i].atraso != null ? CENAS[i].atraso : ATRASO_FALA);
  const durFala = (i) => (vozes[i] ? vozes[i].dur : estimarDuracao(CENAS[i].fala));
  // momento em que o Nex dá o "Oi" (logo depois de acordar)
  const inicioOi = () => atrasoCena(0);
  let legendas = true, gravacao = null;

  function duracaoCena(i) {
    const minimo = Math.min(CENAS[i].min, 6);
    if (i === cena && falou && falaTerminou) return Math.max(minimo, fimFalaT + FOLGA_FIM);
    return Math.max(minimo, atrasoCena(i) + durFala(i) + FOLGA_FIM);
  }
  function duracaoTotal() {
    let s = 0;
    for (let i = 0; i < CENAS.length; i++) s += duracaoCena(i);
    return s;
  }
  function tempoAntes(i) {
    let s = 0;
    for (let k = 0; k < i; k++) s += duracaoCena(k);
    return s;
  }

  function fmt(s) {
    s = Math.max(0, Math.floor(s));
    return Math.floor(s / 60) + ":" + String(s % 60).padStart(2, "0");
  }

  async function comecar() {
    capa.hidden = true;
    carregando.hidden = false;
    prepararAudioContext();
    if (actx && actx.state === "suspended") { try { await actx.resume(); } catch (_) {} }
    if (document.fonts && document.fonts.ready) { try { await document.fonts.ready; } catch (_) {} }
    await Promise.all([carregarImagens(), prepararVozes()]);
    carregando.hidden = true;
    iniciado = true;
    irPara(0, true);
  }

  function irPara(i, tocar) {
    if (!iniciado) { comecar(); return; }
    pararFala();
    cena = Math.max(0, Math.min(CENAS.length - 1, i));
    t = 0;
    falou = false;
    falaTerminou = false;
    if (tocar !== false) tocarVideo();
  }

  function tocarVideo() {
    tocando = true;
    ultimoQuadro = performance.now();
    if (falou && !falaTerminou) {
      if (vozIA) audio.play().catch(() => {});
      else if ("speechSynthesis" in window) speechSynthesis.resume();
    }
    atualizarBotoes();
  }

  function pausarVideo() {
    tocando = false;
    if (vozIA) audio.pause();
    else if ("speechSynthesis" in window) speechSynthesis.pause();
    atualizarBotoes();
  }

  function pararFala() {
    idFala++;
    audio.onended = null;
    audio.pause();
    if ("speechSynthesis" in window) speechSynthesis.cancel();
  }

  function falarCena() {
    falou = true;
    falaTerminou = false;
    progressoFala = -1;
    esperaFala = 0;
    const meu = ++idFala;
    const acabou = (semVoz) => {
      if (meu !== idFala || falaTerminou) return;
      falaTerminou = true;
      fimFalaT = semVoz ? atrasoCena(cena) + durFala(cena) : t;
    };
    const v = vozes[cena];
    if (vozIA && v && v.url) {
      audio.onended = () => acabou();
      audio.onloadedmetadata = () => { if (meu === idFala && isFinite(audio.duration)) v.dur = audio.duration; };
      audio.src = v.url;
      audio.muted = mudo && !gravacao;
      audio.currentTime = 0;
      audio.play().catch(() => acabou(true));
    } else {
      vozNavegador(CENAS[cena].fala, acabou, (f) => { if (meu === idFala) progressoFala = f; });
    }
  }

  function atualizarBotoes() {
    bTocar.innerHTML = tocando ? '<i class="bi bi-pause-fill"></i>' : '<i class="bi bi-play-fill"></i>';
    bSom.innerHTML = mudo ? '<i class="bi bi-volume-mute"></i>' : '<i class="bi bi-volume-up"></i>';
    bCC.classList.toggle("ativo", legendas);
    raiz.classList.toggle("nv-gravando-on", !!gravacao);
  }

  bTocar.addEventListener("click", () => {
    if (!iniciado) return comecar();
    if (tocando) pausarVideo();
    else if (cena === CENAS.length - 1 && t >= duracaoCena(cena)) irPara(0);
    else tocarVideo();
  });
  capa.addEventListener("click", comecar);
  bReiniciar.addEventListener("click", () => irPara(0));
  bCC.addEventListener("click", () => { legendas = !legendas; atualizarBotoes(); });
  bSom.addEventListener("click", () => {
    mudo = !mudo;
    audio.muted = mudo && !gravacao;
    atualizarBotoes();
  });
  bCheia.addEventListener("click", () => {
    const alvo = $(".nv-tela");
    if (document.fullscreenElement) document.exitFullscreen();
    else if (alvo.requestFullscreen) alvo.requestFullscreen();
  });
  canvas.addEventListener("click", () => bTocar.click());

  // pausa sozinho quando sai da tela (exceto gravando)
  if ("IntersectionObserver" in window) {
    new IntersectionObserver((ents) => {
      ents.forEach((e) => { if (!e.isIntersecting && tocando && !gravacao) pausarVideo(); });
    }, { threshold: 0.15 }).observe(raiz);
  }

  /* =====================================================
     GRAVAÇÃO (.webm)
     ===================================================== */
  bBaixar.addEventListener("click", async () => {
    if (gravacao) { cancelarGravacao(); return; }
    if (!window.MediaRecorder || !canvas.captureStream) {
      alert("Seu navegador não consegue gravar o vídeo. Use o Google Chrome ou o Edge.");
      return;
    }
    if (!iniciado) {
      capa.hidden = true;
      carregando.hidden = false;
      prepararAudioContext();
      await Promise.all([carregarImagens(), prepararVozes()]);
      carregando.hidden = true;
      iniciado = true;
    }
    if (!vozIA && !confirm("A voz do Nex (IA) não está disponível agora, então o vídeo seria gravado sem som. Gravar mesmo assim?")) return;
    if (actx && actx.state === "suspended") { try { await actx.resume(); } catch (_) {} }

    const stream = canvas.captureStream(30);
    if (vozIA && destinoGravacao) destinoGravacao.stream.getAudioTracks().forEach((tr) => stream.addTrack(tr));
    const tipos = ["video/webm;codecs=vp9,opus", "video/webm;codecs=vp8,opus", "video/webm"];
    const tipo = tipos.find((m) => MediaRecorder.isTypeSupported(m)) || "";
    const rec = new MediaRecorder(stream, { mimeType: tipo, videoBitsPerSecond: 6000000 });
    const partes = [];
    rec.ondataavailable = (e) => { if (e.data && e.data.size) partes.push(e.data); };
    rec.onstop = () => {
      const ok = gravacao && gravacao.terminou;
      gravacao = null;
      gravandoEl.hidden = true;
      bBaixar.innerHTML = '<i class="bi bi-download"></i><span>Baixar</span>';
      audio.muted = mudo;
      atualizarBotoes();
      if (!ok) return;
      const blob = new Blob(partes, { type: "video/webm" });
      const a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = "Nex_apresenta_GrapeDev.webm";
      document.body.appendChild(a);
      a.click();
      a.remove();
    };
    gravacao = { rec, terminou: false };
    gravandoEl.hidden = false;
    bBaixar.innerHTML = '<i class="bi bi-x-lg"></i><span>Cancelar</span>';
    audio.muted = false;
    rec.start(500);
    irPara(0);
  });

  function cancelarGravacao() {
    if (!gravacao) return;
    gravacao.terminou = false;
    gravacao.rec.stop();
    pausarVideo();
  }

  function fimDoVideo() {
    tocando = false;
    atualizarBotoes();
    if (gravacao) {
      gravacao.terminou = true;
      setTimeout(() => gravacao && gravacao.rec.stop(), 400);
    }
  }

  /* =====================================================
     LOOP
     ===================================================== */
  function loop(agora) {
    const dt = Math.min(0.1, (agora - ultimoQuadro) / 1000);
    ultimoQuadro = agora;
    if (iniciado) {
      if (tocando) {
        t += dt;
        if (!falou && t >= atrasoCena(cena)) falarCena();
        if (falou && !falaTerminou) {
          esperaFala += dt;
          // imagem presa ao áudio: se a voz atrasar para começar, a cena espera por ela
          if (vozIA && vozes[cena] && vozes[cena].url) {
            const alvo = atrasoCena(cena) + audio.currentTime;
            if (Math.abs(alvo - t) > 0.08) t = alvo;
          }
          // segurança: se o navegador "perder" o fim da fala, não trava o vídeo
          if (esperaFala > durFala(cena) * 1.6 + 6) { falaTerminou = true; fimFalaT = t; }
        }
        const D = duracaoCena(cena);
        const aindaFalando = falou && !falaTerminou;
        if (t >= D && !aindaFalando) {
          if (cena < CENAS.length - 1) { cena++; t = 0; falou = false; falaTerminou = false; }
          else { t = D; fimDoVideo(); }
        }
      }
      desenharQuadro();
      atualizarLinha();
    } else {
      desenharCapa(agora / 1000);
    }
    requestAnimationFrame(loop);
  }

  function atualizarLinha() {
    segs.forEach((s, i) => {
      const f = i < cena ? 1 : i > cena ? 0 : Math.min(1, t / duracaoCena(i));
      s.firstChild.style.width = f * 100 + "%";
      s.classList.toggle("atual", i === cena);
    });
    const total = duracaoTotal();
    tempoEl.textContent = fmt(tempoAntes(cena) + t) + " / " + fmt(total);
    if (gravacao) recPct.textContent = Math.round(((tempoAntes(cena) + t) / total) * 100) + "%";
  }

  /* =====================================================
     DESENHO — utilidades
     ===================================================== */
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  const lerp = (a, b, k) => a + (b - a) * k;
  const easeOut = (k) => 1 - Math.pow(1 - clamp(k, 0, 1), 3);
  const easeInOut = (k) => { k = clamp(k, 0, 1); return k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2; };
  const entre = (tt, a, b) => clamp((tt - a) / (b - a), 0, 1);

  function nivelVoz() {
    if (!analisador || !falou || !tocando) return 0;
    analisador.getByteTimeDomainData(dadosOnda);
    let s = 0;
    for (let i = 0; i < dadosOnda.length; i++) { const v = (dadosOnda[i] - 128) / 128; s += v * v; }
    return clamp(Math.sqrt(s / dadosOnda.length) * 4, 0, 1);
  }

  function capaImagem(im, alpha, zoom, fx, fy) {
    if (!im) return;
    const z = zoom || 1;
    const esc = Math.max(W / im.width, H / im.height) * z;
    const w = im.width * esc, h = im.height * esc;
    ctx.globalAlpha = alpha == null ? 1 : alpha;
    ctx.drawImage(im, (W - w) * (fx == null ? 0.5 : fx), (H - h) * (fy == null ? 0.5 : fy), w, h);
    ctx.globalAlpha = 1;
  }

  function retRed(x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  function texto(txt, x, y, o) {
    o = o || {};
    ctx.save();
    ctx.font = o.font || "700 28px Nunito, sans-serif";
    ctx.textAlign = o.align || "left";
    ctx.textBaseline = o.base || "alphabetic";
    ctx.globalAlpha = o.alpha == null ? 1 : o.alpha;
    if (o.glow) { ctx.shadowColor = o.glow; ctx.shadowBlur = o.blur || 24; }
    if (o.grad) {
      const m = ctx.measureText(txt);
      const x0 = o.align === "center" ? x - m.width / 2 : o.align === "right" ? x - m.width : x;
      const g = ctx.createLinearGradient(x0, 0, x0 + m.width, 0);
      o.grad.forEach((c, i) => g.addColorStop(i / (o.grad.length - 1), c));
      ctx.fillStyle = g;
    } else ctx.fillStyle = o.cor || BRANCO;
    if (o.espaco) ctx.letterSpacing = o.espaco + "px";
    if (o.max) {
      let px = parseFloat(/(\d+(?:\.\d+)?)px/.exec(ctx.font)[1]);
      while (ctx.measureText(txt).width > o.max && px > 10) {
        px -= 2;
        ctx.font = ctx.font.replace(/\d+(?:\.\d+)?px/, px + "px");
      }
    }
    ctx.fillText(txt, x, y);
    ctx.restore();
  }

  function fundoTech(cor1, cor2, tt, grade) {
    const g = ctx.createRadialGradient(W * 0.7, H * 0.4, 50, W * 0.5, H * 0.5, W * 0.85);
    g.addColorStop(0, cor1);
    g.addColorStop(1, cor2);
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);
    // grade em perspectiva
    ctx.save();
    ctx.strokeStyle = grade || "rgba(168,85,247,.16)";
    ctx.lineWidth = 1;
    const hz = H * 0.62;
    for (let i = -14; i <= 14; i++) {
      ctx.beginPath();
      ctx.moveTo(W / 2 + i * 20, hz);
      ctx.lineTo(W / 2 + i * 150, H);
      ctx.stroke();
    }
    const off = (tt * 30) % 40;
    for (let k = 0; k < 10; k++) {
      const yy = hz + Math.pow((k * 40 + off) / 400, 1.8) * (H - hz);
      ctx.globalAlpha = clamp((yy - hz) / 120, 0, 1);
      ctx.beginPath();
      ctx.moveTo(0, yy);
      ctx.lineTo(W, yy);
      ctx.stroke();
    }
    ctx.restore();
    // partículas
    ctx.save();
    for (let i = 0; i < 40; i++) {
      const px = (i * 997) % W, py = (H - ((i * 571 + tt * (12 + (i % 5) * 6)) % H));
      ctx.globalAlpha = 0.15 + ((i * 37) % 10) / 30;
      ctx.fillStyle = i % 3 ? "#c4b5fd" : "#67e8f9";
      ctx.beginPath();
      ctx.arc(px, py, 1 + (i % 3), 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.restore();
  }

  function vinheta(forca) {
    const g = ctx.createRadialGradient(W / 2, H / 2, H * 0.3, W / 2, H / 2, W * 0.75);
    g.addColorStop(0, "rgba(0,0,0,0)");
    g.addColorStop(1, `rgba(0,0,0,${forca == null ? 0.55 : forca})`);
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);
  }

  /* ---------- o Nex falando: rosto no canto, com a boca mexendo pela voz ----------
     Nex.png tem 1024x1536; o rosto (visor) fica perto de x=512, y=380. */
  let boca = 0;
  function nexFalando(alpha, nv, tt) {
    const im = IMG.nex;
    if (!im || alpha <= 0) return;
    boca += ((nv > 0.04 ? nv : 0) - boca) * 0.45;          // suaviza a boca (sem tremer)
    const R0 = 74, cx = W - 30 - R0, cy = 30 + R0;
    ctx.save();
    ctx.globalAlpha = alpha;
    // anel que pulsa com a voz
    ctx.strokeStyle = "rgba(56,189,248,.9)"; ctx.lineWidth = 3;
    ctx.shadowColor = "#38bdf8"; ctx.shadowBlur = 14 + boca * 30;
    ctx.beginPath(); ctx.arc(cx, cy, R0 + 4 + boca * 6, 0, Math.PI * 2); ctx.stroke();
    ctx.shadowBlur = 0;
    ctx.beginPath(); ctx.arc(cx, cy, R0, 0, Math.PI * 2); ctx.clip();
    ctx.fillStyle = "#0b0820"; ctx.fillRect(cx - R0, cy - R0, R0 * 2, R0 * 2);
    // recorte do rosto (leve balanço da cabeça enquanto fala, sem pular)
    const lado = 560, sx = 512 - lado / 2, sy = 380 - lado / 2 + 40;
    const inclina = Math.sin(tt * 2.1) * 0.03 * (0.4 + boca);
    ctx.translate(cx, cy); ctx.rotate(inclina);
    ctx.drawImage(im, sx, sy, lado, lado, -R0, -R0, R0 * 2, R0 * 2);
    // boca no visor: abre e fecha conforme o volume
    const esc = (R0 * 2) / lado;
    const by = (468 - (sy + lado / 2)) * esc, bw = 70 * esc;
    const bh = 3 + boca * 26 * esc * 2;
    ctx.fillStyle = "#e9c8ff"; ctx.shadowColor = "#b55cff"; ctx.shadowBlur = 10;
    ctx.beginPath();
    ctx.ellipse(0, by, bw / 2 * (1 - boca * 0.25), bh / 2, 0, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
    texto("NEX", cx, cy + R0 + 26, { font: "400 22px 'Bebas Neue', sans-serif", align: "center", cor: "#bae6fd", alpha, espaco: 3 });
  }

  /* foto do Nex como cenário, com movimento lento de câmera (Ken Burns) */
  function fotoFundo(im, tt, D, o) {
    o = o || {};
    const k = clamp(tt / Math.max(1, D), 0, 1);
    capaImagem(im, o.alpha == null ? 1 : o.alpha, lerp(o.z0 || 1.04, o.z1 || 1.14, k), lerp(o.x0 == null ? 0.5 : o.x0, o.x1 == null ? 0.5 : o.x1, k), o.y == null ? 0.45 : o.y);
  }
  function escurecer(lado, forca) {
    const g = lado === "esq" ? ctx.createLinearGradient(0, 0, W * 0.75, 0) : ctx.createLinearGradient(W, 0, W * 0.25, 0);
    g.addColorStop(0, `rgba(3,8,22,${forca})`); g.addColorStop(1, "rgba(3,8,22,0)");
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    const b = ctx.createLinearGradient(0, H * 0.55, 0, H);
    b.addColorStop(0, "rgba(3,8,22,0)"); b.addColorStop(1, "rgba(3,8,22,.7)");
    ctx.fillStyle = b; ctx.fillRect(0, H * 0.55, W, H * 0.45);
  }
  function titulo(l1, l2, x, y, tt, t0) {
    const a = easeOut(entre(tt, t0, t0 + 0.7)), b = easeOut(entre(tt, t0 + 0.25, t0 + 0.95));
    texto(l1, x - (1 - a) * 40, y, { font: "400 92px 'Bebas Neue', sans-serif", cor: "#fff", alpha: a, glow: "rgba(0,0,0,.6)", blur: 18 });
    if (l2) texto(l2, x - (1 - b) * 40, y + 86, { font: "400 92px 'Bebas Neue', sans-serif", grad: ["#7dd3fc", "#38bdf8", "#1e6bff"], alpha: b, glow: "rgba(30,107,255,.6)", blur: 22 });
  }

  function legenda(i, tt) {
    if (!legendas) return;
    const fala = CENAS[i].fala;
    const A = atrasoCena(i);
    const dur = durFala(i);
    const atual_ = i === cena;
    if (tt < A) return;
    if (atual_ && falou && falaTerminou && tt > fimFalaT + 0.6) return;
    if (!(atual_ && falou && !falaTerminou) && tt > A + dur + 0.6) return;
    // voz do navegador: usa o ponto exato da fala; voz da IA: o relógio já segue o áudio
    let k = clamp((tt - A) / dur, 0, 1);
    if (atual_ && !vozIA && progressoFala >= 0) k = progressoFala;
    // divide em frases e escolhe a atual pelo tamanho
    const frases = fala.match(/[^.!?:]+[.!?:]?/g).map((s) => s.trim()).filter(Boolean);
    const tot = frases.reduce((a, s) => a + s.length, 0);
    let acc = 0, atual = frases[frases.length - 1];
    for (const f of frases) { acc += f.length; if (k <= acc / tot) { atual = f; break; } }
    ctx.save();
    ctx.font = "700 27px Nunito, sans-serif";
    const linhas = quebrar(atual, 1000);
    const lh = 36, bh = linhas.length * lh + 22;
    const larg = Math.max(...linhas.map((l) => ctx.measureText(l).width)) + 44;
    const y0 = H - 46 - bh;
    ctx.fillStyle = "rgba(6,3,16,.72)";
    retRed(W / 2 - larg / 2, y0, larg, bh, 14);
    ctx.fill();
    ctx.strokeStyle = "rgba(56,189,248,.45)";
    ctx.lineWidth = 1.5;
    ctx.stroke();
    ctx.fillStyle = "#fff";
    ctx.textAlign = "center";
    ctx.textBaseline = "top";
    linhas.forEach((l, j) => ctx.fillText(l, W / 2, y0 + 12 + j * lh));
    ctx.restore();
  }

  function quebrar(txt, max) {
    const palavras = txt.split(" ");
    const out = [];
    let l = "";
    palavras.forEach((p) => {
      const tentativa = l ? l + " " + p : p;
      if (ctx.measureText(tentativa).width > max && l) { out.push(l); l = p; }
      else l = tentativa;
    });
    if (l) out.push(l);
    return out;
  }

  function fonte(txt, alpha) {
    // fonte do dado no canto de baixo (em cima fica o Nex falando)
    texto("Fonte: " + txt, 26, H - 16, { font: "600 14px 'JetBrains Mono', monospace", cor: "#cbd5e1", alpha: alpha * 0.85 });
  }

  function marca(alpha) {
    if (IMG.uva) {
      ctx.globalAlpha = alpha * 0.9;
      ctx.drawImage(IMG.uva, 26, 20, 34, 34);
      ctx.globalAlpha = 1;
    }
    texto("GRAPEDEV", 68, 46, { font: "400 26px 'Bebas Neue', sans-serif", cor: LILAS, alpha: alpha * 0.9, espaco: 2 });
  }

  /* =====================================================
     CENAS
     ===================================================== */
  function cenaDespertar(tt, D, nv) {
    // 1) dormindo (quarto inteiro, sem escurecer) -> 2) senta na cama
    // -> 3) no "Oi, eu sou o Nex" aparece a foto de boas-vindas e o título
    const A = atrasoCena(0), oiT = inicioOi();
    fotoFundo(IMG.dormindo, tt, D, { z0: 1.1, z1: 1.04, x0: 0.2, x1: 0.25 });
    const acorda = easeInOut(entre(tt, A - 1.8, A - 1.0));
    if (acorda > 0) fotoFundo(IMG.acordando, tt, D, { alpha: acorda, z0: 1.08, z1: 1.14, x0: 0.4, x1: 0.45 });
    const oi = easeInOut(entre(tt, oiT - 0.2, oiT + 0.6));
    if (oi > 0) fotoFundo(IMG.boasvindas, tt, D, { alpha: oi, z0: 1.02, z1: 1.1, x0: 0.55, x1: 0.45 });
    // quarto escuro enquanto dorme, clareia ao acordar
    const sono = 1 - easeOut(entre(tt, A - 1.8, A - 0.9));
    if (sono > 0) { ctx.fillStyle = "rgba(3,6,20," + 0.35 * sono + ")"; ctx.fillRect(0, 0, W, H); }
    if (oi > 0) { ctx.save(); ctx.globalAlpha = oi; escurecer("esq", 0.75); ctx.restore(); }
    titulo("OI, EU SOU", "O NEX", 70, 250, tt, oiT + 0.1);
    texto("o assistente virtual da GrapeDev", 74, 400, { font: "800 26px Nunito", cor: "#bae6fd", alpha: easeOut(entre(tt, oiT + 0.8, oiT + 1.5)) });
    marca(easeOut(entre(tt, 0.4, 1.2)));
  }

  /* fotos da equipe: recorte por pessoa, centrado no rosto (as fotos têm enquadramentos diferentes) */
  const EQUIPE = [
    // papéis iguais aos da página Sobre nós · r = recorte [x, y, largura, altura] em fração da foto
    { k: "kaua", nome: "Kauã", papel: "PO · Back-End", r: [0.3, 0.27, 0.58, 0.34] },
    { k: "rafael", nome: "Rafael", papel: "Full Stack", r: [0.0, 0.0, 1.0, 1.0] },
    { k: "vitoria", nome: "Vitória", papel: "Front-End", r: [0.08, 0.04, 0.84, 0.66] },
    { k: "guilherme", nome: "Guilherme", papel: "Banco de Dados", r: [0.17, 0.05, 0.66, 0.68] },
    { k: "marcelo", nome: "Marcelo", papel: "Documentação", r: [0.33, 0.12, 0.67, 0.75] },
  ];
  function fotoPessoa(p, x, y, w, h, a) {
    const im = IMG[p.k];
    ctx.save();
    ctx.globalAlpha = a;
    ctx.shadowColor = "rgba(0,0,0,.5)"; ctx.shadowBlur = 24;
    retRed(x, y, w, h, 20); ctx.fillStyle = "#0b1730"; ctx.fill();
    ctx.shadowBlur = 0;
    ctx.save(); retRed(x, y, w, h, 20); ctx.clip();
    if (im) {
      // recorte [x, y, largura, altura] em fração da imagem, ajustado para não deformar
      let [rx, ry, rw, rh] = p.r;
      let sw = im.width * rw, sh = im.height * rh;
      const alvo = w / h;
      if (sw / sh > alvo) { const n = sh * alvo; rx += (sw - n) / 2 / im.width; sw = n; }
      else { const n = sw / alvo; ry += (sh - n) / 2 / im.height * 0.4; sh = n; }
      ctx.drawImage(im, im.width * rx, im.height * ry, sw, sh, x, y, w, h);
    }
    const g = ctx.createLinearGradient(0, y + h * 0.55, 0, y + h);
    g.addColorStop(0, "rgba(3,8,22,0)"); g.addColorStop(1, "rgba(3,8,22,.92)");
    ctx.fillStyle = g; ctx.fillRect(x, y, w, h);
    ctx.restore();
    ctx.strokeStyle = "rgba(125,211,252,.55)"; ctx.lineWidth = 2; retRed(x, y, w, h, 20); ctx.stroke();
    texto(p.nome, x + w / 2, y + h - 34, { font: "400 34px 'Bebas Neue', sans-serif", align: "center", cor: "#fff", alpha: a });
    texto(p.papel, x + w / 2, y + h - 12, { font: "700 14px Nunito", align: "center", cor: "#93c5fd", alpha: a });
    ctx.restore();
  }
  function cenaGrapeDev(tt, D, nv) {
    fotoFundo(IMG.mascotes, tt, D, { z0: 1.12, z1: 1.04 });
    ctx.fillStyle = "rgba(3,8,22,.62)"; ctx.fillRect(0, 0, W, H);
    const a = easeOut(entre(tt, 0.1, 0.8));
    texto("A EQUIPE GRAPEDEV", W / 2, 96, { font: "400 64px 'Bebas Neue', sans-serif", align: "center", cor: "#fff", alpha: a });
    texto("“Inovando hoje, criando o amanhã”", W / 2, 136, { font: "italic 700 22px Nunito", align: "center", cor: "#bae6fd", alpha: easeOut(entre(tt, 0.6, 1.3)) });
    const w = 196, h = 262, gap = 26, x0 = (W - (w * 5 + gap * 4)) / 2;
    EQUIPE.forEach((p, i) => {
      const k = easeOut(entre(tt, 0.8 + i * 0.35, 1.5 + i * 0.35));
      const flut = Math.sin(tt * 1.2 + i) * 4;
      fotoPessoa(p, x0 + i * (w + gap), 190 + (1 - k) * 60 + flut, w, h, k);
    });
    marca(1);
  }

  function cenaProjetos(tt, D, nv) {
    fotoFundo(IMG.pc, tt, D, { z0: 1.02, z1: 1.12, x0: 0.6, x1: 0.5 });
    escurecer("esq", 0.85);
    titulo("NOSSO FOCO:", "AQUAFLOW", 70, 230, tt, 0.2);
    const itens = [["bi-droplet", "Monitoramento de água"], ["bi-buildings", "Cidade 3D interativa"], ["bi-stars", "Nex, o assistente"]];
    itens.forEach(([_, t2], i) => {
      const k = easeOut(entre(tt, 1.4 + i * 0.4, 2.1 + i * 0.4));
      if (k <= 0) return;
      ctx.save(); ctx.globalAlpha = k;
      retRed(74 - (1 - k) * 30, 380 + i * 62, 340, 48, 24);
      ctx.fillStyle = "rgba(30,107,255,.22)"; ctx.fill();
      ctx.strokeStyle = "rgba(125,211,252,.5)"; ctx.lineWidth = 1.5; ctx.stroke();
      ctx.restore();
      gota(100 - (1 - k) * 30, 410 + i * 62, 7);
      texto(t2, 124 - (1 - k) * 30, 412 + i * 62, { font: "800 21px Nunito", alpha: k });
    });
    if (IMG.aqua) { const k = easeOut(entre(tt, 0.6, 1.4)); ctx.globalAlpha = k * 0.95; ctx.drawImage(IMG.aqua, 70, 70, 84, 84); ctx.globalAlpha = 1; }
    marca(1);
  }

  function contador(valor, k, casas) {
    return (valor * k).toFixed(casas).replace(".", ",").replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  }
  function cenaProblema(tt, D, nv) {
    fotoFundo(IMG.varanda, tt, D, { z0: 1.0, z1: 1.12, x0: 0.4, x1: 0.6 });
    ctx.fillStyle = "rgba(3,12,32,.55)"; ctx.fillRect(0, 0, W, H);
    escurecer("esq", 0.7);
    const k = easeOut(entre(tt, 1.0, 3.2));
    texto(contador(40.31, k, 2) + "%", 70, 300, { font: "400 190px 'Bebas Neue', sans-serif", grad: ["#fecaca", "#f87171", "#ef4444"], alpha: easeOut(entre(tt, 0.6, 1.2)), glow: "rgba(239,68,68,.5)", blur: 30 });
    texto("da água tratada no Brasil se perde", 76, 350, { font: "800 30px Nunito", alpha: easeOut(entre(tt, 1.6, 2.3)) });
    texto("antes de chegar às torneiras", 76, 388, { font: "800 30px Nunito", cor: "#bae6fd", alpha: easeOut(entre(tt, 1.9, 2.6)) });
    const p = easeOut(entre(tt, D * 0.55, D * 0.55 + 1.2));
    if (p > 0) {
      ctx.save(); ctx.globalAlpha = p;
      retRed(70, 430, 560, 92, 18); ctx.fillStyle = "rgba(14,165,233,.16)"; ctx.fill();
      ctx.strokeStyle = "rgba(125,211,252,.5)"; ctx.stroke(); ctx.restore();
      texto("≈ " + contador(6346, p, 0), 96, 494, { font: "400 58px 'Bebas Neue', sans-serif", cor: "#7dd3fc", alpha: p });
      texto("piscinas olímpicas por dia", 290, 488, { font: "800 24px Nunito", alpha: p });
    }
    fonte("Instituto Trata Brasil, 2025", easeOut(entre(tt, 1, 2)));
    marca(1);
  }

  function cenaCasa(tt, D, nv) {
    fotoFundo(IMG.cafe, tt, D, { z0: 1.1, z1: 1.02, x0: 0.6, x1: 0.45 });
    escurecer("esq", 0.85);
    titulo("DENTRO DE", "CASA TAMBÉM", 70, 170, tt, 0.15);
    const cartaoStat = (y, t0, valor, unidade, desc, desenho) => {
      const k = easeOut(entre(tt, t0, t0 + 0.8));
      if (k <= 0) return;
      ctx.save(); ctx.globalAlpha = k;
      retRed(70 - (1 - k) * 40, y, 520, 120, 20); ctx.fillStyle = "rgba(3,12,32,.72)"; ctx.fill();
      ctx.strokeStyle = "rgba(56,189,248,.45)"; ctx.lineWidth = 1.5; ctx.stroke();
      ctx.restore();
      desenho(150 - (1 - k) * 40, y + 60, k);
      texto(contador(valor, easeOut(entre(tt, t0, t0 + 1.6)), 0) + unidade, 240 - (1 - k) * 40, y + 66, { font: "400 64px 'Bebas Neue', sans-serif", cor: "#7dd3fc", alpha: k });
      texto(desc, 242 - (1 - k) * 40, y + 98, { font: "800 19px Nunito", alpha: k, cor: "#e0f2fe" });
    };
    cartaoStat(350, 1.2, 46, " L/dia", "uma torneira pingando", (x, y, k) => {
      for (let i = 0; i < 3; i++) { const f = (tt * 0.9 + i / 3) % 1; ctx.globalAlpha = k * (1 - f); gota(x, y - 30 + f * 60, 8); }
      ctx.globalAlpha = 1;
    });
    cartaoStat(490, D * 0.5, 3200, " L/dia", "um furo de 2 mm no cano", (x, y, k) => {
      for (let i = 0; i < 8; i++) { const f = (tt * 1.6 + i / 8) % 1; ctx.globalAlpha = k * (1 - f); gota(x - 30 + f * 60, y - 10 - f * 30 + f * f * 70, 4 + (i % 3)); }
      ctx.globalAlpha = 1;
    });
    fonte("Sabesp", easeOut(entre(tt, 1, 2)));
    marca(1);
  }

  function cenaAquaFlow(tt, D, nv) {
    fotoFundo(IMG.sistema, tt, D, { z0: 1.0, z1: 1.1, x0: 0.75, x1: 0.85, y: 0.5 });
    escurecer("esq", 0.96);
    titulo("POR ISSO", "CRIAMOS O AQUAFLOW", 70, 180, tt, 0.15);
    // fluxo: sensor -> ESP32 -> servidor, com "gotas de dados" correndo
    const etapas = ["Sensor de fluxo", "ESP32", "Servidor GrapeDev"];
    const y = 430, x0 = 90, passo = 230;
    etapas.forEach((e, i) => {
      const k = easeOut(entre(tt, 1.4 + i * 0.6, 2.1 + i * 0.6));
      if (k <= 0) return;
      ctx.save(); ctx.globalAlpha = k;
      retRed(x0 + i * passo, y - 34, 190, 68, 16); ctx.fillStyle = "rgba(3,12,32,.8)"; ctx.fill();
      ctx.strokeStyle = i === 1 ? "#22d3ee" : "rgba(125,211,252,.55)"; ctx.lineWidth = 2; ctx.stroke(); ctx.restore();
      texto(e, x0 + i * passo + 95, y + 7, { font: "800 19px Nunito", align: "center", alpha: k });
      if (i > 0) {
        const lk = easeOut(entre(tt, 1.2 + i * 0.6, 1.8 + i * 0.6));
        ctx.save(); ctx.strokeStyle = "rgba(56,189,248,.6)"; ctx.lineWidth = 3; ctx.globalAlpha = lk;
        ctx.beginPath(); ctx.moveTo(x0 + (i - 1) * passo + 190, y); ctx.lineTo(x0 + (i - 1) * passo + 190 + 40 * lk, y); ctx.stroke(); ctx.restore();
        const f = (tt * 1.2) % 1;
        ctx.globalAlpha = lk; gota(x0 + (i - 1) * passo + 190 + f * 40, y + 4, 5); ctx.globalAlpha = 1;
      }
    });
    texto("medição em tempo real", 92, y + 80, { font: "800 22px Nunito", cor: "#bae6fd", alpha: easeOut(entre(tt, 3.4, 4)) });
    marca(1);
  }

  function cenaDashboard(tt, D, nv) {
    fotoFundo(IMG.painel, tt, D, { z0: 1.12, z1: 1.02, y: 0.5 });
    ctx.fillStyle = "rgba(3,8,22,.35)"; ctx.fillRect(0, 0, W, H);
    escurecer("esq", 0.85);
    titulo("NA PALMA", "DA MÃO", 70, 170, tt, 0.15);
    const itens = ["Consumo em tempo real", "Alertas de vazamento", "Fechar a válvula de longe"];
    itens.forEach((t2, i) => {
      const k = easeOut(entre(tt, 1.2 + i * 0.7, 1.9 + i * 0.7));
      if (k <= 0) return;
      ctx.save(); ctx.globalAlpha = k;
      ctx.fillStyle = "#22d3ee"; ctx.beginPath(); ctx.arc(86 - (1 - k) * 30, 362 + i * 56, 7, 0, Math.PI * 2); ctx.fill(); ctx.restore();
      texto(t2, 106 - (1 - k) * 30, 370 + i * 56, { font: "800 26px Nunito", alpha: k });
    });
    celular(W * 0.62, 150, tt);
    marca(1);
  }

  function cenaFinal(tt, D, nv) {
    fotoFundo(IMG.apresentacao || IMG.boasvindas, tt, D, { z0: 1.02, z1: 1.1, x0: 0.8, x1: 0.7 });
    escurecer("esq", 0.92);
    for (let i = 0; i < 14; i++) {
      const f = ((tt * 0.25 + i / 14) % 1);
      ctx.globalAlpha = 0.22; gota((i * 173) % (W * 0.5), -20 + f * (H + 40), 6 + (i % 3) * 2);
    }
    ctx.globalAlpha = 1;
    titulo("CADA GOTA", "CONTA.", 70, 230, tt, 0.2);
    texto("AquaFlow · um projeto GrapeDev", 76, 380, { font: "800 26px Nunito", cor: "#bae6fd", alpha: easeOut(entre(tt, 1.6, 2.3)) });
    const d = easeOut(entre(tt, 2.6, 3.3));
    if (d > 0) {
      ctx.save(); ctx.globalAlpha = d;
      retRed(74, 420, 340, 60, 30); ctx.fillStyle = "rgba(30,107,255,.25)"; ctx.fill();
      ctx.strokeStyle = "#38bdf8"; ctx.lineWidth = 2; ctx.stroke(); ctx.restore();
      texto("Diga: \"Nex, ...\"", 100, 459, { font: "800 24px Nunito", alpha: d });
    }
    marca(1);
    const fim = entre(tt, D - 1.0, D);
    if (fim > 0) { ctx.fillStyle = `rgba(0,0,0,${fim})`; ctx.fillRect(0, 0, W, H); }
  }

  function torneira(cx, cy, tt) {
    ctx.save();
    ctx.fillStyle = "#94a3b8";
    retRed(cx - 90, cy - 70, 120, 26, 10); ctx.fill();
    retRed(cx + 10, cy - 70, 30, 70, 10); ctx.fill();
    retRed(cx - 70, cy - 96, 40, 30, 8); ctx.fill();
    // gotas
    for (let i = 0; i < 3; i++) {
      const f = ((tt * 0.9 + i / 3) % 1);
      ctx.globalAlpha = 1 - f;
      gota(cx + 25, cy + 10 + f * 110, 9);
    }
    ctx.restore();
  }

  function cano(cx, cy, tt) {
    ctx.save();
    const g = ctx.createLinearGradient(0, cy - 26, 0, cy + 26);
    g.addColorStop(0, "#cbd5e1");
    g.addColorStop(1, "#64748b");
    ctx.fillStyle = g;
    retRed(cx - 160, cy - 26, 320, 52, 14);
    ctx.fill();
    // jato
    for (let i = 0; i < 14; i++) {
      const f = ((tt * 1.6 + i / 14) % 1);
      ctx.globalAlpha = 1 - f;
      gota(cx + 10 + f * 120, cy - 20 - f * 70 + f * f * 160, 5 + (i % 3));
    }
    ctx.restore();
  }

  function gota(x, y, r) {
    ctx.save();
    ctx.fillStyle = "#38bdf8";
    ctx.shadowColor = "#38bdf8";
    ctx.shadowBlur = 12;
    ctx.beginPath();
    ctx.moveTo(x, y - r * 1.8);
    ctx.quadraticCurveTo(x + r * 1.2, y - r * 0.2, x, y + r);
    ctx.quadraticCurveTo(x - r * 1.2, y - r * 0.2, x, y - r * 1.8);
    ctx.fill();
    ctx.restore();
  }

  function cartao(x, y, w, h, rot, val, cor) {
    ctx.save();
    retRed(x, y, w, h, 16);
    ctx.fillStyle = "rgba(255,255,255,.05)";
    ctx.fill();
    texto(rot, x + 20, y + 36, { font: "700 15px Nunito", cor: "#94a3b8" });
    texto(val, x + 20, y + 84, { font: "400 46px 'Bebas Neue', sans-serif", cor: cor, max: w - 40 });
    ctx.restore();
  }

  function celular(x, y, tt) {
    const a = easeOut(entre(tt, 1.2, 2));
    if (a <= 0) return;
    ctx.save();
    ctx.globalAlpha = a;
    ctx.translate(x, y + (1 - a) * 40 + Math.sin(tt * 1.5) * 5);
    ctx.rotate(0.06);
    ctx.shadowColor = AZUL;
    ctx.shadowBlur = 30;
    retRed(0, 0, 200, 400, 30);
    ctx.fillStyle = "#0b1020";
    ctx.fill();
    ctx.shadowBlur = 0;
    ctx.strokeStyle = "#334155";
    ctx.lineWidth = 4;
    ctx.stroke();
    retRed(12, 14, 176, 372, 22);
    const g = ctx.createLinearGradient(0, 14, 0, 386);
    g.addColorStop(0, "#0c2a63");
    g.addColorStop(1, "#030a1c");
    ctx.fillStyle = g;
    ctx.fill();
    texto("AquaFlow", 100, 60, { font: "800 18px Nunito", align: "center" });
    // anel de consumo
    const k = easeOut(entre(tt, 1.6, 3.4));
    ctx.lineWidth = 12;
    ctx.strokeStyle = "rgba(255,255,255,.1)";
    ctx.beginPath();
    ctx.arc(100, 150, 52, 0, Math.PI * 2);
    ctx.stroke();
    ctx.strokeStyle = AZUL2;
    ctx.lineCap = "round";
    ctx.beginPath();
    ctx.arc(100, 150, 52, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * 0.62 * k);
    ctx.stroke();
    texto(Math.round(312 * k) + " L", 100, 158, { font: "400 30px 'Bebas Neue', sans-serif", align: "center" });
    const fechou = tt > 6.2;
    retRed(28, 230, 144, 50, 14);
    ctx.fillStyle = fechou ? "rgba(239,68,68,.25)" : "rgba(34,197,94,.2)";
    ctx.fill();
    texto(fechou ? "Válvula fechada" : "Válvula aberta", 100, 261, { font: "800 14px Nunito", align: "center", cor: fechou ? "#fca5a5" : "#86efac" });
    if (tt > 3.4) {
      retRed(28, 294, 144, 60, 14);
      ctx.fillStyle = "rgba(239,68,68,.22)";
      ctx.fill();
      texto("Alerta", 100, 320, { font: "800 14px Nunito", align: "center", cor: "#fecaca" });
      texto("possível vazamento", 100, 340, { font: "700 12px Nunito", align: "center", cor: "#fca5a5" });
    }
    ctx.restore();
  }

  /* ---------------- quadro ---------------- */
  const DISSOLVE = 0.7;   // s de transição (uma cena se dissolve na outra)
  function desenharQuadro() {
    const D = duracaoCena(cena);
    const nv = nivelVoz();
    ctx.clearRect(0, 0, W, H);
    const mistura = cena > 0 ? easeInOut(entre(t, 0, DISSOLVE)) : 1;
    if (mistura < 1) {
      // cena anterior parada no fim, e a nova por cima ficando visível
      const Dp = duracaoCena(cena - 1);
      ctx.save(); CENAS[cena - 1].desenhar(Dp - 0.05 + t, Dp, 0); ctx.restore();
      ctx = ctxApoio; ctx.clearRect(0, 0, W, H);
      ctx.save(); CENAS[cena].desenhar(t, D, nv); ctx.restore();
      ctx = ctxTela;
      ctx.globalAlpha = mistura; ctx.drawImage(apoio, 0, 0); ctx.globalAlpha = 1;
    } else {
      ctx.save(); CENAS[cena].desenhar(t, D, nv); ctx.restore();
    }
    // o Nex no canto mexe a boca enquanto fala (some na hora em que está dormindo)
    const mostraNex = cena === 0 ? easeOut(entre(t, inicioOi(), inicioOi() + 0.6)) : 1;
    const fimVideo = cena === CENAS.length - 1 ? 1 - entre(t, D - 1.0, D) : 1;
    nexFalando(mostraNex * fimVideo, nv, tempoAntes(cena) + t);
    legenda(cena, t);
  }

  function desenharCapa(tt) {
    ctx.clearRect(0, 0, W, H);
    if (IMG.boasvindas || IMG.quarto) capaImagem(IMG.boasvindas || IMG.quarto, 1, 1.04 + Math.sin(tt * 0.4) * 0.02);
    escurecer("esq", 0.85);
    texto("O NEX APRESENTA", 70, 200, { font: "800 22px Nunito", cor: "#bae6fd", espaco: 4 });
    texto("A GRAPEDEV", 64, 300, { font: "400 120px 'Bebas Neue', sans-serif", grad: ["#ffffff", "#7dd3fc", "#1e6bff"], glow: "rgba(30,107,255,.6)", blur: 26 });
  }

  carregarImagens();
  requestAnimationFrame((a) => { ultimoQuadro = a; loop(a); });
})();
