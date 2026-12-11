/* =====================================================
   GRAPEDEV — TROCA DE TEMA ANIMADA (escuro <-> claro)
   O novo tema "nasce" num círculo que sai da uva e cobre
   a tela, e a uva dá um giro. Funciona em todas as páginas
   (assume o clique do botão #themeButton).
   Navegadores sem suporte: as cores mudam com um fade suave.
   ===================================================== */
(function () {
  "use strict";
  const CHAVE = "grapedev-theme";

  // estilos da animação
  const css = document.createElement("style");
  css.textContent = `
    ::view-transition-old(root), ::view-transition-new(root) { animation: none; mix-blend-mode: normal; }
    ::view-transition-old(root) { z-index: 1; }
    ::view-transition-new(root) { z-index: 2; }
    #themeButton.tema-gira img, #themeButton.tema-gira { animation: temaGira 0.75s cubic-bezier(0.6, 0, 0.2, 1); }
    @keyframes temaGira { 50% { transform: rotate(200deg) scale(1.25); } 100% { transform: rotate(360deg) scale(1); } }
    .tema-onda { position: fixed; z-index: 2147483000; pointer-events: none; border-radius: 50%;
      transform: translate(-50%, -50%) scale(0); transition: transform 0.7s cubic-bezier(0.7, 0, 0.2, 1), opacity 0.35s ease 0.55s; }
  `;
  document.head.appendChild(css);

  function salvar(claro) {
    try { localStorage.setItem(CHAVE, claro ? "light" : "dark"); } catch (_) {}
  }

  function trocar(botao) {
    const body = document.body;
    const claro = !body.classList.contains("light");
    const r = botao.getBoundingClientRect();
    const x = r.left + r.width / 2;
    const y = r.top + r.height / 2;
    const raio = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

    botao.classList.remove("tema-gira");
    void botao.offsetWidth;
    botao.classList.add("tema-gira");

    const aplicar = () => { body.classList.toggle("light", claro); salvar(claro); };

    // 1) navegadores modernos: o tema novo aparece num círculo saindo da uva
    if (document.startViewTransition) {
      const t = document.startViewTransition(aplicar);
      t.ready.then(() => {
        document.documentElement.animate(
          { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${raio}px at ${x}px ${y}px)`] },
          { duration: 750, easing: "cubic-bezier(0.7, 0, 0.2, 1)", pseudoElement: "::view-transition-new(root)" }
        );
      }).catch(() => {});
      return;
    }

    // 2) plano B: onda de cor saindo da uva + cores mudando suavemente
    const onda = document.createElement("div");
    onda.className = "tema-onda";
    onda.style.left = x + "px";
    onda.style.top = y + "px";
    onda.style.width = onda.style.height = raio * 2 + "px";
    onda.style.background = claro ? "rgba(246, 242, 255, 0.85)" : "rgba(5, 3, 14, 0.85)";
    document.body.appendChild(onda);
    requestAnimationFrame(() => { onda.style.transform = "translate(-50%, -50%) scale(1)"; });
    setTimeout(() => {
      body.classList.add("tema-trocando");
      aplicar();
      onda.style.opacity = "0";
    }, 380);
    setTimeout(() => { onda.remove(); body.classList.remove("tema-trocando"); }, 1100);
  }

  // assume o clique antes dos scripts antigos da página (fase de captura)
  document.addEventListener("click", (e) => {
    const botao = e.target.closest && e.target.closest("#themeButton");
    if (!botao) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    trocar(botao);
  }, true);
})();
