/* =====================================================
   GRAPEDEV UI — comportamento compartilhado
   tema, menu mobile, pesquisa, cabeçalho, luz do mouse,
   inclinação 3D, animações de entrada e contadores
   ===================================================== */
(function () {
  "use strict";

  const body = document.body;
  const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const ponteiroFino = window.matchMedia("(pointer: fine)").matches;
  window.GrapeUI = { reduzirMovimento: reduzirMovimento };

  /* ---------- tema ---------- */
  try {
    if (localStorage.getItem("grapedev-theme") === "light") body.classList.add("light");
  } catch (_) {}
  const themeButton = document.getElementById("themeButton");
  if (themeButton) {
    themeButton.addEventListener("click", () => {
      body.classList.toggle("light");
      try {
        localStorage.setItem("grapedev-theme", body.classList.contains("light") ? "light" : "dark");
      } catch (_) {}
    });
  }

  /* ---------- menu mobile ---------- */
  const header = document.getElementById("header");
  const mobileMenu = document.getElementById("mobileMenu");
  if (header && mobileMenu) {
    mobileMenu.addEventListener("click", () => {
      const aberto = header.classList.toggle("mobile-open");
      mobileMenu.classList.toggle("open", aberto);
      const icon = mobileMenu.querySelector("i");
      if (icon) {
        icon.classList.toggle("bi-list", !aberto);
        icon.classList.toggle("bi-x-lg", aberto);
      }
    });
  }

  /* ---------- pesquisa ---------- */
  (function () {
    const botao = document.getElementById("searchButton");
    const overlay = document.getElementById("searchOverlay");
    const campo = document.getElementById("searchInput");
    const fecharBotao = document.getElementById("closeSearch");
    const resultados = document.getElementById("searchResults");
    if (!botao || !overlay || !campo || !fecharBotao || !resultados) return;

    const paginas = [
      ["Início", "Conheça a GrapeDev e nossas soluções digitais.", "home.php"],
      ["AquaFlow", "Sistema inteligente de monitoramento e controle de água.", "aquaflow.html"],
      ["Produtos AquaFlow", "Conheça os produtos e soluções do AquaFlow.", "produtosaquaflow.html"],
      ["AquaFlow City 3D", "Explore a cidade 3D do AquaFlow.", "cidade_3d.html"],
      ["Catálogo", "Catálogo de produtos da GrapeDev.", "catalogo.html"],
      ["Bem-Estar Academy", "Conheça o projeto Bem-Estar.", "bemestar.html"],
      ["Produtos Bem-Estar", "Planos e produtos do Bem-Estar.", "produtosbemestar.html"],
      ["PetControl", "Conheça o projeto PetControl.", "petcontrol.html"],
      ["Produtos PetControl", "Planos e produtos do PetControl.", "produtospetcontrol.html"],
      ["Sobre nós", "Conheça a equipe e a história da GrapeDev.", "sobre_nos.html"],
      ["Cartão de Visita", "Conheça o cartão digital da GrapeDev.", "cartao.html"],
      ["Contato", "Entre em contato com a equipe GrapeDev.", "contato.html"],
      ["Dashboard", "Acesse o painel do AquaFlow.", "../../backend/dashboard/dashboard.php"],
      ["Nex", "Conheça o Nex, o assistente virtual da GrapeDev.", "nex.html"],
    ];

    function mostrarResultados() {
      const termo = campo.value.trim().toLowerCase();
      resultados.innerHTML = "";
      if (!termo) {
        resultados.innerHTML = '<div class="search-empty">Digite algo para pesquisar no site.</div>';
        return;
      }
      const encontrados = paginas.filter((p) => p[0].toLowerCase().includes(termo) || p[1].toLowerCase().includes(termo));
      if (!encontrados.length) {
        const vazio = document.createElement("div");
        vazio.className = "search-empty";
        vazio.textContent = 'Nenhum resultado encontrado para "' + campo.value + '".';
        resultados.appendChild(vazio);
        return;
      }
      encontrados.forEach((pagina) => {
        const link = document.createElement("a");
        link.className = "search-result";
        link.href = pagina[2];
        const titulo = document.createElement("strong");
        titulo.textContent = pagina[0];
        const descricao = document.createElement("span");
        descricao.textContent = pagina[1];
        link.append(titulo, descricao);
        resultados.appendChild(link);
      });
    }
    function abrir() {
      overlay.classList.add("active");
      body.style.overflow = "hidden";
      campo.value = "";
      mostrarResultados();
      setTimeout(() => campo.focus(), 100);
    }
    function fechar() {
      overlay.classList.remove("active");
      body.style.overflow = "";
      campo.value = "";
      resultados.innerHTML = "";
    }
    botao.addEventListener("click", abrir);
    fecharBotao.addEventListener("click", fechar);
    campo.addEventListener("input", mostrarResultados);
    overlay.addEventListener("click", (e) => { if (e.target === overlay) fechar(); });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape" && overlay.classList.contains("active")) fechar(); });
  })();

  /* ---------- elementos globais ---------- */
  if (!document.getElementById("scrollProgress")) {
    const barra = document.createElement("div");
    barra.className = "scroll-progress";
    barra.id = "scrollProgress";
    body.prepend(barra);
  }
  if (!document.getElementById("cursorGlow")) {
    const glow = document.createElement("div");
    glow.className = "cursor-glow";
    glow.id = "cursorGlow";
    glow.setAttribute("aria-hidden", "true");
    body.prepend(glow);
  }

  /* ---------- cabeçalho de vidro + progresso ---------- */
  const barra = document.getElementById("scrollProgress");
  function aoRolar() {
    if (header) header.classList.toggle("scrolled", window.scrollY > 30);
    const total = document.documentElement.scrollHeight - window.innerHeight;
    barra.style.transform = "scaleX(" + (total > 0 ? window.scrollY / total : 0) + ")";
  }
  window.addEventListener("scroll", aoRolar, { passive: true });
  aoRolar();

  /* ---------- luz que segue o mouse ---------- */
  const glow = document.getElementById("cursorGlow");
  let px = -9999, py = -9999, agendado = false;
  function atualizarLuz() {
    agendado = false;
    glow.style.transform = "translate(" + px + "px," + py + "px)";
    document.querySelectorAll("[data-spot]").forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.bottom < -300 || r.top > window.innerHeight + 300) return;
      el.style.setProperty("--mx", px - r.left + "px");
      el.style.setProperty("--my", py - r.top + "px");
    });
  }
  function agendar() {
    if (!agendado) { agendado = true; requestAnimationFrame(atualizarLuz); }
  }
  if (ponteiroFino) {
    document.addEventListener("pointermove", (e) => {
      px = e.clientX;
      py = e.clientY;
      body.classList.add("cursor-active");
      agendar();
    });
    window.addEventListener("scroll", agendar, { passive: true });
    document.addEventListener("mouseleave", () => body.classList.remove("cursor-active"));
  }

  /* ---------- inclinação 3D ---------- */
  if (ponteiroFino && !reduzirMovimento) {
    document.addEventListener("mousemove", (e) => {
      const card = e.target.closest && e.target.closest(".tilt");
      document.querySelectorAll(".tilt.tilting").forEach((c) => {
        if (c !== card) { c.classList.remove("tilting"); c.style.transform = ""; }
      });
      if (!card) return;
      const r = card.getBoundingClientRect();
      const rx = ((e.clientY - r.top) / r.height - 0.5) * -8;
      const ry = ((e.clientX - r.left) / r.width - 0.5) * 8;
      card.classList.add("tilting");
      card.style.transform = "perspective(1000px) rotateX(" + rx + "deg) rotateY(" + ry + "deg) translateY(-6px)";
    });
  }

  /* ---------- contadores ---------- */
  function animarContador(el) {
    const alvo = Number(el.dataset.count) || 0;
    const sufixo = el.dataset.suffix || "";
    if (reduzirMovimento) { el.textContent = alvo + sufixo; return; }
    const inicio = performance.now();
    (function passo(agora) {
      const t = Math.min(1, (agora - inicio) / 1600);
      el.textContent = Math.round(alvo * (1 - Math.pow(1 - t, 3))) + sufixo;
      if (t < 1) requestAnimationFrame(passo);
    })(inicio);
  }

  /* ---------- revelar ao rolar ---------- */
  const revelar = document.querySelectorAll("[data-reveal]");
  if ("IntersectionObserver" in window && !reduzirMovimento) {
    const obs = new IntersectionObserver((entradas) => {
      entradas.forEach((ent) => {
        if (!ent.isIntersecting) return;
        ent.target.classList.add("visible");
        obs.unobserve(ent.target);
        setTimeout(() => { ent.target.style.transitionDelay = ""; }, 1200);
        ent.target.querySelectorAll("[data-count]").forEach(animarContador);
        if (ent.target.matches("[data-count]")) animarContador(ent.target);
      });
    }, { threshold: 0.12 });
    revelar.forEach((el) => {
      const irmaos = Array.from(el.parentElement.querySelectorAll(":scope > [data-reveal]"));
      el.classList.add("reveal");
      el.style.transitionDelay = Math.min(6, Math.max(0, irmaos.indexOf(el))) * 0.1 + "s";
      obs.observe(el);
    });
  } else {
    document.querySelectorAll("[data-count]").forEach(animarContador);
  }

  /* ---------- imagens que faltam: some com elegância ---------- */
  document.querySelectorAll("img[data-optional]").forEach((img) => {
    const marcar = () => img.classList.add("img-missing");
    if (img.complete && img.naturalWidth === 0) marcar();
    else img.addEventListener("error", marcar);
  });
})();
