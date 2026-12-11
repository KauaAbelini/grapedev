/* =====================================================
   GRAPEDEV — TUTORIAL INTERATIVO (tour guiado)

   - Na 1ª visita (ou com ?tour=1) pergunta se a pessoa quer o tour.
   - Destaca cada parte da tela com um balão explicando.
   - Botão "?" fixo no canto para refazer quando quiser.
   - Teclado: → / Enter avança, ← volta, Esc sai.

   Uso:
     <script src="../js/grapedev-tour.js"></script>
     <script>GrapeTour.iniciar({ id: "home", passos: [...] });</script>

   Cada passo: { alvo: "#seletor" | null, titulo, texto, icone }
   Se o alvo não existir na página, o passo vira um balão central.
   ===================================================== */
(function () {
  "use strict";

  const CSS = `
  .gt-veu{position:fixed;inset:0;z-index:9990;pointer-events:auto}
  .gt-furo{position:fixed;z-index:9991;border-radius:16px;box-shadow:0 0 0 9999px rgba(4,1,12,.72),0 0 0 2px #c084fc,0 0 30px 6px rgba(168,85,247,.55);transition:all .45s cubic-bezier(.2,.8,.2,1);pointer-events:none}
  .gt-furo.sem{width:0!important;height:0!important;left:50%!important;top:50%!important;box-shadow:0 0 0 9999px rgba(4,1,12,.78)}
  .gt-balao{position:fixed;z-index:9992;width:min(370px,calc(100vw - 28px));padding:20px 20px 16px;border-radius:20px;background:rgba(20,9,44,.96);border:1px solid rgba(192,132,252,.5);box-shadow:0 24px 60px -14px rgba(124,58,237,.75);color:#f5f0ff;font-family:Nunito,system-ui,sans-serif;transition:left .45s cubic-bezier(.2,.8,.2,1),top .45s cubic-bezier(.2,.8,.2,1),opacity .25s;backdrop-filter:blur(14px)}
  .gt-cab{display:flex;align-items:center;gap:12px;margin-bottom:8px}
  .gt-ic{flex:0 0 auto;width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:linear-gradient(135deg,#7c3aed,#d946ef);font-size:19px;box-shadow:0 0 18px rgba(168,85,247,.6)}
  .gt-tit{font:800 16px Nunito,sans-serif}
  .gt-num{display:block;margin-top:2px;color:#c4b5fd;font:600 11px "JetBrains Mono",monospace;letter-spacing:.08em}
  .gt-txt{color:#d9d0ee;font-size:14.5px;line-height:1.65}
  .gt-pontos{display:flex;gap:5px;margin:14px 0 12px}
  .gt-pontos i{flex:1;height:4px;border-radius:3px;background:rgba(255,255,255,.12)}
  .gt-pontos i.on{background:linear-gradient(90deg,#a855f7,#d946ef)}
  .gt-acoes{display:flex;align-items:center;gap:8px}
  .gt-acoes .gt-esp{flex:1}
  .gt-b{height:38px;padding:0 15px;border-radius:11px;border:1px solid rgba(192,132,252,.4);background:rgba(168,85,247,.12);color:#efe4ff;font:800 13px Nunito,sans-serif;cursor:pointer}
  .gt-b:hover{background:rgba(168,85,247,.28)}
  .gt-b.pri{border:0;background:linear-gradient(120deg,#7c3aed,#a855f7 60%,#d946ef);color:#fff;box-shadow:0 8px 22px -8px rgba(168,85,247,.9)}
  .gt-b.link{border:0;background:none;color:#b8a9d9;padding:0 6px}
  .gt-b.link:hover{color:#fff;text-decoration:underline}
  .gt-nex{position:absolute;right:-18px;top:-62px;width:70px;filter:drop-shadow(0 0 14px rgba(168,85,247,.7));pointer-events:none}
  .gt-ajuda{position:fixed;left:20px;bottom:20px;z-index:9000;width:50px;height:50px;border-radius:50%;border:1px solid rgba(192,132,252,.55);background:rgba(20,9,44,.85);color:#f3e8ff;font:900 20px Nunito,sans-serif;cursor:pointer;box-shadow:0 0 22px rgba(168,85,247,.45);backdrop-filter:blur(8px);transition:transform .2s}
  .gt-ajuda:hover{transform:scale(1.08)}
  .gt-ajuda span{position:absolute;left:58px;top:50%;transform:translateY(-50%);white-space:nowrap;padding:6px 10px;border-radius:9px;background:rgba(20,9,44,.95);border:1px solid rgba(192,132,252,.4);font:700 12px Nunito,sans-serif;opacity:0;pointer-events:none;transition:opacity .2s}
  .gt-ajuda:hover span{opacity:1}
  .gt-convite{position:fixed;z-index:9992;left:50%;top:50%;transform:translate(-50%,-50%);width:min(440px,calc(100vw - 28px));padding:28px 26px 22px;border-radius:24px;text-align:center;background:rgba(20,9,44,.97);border:1px solid rgba(192,132,252,.5);box-shadow:0 30px 80px -20px rgba(124,58,237,.85);color:#f5f0ff;font-family:Nunito,system-ui,sans-serif;animation:gtEntra .5s cubic-bezier(.2,.8,.2,1)}
  .gt-convite img{height:130px;margin-top:-90px;filter:drop-shadow(0 0 24px rgba(168,85,247,.8))}
  .gt-convite h3{margin:6px 0 8px;font:400 34px/1 "Bebas Neue",Nunito,sans-serif;letter-spacing:.04em}
  .gt-convite p{color:#d0c6e8;font-size:15px;line-height:1.6;margin-bottom:18px}
  .gt-convite .gt-acoes{justify-content:center;flex-wrap:wrap}
  .gt-convite .gt-b{height:46px;padding:0 22px}
  @keyframes gtEntra{from{opacity:0;transform:translate(-50%,-44%) scale(.96)}}
  body.light .gt-balao,body.light .gt-convite{background:rgba(255,255,255,.98);color:#1a0f33}
  body.light .gt-txt,body.light .gt-convite p{color:#4a3f66}
  @media (prefers-reduced-motion:reduce){.gt-furo,.gt-balao{transition:none}}
  `;

  let cfg = null, passos = [], i = 0, els = {}, ativo = false, ultimoAlvo = null;
  const CHAVE = (id) => "grapedev-tour-" + id;

  function estilo() {
    if (document.getElementById("gtCss")) return;
    const s = document.createElement("style");
    s.id = "gtCss";
    s.textContent = CSS;
    document.head.appendChild(s);
  }

  function caminhoNex() {
    return cfg.nexImg || "../../storage/expressoes/Nex.png";
  }

  function visivel(el) {
    if (!el) return false;
    const r = el.getBoundingClientRect();
    const st = getComputedStyle(el);
    return r.width > 0 && r.height > 0 && st.visibility !== "hidden" && st.display !== "none";
  }

  function acharAlvo(sel) {
    if (!sel) return null;
    const lista = sel.split("|").map((s) => s.trim());
    for (const s of lista) {
      const el = document.querySelector(s);
      if (visivel(el)) return el;
    }
    return null;
  }

  function montar() {
    els.veu = document.createElement("div");
    els.veu.className = "gt-veu";
    els.furo = document.createElement("div");
    els.furo.className = "gt-furo sem";
    els.balao = document.createElement("div");
    els.balao.className = "gt-balao";
    els.balao.setAttribute("role", "dialog");
    els.balao.setAttribute("aria-live", "polite");
    document.body.append(els.veu, els.furo, els.balao);
    els.veu.addEventListener("click", (e) => e.stopPropagation());
    document.addEventListener("keydown", teclas, true);
    window.addEventListener("resize", posicionar);
    window.addEventListener("scroll", posicionar, { passive: true });
  }

  function desmontar() {
    ["veu", "furo", "balao"].forEach((k) => els[k] && els[k].remove());
    els = {};
    document.removeEventListener("keydown", teclas, true);
    window.removeEventListener("resize", posicionar);
    window.removeEventListener("scroll", posicionar);
  }

  function teclas(e) {
    if (!ativo) return;
    if (e.key === "Escape") { e.preventDefault(); terminar(false); }
    else if (e.key === "ArrowRight" || e.key === "Enter") { e.preventDefault(); proximo(); }
    else if (e.key === "ArrowLeft") { e.preventDefault(); anterior(); }
  }

  function mostrar(n) {
    i = Math.max(0, Math.min(passos.length - 1, n));
    const p = passos[i];
    const alvo = acharAlvo(p.alvo);
    ultimoAlvo = alvo;
    if (alvo) {
      const r = alvo.getBoundingClientRect();
      if (r.top < 90 || r.bottom > window.innerHeight - 40) {
        alvo.scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth", block: "center" });
      }
    }
    const ultimo = i === passos.length - 1;
    els.balao.innerHTML = `
      ${i === 0 ? `<img class="gt-nex" src="${caminhoNex()}" alt="">` : ""}
      <div class="gt-cab">
        <div><div class="gt-tit"></div><span class="gt-num">PASSO ${i + 1} DE ${passos.length}</span></div></div>
      <div class="gt-txt"></div>
      <div class="gt-pontos">${passos.map((_, k) => `<i class="${k <= i ? "on" : ""}"></i>`).join("")}</div>
      <div class="gt-acoes">
        <button type="button" class="gt-b link" data-gt="sair">Pular tour</button>
        <span class="gt-esp"></span>
        ${i > 0 ? `<button type="button" class="gt-b" data-gt="voltar">Voltar</button>` : ""}
        <button type="button" class="gt-b pri" data-gt="ok">${ultimo ? "Concluir" : "Próximo →"}</button>
      </div>`;
    els.balao.querySelector(".gt-tit").textContent = p.titulo;
    els.balao.querySelector(".gt-txt").textContent = p.texto;
    els.balao.querySelector('[data-gt="ok"]').addEventListener("click", proximo);
    const v = els.balao.querySelector('[data-gt="voltar"]');
    if (v) v.addEventListener("click", anterior);
    els.balao.querySelector('[data-gt="sair"]').addEventListener("click", () => terminar(false));
    els.balao.querySelector('[data-gt="ok"]').focus({ preventScroll: true });
    posicionar();
    setTimeout(posicionar, 450);
  }

  function posicionar() {
    if (!ativo || !els.balao) return;
    const alvo = ultimoAlvo;
    const b = els.balao.getBoundingClientRect();
    const vw = window.innerWidth, vh = window.innerHeight, m = 14;
    if (!alvo) {
      els.furo.classList.add("sem");
      els.balao.style.left = (vw - b.width) / 2 + "px";
      els.balao.style.top = (vh - b.height) / 2 + "px";
      return;
    }
    const r = alvo.getBoundingClientRect();
    const pad = 8;
    els.furo.classList.remove("sem");
    Object.assign(els.furo.style, {
      left: r.left - pad + "px", top: r.top - pad + "px",
      width: r.width + pad * 2 + "px", height: r.height + pad * 2 + "px",
    });
    // balão abaixo; se não couber, acima; se não, ao lado
    let top = r.bottom + pad + m;
    if (top + b.height > vh - m) top = r.top - pad - m - b.height;
    if (top < m) top = Math.min(vh - b.height - m, Math.max(m, r.top + r.height / 2 - b.height / 2));
    let left = r.left + r.width / 2 - b.width / 2;
    left = Math.max(m, Math.min(vw - b.width - m, left));
    els.balao.style.left = left + "px";
    els.balao.style.top = top + "px";
  }

  function proximo() {
    if (i >= passos.length - 1) return terminar(true);
    mostrar(i + 1);
  }
  function anterior() { if (i > 0) mostrar(i - 1); }

  function comecar() {
    if (ativo) return;
    fecharConvite();
    ativo = true;
    montar();
    mostrar(0);
  }

  function terminar(concluiu) {
    ativo = false;
    desmontar();
    try { localStorage.setItem(CHAVE(cfg.id), concluiu ? "feito" : "pulado"); } catch (_) {}
    if (concluiu && cfg.aoConcluir) cfg.aoConcluir();
    const b = document.getElementById("gtAjuda");
    if (b) b.focus({ preventScroll: true });
  }

  /* ---------- convite inicial ---------- */
  function convidar() {
    const veu = document.createElement("div");
    veu.className = "gt-veu";
    veu.id = "gtVeuConvite";
    veu.style.background = "rgba(4,1,12,.72)";
    veu.style.backdropFilter = "blur(3px)";
    const c = document.createElement("div");
    c.className = "gt-convite";
    c.id = "gtConvite";
    c.setAttribute("role", "dialog");
    c.setAttribute("aria-modal", "true");
    c.innerHTML = `
      <img src="${caminhoNex()}" alt="Nex">
      <h3>${cfg.conviteTitulo || "QUER UM TOUR RÁPIDO?"}</h3>
      <p>${cfg.conviteTexto || "Eu te mostro as partes principais em menos de um minuto. Dá para rever quando quiser no botão “?”."}</p>
      <div class="gt-acoes">
        <button type="button" class="gt-b pri" data-gt="sim">Começar tour</button>
        <button type="button" class="gt-b" data-gt="nao">Agora não</button>
      </div>`;
    document.body.append(veu, c);
    c.querySelector('[data-gt="sim"]').addEventListener("click", comecar);
    c.querySelector('[data-gt="nao"]').addEventListener("click", () => {
      fecharConvite();
      try { localStorage.setItem(CHAVE(cfg.id), "pulado"); } catch (_) {}
    });
    c.querySelector('[data-gt="sim"]').focus();
    const esc = (e) => { if (e.key === "Escape") { document.removeEventListener("keydown", esc); c.querySelector('[data-gt="nao"]').click(); } };
    document.addEventListener("keydown", esc);
  }
  function fecharConvite() {
    ["gtConvite", "gtVeuConvite"].forEach((id) => { const e = document.getElementById(id); if (e) e.remove(); });
  }

  function botaoAjuda() {
    if (document.getElementById("gtAjuda")) return;
    const b = document.createElement("button");
    b.type = "button";
    b.id = "gtAjuda";
    b.className = "gt-ajuda";
    b.setAttribute("aria-label", "Ver o tutorial do site");
    b.innerHTML = "?<span>Ver o tutorial</span>";
    b.addEventListener("click", comecar);
    document.body.appendChild(b);
  }

  window.GrapeTour = {
    iniciar(opcoes) {
      cfg = opcoes;
      passos = opcoes.passos || [];
      estilo();
      if (opcoes.botaoAjuda !== false) botaoAjuda();
      const q = new URLSearchParams(location.search).get("tour");
      let visto = null;
      try { visto = localStorage.getItem(CHAVE(cfg.id)); } catch (_) {}
      const abrir = () => {
        if (q === "1") comecar();
        else if (q !== "0" && !visto && opcoes.perguntarNaPrimeiraVisita === true) convidar();   // o tour só abre quando a pessoa escolhe na entrada do site (?tour=1) ou clica no "?"
      };
      if (document.readyState === "complete") setTimeout(abrir, 600);
      else window.addEventListener("load", () => setTimeout(abrir, 600));
      if (q !== null) {
        // limpa ?tour= da barra de endereço
        const u = new URL(location.href);
        u.searchParams.delete("tour");
        history.replaceState(null, "", u.pathname + u.search + u.hash);
      }
    },
    comecar: () => comecar(),
  };
})();
