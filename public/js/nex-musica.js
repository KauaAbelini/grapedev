/* =====================================================
   NEX — MÚSICA
   O Nex toca só o ÁUDIO do YouTube: o player fica
   escondido e nada abre na tela. Aparece apenas um
   controle pequeno no canto (pausar, próxima, parar).

   Pedidos (tratados no nex_chat.php):
     "toca Coldplay", "coloca uma música do Matuê",
     "pausa", "continua", "próxima", "para a música",
     "aumenta o volume", "abaixa o som"

   Enquanto o Nex fala ou está ouvindo, a música abaixa
   sozinha e volta ao normal depois.
   ===================================================== */
(function () {
  "use strict";

  const VOLUME_PADRAO = 70;
  const VOLUME_FUNDO = 12;   // enquanto o Nex fala/ouve

  let player = null;
  let pronto = false;
  let apiCarregando = false;
  const filaDeEspera = [];

  let lista = [];        // [{id, titulo}]
  let indice = 0;
  let volume = VOLUME_PADRAO;
  let abaixado = false;
  let abaixadoTimer = null;
  let checarTimer = null;
  let tocando = false;

  let caixa, elTitulo, elEstado, btPlay;

  /* ---------- player escondido ---------- */
  function carregarApi(depois) {
    if (pronto) { depois(); return; }
    filaDeEspera.push(depois);
    if (apiCarregando) return;
    apiCarregando = true;

    const anterior = window.onYouTubeIframeAPIReady;
    window.onYouTubeIframeAPIReady = function () {
      if (typeof anterior === "function") { try { anterior(); } catch (_) {} }
      criarPlayer();
    };
    if (window.YT && window.YT.Player) { criarPlayer(); return; }
    const s = document.createElement("script");
    s.src = "https://www.youtube.com/iframe_api";
    s.async = true;
    document.head.appendChild(s);
  }

  function criarPlayer() {
    if (player) return;
    const lugar = document.createElement("div");
    lugar.id = "nexMusicaPlayer";
    // fora da tela (não é display:none, senão o YouTube não toca)
    lugar.style.cssText = "position:fixed;left:-9999px;top:0;width:200px;height:200px;opacity:0;pointer-events:none;";
    document.body.appendChild(lugar);

    player = new YT.Player("nexMusicaPlayer", {
      width: "200",
      height: "200",
      playerVars: { autoplay: 1, controls: 0, disablekb: 1, fs: 0, rel: 0, playsinline: 1, iv_load_policy: 3 },
      events: {
        onReady: function () {
          pronto = true;
          aplicarVolume();
          while (filaDeEspera.length) { try { filaDeEspera.shift()(); } catch (_) {} }
        },
        onStateChange: mudouEstado,
        onError: function () { proxima(true); },   // vídeo bloqueado para tocar fora do YouTube: pula
      },
    });
  }

  function mudouEstado(e) {
    const S = window.YT && YT.PlayerState;
    if (!S) return;
    if (e.data === S.PLAYING) {
      tocando = true;
      clearTimeout(checarTimer);
      mostrar("Tocando");
    } else if (e.data === S.PAUSED) {
      tocando = false;
      mostrar("Pausada");
    } else if (e.data === S.ENDED) {
      tocando = false;
      proxima(false);
    }
  }

  /* ---------- ações ---------- */
  function tocar(videos) {
    lista = (videos || []).filter((v) => v && /^[\w-]{11}$/.test(v.id));
    indice = 0;
    if (!lista.length) return;
    carregarApi(tocarAtual);
  }

  function tocarAtual() {
    if (!player || !lista[indice]) return;
    tocando = false;
    player.loadVideoById(lista[indice].id);
    aplicarVolume();
    mostrar("Carregando...");
    // navegador bloqueou o som automático? mostra o botão de tocar
    clearTimeout(checarTimer);
    checarTimer = setTimeout(function () {
      if (!tocando) mostrar("Toque no play para ouvir");
    }, 4000);
  }

  function proxima(porErro) {
    if (!lista.length) return;
    if (indice + 1 < lista.length) {
      indice++;
      tocarAtual();
    } else if (porErro) {
      mostrar("Não consegui tocar essa música aqui");
      setTimeout(esconder, 4000);
    } else {
      indice = 0;            // fim da lista: recomeça
      tocarAtual();
    }
  }

  function pausar() { if (player && pronto) player.pauseVideo(); }
  function continuar() { if (player && pronto && lista.length) { player.playVideo(); aplicarVolume(); } }
  function parar() {
    if (player && pronto) player.stopVideo();
    tocando = false;
    lista = [];
    esconder();
  }

  function aplicarVolume() {
    if (!player || !pronto || !player.setVolume) return;
    player.setVolume(abaixado ? Math.min(volume, VOLUME_FUNDO) : volume);
  }

  // abaixa enquanto o Nex fala/ouve (ms = volta sozinho depois desse tempo)
  function abaixar(ms) {
    abaixado = true;
    aplicarVolume();
    clearTimeout(abaixadoTimer);
    if (ms) abaixadoTimer = setTimeout(restaurar, ms);
  }
  function restaurar() {
    clearTimeout(abaixadoTimer);
    abaixado = false;
    aplicarVolume();
  }

  function executar(acao) {
    if (!acao) return;
    if (acao.tipo === "musica") {
      tocar(acao.videos);
      return;
    }
    if (acao.tipo !== "musica_controle") return;
    switch (acao.comando) {
      case "pausar": pausar(); break;
      case "continuar": continuar(); break;
      case "parar": parar(); break;
      case "proxima": proxima(false); break;
      case "mais_alto": volume = Math.min(100, volume + 15); aplicarVolume(); break;
      case "mais_baixo": volume = Math.max(5, volume - 15); aplicarVolume(); break;
    }
  }

  /* ---------- controle pequeno no canto ---------- */
  function montarCaixa() {
    if (caixa) return;
    const css = document.createElement("style");
    css.textContent = `
      .nex-musica{position:fixed;left:18px;bottom:18px;z-index:9500;display:flex;align-items:center;gap:10px;
        max-width:min(380px,calc(100vw - 36px));padding:8px 10px 8px 14px;border-radius:14px;
        background:rgba(18,8,40,.82);border:1px solid rgba(168,85,247,.45);color:#f5f0ff;
        backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);box-shadow:0 10px 30px rgba(0,0,0,.35),0 0 22px rgba(168,85,247,.25);
        font:600 12px "Nunito",sans-serif;opacity:0;transform:translateY(12px);pointer-events:none;transition:.25s ease}
      .nex-musica.on{opacity:1;transform:none;pointer-events:auto}
      .nex-musica .nm-ic{font-size:18px;color:#c084fc}
      .nex-musica .nm-txt{display:flex;flex-direction:column;min-width:0;flex:1}
      .nex-musica .nm-titulo{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .nex-musica .nm-estado{color:#b0a6cc;font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase}
      .nex-musica button{width:32px;height:32px;flex:0 0 32px;border:0;border-radius:9px;background:rgba(168,85,247,.16);color:#fff;font-size:15px;cursor:pointer}
      .nex-musica button:hover{background:rgba(168,85,247,.4)}
      body.light .nex-musica{background:rgba(255,255,255,.92);color:#1a0f33}
      body.light .nex-musica button{color:#6d28d9}`;
    document.head.appendChild(css);

    caixa = document.createElement("div");
    caixa.className = "nex-musica";
    caixa.setAttribute("role", "region");
    caixa.setAttribute("aria-label", "Música tocando");
    caixa.innerHTML = `
      <i class="bi bi-music-note-beamed nm-ic" aria-hidden="true"></i>
      <div class="nm-txt"><span class="nm-titulo"></span><span class="nm-estado"></span></div>
      <button type="button" data-a="play" aria-label="Pausar ou tocar"><i class="bi bi-pause-fill"></i></button>
      <button type="button" data-a="prox" aria-label="Próxima"><i class="bi bi-skip-forward-fill"></i></button>
      <button type="button" data-a="parar" aria-label="Parar"><i class="bi bi-x-lg"></i></button>`;
    document.body.appendChild(caixa);
    elTitulo = caixa.querySelector(".nm-titulo");
    elEstado = caixa.querySelector(".nm-estado");
    btPlay = caixa.querySelector('[data-a="play"]');

    caixa.addEventListener("click", function (e) {
      const b = e.target.closest("button");
      if (!b) return;
      if (b.dataset.a === "play") { tocando ? pausar() : continuar(); }
      if (b.dataset.a === "prox") proxima(false);
      if (b.dataset.a === "parar") parar();
    });
  }

  function mostrar(estado) {
    montarCaixa();
    const atual = lista[indice];
    elTitulo.textContent = atual ? (atual.titulo || "Música") : "Música";
    elEstado.textContent = estado || "";
    btPlay.innerHTML = tocando ? '<i class="bi bi-pause-fill"></i>' : '<i class="bi bi-play-fill"></i>';
    caixa.classList.add("on");
  }
  function esconder() { if (caixa) caixa.classList.remove("on"); }

  window.NexMusica = {
    executar,
    tocar,
    pausar,
    continuar,
    parar,
    proxima: () => proxima(false),
    abaixar,
    restaurar,
    get tocando() { return tocando; },
  };
})();
