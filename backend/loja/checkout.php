<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/catalogo.php';

iniciarSessao();

/*
 * Dois jeitos de chegar aqui:
 *  - checkout.php              -> paga o que está no carrinho
 *  - checkout.php?comprar=SKU  -> "Comprar" direto: paga só esse produto
 *                                 (o carrinho continua guardado)
 */
$catalogo = lojaCatalogo();
$skuDireto = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($_GET['comprar'] ?? '')));
$qtdDireto = max(1, min(20, (int) ($_GET['qtd'] ?? 1)));
if ($skuDireto !== '' && !isset($catalogo[$skuDireto])) {
    $skuDireto = '';
}

if (!isset($_SESSION['usuario_id'])) {
    $volta = '../loja/checkout.php' . ($skuDireto !== '' ? '?comprar=' . rawurlencode($skuDireto) . ($qtdDireto > 1 ? '&qtd=' . $qtdDireto : '') : '');
    header('Location: /grapedev/backend/auth/login.php?redirect=' . urlencode($volta));
    exit;
}
if (empty($_SESSION['csrf_loja'])) {
    $_SESSION['csrf_loja'] = bin2hex(random_bytes(32));
}
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

$end = trim(implode(', ', array_filter([
    trim(($_SESSION['usuario_endereco'] ?? '') . ' ' . ($_SESSION['usuario_numero'] ?? '')),
    $_SESSION['usuario_bairro'] ?? '',
    $_SESSION['usuario_cidade'] ?? '',
    !empty($_SESSION['usuario_cep']) ? 'CEP ' . $_SESSION['usuario_cep'] : '',
])), ', ');
$itensDiretos = $skuDireto !== '' ? [['sku' => $skuDireto, 'qtd' => $qtdDireto]] : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Finalizar compra · GrapeDev</title>
<link rel="icon" href="/grapedev/storage/images/icone_uva_sem_fundo.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@500;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="/grapedev/public/css/loja.css">
</head>
<body class="ck-pagina">

<header class="ck-barra">
  <a class="ck-marca" href="/grapedev/public/pages/home.php"><img src="/grapedev/storage/images/icone_uva_sem_fundo.png" alt="">GRAPEDEV</a>
  <ol class="ck-passos" aria-label="Etapas da compra">
    <li class="feito"><b><i class="bi bi-check-lg"></i></b> <?= $itensDiretos ? 'Produto' : 'Carrinho' ?></li>
    <li class="atual" id="passoPag"><b>2</b> Pagamento</li>
    <li id="passoOk"><b>3</b> Confirmação</li>
  </ol>
  <a class="ck-link" href="/grapedev/backend/loja/pedidos.php"><i class="bi bi-receipt"></i><span>Meus pedidos</span></a>
  <a class="ck-link" href="/grapedev/public/pages/produtosaquaflow.html"><i class="bi bi-arrow-left"></i><span>Continuar comprando</span></a>
</header>

<main class="ck">
  <div class="ck-titulo">
    <h1>FINALIZAR <span>COMPRA</span></h1>
    <div class="ck-demo"><i class="bi bi-cone-striped"></i> Loja de demonstração do TCC: nenhum valor é cobrado de verdade.</div>
  </div>

  <?php if ($itensDiretos): ?>
  <div class="ck-rapida" id="ckRapida">
    <i class="bi bi-lightning-charge-fill"></i>
    <span>Compra rápida: você está pagando só este produto. Seu carrinho continua guardado. <a href="/grapedev/backend/loja/checkout.php">Pagar o carrinho inteiro</a></span>
  </div>
  <?php endif; ?>

  <div class="ck-grade" id="ckFluxo">
    <div>
      <section class="ck-bloco">
        <h2><b>1</b> Itens do pedido <small id="ckQtdItens"></small></h2>
        <div class="ck-itens" id="ckItens"><div class="ck-dica">Carregando…</div></div>
      </section>

      <section class="ck-bloco" id="ckEntrega">
        <h2><b>2</b> Entrega</h2>
        <div class="ck-campo">
          <label for="entNome">Quem recebe</label>
          <div class="ck-input"><i class="bi bi-person"></i><input id="entNome" value="<?= h($_SESSION['usuario_nome'] ?? '') ?>" autocomplete="name"></div>
        </div>
        <div class="ck-campo">
          <label for="entEnd">Endereço completo</label>
          <div class="ck-input"><i class="bi bi-geo-alt"></i><input id="entEnd" value="<?= h($end) ?>" autocomplete="street-address" placeholder="Rua, número, bairro, cidade, CEP"></div>
        </div>
        <p class="ck-dica"><i class="bi bi-info-circle"></i> Licenças digitais são liberadas na sua conta, sem entrega.</p>
      </section>

      <section class="ck-bloco">
        <h2><b id="ckNumPag">3</b> Pagamento</h2>
        <div class="ck-metodos" role="radiogroup" aria-label="Forma de pagamento">
          <label><input type="radio" name="metodo" value="pix" checked><span><i class="bi bi-qr-code"></i>Pix<small>5% de desconto</small></span></label>
          <label><input type="radio" name="metodo" value="credito"><span><i class="bi bi-credit-card-2-front"></i>Crédito<small>até 6x sem juros</small></span></label>
          <label><input type="radio" name="metodo" value="debito"><span><i class="bi bi-credit-card"></i>Débito<small>à vista</small></span></label>
        </div>

        <div id="ckCartao" hidden>
          <div class="ck-cartao" aria-hidden="true">
            <div class="ck-plastico"><div class="ck-chip"></div><div class="ck-band" id="pBand">GRAPE</div>
              <div class="ck-num" id="pNum">•••• •••• •••• ••••</div>
              <div class="ck-baixo"><span id="pNome">NOME NO CARTÃO</span><span id="pVal">MM/AA</span></div></div>
          </div>
          <div class="ck-campo"><label for="cNum">Número do cartão</label>
            <div class="ck-input"><i class="bi bi-credit-card"></i><input id="cNum" inputmode="numeric" autocomplete="cc-number" placeholder="0000 0000 0000 0000" maxlength="23"></div></div>
          <div class="ck-campo"><label for="cNome">Nome impresso</label>
            <div class="ck-input"><i class="bi bi-person-badge"></i><input id="cNome" autocomplete="cc-name" placeholder="Como está no cartão"></div></div>
          <div class="ck-linha2">
            <div class="ck-campo"><label for="cVal">Validade</label>
              <div class="ck-input"><i class="bi bi-calendar"></i><input id="cVal" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/AA" maxlength="5"></div></div>
            <div class="ck-campo"><label for="cCvv">CVV</label>
              <div class="ck-input"><i class="bi bi-shield-lock"></i><input id="cCvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4"></div></div>
          </div>
          <div class="ck-campo" id="ckParcelasBox"><label for="cParc">Parcelas</label>
            <div class="ck-input"><i class="bi bi-list-ol"></i><select id="cParc"></select></div></div>
          <p class="ck-dica">Teste: qualquer número válido é aprovado; cartões terminados em <b>0002</b> simulam recusa. Os dados do cartão não saem do seu navegador.</p>
        </div>
        <p class="ck-dica" id="ckPixDica"><i class="bi bi-lightning-charge"></i> O código Pix aparece na próxima tela e a confirmação é na hora.</p>
      </section>
    </div>

    <aside class="ck-bloco ck-resumo" id="ckResumo">
      <h2><i class="bi bi-receipt"></i> Resumo do pedido</h2>
      <div id="ckLinhas" style="display:grid;gap:8px"></div>
      <div class="ck-total"><span>Total</span><b id="ckTotal">—</b></div>
      <div class="ck-economia" id="ckEconomia" hidden></div>
      <div class="ck-erro" id="ckErro" hidden role="alert"><i class="bi bi-exclamation-circle-fill"></i><span></span></div>
      <button type="button" class="loja-btn ck-pagar" id="ckPagar" disabled>PAGAR</button>
      <div class="ck-seg"><i class="bi bi-lock-fill"></i> Total calculado no servidor · preços oficiais</div>
    </aside>
  </div>

  <!-- PIX -->
  <section class="ck-bloco ck-centro" id="ckPix" hidden>
    <h2 style="justify-content:center"><i class="bi bi-qr-code"></i> Pague com Pix</h2>
    <div class="ck-qr" id="ckQr"></div>
    <p class="ck-relogio">Expira em <span id="ckTempo">15:00</span></p>
    <div class="ck-copia"><input id="ckCopia" readonly aria-label="Pix copia e cola"><button type="button" id="ckCopiar"><i class="bi bi-clipboard"></i> Copiar</button></div>
    <p class="ck-dica">Código de demonstração — não pague. Use o botão abaixo para simular a confirmação do banco.</p>
    <button type="button" class="loja-btn" id="ckSimular" style="width:100%;margin-top:14px">SIMULAR PAGAMENTO RECEBIDO</button>
    <p class="ck-seg"><i class="bi bi-arrow-repeat"></i> Aguardando confirmação…</p>
  </section>

  <!-- SUCESSO -->
  <section class="ck-bloco ck-centro" id="ckSucesso" hidden>
    <div class="ck-ok-ic"><i class="bi bi-bag-check-fill"></i></div>
    <h2>PAGAMENTO CONFIRMADO!</h2>
    <p class="ck-dica" id="ckOkTexto" style="font-size:14.5px">Seu pedido foi registrado.</p>
    <div class="ck-codigo" id="ckCodigo"></div>
    <div class="ck-acoes">
      <a class="loja-btn" href="/grapedev/backend/loja/pedidos.php"><i class="bi bi-receipt"></i> Ver meus pedidos</a>
      <a class="loja-btn sec" href="/grapedev/public/pages/home.php">Voltar ao site</a>
    </div>
  </section>
</main>

<script>
(function () {
  "use strict";
  const API = "/grapedev/backend/loja/api.php";
  const CSRF = <?= json_encode($_SESSION['csrf_loja']) ?>;
  const CHAVE = "grapedev-carrinho-u" + <?= (int) $_SESSION['usuario_id'] ?>; // carrinho desta conta
  // "Comprar" direto: só este produto. Senão, o carrinho.
  const DIRETO = <?= json_encode($itensDiretos) ?>;
  const $ = (id) => document.getElementById(id);
  const reais = (c) => (c / 100).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
  const esc = (t) => { const d = document.createElement("div"); d.textContent = t == null ? "" : String(t); return d.innerHTML; };
  const itens = () => {
    if (DIRETO) return DIRETO;
    try { return JSON.parse(localStorage.getItem(CHAVE)) || []; } catch (_) { return []; }
  };
  let calc = null, pedido = null, timerPix = null, pollPix = null;

  const metodo = () => document.querySelector("input[name=metodo]:checked").value;

  async function post(corpo) {
    const r = await fetch(API, { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ ...corpo, csrf: CSRF }) });
    return r.json().catch(() => ({ sucesso: false, mensagem: "Resposta inválida do servidor." }));
  }

  function erro(msg) {
    const e = $("ckErro");
    e.hidden = !msg;
    e.querySelector("span").textContent = msg || "";
  }

  async function recalcular() {
    const lista = itens();
    if (!lista.length) {
      $("ckFluxo").innerHTML = `<div class="ck-bloco" style="grid-column:1/-1"><div class="loja-vazio"><div class="lj-vazio-ic"><i class="bi bi-cart-x" style="font-size:40px"></i></div><strong>Seu carrinho está vazio</strong><span>Escolha um produto e use "Comprar" ou adicione ao carrinho.</span><a class="loja-btn" href="/grapedev/public/pages/produtosaquaflow.html"><i class="bi bi-shop"></i> Ver produtos</a></div></div>`;
      return;
    }
    const j = await post({ acao: "calcular", itens: lista, metodo: metodo() });
    if (!j.sucesso) { erro(j.mensagem || "Não foi possível calcular o pedido."); return; }
    calc = j.dados;
    const qtd = calc.itens.reduce((a, x) => a + x.qtd, 0);
    $("ckQtdItens").textContent = qtd === 1 ? "1 item" : qtd + " itens";
    $("ckItens").innerHTML = calc.itens.map((it) => `
      <div class="loja-item"><img src="/grapedev/storage/${esc(it.img)}" alt="" onerror="this.style.visibility='hidden'">
      <div class="loja-info"><strong>${esc(it.nome)}</strong><small>${it.qtd} × ${reais(it.preco)} · ${esc(it.projeto)}${it.fisico ? "" : " · licença digital"}</small></div>
      <div class="loja-preco"><b>${reais(it.total)}</b></div></div>`).join("");
    $("ckLinhas").innerHTML = `
      <div class="loja-linha"><span>Subtotal (${qtd} ${qtd === 1 ? "item" : "itens"})</span><b>${reais(calc.subtotal)}</b></div>
      <div class="loja-linha"><span>Frete</span><b>${calc.tem_fisico ? (calc.frete ? reais(calc.frete) : "Grátis") : "Não tem (digital)"}</b></div>
      ${calc.desconto ? `<div class="loja-linha" style="color:#34d399"><span>Desconto Pix (5%)</span><b style="color:#34d399">− ${reais(calc.desconto)}</b></div>` : ""}`;
    $("ckTotal").textContent = reais(calc.total);
    $("ckEconomia").hidden = !calc.desconto;
    $("ckEconomia").textContent = calc.desconto ? `Você economiza ${reais(calc.desconto)} pagando no Pix` : "";
    $("ckEntrega").hidden = !calc.tem_fisico;
    $("ckNumPag").textContent = calc.tem_fisico ? "3" : "2";
    // parcelas (mínimo de R$ 20 por parcela)
    const sel = $("cParc"), ant = sel.value;
    const max = Math.max(1, Math.min(6, Math.floor(calc.total / 2000)));
    sel.innerHTML = Array.from({ length: max }, (_, i) => `<option value="${i + 1}">${i + 1}x de ${reais(Math.ceil(calc.total / (i + 1)))} sem juros</option>`).join("");
    if (ant && Number(ant) <= max) sel.value = ant;
    const m = metodo();
    const b = $("ckPagar");
    b.disabled = false;
    b.innerHTML = m === "pix" ? `<i class="bi bi-qr-code"></i> GERAR PIX DE ${reais(calc.total)}` : `<i class="bi bi-lock-fill"></i> PAGAR ${reais(calc.total)}`;
  }

  document.querySelectorAll("input[name=metodo]").forEach((r) => r.addEventListener("change", () => {
    $("ckCartao").hidden = metodo() === "pix";
    $("ckPixDica").hidden = metodo() !== "pix";
    $("ckParcelasBox").hidden = metodo() !== "credito";
    erro("");
    recalcular();
  }));

  /* ---------- cartão ---------- */
  function bandeira(n) {
    if (/^(4011|4312|4389|4514|4576|5041|5066|5067|509|6277|6362|6363|650|6516|6550)/.test(n)) return "Elo";
    if (/^(606282|3841)/.test(n)) return "Hipercard";
    if (/^3[47]/.test(n)) return "Amex";
    if (/^(5[1-5]|2[2-7])/.test(n)) return "Mastercard";
    if (/^4/.test(n)) return "Visa";
    return "";
  }
  function luhn(n) {
    let s = 0, dobra = false;
    for (let i = n.length - 1; i >= 0; i--) {
      let d = Number(n[i]);
      if (dobra) { d *= 2; if (d > 9) d -= 9; }
      s += d; dobra = !dobra;
    }
    return n.length >= 13 && s % 10 === 0;
  }
  $("cNum").addEventListener("input", (e) => {
    const d = e.target.value.replace(/\D/g, "").slice(0, 19);
    e.target.value = d.replace(/(.{4})/g, "$1 ").trim();
    $("pNum").textContent = (d + "•".repeat(Math.max(0, 16 - d.length))).replace(/(.{4})/g, "$1 ").trim();
    $("pBand").textContent = bandeira(d) || "GRAPE";
  });
  $("cNome").addEventListener("input", (e) => { $("pNome").textContent = e.target.value.toUpperCase() || "NOME NO CARTÃO"; });
  $("cVal").addEventListener("input", (e) => {
    const d = e.target.value.replace(/\D/g, "").slice(0, 4);
    e.target.value = d.length > 2 ? d.slice(0, 2) + "/" + d.slice(2) : d;
    $("pVal").textContent = e.target.value || "MM/AA";
  });
  $("cCvv").addEventListener("input", (e) => { e.target.value = e.target.value.replace(/\D/g, "").slice(0, 4); });

  function validarCartao() {
    const n = $("cNum").value.replace(/\D/g, "");
    if (!luhn(n)) return "Número do cartão inválido.";
    if (!bandeira(n)) return "Bandeira não aceita.";
    if ($("cNome").value.trim().length < 3) return "Digite o nome impresso no cartão.";
    const m = /^(\d{2})\/(\d{2})$/.exec($("cVal").value);
    if (!m || +m[1] < 1 || +m[1] > 12) return "Validade inválida.";
    const fim = new Date(2000 + +m[2], +m[1], 0, 23, 59);
    if (fim < new Date()) return "Cartão vencido.";
    const cvvLen = bandeira(n) === "Amex" ? 4 : 3;
    if ($("cCvv").value.length !== cvvLen) return "CVV inválido.";
    return "";
  }

  /* ---------- pagar ---------- */
  $("ckPagar").addEventListener("click", async () => {
    erro("");
    const m = metodo();
    if (m !== "pix") { const e = validarCartao(); if (e) return erro(e); }
    if (calc && calc.tem_fisico && $("entEnd").value.trim().length < 10) return erro("Informe o endereço de entrega completo.");
    const b = $("ckPagar");
    b.disabled = true;
    b.textContent = "PROCESSANDO…";
    try {
      const j = await post({
        acao: "criar_pedido", itens: itens(), metodo: m, parcelas: Number($("cParc").value || 1),
        entrega: { nome: $("entNome").value, endereco: $("entEnd").value },
      });
      if (!j.sucesso) throw new Error(j.mensagem);
      pedido = j.dados;
      if (m === "pix") return mostrarPix(pedido);
      const n = $("cNum").value.replace(/\D/g, "");
      // só a bandeira e os 4 últimos dígitos vão para o servidor
      const p = await post({ acao: "pagar_cartao", pedido: pedido.codigo, final: n.slice(-4), bandeira: bandeira(n) });
      if (!p.sucesso) throw new Error(p.mensagem);
      sucesso(p.dados);
    } catch (e) {
      erro(e.message || "Não foi possível concluir.");
      recalcular();
    }
  });

  /* o gerador de QR Code só é baixado quando precisa (não trava a página) */
  function carregarQr() {
    return new Promise((ok) => {
      if (window.qrcode) return ok(true);
      const s = document.createElement("script");
      s.src = "https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js";
      s.onload = () => ok(true);
      s.onerror = () => ok(false);
      document.head.appendChild(s);
      setTimeout(() => ok(!!window.qrcode), 5000);
    });
  }

  async function mostrarPix(p) {
    $("ckFluxo").hidden = true;
    $("ckRapida") && ($("ckRapida").hidden = true);
    $("ckPix").hidden = false;
    $("ckCopia").value = p.pix_copia_cola;
    $("ckQr").innerHTML = '<i class="bi bi-hourglass-split" style="font-size:40px;color:#7c3aed"></i>';
    window.scrollTo({ top: 0, behavior: "smooth" });
    if (await carregarQr()) {
      try {
        const qr = qrcode(0, "M");
        qr.addData(p.pix_copia_cola);
        qr.make();
        $("ckQr").innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0 });
      } catch (_) { $("ckQr").innerHTML = '<i class="bi bi-qr-code" style="font-size:120px;color:#111"></i>'; }
    } else {
      $("ckQr").innerHTML = '<i class="bi bi-qr-code" style="font-size:120px;color:#111"></i>';
    }
    let resta = p.pix_resta || 900;
    const tick = () => {
      $("ckTempo").textContent = String(Math.floor(resta / 60)).padStart(2, "0") + ":" + String(resta % 60).padStart(2, "0");
      if (resta-- <= 0) { clearInterval(timerPix); clearInterval(pollPix); $("ckPix").innerHTML = '<h2 style="justify-content:center">Pix expirado</h2><p class="ck-dica">Gere um novo para continuar.</p><a class="loja-btn" href="">GERAR NOVO PIX</a>'; }
    };
    tick();
    timerPix = setInterval(tick, 1000);
    pollPix = setInterval(async () => {
      const r = await fetch(API + "?acao=status&pedido=" + encodeURIComponent(p.codigo), { credentials: "same-origin" }).then((x) => x.json()).catch(() => null);
      if (r && r.sucesso && r.dados.status === "pago") sucesso(r.dados);
    }, 4000);
  }

  $("ckCopiar").addEventListener("click", async () => {
    try { await navigator.clipboard.writeText($("ckCopia").value); $("ckCopiar").innerHTML = '<i class="bi bi-check2"></i> Copiado'; } catch (_) { $("ckCopia").select(); }
  });
  $("ckSimular").addEventListener("click", async () => {
    const j = await post({ acao: "simular_pix", pedido: pedido.codigo });
    if (j.sucesso) sucesso(j.dados);
  });

  function sucesso(p) {
    clearInterval(timerPix); clearInterval(pollPix);
    // compra direta não mexe no carrinho; compra do carrinho esvazia ele
    if (!DIRETO) {
      try { localStorage.removeItem(CHAVE); } catch (_) {}
    }
    $("ckFluxo").hidden = true;
    $("ckPix").hidden = true;
    $("ckRapida") && ($("ckRapida").hidden = true);
    $("ckSucesso").hidden = false;
    $("passoPag").className = "feito";
    $("passoPag").querySelector("b").innerHTML = '<i class="bi bi-check-lg"></i>';
    $("passoOk").className = "atual";
    $("ckCodigo").textContent = "PEDIDO " + p.codigo;
    $("ckOkTexto").textContent = p.metodo === "pix"
      ? `Pix de ${p.total_txt} recebido. Obrigado pela compra!`
      : `${p.cartao} · ${p.parcelas > 1 ? p.parcelas + "x de " + reais(Math.ceil(p.total / p.parcelas)) : p.total_txt}. Obrigado pela compra!`;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  recalcular();
})();
</script>
</body>
</html>
