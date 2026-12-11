/* =====================================================
   NEX — ILHA "NEX ESTÁ OUVINDO" + JANELA NA MESMA PÁGINA

   Quando o Nex abre alguma coisa (dashboard, site, vídeo,
   pesquisa), ela aparece aqui mesmo, em tela cheia, sem
   abrir outra aba. O Nex some da tela, mas continua
   ouvindo: no topo, no meio, fica uma "ilha" estilo
   celular com as ondinhas de áudio.

   - Clique na ilha: abre o mini chat (estilo celular)
   - "Nex, volta" / "Nex, fecha isso" / botão Voltar: fecha
   Usa as funções da página do Nex: responder(),
   abrirJanelaDeAtencao(), iniciarReconhecimento().
   ===================================================== */
(function () {
  "use strict";

  const $ = (sel, el) => (el || document).querySelector(sel);

  // Sites que não deixam ser abertos dentro de outra página
  const BLOQUEIAM = /(^|\.)(youtube\.com|youtu\.be|instagram\.com|whatsapp\.com|github\.com|netflix\.com|spotify\.com|chatgpt\.com|openai\.com|gemini\.google\.com|mail\.google\.com|x\.com|twitter\.com|tiktok\.com|facebook\.com|linkedin\.com|amazon\.com(\.br)?|mercadolivre\.com\.br)$/i;

  let visor, barra, titulo, frame, cartao, ilha, ilhaTexto, ilhaFala, chat, chatLista, chatInput;
  let aberto = false;
  let falaTimer = null;

  /* ---------------------------------------------------------
     MONTAGEM
  --------------------------------------------------------- */
  function montar() {
    if (visor) return;

    visor = document.createElement("section");
    visor.className = "nxi-visor";
    visor.setAttribute("aria-hidden", "true");
    visor.innerHTML = `
      <header class="nxi-barra">
        <button type="button" class="nxi-btn" id="nxiVoltar" title="Voltar para o Nex"><i class="bi bi-arrow-left"></i> Voltar</button>
        <span class="nxi-titulo" id="nxiTitulo"></span>
        <a class="nxi-btn nxi-fora" id="nxiFora" href="#" target="_blank" rel="noopener" title="Abrir em outra aba"><i class="bi bi-box-arrow-up-right"></i></a>
      </header>
      <iframe class="nxi-frame" id="nxiFrame" title="Aberto pelo Nex" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
      <div class="nxi-cartao" id="nxiCartao" hidden>
        <img src="../../storage/images/nex_perfil.png" alt="" />
        <h2></h2>
        <p></p>
        <a class="nxi-abrir" href="#" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> <span>Abrir</span></a>
        <small>Eu continuo ouvindo aqui. Diga “Nex, volta” quando quiser.</small>
      </div>`;
    document.body.appendChild(visor);
    barra = $(".nxi-barra", visor);
    titulo = $("#nxiTitulo", visor);
    frame = $("#nxiFrame", visor);
    cartao = $("#nxiCartao", visor);
    $("#nxiVoltar", visor).addEventListener("click", fechar);

    ilha = document.createElement("div");
    ilha.className = "nxi-ilha";
    ilha.innerHTML = `
      <button type="button" class="nxi-pilula" title="Conversar com o Nex">
        <span class="nxi-avatar"></span>
        <span class="nxi-letreiro"><span class="nxi-status" id="nxiStatus">Nex está ouvindo</span></span>
        <span class="nxi-ondas" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
      </button>
      <button type="button" class="nxi-puxar" title="Puxe para baixo (ou clique) para abrir o celular do Nex">
        <span class="nxi-alca"></span><i class="bi bi-phone"></i><span>Puxe para conversar</span>
      </button>
      <div class="nxi-fala" id="nxiFala"></div>
      <div class="nxi-chat" id="nxiChat">
        <div class="nxi-chat-topo">
          <strong>NEX</strong><span>Diga “Nex, …” ou digite</span>
          <button type="button" class="nxi-x" title="Minimizar"><i class="bi bi-chevron-up"></i></button>
        </div>
        <div class="nxi-lista" id="nxiLista"></div>
        <form class="nxi-form">
          <button type="button" class="nxi-mic" title="Falar com o Nex"><i class="bi bi-mic-fill"></i></button>
          <input type="text" placeholder="Pergunte ou peça algo..." autocomplete="off" />
          <button type="submit" class="nxi-enviar" title="Enviar"><i class="bi bi-send-fill"></i></button>
        </form>
        <button type="button" class="nxi-voltar"><i class="bi bi-arrow-left"></i> Voltar para o Nex</button>
      </div>`;
    document.body.appendChild(ilha);
    ilhaTexto = $("#nxiStatus", ilha);
    ilhaFala = $("#nxiFala", ilha);
    chat = $("#nxiChat", ilha);
    chatLista = $("#nxiLista", ilha);
    chatInput = $(".nxi-form input", ilha);

    $(".nxi-pilula", ilha).addEventListener("click", () => alternarChat());
    ligarPuxar($(".nxi-puxar", ilha));
    $(".nxi-x", ilha).addEventListener("click", () => alternarChat(false));
    $(".nxi-voltar", ilha).addEventListener("click", fechar);
    $(".nxi-mic", ilha).addEventListener("click", () => {
      try { abrirJanelaDeAtencao(); } catch (_) {}
      try { iniciarReconhecimento(); } catch (_) {}
    });
    $(".nxi-form", ilha).addEventListener("submit", (e) => {
      e.preventDefault();
      const t = chatInput.value.trim();
      if (!t) return;
      chatInput.value = "";
      try { responder(t); } catch (_) {}
    });

    // espelha as mensagens do chat principal no mini chat da ilha
    const msgs = $("#messages");
    if (msgs) {
      new MutationObserver((lista) => {
        lista.forEach((m) => m.addedNodes.forEach((n) => {
          if (n.nodeType === 1 && n.classList.contains("message")) novaMensagem(n);
        }));
      }).observe(msgs, { childList: true });
    }

    // estado: ouvindo / pensando / falando
    new MutationObserver(atualizarEstado).observe(document.body, { attributes: true, attributeFilter: ["class"] });
    setInterval(atualizarEstado, 500);

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && aberto && chat.classList.contains("on")) alternarChat(false);
    });
  }

  /* ---------------------------------------------------------
     ESTADO DA ILHA
  --------------------------------------------------------- */
  function pensandoAgora() {
    try { return !!processando; } catch (_) { return false; }
  }

  function atualizarEstado() {
    if (!ilha) return;
    const b = document.body.classList;
    let estado = "ouvindo", texto = "Nex está ouvindo";
    if (b.contains("nx-speaking")) { estado = "falando"; texto = "Nex está falando"; }
    else if (pensandoAgora()) { estado = "pensando"; texto = "Nex está pensando"; }
    if (ilha.dataset.estado !== estado) {
      ilha.dataset.estado = estado;
      // letreiro que corre dentro da ilha (igual ao modo voz do celular)
      const t = texto + " · Modo voz";
      ilhaTexto.innerHTML = "<b>" + t + "</b><b aria-hidden=\"true\">" + t + "</b>";
    }
  }

  function novaMensagem(n) {
    if (n.querySelector(".typing")) return; // "digitando..." temporário
    const deNex = n.classList.contains("nex");
    const corpo = n.cloneNode(true);
    const rot = corpo.querySelector("small");
    if (rot) rot.remove();
    const texto = corpo.textContent.trim();
    if (!texto && !corpo.querySelector("a")) return;

    const item = document.createElement("div");
    item.className = "nxi-msg " + (deNex ? "nex" : "eu");
    item.innerHTML = corpo.innerHTML;
    item.querySelectorAll("a").forEach((a) => {
      a.removeAttribute("target");
      a.addEventListener("click", (e) => {
        e.preventDefault();
        abrir({ url: a.href, rotulo: a.textContent.trim() });
      });
    });
    chatLista.appendChild(item);
    while (chatLista.children.length > 30) chatLista.firstChild.remove();
    chatLista.scrollTop = chatLista.scrollHeight;

    // resposta do Nex aparece rapidinho embaixo da ilha
    if (deNex && aberto && texto && !chat.classList.contains("on")) {
      ilhaFala.textContent = texto.length > 180 ? texto.slice(0, 177) + "..." : texto;
      ilhaFala.classList.add("on");
      clearTimeout(falaTimer);
      falaTimer = setTimeout(() => ilhaFala.classList.remove("on"), Math.min(12000, 3500 + texto.length * 45));
    }
  }

  /* "puxar o celular": arrastar a alça para baixo abre o mini chat */
  function ligarPuxar(alca) {
    let y0 = null, puxou = false;
    alca.addEventListener("pointerdown", (e) => {
      y0 = e.clientY; puxou = false;
      alca.setPointerCapture(e.pointerId);
    });
    alca.addEventListener("pointermove", (e) => {
      if (y0 === null) return;
      const d = Math.max(0, Math.min(90, e.clientY - y0));
      alca.style.transform = "translateY(" + d + "px)";
      if (d > 45 && !puxou) { puxou = true; alternarChat(true); }
    });
    const soltar = () => {
      if (y0 === null) return;
      y0 = null;
      alca.style.transform = "";
    };
    alca.addEventListener("pointerup", soltar);
    alca.addEventListener("pointercancel", soltar);
    alca.addEventListener("click", () => { if (!puxou) alternarChat(true); puxou = false; });
  }

  function alternarChat(abrirChat) {
    const on = typeof abrirChat === "boolean" ? abrirChat : !chat.classList.contains("on");
    chat.classList.toggle("on", on);
    document.body.classList.toggle("nxi-celular-aberto", on);
    ilha.classList.toggle("expandida", on);
    if (on) {
      ilhaFala.classList.remove("on");
      chatLista.scrollTop = chatLista.scrollHeight;
      setTimeout(() => chatInput.focus(), 250);
    }
  }

  /* ---------------------------------------------------------
     DESCOBRIR COMO ABRIR CADA LINK
  --------------------------------------------------------- */
  function idDoYoutube(u) {
    if (/youtu\.be$/i.test(u.hostname)) return u.pathname.slice(1, 12);
    if (/youtube\.com$/i.test(u.hostname)) {
      if (u.pathname === "/watch") return u.searchParams.get("v");
      const m = u.pathname.match(/^\/(?:embed|shorts|live)\/([\w-]{11})/);
      if (m) return m[1];
    }
    return null;
  }

  function preparar(acao) {
    const bruto = acao.embed || acao.url || "";
    let u;
    try { u = new URL(bruto, location.href); } catch (_) { return { erro: true }; }
    const rotulo = acao.rotulo || u.hostname.replace(/^www\./, "");
    const host = u.hostname.replace(/^www\./, "");

    if (u.origin === location.origin || acao.interna) return { src: u.href, rotulo, fora: u.href };

    const fora = acao.url || u.href;
    const yt = idDoYoutube(u);
    if (yt) {
      return { src: "https://www.youtube.com/embed/" + yt + "?autoplay=1&rel=0", rotulo, fora };
    }
    if (/(^|\.)google\.[a-z.]+$/i.test(host)) {
      if (u.pathname.startsWith("/maps")) {
        const q = u.pathname.match(/\/maps\/search\/([^/]+)/);
        const termo = q ? decodeURIComponent(q[1]) : u.searchParams.get("q") || "";
        return { src: "https://www.google.com/maps?q=" + encodeURIComponent(termo) + "&output=embed", rotulo, fora };
      }
      if (u.pathname === "/search" || u.pathname === "/" || u.pathname === "") {
        u.searchParams.set("igu", "1"); // versão do Google que pode ficar dentro da página
        return { src: u.href, rotulo, fora };
      }
    }
    if (/wikipedia\.org$/i.test(host) && !/\.m\.wikipedia/.test(host)) {
      u.hostname = u.hostname.replace(/^(\w+)\.wikipedia/, "$1.m.wikipedia");
      return { src: u.href, rotulo, fora };
    }
    if (BLOQUEIAM.test(host)) {
      const nome = host.split(".").slice(-2, -1)[0] || host;
      return { cartao: true, rotulo, fora, nome: nome.charAt(0).toUpperCase() + nome.slice(1), busca: /youtube/.test(host) };
    }
    return { src: u.href, rotulo, fora };
  }

  /* ---------------------------------------------------------
     ABRIR / FECHAR
  --------------------------------------------------------- */
  function abrir(acao) {
    if (!acao || !(acao.url || acao.embed)) return;
    montar();
    const p = preparar(acao);
    if (p.erro) return;

    titulo.textContent = p.rotulo;
    $("#nxiFora", visor).href = p.fora;

    if (p.cartao) {
      frame.src = "about:blank";
      frame.hidden = true;
      cartao.hidden = false;
      cartao.querySelector("h2").textContent = p.nome + " não abre aqui dentro";
      cartao.querySelector("p").textContent = p.busca
        ? "O YouTube não deixa a página dele ficar dentro de outro site. Se quiser um vídeo, me peça \"Nex, toca ... no YouTube\" que eu coloco o vídeo aqui mesmo. Ou abra o site em outra aba:"
        : "Esse site bloqueia ser mostrado dentro de outra página. Se quiser, abra em outra aba:";
      const a = cartao.querySelector(".nxi-abrir");
      a.href = p.fora;
      a.querySelector("span").textContent = "Abrir " + p.nome;
    } else {
      cartao.hidden = true;
      frame.hidden = false;
      frame.src = p.src;
    }

    aberto = true;
    visor.setAttribute("aria-hidden", "false");
    document.body.classList.add("nxi-on");
    alternarChat(false);
    atualizarEstado();
    // o Nex segue ouvindo: garante que o microfone continue ligado
    setTimeout(() => { try { iniciarReconhecimento(); } catch (_) {} }, 400);
  }

  function fechar() {
    if (!aberto) return;
    aberto = false;
    document.body.classList.remove("nxi-on");
    visor.setAttribute("aria-hidden", "true");
    alternarChat(false);
    ilhaFala.classList.remove("on");
    setTimeout(() => { if (!aberto) frame.src = "about:blank"; }, 400);
  }

  /* ---------------------------------------------------------
     ATALHO DO DASHBOARD (aparece quando você está logado)
  --------------------------------------------------------- */
  const URL_DASH = "../../backend/dashboard/dashboard.php";
  let atalho = null;

  function mostrarAtalho(destacar) {
    return;   // o botão "Meu dashboard" saiu da página do Nex: é só pedir "abre meu dashboard"
    if (!atalho) {
      atalho = document.createElement("button");
      atalho.type = "button";
      atalho.id = "nxiAtalhoDash";
      atalho.className = "nxi-atalho-dash";
      atalho.title = "Abrir o seu dashboard (ou diga: \"Nex, abre meu dashboard\")";
      atalho.innerHTML = '<i class="bi bi-speedometer2"></i><span>Meu dashboard</span>';
      atalho.addEventListener("click", () => abrir({ url: URL_DASH, rotulo: "Dashboard", interna: true }));
      document.body.appendChild(atalho);
    }
    atalho.hidden = false;
    if (destacar) {
      atalho.classList.remove("destaque");
      void atalho.offsetWidth;
      atalho.classList.add("destaque");
    }
  }

  function conferirLogin(destacar) {
    return fetch("../../backend/auth/verificar_sessao.php", { credentials: "same-origin", cache: "no-store" })
      .then((r) => r.json())
      .then((d) => {
        const ok = !!(d && d.logado);
        if (ok) mostrarAtalho(destacar);
        else if (atalho) atalho.hidden = true;
        return ok;
      })
      .catch(() => false);
  }

  // A tela de login (aberta aqui dentro) terminou: volta para a tela normal do Nex
  // e mostra onde fica o dashboard, em vez de jogar a pessoa direto nele.
  function voltouDoLogin() {
    fechar();
    conferirLogin(true).then((ok) => {
      if (!ok) return;
      const msg = "Pronto, você entrou! Quando quiser ver o seu dashboard, é só me pedir.";
      try { adicionarMensagem(msg, "nex"); } catch (_) {}
      try { falarNex(msg); } catch (_) {}
    });
  }

  /* O Nex não pode parar de ouvir: se o microfone desligar sozinho
     (por exemplo enquanto uma página está aberta aqui dentro), ele religa. */
  setInterval(() => {
    try {
      if (nexAwake && !falando && !processando && !reconhecimentoAtivo && !document.hidden) iniciarReconhecimento();
    } catch (_) {}
  }, 2500);

  function iniciarExtras() {
    if (/[?&]logou=1/.test(location.search) && window.top === window.self) {
      try { history.replaceState(null, "", location.pathname); } catch (_) {}
      setTimeout(voltouDoLogin, 800);
    } else {
      conferirLogin(false);
    }
  }

  window.NexIlha = { abrir, fechar, aberto: () => aberto, voltouDoLogin, conferirLogin };

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", () => { montar(); iniciarExtras(); });
  else { montar(); iniciarExtras(); }
})();
