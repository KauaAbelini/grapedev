/* =====================================================
   AQUAFLOW — PAINEL DO DASHBOARD
   1) AquaGrafico: colunas, linha, área ou pizza (escolha salva)
   2) Centro de controle: válvula, sensor/ESP32, alertas
      inteligentes e aparelhos conectados (atualiza a cada 4 s)
   ===================================================== */
(function () {
  "use strict";

  const API = "../api/aquaflow_controle.php";
  const SVGNS = "http://www.w3.org/2000/svg";

  /* =================== GRÁFICOS =================== */
  const TIPOS = [
    ["colunas", "bi-bar-chart-fill", "Colunas"],
    ["linha", "bi-graph-up", "Linha"],
    ["area", "bi-graph-up-arrow", "Área"],
    ["pizza", "bi-pie-chart-fill", "Pizza"],
  ];
  let tipo = "colunas";
  try { tipo = localStorage.getItem("aquaflow-grafico") || "colunas"; } catch (_) {}
  let ultimo = null;

  function el(tag, attrs, pai) {
    const e = document.createElementNS(SVGNS, tag);
    for (const k in attrs) e.setAttribute(k, attrs[k]);
    if (pai) pai.appendChild(e);
    return e;
  }
  const fmt = (v) => (v >= 100 ? Math.round(v) : Math.round(v * 10) / 10).toLocaleString("pt-BR") + " L";

  function vazio(alvo) {
    alvo.innerHTML = `<div class="empty-chart"><i class="bi bi-bar-chart"></i><strong>Nenhum dado registrado</strong><span>O gráfico aparecerá quando houver consumo.</span></div>`;
  }

  function dica(alvo) {
    let d = alvo.querySelector(".ag-dica");
    if (!d) { d = document.createElement("div"); d.className = "ag-dica"; alvo.appendChild(d); }
    return d;
  }
  function mostrarDica(alvo, ev, texto) {
    const d = dica(alvo);
    const r = alvo.getBoundingClientRect();
    d.textContent = texto;
    d.style.left = ev.clientX - r.left + "px";
    d.style.top = ev.clientY - r.top - 12 + "px";
    d.classList.add("on");
  }
  function esconderDica(alvo) { const d = alvo.querySelector(".ag-dica"); if (d) d.classList.remove("on"); }

  function desenhar(alvo, valores, rotulos) {
    ultimo = { alvo, valores, rotulos };
    alvo.innerHTML = "";
    alvo.classList.add("ag");
    if (!Array.isArray(valores) || !valores.length || valores.every((v) => !v)) { vazio(alvo); return; }
    if (tipo === "pizza") return pizza(alvo, valores, rotulos);

    const W = 640, H = 260, m = { l: 44, r: 12, t: 14, b: 28 };
    const svg = el("svg", { viewBox: `0 0 ${W} ${H}`, class: "ag-svg", role: "img", "aria-label": "Gráfico de consumo de água" }, alvo);
    const defs = el("defs", {}, svg);
    const g1 = el("linearGradient", { id: "agGrad", x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
    el("stop", { offset: "0", "stop-color": "#38bdf8" }, g1);
    el("stop", { offset: "1", "stop-color": "#1668ff" }, g1);
    const g2 = el("linearGradient", { id: "agArea", x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
    el("stop", { offset: "0", "stop-color": "#38bdf8", "stop-opacity": ".45" }, g2);
    el("stop", { offset: "1", "stop-color": "#1668ff", "stop-opacity": "0" }, g2);

    const max = Math.max(...valores) * 1.15 || 1;
    const iw = W - m.l - m.r, ih = H - m.t - m.b;
    const x = (i) => m.l + (valores.length === 1 ? iw / 2 : (i / (valores.length - 1)) * iw);
    const y = (v) => m.t + ih - (v / max) * ih;

    // grade + eixo
    for (let k = 0; k <= 4; k++) {
      const v = (max / 4) * k, yy = y(v);
      el("line", { x1: m.l, x2: W - m.r, y1: yy, y2: yy, class: "ag-grade" }, svg);
      el("text", { x: m.l - 8, y: yy + 4, class: "ag-eixo", "text-anchor": "end" }, svg).textContent = Math.round(v);
    }
    const passo = Math.ceil(valores.length / 10);
    rotulos.forEach((r, i) => {
      if (i % passo) return;
      const xx = tipo === "colunas" ? m.l + (i + 0.5) * (iw / valores.length) : x(i);
      el("text", { x: xx, y: H - 8, class: "ag-eixo", "text-anchor": "middle" }, svg).textContent = r;
    });

    if (tipo === "colunas") {
      const bw = iw / valores.length;
      valores.forEach((v, i) => {
        const h = Math.max(2, (v / max) * ih);
        const r = el("rect", { x: m.l + i * bw + bw * 0.18, y: m.t + ih - h, width: bw * 0.64, height: h, rx: Math.min(6, bw * 0.2), class: "ag-barra", fill: "url(#agGrad)" }, svg);
        r.style.animationDelay = i * 25 + "ms";
        r.addEventListener("mousemove", (e) => mostrarDica(alvo, e, `${rotulos[i]} · ${fmt(v)}`));
        r.addEventListener("mouseleave", () => esconderDica(alvo));
      });
      return;
    }

    const pts = valores.map((v, i) => [x(i), y(v)]);
    // curva suave
    let d = `M${pts[0][0]},${pts[0][1]}`;
    for (let i = 1; i < pts.length; i++) {
      const [x0, y0] = pts[i - 1], [x1, y1] = pts[i], cx = (x0 + x1) / 2;
      d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`;
    }
    if (tipo === "area") el("path", { d: `${d} L${pts[pts.length - 1][0]},${m.t + ih} L${pts[0][0]},${m.t + ih} Z`, fill: "url(#agArea)", class: "ag-area" }, svg);
    el("path", { d, class: "ag-linha", stroke: "url(#agGrad)" }, svg);
    pts.forEach(([px, py], i) => {
      const c = el("circle", { cx: px, cy: py, r: valores.length > 15 ? 3 : 4.5, class: "ag-ponto" }, svg);
      c.addEventListener("mousemove", (e) => mostrarDica(alvo, e, `${rotulos[i]} · ${fmt(valores[i])}`));
      c.addEventListener("mouseleave", () => esconderDica(alvo));
    });
  }

  function pizza(alvo, valores, rotulos) {
    // agrupa por dia da semana (ou mostra os próprios dias, se forem poucos)
    let fatias;
    if (valores.length > 7) {
      const nomes = ["Dom", "Seg", "Ter", "Qua", "Qui", "Sex", "Sáb"];
      const soma = new Array(7).fill(0);
      const hoje = new Date();
      valores.forEach((v, i) => {
        const d = new Date(hoje);
        d.setDate(hoje.getDate() - (valores.length - 1 - i));
        soma[d.getDay()] += v;
      });
      fatias = soma.map((v, i) => [nomes[i], v]);
    } else {
      fatias = valores.map((v, i) => [rotulos[i], v]);
    }
    fatias = fatias.filter((f) => f[1] > 0);
    const total = fatias.reduce((a, f) => a + f[1], 0);
    const cores = ["#1668ff", "#38bdf8", "#22d3ee", "#6366f1", "#0ea5e9", "#818cf8", "#06b6d4"];
    const caixa = document.createElement("div");
    caixa.className = "ag-pizza";
    alvo.appendChild(caixa);
    const svg = el("svg", { viewBox: "0 0 220 220", class: "ag-svg-pizza", role: "img", "aria-label": "Divisão do consumo" }, caixa);
    let ang = -Math.PI / 2;
    fatias.forEach(([nome, v], i) => {
      const a = (v / total) * Math.PI * 2;
      const R = 100, r = 58, cx = 110, cy = 110;
      const p = (rad, ang2) => [cx + Math.cos(ang2) * rad, cy + Math.sin(ang2) * rad];
      const [x1, y1] = p(R, ang), [x2, y2] = p(R, ang + a), [x3, y3] = p(r, ang + a), [x4, y4] = p(r, ang);
      const grande = a > Math.PI ? 1 : 0;
      const d = fatias.length === 1
        ? `M${cx - R},${cy} A${R},${R} 0 1 1 ${cx + R},${cy} A${R},${R} 0 1 1 ${cx - R},${cy} M${cx - r},${cy} A${r},${r} 0 1 0 ${cx + r},${cy} A${r},${r} 0 1 0 ${cx - r},${cy}Z`
        : `M${x1},${y1} A${R},${R} 0 ${grande} 1 ${x2},${y2} L${x3},${y3} A${r},${r} 0 ${grande} 0 ${x4},${y4} Z`;
      const f = el("path", { d, fill: cores[i % cores.length], class: "ag-fatia", "fill-rule": "evenodd" }, svg);
      f.style.animationDelay = i * 60 + "ms";
      f.addEventListener("mousemove", (e) => mostrarDica(alvo, e, `${nome} · ${fmt(v)} (${Math.round((v / total) * 100)}%)`));
      f.addEventListener("mouseleave", () => esconderDica(alvo));
      ang += a;
    });
    el("text", { x: 110, y: 106, "text-anchor": "middle", class: "ag-centro" }, svg).textContent = fmt(total);
    el("text", { x: 110, y: 126, "text-anchor": "middle", class: "ag-centro-sub" }, svg).textContent = valores.length > 7 ? "por dia da semana" : "no período";
    const leg = document.createElement("ul");
    leg.className = "ag-legenda";
    fatias.forEach(([nome, v], i) => {
      const li = document.createElement("li");
      li.innerHTML = `<i style="background:${cores[i % cores.length]}"></i><span></span><b></b>`;
      li.querySelector("span").textContent = nome;
      li.querySelector("b").textContent = Math.round((v / total) * 100) + "%";
      leg.appendChild(li);
    });
    caixa.appendChild(leg);
  }

  function montarSeletor() {
    const per = document.getElementById("periodSelect");
    if (!per || document.getElementById("agTipos")) return;
    const box = document.createElement("div");
    box.className = "ag-tipos";
    box.id = "agTipos";
    box.setAttribute("role", "radiogroup");
    box.setAttribute("aria-label", "Tipo de gráfico");
    TIPOS.forEach(([id, ic, nome]) => {
      const b = document.createElement("button");
      b.type = "button";
      b.dataset.tipo = id;
      b.title = nome;
      b.setAttribute("role", "radio");
      b.innerHTML = `<i class="bi ${ic}"></i><span>${nome}</span>`;
      b.addEventListener("click", () => {
        tipo = id;
        try { localStorage.setItem("aquaflow-grafico", id); } catch (_) {}
        marcar();
        if (ultimo) desenhar(ultimo.alvo, ultimo.valores, ultimo.rotulos);
      });
      box.appendChild(b);
    });
    per.parentNode.insertBefore(box, per);
    marcar();
  }
  function marcar() {
    document.querySelectorAll("#agTipos button").forEach((b) => {
      const on = b.dataset.tipo === tipo;
      b.classList.toggle("on", on);
      b.setAttribute("aria-checked", on);
    });
  }

  window.AquaGrafico = { desenhar };

  /* =================== CENTRO DE CONTROLE =================== */
  let csrf = "";
  let enviando = false;
  let ultimoEstado = null;

  const $ = (id) => document.getElementById(id);
  const esc = (t) => { const d = document.createElement("div"); d.textContent = t == null ? "" : String(t); return d.innerHTML; };

  // recebe "segundos atrás" já calculados pelo servidor
  function tempo(seg) {
    if (seg === null || seg === undefined) return "nunca";
    const s = Math.max(0, Number(seg));
    if (s < 10) return "agora";
    if (s < 60) return `há ${s} s`;
    if (s < 3600) return `há ${Math.round(s / 60)} min`;
    if (s < 86400) return `há ${Math.round(s / 3600)} h`;
    return `há ${Math.round(s / 86400)} dia(s)`;
  }

  async function carregar() {
    try {
      const r = await fetch(API, { credentials: "same-origin", cache: "no-store" });
      const j = await r.json();
      if (!j.sucesso) throw new Error(j.mensagem);
      csrf = j.dados.csrf;
      render(j.dados);
    } catch (e) {
      const st = $("acStatus");
      if (st) st.textContent = "Sem conexão com o servidor";
    }
  }

  function render(d) {
    const disp = d.dispositivo, v = d.valvula;
    // ---------- dispositivo ----------
    $("acOnline").className = "ac-pill " + (disp.online ? "ok" : "off");
    $("acOnline").innerHTML = `<span></span>${disp.online ? "Online" : disp.contato_seg !== null ? "Offline" : "Aguardando"}`;
    $("acNome").textContent = disp.nome;
    $("acInfo").innerHTML = `
      <li><i class="bi bi-moisture"></i><span>Sensor</span><b>${esc(disp.sensor)}</b></li>
      <li><i class="bi bi-cpu"></i><span>Controlador</span><b>ESP32${disp.firmware ? " · v" + esc(disp.firmware) : ""}</b></li>
      <li><i class="bi bi-hdd-network"></i><span>Endereço IP</span><b>${esc(disp.ip || "—")}</b></li>
      <li><i class="bi bi-wifi"></i><span>Sinal Wi-Fi</span><b>${disp.sinal ? esc(disp.sinal.nivel) + " (" + disp.sinal.rssi + " dBm)" : "—"}</b></li>
      <li><i class="bi bi-clock-history"></i><span>Última comunicação</span><b>${tempo(disp.contato_seg)}</b></li>`;

    // ---------- válvula ----------
    const estado = v.estado;
    const aberta = estado === "aberta";
    const card = $("acValvula");
    card.classList.toggle("aberta", aberta);
    card.classList.toggle("fechada", estado === "fechada");
    card.classList.toggle("pendente", v.pendente && !v.falhou);
    $("acValvEstado").textContent = estado === "desconhecido" ? "Sem informação" : aberta ? "ABERTA" : "FECHADA";
    $("acValvSub").textContent = v.pendente
      ? v.falhou
        ? "O ESP32 ainda não confirmou. Vamos tentar de novo quando ele se comunicar."
        : `Enviando comando para ${v.desejado === "aberta" ? "abrir" : "fechar"}… aguardando confirmação do ESP32`
      : v.confirmado_em
        ? `Confirmado pelo dispositivo ${tempo(v.confirmado_seg)}`
        : estado === "desconhecido"
          ? "O ESP32 ainda não informou o estado da válvula."
          : "Estado informado pelo dispositivo.";
    const btn = $("acValvBotao");
    const alvo = v.pendente ? v.desejado : estado;
    btn.dataset.acao = alvo === "aberta" ? "fechar" : "abrir";
    btn.innerHTML = alvo === "aberta" ? '<i class="bi bi-x-octagon"></i> Fechar válvula' : '<i class="bi bi-play-circle"></i> Abrir válvula';
    btn.disabled = enviando || (v.pendente && !v.falhou) || !disp.registrado;
    btn.title = disp.registrado ? "" : "O ESP32 precisa se conectar pelo menos uma vez.";

    // aviso quando confirmou agora
    if (ultimoEstado && ultimoEstado.pendente && !v.pendente && v.estado === ultimoEstado.desejado) {
      aviso(`Válvula ${v.estado} — confirmado pelo dispositivo`);
    }
    ultimoEstado = v;

    // ---------- alertas ----------
    const al = d.alertas || [];
    $("acAlertasN").textContent = al.length;
    $("acAlertasN").hidden = !al.length;
    $("acAlertas").innerHTML = al.length
      ? al.map((a) => `<li class="n-${esc(a.nivel)}"><i class="bi ${esc(a.icone)}"></i><div><strong>${esc(a.titulo)}</strong><span>${esc(a.texto)}</span></div></li>`).join("")
      : `<li class="n-ok"><i class="bi bi-check-circle"></i><div><strong>Tudo certo</strong><span>Nenhum problema detectado pelos sensores.</span></div></li>`;

    // ---------- aparelhos ----------
    const ic = { celular: "bi-phone", tablet: "bi-tablet", computador: "bi-laptop" };
    $("acAparelhos").innerHTML = (d.aparelhos || []).map((a) => `
      <li class="${a.ativo ? "ativo" : ""}">
        <i class="bi ${ic[a.tipo] || "bi-display"}"></i>
        <div><strong>${esc(a.tipo.charAt(0).toUpperCase() + a.tipo.slice(1))} · ${esc(a.sistema)}</strong>
        <span>${esc(a.navegador)}${a.este ? " · este aparelho" : ""}</span></div>
        <small>${a.ativo ? "ativo agora" : tempo(a.seg)}</small>
      </li>`).join("") || "<li><span>Nenhum acesso registrado.</span></li>";

    $("acStatus").textContent = "Atualizado " + new Date().toLocaleTimeString("pt-BR");
  }

  function aviso(txt) {
    const t = $("acToast");
    t.textContent = txt;
    t.classList.add("on");
    clearTimeout(aviso._t);
    aviso._t = setTimeout(() => t.classList.remove("on"), 3500);
  }

  async function comandar(acao) {
    if (acao === "fechar" && !confirm("Fechar a válvula vai cortar a água deste local. Continuar?")) return;
    enviando = true;
    $("acValvBotao").disabled = true;
    try {
      const r = await fetch(API, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ acao, csrf }),
      });
      const j = await r.json();
      aviso(j.mensagem || (j.sucesso ? "Comando enviado." : "Não foi possível enviar."));
    } catch (_) {
      aviso("Sem conexão com o servidor.");
    } finally {
      enviando = false;
      carregar();
    }
  }

  function iniciarCentro() {
    if (!$("acValvula")) return;
    $("acValvBotao").addEventListener("click", (e) => comandar(e.currentTarget.dataset.acao));
    carregar();
    setInterval(() => { if (!document.hidden) carregar(); }, 4000);
  }

  function iniciar() {
    montarSeletor();
    iniciarCentro();
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", iniciar);
  else iniciar();
})();
