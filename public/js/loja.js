/* =====================================================
   LOJA GRAPEDEV — produtos, carrinho e compra
   - Cada produto ganha dois botões:
       "Comprar"  -> vai direto para o pagamento só com ele
                     (o carrinho continua guardado)
       [+ carrinho] -> guarda no carrinho para comprar depois
   - Ícone do carrinho no topo + gaveta lateral.
   - O carrinho fica no navegador (localStorage); preços e
     total sempre vêm do servidor (backend/loja/api.php).
   ===================================================== */
(function () {
  "use strict";

  const RAIZ = "/grapedev";
  const API = RAIZ + "/backend/loja/api.php";
  const CHECKOUT = RAIZ + "/backend/loja/checkout.php";
  /* O carrinho é de cada CONTA: fica guardado com o id do usuário.
     Sem login, o carrinho aparece vazio e o botão leva para o login.
     (Antes era um carrinho só para o navegador inteiro, por isso
     aparecia item no carrinho mesmo sem estar logado.) */
  let CHAVE = null;          // "grapedev-carrinho-u<ID>" depois que a API responde
  let usuarioId = 0;
  try { localStorage.removeItem("grapedev-carrinho"); } catch (_) {} // carrinho antigo, compartilhado
  let produtos = [];
  const porSku = {};
  let regras = { frete_gratis_acima: 30000, max_parcelas: 6 };

  const SVG_CARRINHO = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2.2l2.1 10.2a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L20.6 8H6.1"/><circle cx="10" cy="19.5" r="1.4" fill="currentColor"/><circle cx="17" cy="19.5" r="1.4" fill="currentColor"/><path d="M11.5 10.8h5M14 8.3v5" opacity=".9"/></svg>';

  const carrinho = {
    ler() { if (!CHAVE) return []; try { return (JSON.parse(localStorage.getItem(CHAVE)) || []).filter((x) => x && x.sku && x.qtd > 0); } catch (_) { return []; } },
    salvar(l) { if (CHAVE) { try { localStorage.setItem(CHAVE, JSON.stringify(l)); } catch (_) {} } window.dispatchEvent(new Event("carrinho")); },
    add(sku, qtd = 1) {
      if (!CHAVE) return irParaLogin();
      const l = this.ler();
      const it = l.find((x) => x.sku === sku);
      if (it) it.qtd = Math.min(20, it.qtd + qtd); else l.push({ sku, qtd });
      this.salvar(l);
    },
    mudar(sku, qtd) {
      let l = this.ler();
      if (qtd <= 0) l = l.filter((x) => x.sku !== sku);
      else { const it = l.find((x) => x.sku === sku); if (it) it.qtd = Math.min(20, qtd); }
      this.salvar(l);
    },
    limpar() { this.salvar([]); },
    total() { return this.ler().reduce((a, x) => a + x.qtd, 0); },
  };
  window.GrapeCarrinho = carrinho;

  const reais = (c) => (c / 100).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
  const esc = (t) => { const d = document.createElement("div"); d.textContent = t == null ? "" : String(t); return d.innerHTML; };
  const norm = (t) => String(t || "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().trim();

  async function api(corpo) {
    const r = await fetch(API + (corpo ? "" : "?acao=catalogo"), corpo
      ? { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json" }, body: JSON.stringify(corpo) }
      : { credentials: "same-origin" });
    return r.json();
  }

  function irParaLogin() {
    location.href = RAIZ + "/backend/auth/login.php?redirect=" + encodeURIComponent(location.pathname + location.search);
  }

  /** Compra direta: vai para o pagamento só com este produto. */
  function comprarAgora(sku, qtd = 1) {
    location.href = CHECKOUT + "?comprar=" + encodeURIComponent(sku) + (qtd > 1 ? "&qtd=" + qtd : "");
  }

  /* ---------- interface ---------- */
  function montarUI() {
    const acoes = document.querySelector(".header-actions");
    const antigo = document.getElementById("lojaIcone");
    if (antigo) antigo.remove();
    if (acoes) {
      const b = document.createElement("button");
      b.type = "button";
      b.id = "lojaIcone";
      b.className = "loja-icone";
      b.setAttribute("aria-label", "Abrir carrinho");
      b.title = "Carrinho";
      b.innerHTML = SVG_CARRINHO + '<span class="lj-rotulo">Carrinho</span><span class="loja-badge" hidden>0</span>';
      b.addEventListener("click", abrir);
      acoes.insertBefore(b, acoes.firstChild);
    }
    if (document.getElementById("lojaGaveta")) return;
    const g = document.createElement("aside");
    g.id = "lojaGaveta";
    g.className = "loja-gaveta";
    g.setAttribute("aria-hidden", "true");
    g.innerHTML = `
      <div class="loja-fundo" data-fechar></div>
      <div class="loja-painel" role="dialog" aria-modal="true" aria-label="Carrinho de compras">
        <div class="lj-topo">
          <div class="lj-topo-icone">${SVG_CARRINHO}</div>
          <div class="lj-topo-txt"><strong>Seu carrinho</strong><span id="lojaQtdTxt">0 itens</span></div>
          <button type="button" class="loja-x" data-fechar aria-label="Fechar carrinho"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="lojaFrete"></div>
        <div class="loja-itens" id="lojaItens"></div>
        <div class="lj-rodape" id="lojaRodape"></div>
      </div>`;
    document.body.appendChild(g);
    g.addEventListener("click", (e) => {
      if (e.target.closest("[data-fechar]")) return fechar();
      const b = e.target.closest("[data-q]");
      if (b) {
        const sku = b.dataset.sku;
        const atual = carrinho.ler().find((x) => x.sku === sku);
        carrinho.mudar(sku, (atual ? atual.qtd : 0) + Number(b.dataset.q));
        return;
      }
      const r = e.target.closest("[data-remover]");
      if (r) carrinho.mudar(r.dataset.remover, 0);
    });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") fechar(); });
  }

  function abrir() {
    const g = document.getElementById("lojaGaveta");
    if (!g) return;
    g.classList.add("aberta");
    g.setAttribute("aria-hidden", "false");
    renderGaveta();
    setTimeout(() => g.querySelector(".loja-x")?.focus(), 50);
  }
  function fechar() {
    const g = document.getElementById("lojaGaveta");
    if (!g || !g.classList.contains("aberta")) return;
    g.classList.remove("aberta");
    g.setAttribute("aria-hidden", "true");
  }

  function atualizarBadge() {
    const n = carrinho.total();
    const b = document.querySelector("#lojaIcone .loja-badge");
    if (!b) return;
    b.textContent = n > 99 ? "99+" : n;
    b.hidden = !n;
  }

  async function renderGaveta() {
    const lista = document.getElementById("lojaItens");
    const rodape = document.getElementById("lojaRodape");
    const frete = document.getElementById("lojaFrete");
    if (!lista) return;
    const itens = carrinho.ler();
    const n = carrinho.total();
    document.getElementById("lojaQtdTxt").textContent = n === 1 ? "1 item" : n + " itens";
    if (!itens.length) {
      frete.innerHTML = "";
      lista.innerHTML = `
        <div class="loja-vazio">
          <div class="lj-vazio-ic">${SVG_CARRINHO}</div>
          <strong>Seu carrinho está vazio</strong>
          <span>Adicione produtos pelo botão com o carrinho, ou use "Comprar" para pagar na hora.</span>
        </div>`;
      rodape.innerHTML = `<a class="loja-btn" href="${RAIZ}/public/pages/produtosaquaflow.html"><i class="bi bi-shop"></i> Ver produtos</a>`;
      return;
    }
    let calc;
    try {
      const r = await api({ acao: "calcular", itens });
      calc = r.dados;
    } catch (_) {
      lista.innerHTML = '<p class="loja-erro">Não foi possível falar com o servidor.</p>';
      return;
    }
    // remove do carrinho o que não existe mais no catálogo
    if (calc.itens.length !== itens.length) {
      const validos = calc.itens.map((x) => x.sku);
      carrinho.salvar(itens.filter((x) => validos.includes(String(x.sku).toUpperCase())));
    }
    if (calc.tem_fisico) {
      const pct = Math.min(100, (calc.subtotal / (regras.frete_gratis_acima || 30000)) * 100);
      frete.innerHTML = calc.falta_frete_gratis > 0
        ? `<div class="lj-frete"><i class="bi bi-truck"></i> Faltam <b>${reais(calc.falta_frete_gratis)}</b> para ganhar <b>frete grátis</b><div class="loja-frete-barra"><span style="width:${pct}%"></span></div></div>`
        : `<div class="lj-frete ok"><i class="bi bi-truck"></i> Você ganhou <b>frete grátis</b>!<div class="loja-frete-barra"><span style="width:100%"></span></div></div>`;
    } else {
      frete.innerHTML = "";
    }
    lista.innerHTML = calc.itens.map((it, i) => `
      <div class="loja-item" style="animation-delay:${i * 0.04}s">
        <img src="${RAIZ}/storage/${esc(it.img)}" alt="" onerror="this.style.visibility='hidden'">
        <div class="loja-info"><strong>${esc(it.nome)}</strong><small>${esc(it.projeto)} · ${it.fisico ? "produto físico" : "licença digital"}</small>
          <div class="loja-qtd"><button type="button" data-sku="${esc(it.sku)}" data-q="-1" aria-label="Diminuir quantidade">−</button><span>${it.qtd}</span><button type="button" data-sku="${esc(it.sku)}" data-q="1" aria-label="Aumentar quantidade">+</button></div>
        </div>
        <div class="loja-preco"><b>${reais(it.total)}</b><button type="button" data-remover="${esc(it.sku)}" aria-label="Remover ${esc(it.nome)}" title="Remover"><i class="bi bi-trash3"></i></button></div>
      </div>`).join("");
    const pix = Math.round(calc.subtotal * 0.95) + (calc.frete || 0);
    rodape.innerHTML = `
      <div class="loja-linha"><span>Subtotal</span><b>${reais(calc.subtotal)}</b></div>
      <div class="loja-linha"><span>Frete</span><b>${calc.tem_fisico ? (calc.frete ? reais(calc.frete) : "Grátis") : "Não tem (digital)"}</b></div>
      <div class="loja-linha total"><span>Total</span><b>${reais(calc.total)}</b></div>
      <p class="loja-dica pix"><i class="bi bi-qr-code"></i> ${reais(pix)} no Pix (5% off) ou em até ${regras.max_parcelas || 6}x sem juros</p>
      <a class="loja-btn" href="${CHECKOUT}"><i class="bi bi-lock-fill"></i> Finalizar compra</a>
      <button type="button" class="loja-btn sec" data-fechar>Continuar comprando</button>
      <div class="lj-selos"><span><i class="bi bi-shield-check"></i>Compra segura</span><span><i class="bi bi-arrow-repeat"></i>7 dias para troca</span></div>`;
  }

  function toast(p) {
    let t = document.getElementById("lojaToast");
    if (!t) { t = document.createElement("div"); t.id = "lojaToast"; t.className = "loja-toast"; t.setAttribute("role", "status"); document.body.appendChild(t); }
    t.innerHTML = `<img src="${RAIZ}/storage/${esc(p.img)}" alt=""><div><strong>${esc(p.nome)}</strong><small><i class="bi bi-check2-circle"></i> Adicionado ao carrinho</small></div><button type="button">Ver carrinho</button>`;
    t.querySelector("button").addEventListener("click", () => { t.classList.remove("on"); abrir(); });
    t.classList.add("on");
    clearTimeout(toast._t);
    toast._t = setTimeout(() => t.classList.remove("on"), 3200);
  }

  /* ---------- botões dos produtos ---------- */
  function ligarBotoes() {
    const mapa = {};
    produtos.forEach((p) => p.nomes.forEach((n) => { mapa[norm(n)] = p; }));
    document.querySelectorAll("article").forEach((card) => {
      const h = card.querySelector("h3");
      const foot = card.querySelector(".p-foot");
      if (!h || !foot || foot.classList.contains("lj-foot")) return;
      const p = mapa[norm(h.textContent)];
      if (!p) return;
      const parcelas = Math.max(1, Math.min(regras.max_parcelas || 6, Math.floor(p.preco / 2000)));
      foot.classList.add("lj-foot");
      foot.innerHTML = `
        <div class="price">${esc(p.preco_txt)}<span class="lj-parcela">${parcelas > 1 ? `ou ${parcelas}x de ${reais(Math.ceil(p.preco / parcelas))} sem juros` : "à vista"}</span></div>
        <div class="lj-acoes">
          <button type="button" class="lj-comprar" data-sku="${esc(p.sku)}"><i class="bi bi-lightning-charge-fill"></i> Comprar</button>
          <button type="button" class="lj-add" data-sku="${esc(p.sku)}" aria-label="Adicionar ${esc(p.nome)} ao carrinho" title="Adicionar ao carrinho"><i class="bi bi-cart-plus"></i></button>
        </div>`;
      foot.querySelector(".lj-comprar").addEventListener("click", () => comprarAgora(p.sku));
      const add = foot.querySelector(".lj-add");
      add.addEventListener("click", () => {
        if (!usuarioId) return irParaLogin();
        carrinho.add(p.sku, 1);
        add.classList.add("ok");
        add.innerHTML = '<i class="bi bi-check-lg"></i>';
        setTimeout(() => { add.classList.remove("ok"); add.innerHTML = '<i class="bi bi-cart-plus"></i>'; }, 1500);
        const ic = document.getElementById("lojaIcone");
        if (ic) { ic.classList.remove("pulo"); void ic.offsetWidth; ic.classList.add("pulo"); }
        toast(p);
      });
    });
  }

  async function iniciar() {
    montarUI();
    atualizarBadge();
    window.addEventListener("carrinho", () => { atualizarBadge(); if (document.getElementById("lojaGaveta")?.classList.contains("aberta")) renderGaveta(); });
    window.addEventListener("storage", (e) => { if (e.key === CHAVE) atualizarBadge(); });
    try {
      const r = await api();
      usuarioId = Number(r.dados.usuario) || 0;
      CHAVE = usuarioId ? "grapedev-carrinho-u" + usuarioId : null;
      atualizarBadge();
      produtos = r.dados.produtos;
      regras = r.dados.regras || regras;
      produtos.forEach((p) => { porSku[p.sku] = p; });
      ligarBotoes();
    } catch (_) { /* sem servidor: mantém a página como está */ }
    if (location.hash === "#carrinho") abrir();
  }

  window.GrapeLoja = { abrir, fechar, comprarAgora };
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", iniciar);
  else iniciar();
})();
