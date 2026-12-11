/* =====================================================
   AQUAFLOW — ANIMAÇÃO QUE SEGUE A ROLAGEM (canvas)

   A história da gota, tudo desenhado em <canvas> a 60 fps:
     1. A gota flutua (balança como líquido de verdade)
     2. Cai, bate na água, espirra e faz ondas
     3. A superfície da água vira o gráfico de consumo
     4. Aparece um vazamento (pico vermelho pingando),
        a válvula gira e fecha, o gráfico volta ao normal
     5. A água escoa e vira uma gota de novo, com o anel
        da marca e os botões

   Descendo a página a história anda; subindo, ela volta.
   O progresso é suavizado, então a rodinha do mouse não
   dá "trancos". Para ajustar o ritmo, mexa em T (abaixo).
   Teste direto num ponto: adicione ?afs=0.5 na URL.
   ===================================================== */
(function () {
  "use strict";
  const sec = document.getElementById("afs");
  if (!sec) return;
  const palco = sec.querySelector(".afs-palco");
  const canvas = sec.querySelector(".afs-canvas");
  const ctx = canvas.getContext("2d");
  const reduzir = matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- ritmo (frações da rolagem, 0 a 1) ---------- */
  const T = {
    queda: [0.10, 0.22],     // gota cai
    impacto: 0.22,           // bate na água
    espirro: [0.22, 0.34],
    ondas: [0.22, 0.42],
    vira: [0.36, 0.48],      // água -> gráfico
    vaza: [0.55, 0.63],      // pico vermelho cresce
    valvula: [0.62, 0.66],   // válvula aparece
    fecha: [0.66, 0.73],     // válvula gira e fecha
    escoa: [0.78, 0.88],     // água vira gota de novo
    anel: [0.86, 0.95],
  };

  /* ---------- frases: cada linha entra e sai num intervalo ---------- */
  const FRASES = [
    { el: 0, y: 0.5, linhas: [[-1, 0.13], [-1, 0.13]], p: [-1, 0.11] },
    { el: 1, y: 0.29, linhas: [[0.20, 0.38], [0.22, 0.38]], p: [0.24, 0.37] },
    { el: 2, y: 0.29, linhas: [[0.40, 0.54], [0.42, 0.54]], p: [0.43, 0.53] },
    { el: 3, y: 0.29, linhas: [[0.56, 0.77], [0.70, 0.77]], p: [0.71, 0.76] },
    { el: 4, y: 0.28, linhas: [[0.82, 2], [0.84, 2]], p: [0.88, 2] },
  ];
  const frasesEl = [...sec.querySelectorAll(".afs-frase")];
  const leitura = sec.querySelector(".afs-leitura"), leituraNum = sec.querySelector(".afs-num");
  const final = sec.querySelector(".afs-final"), dica = sec.querySelector(".afs-dica"), barra = sec.querySelector(".afs-barra");

  /* ---------- ajudantes ---------- */
  const lim = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const faixa = (p, [a, b]) => lim((p - a) / (b - a));
  const mix = (a, b, t) => a + (b - a) * t;
  const suave = (t) => t * t * (3 - 2 * t);
  const sai = (t) => 1 - Math.pow(1 - t, 3);
  const entra = (t) => t * t;
  const elastico = (t) => t === 0 || t === 1 ? t : Math.pow(2, -9 * t) * Math.sin((t * 10 - 0.75) * 2.1) + 1;
  const rgba = (r, g, b, a) => `rgba(${r | 0},${g | 0},${b | 0},${a})`;
  const corMix = (c1, c2, t) => [mix(c1[0], c2[0], t), mix(c1[1], c2[1], t), mix(c1[2], c2[2], t)];
  const CIANO = [56, 189, 248], AZUL = [10, 92, 224], VERMELHO = [255, 61, 90], VERDE = [52, 211, 153];

  /* dados do gráfico (consumo ao longo do dia) — fixos, sem aleatório */
  const DADOS = [0.18, 0.15, 0.12, 0.12, 0.14, 0.3, 0.62, 0.55, 0.4, 0.36, 0.42, 0.58, 0.66, 0.5, 0.38, 0.34, 0.4, 0.46, 0.7, 0.78, 0.6, 0.44, 0.3, 0.22];
  const PICO_I = 15; // onde aparece o vazamento

  /* ---------- tamanho ---------- */
  let W = 0, H = 0, DPR = 1;
  function medir() {
    DPR = Math.min(2, window.devicePixelRatio || 1);
    W = palco.clientWidth; H = palco.clientHeight;
    canvas.width = Math.round(W * DPR); canvas.height = Math.round(H * DPR);
    ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
  }

  /* ---------- a gota ----------
     Contorno: ponta em cima + círculo embaixo, com um pouco de
     "balanço" de líquido (wob) e esticada pela velocidade (estica). */
  function caminhoGota(x, y, r, estica, wob, t) {
    const a = Math.sin(t * 2.3) * wob, b = Math.cos(t * 1.7) * wob;
    const alt = r * (1.55 + 0.5 * (estica - 1));       // altura da ponta
    const larg = r / Math.sqrt(estica);
    ctx.beginPath();
    ctx.moveTo(x + a * 0.3, y - alt);
    ctx.bezierCurveTo(x + larg * 0.25, y - alt * 0.62, x + larg * (1.02 + b * 0.04), y - r * 0.45, x + larg * (1 + a * 0.03), y + r * 0.08);
    ctx.bezierCurveTo(x + larg * (1 - b * 0.03), y + r * 0.72, x + larg * 0.55, y + r * (1 + a * 0.03), x, y + r * (1 + b * 0.02));
    ctx.bezierCurveTo(x - larg * 0.55, y + r * (1 - a * 0.03), x - larg * (1 + b * 0.03), y + r * 0.72, x - larg * (1 - a * 0.03), y + r * 0.08);
    ctx.bezierCurveTo(x - larg * (1.02 - b * 0.04), y - r * 0.45, x - larg * 0.25, y - alt * 0.62, x + a * 0.3, y - alt);
    ctx.closePath();
  }

  function desenharGota(x, y, r, estica, t, alfa = 1) {
    if (r < 0.5 || alfa <= 0) return;
    ctx.save();
    ctx.globalAlpha = alfa;
    // brilho em volta
    const halo = ctx.createRadialGradient(x, y, r * 0.2, x, y, r * 3.2);
    halo.addColorStop(0, "rgba(56,189,248,0.28)"); halo.addColorStop(1, "rgba(56,189,248,0)");
    ctx.fillStyle = halo; ctx.fillRect(x - r * 3.2, y - r * 3.6, r * 6.4, r * 7);
    // corpo: luz de cima-esquerda, fundo azul profundo
    caminhoGota(x, y, r, estica, 1, t);
    const g = ctx.createRadialGradient(x - r * 0.35, y - r * 0.35, r * 0.05, x, y + r * 0.2, r * 1.5);
    g.addColorStop(0, "#e8fbff"); g.addColorStop(0.25, "#7fdcff"); g.addColorStop(0.6, "#1c8df2"); g.addColorStop(1, "#0636a8");
    ctx.fillStyle = g; ctx.fill();
    // borda clara (refração)
    ctx.lineWidth = Math.max(1, r * 0.035); ctx.strokeStyle = "rgba(220,245,255,0.55)"; ctx.stroke();
    // reflexo grande (janela)
    ctx.save(); caminhoGota(x, y, r, estica, 1, t); ctx.clip();
    ctx.fillStyle = "rgba(255,255,255,0.75)";
    ctx.beginPath(); ctx.ellipse(x - r * 0.42, y - r * 0.18, r * 0.16, r * 0.34, -0.45, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = "rgba(255,255,255,0.9)";
    ctx.beginPath(); ctx.arc(x - r * 0.18, y - r * 0.62, r * 0.07, 0, Math.PI * 2); ctx.fill();
    // luz que volta por baixo
    const baixo = ctx.createLinearGradient(0, y + r * 0.3, 0, y + r);
    baixo.addColorStop(0, "rgba(125,211,252,0)"); baixo.addColorStop(1, "rgba(165,243,252,0.45)");
    ctx.fillStyle = baixo; ctx.fillRect(x - r * 1.2, y + r * 0.3, r * 2.4, r);
    ctx.restore();
    ctx.restore();
  }

  /* ---------- água / gráfico ----------
     A mesma linha é a superfície da água (ondas) e depois o gráfico. */
  function linhaY(xn, p, t, base, chartTop, chartBot) {
    // superfície com ondas: mais agitada logo após o impacto
    const agit = 1 - faixa(p, [T.impacto + 0.05, T.vira[1]]);
    const onda = Math.sin(xn * 9 + t * 1.6) * 4 + Math.sin(xn * 23 - t * 2.4) * 2 * agit + Math.sin(xn * 4 - t) * 3;
    // ondulação circular a partir do centro (impacto)
    const desde = p - T.impacto;
    let anel = 0;
    if (desde > 0 && desde < 0.22) {
      const d = Math.abs(xn - 0.5) * 2, frente = desde * 7;
      anel = Math.sin((d - frente) * 18) * 14 * Math.exp(-Math.abs(d - frente) * 5) * (1 - desde / 0.22);
    }
    const sup = base + onda + anel;
    // gráfico (interpolando os pontos)
    const f = xn * (DADOS.length - 1), i = Math.min(DADOS.length - 2, Math.floor(f)), u = suave(f - i);
    let v = mix(DADOS[i], DADOS[i + 1], u);
    // vazamento: um pico fino perto do PICO_I
    const vaz = suave(faixa(p, T.vaza)) * (1 - suave(faixa(p, T.fecha)));
    const dist = (f - PICO_I) / 1.1;
    v += vaz * 0.55 * Math.exp(-dist * dist) * (1 + 0.05 * Math.sin(t * 12));
    const graf = mix(chartBot, chartTop, v) + Math.sin(xn * 30 + t * 3) * 1.2;
    const m = suave(faixa(p, T.vira));
    return mix(sup, graf, m);
  }

  function desenharAgua(p, t) {
    const surge = sai(faixa(p, [0.08, 0.2]));
    const escoa = suave(faixa(p, T.escoa));
    if (surge <= 0 || escoa >= 1) return;
    const base = mix(H + 40, H * 0.7, surge);
    const chartTop = H * 0.42, chartBot = H * 0.84;
    const N = Math.max(80, Math.round(W / 8));
    const pts = [];
    for (let k = 0; k <= N; k++) {
      const xn = k / N;
      let y = linhaY(xn, p, t, base, chartTop, chartBot);
      y = mix(y, H + 60, escoa);                                // escoando
      pts.push([xn * W, y]);
    }
    const vaz = suave(faixa(p, T.vaza)) * (1 - suave(faixa(p, T.fecha)));
    const fechou = suave(faixa(p, T.fecha));
    const cor = corMix(corMix(CIANO, VERMELHO, vaz), VERDE, fechou * 0.0 + (p > T.fecha[0] ? fechou * 0.35 : 0));

    // preenchimento (água / área do gráfico)
    ctx.beginPath(); ctx.moveTo(0, H + 2);
    pts.forEach(([x, y]) => ctx.lineTo(x, y));
    ctx.lineTo(W, H + 2); ctx.closePath();
    const topo = Math.min(...pts.map((q) => q[1]));
    const g = ctx.createLinearGradient(0, topo, 0, H);
    g.addColorStop(0, rgba(cor[0], cor[1], cor[2], 0.42)); g.addColorStop(0.35, "rgba(10,92,224,0.28)"); g.addColorStop(1, "rgba(2,10,23,0.0)");
    ctx.fillStyle = g; ctx.fill();

    // grade do gráfico
    const grade = suave(faixa(p, [T.vira[0] + 0.04, T.vira[1]])) * (1 - escoa);
    if (grade > 0) {
      ctx.save(); ctx.globalAlpha = grade * 0.5; ctx.strokeStyle = "rgba(127,182,238,0.25)"; ctx.lineWidth = 1;
      for (let k = 0; k <= 4; k++) { const y = mix(chartBot, chartTop, k / 4); ctx.beginPath(); ctx.moveTo(W * 0.04, y); ctx.lineTo(W * 0.96, y); ctx.stroke(); }
      ctx.fillStyle = "rgba(169,198,234,0.9)"; ctx.font = "700 11px Nunito, sans-serif"; ctx.textAlign = "center";
      ["00h", "06h", "12h", "18h", "24h"].forEach((h, k) => ctx.fillText(h, W * (0.02 + k * 0.24), chartBot + 22));
      ctx.restore();
    }

    // linha brilhante (superfície / gráfico) com degradê de cor no vazamento
    ctx.save();
    ctx.lineJoin = "round"; ctx.lineCap = "round";
    ctx.shadowColor = rgba(cor[0], cor[1], cor[2], 0.9); ctx.shadowBlur = 18;
    ctx.lineWidth = mix(2.5, 3.5, suave(faixa(p, T.vira)));
    const lg = ctx.createLinearGradient(0, 0, W, 0);
    const xp = PICO_I / (DADOS.length - 1);
    lg.addColorStop(0, rgba(CIANO[0], CIANO[1], CIANO[2], 1));
    lg.addColorStop(lim(xp - 0.08), rgba(CIANO[0], CIANO[1], CIANO[2], 1));
    lg.addColorStop(xp, rgba(cor[0], cor[1], cor[2], 1));
    lg.addColorStop(lim(xp + 0.08), rgba(CIANO[0], CIANO[1], CIANO[2], 1));
    lg.addColorStop(1, rgba(CIANO[0], CIANO[1], CIANO[2], 1));
    ctx.strokeStyle = lg;
    ctx.beginPath(); pts.forEach(([x, y], k) => (k ? ctx.lineTo(x, y) : ctx.moveTo(x, y))); ctx.stroke();
    ctx.restore();

    // ponto "ao vivo" no fim do gráfico
    const vivo = grade;
    if (vivo > 0.05) {
      const [x, y] = pts[Math.round(N * 0.995)];
      const pulso = (t * 1.2) % 1;
      ctx.fillStyle = rgba(56, 189, 248, vivo * (1 - pulso) * 0.6);
      ctx.beginPath(); ctx.arc(x - 6, y, 6 + pulso * 16, 0, Math.PI * 2); ctx.fill();
      ctx.fillStyle = rgba(234, 243, 255, vivo); ctx.beginPath(); ctx.arc(x - 6, y, 5, 0, Math.PI * 2); ctx.fill();
    }

    // vazamento: gotas pingando do pico + válvula
    const xPico = xp * W, yPico = linhaY(xp, p, t, base, chartTop, chartBot);
    if (vaz > 0.15) {
      for (let k = 0; k < 4; k++) {
        const c = (t * 0.9 + k / 4) % 1;
        const yy = yPico + 10 + entra(c) * (chartBot - yPico + 40);
        desenharGotinha(xPico + Math.sin(k * 7) * 6, yy, 5 * vaz * (1 - c * 0.4), VERMELHO, vaz * (1 - c));
      }
    }
    const v = sai(faixa(p, T.valvula)) * (1 - suave(faixa(p, [T.fecha[1] + 0.03, T.fecha[1] + 0.07])));
    if (v > 0) desenharValvula(xPico, yPico - 58, v, fechou, t);
  }

  function desenharGotinha(x, y, r, c, a) {
    if (r <= 0.3 || a <= 0) return;
    ctx.save(); ctx.globalAlpha = a;
    ctx.fillStyle = rgba(c[0], c[1], c[2], 1);
    ctx.beginPath(); ctx.moveTo(x, y - r * 1.8);
    ctx.quadraticCurveTo(x + r, y - r * 0.4, x + r, y + r * 0.1);
    ctx.arc(x, y + r * 0.1, r, 0, Math.PI);
    ctx.quadraticCurveTo(x - r, y - r * 0.4, x, y - r * 1.8);
    ctx.fill(); ctx.restore();
  }

  function desenharValvula(x, y, aparece, fechou, t) {
    const s = elastico(aparece);
    const cor = corMix(VERMELHO, VERDE, fechou);
    ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
    // haste até a linha
    ctx.strokeStyle = "rgba(169,198,234,0.6)"; ctx.lineWidth = 3;
    ctx.beginPath(); ctx.moveTo(0, 26); ctx.lineTo(0, 52); ctx.stroke();
    // disco
    ctx.shadowColor = rgba(cor[0], cor[1], cor[2], 0.8); ctx.shadowBlur = 24;
    ctx.fillStyle = "#0b1f3d"; ctx.beginPath(); ctx.arc(0, 0, 30, 0, Math.PI * 2); ctx.fill();
    ctx.shadowBlur = 0;
    ctx.lineWidth = 4; ctx.strokeStyle = rgba(cor[0], cor[1], cor[2], 1); ctx.stroke();
    // volante girando enquanto fecha
    ctx.save(); ctx.rotate(-fechou * Math.PI * 1.6);
    ctx.lineWidth = 5; ctx.lineCap = "round";
    ctx.beginPath(); ctx.moveTo(-17, 0); ctx.lineTo(17, 0); ctx.moveTo(0, -17); ctx.lineTo(0, 17); ctx.stroke();
    ctx.restore();
    ctx.fillStyle = "#eaf3ff"; ctx.beginPath(); ctx.arc(0, 0, 5, 0, Math.PI * 2); ctx.fill();
    // check verde ao fechar
    if (fechou > 0.85) {
      const c = (fechou - 0.85) / 0.15;
      ctx.strokeStyle = rgba(VERDE[0], VERDE[1], VERDE[2], c); ctx.lineWidth = 5;
      ctx.beginPath(); ctx.moveTo(40, -4); ctx.lineTo(48, 4); ctx.lineTo(64, -12); ctx.stroke();
    }
    ctx.restore();
  }

  /* ---------- espirro do impacto ---------- */
  const PINGOS = Array.from({ length: 16 }, (_, i) => {
    const lado = i % 2 ? 1 : -1, k = i / 16;
    return { vx: lado * (0.25 + 0.75 * ((i * 37) % 11) / 11), vy: 0.8 + ((i * 53) % 13) / 13 * 1.1, r: 4 + ((i * 29) % 8) };
  });
  function desenharEspirro(p, t) {
    const s = faixa(p, T.espirro);
    if (s <= 0 || s >= 1) return;
    const x0 = W / 2, y0 = H * 0.7, esc = Math.min(W, H) * 0.46;
    // coroa de água: jatos finos que sobem, se abrem e caem, com um pingo na ponta
    const coroa = Math.sin(lim(s * 1.15) * Math.PI);
    if (coroa > 0) {
      ctx.save();
      // anel de espuma na superfície
      ctx.strokeStyle = `rgba(165,243,252,${0.55 * (1 - s)})`; ctx.lineWidth = 2;
      ctx.beginPath(); ctx.ellipse(x0, y0, esc * (0.25 + s * 0.9), esc * (0.05 + s * 0.12), 0, 0, Math.PI * 2); ctx.stroke();
      for (let k = 0; k < 11; k++) {
        const u = (k / 10) * 2 - 1;                          // -1 .. 1
        const bx = x0 + u * esc * (0.22 + s * 0.35);
        const alto = esc * (0.32 + 0.28 * Math.abs(Math.sin(k * 2.7))) * coroa * (1 - Math.abs(u) * 0.35);
        const inclina = u * esc * 0.18 * s;
        const tx = bx + inclina, ty = y0 - alto;
        const larg = 5 + 3 * (1 - Math.abs(u));
        const g = ctx.createLinearGradient(0, ty, 0, y0);
        g.addColorStop(0, "rgba(207,250,254,0.95)"); g.addColorStop(1, "rgba(56,189,248,0.15)");
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.moveTo(bx - larg, y0);
        ctx.quadraticCurveTo(bx - larg * 0.3 + inclina * 0.5, y0 - alto * 0.55, tx - 1.2, ty);
        ctx.lineTo(tx + 1.2, ty);
        ctx.quadraticCurveTo(bx + larg * 0.3 + inclina * 0.5, y0 - alto * 0.55, bx + larg, y0);
        ctx.closePath(); ctx.fill();
        // pingo na ponta, que se solta no fim
        const solta = lim((s - 0.45) / 0.55);
        const dx = tx + inclina * solta * 0.8, dy = ty - alto * 0.25 * Math.sin(solta * Math.PI) + esc * 0.9 * solta * solta;
        if (dy < y0) desenharGotinha(dx, dy, 3.5 + 2 * (1 - Math.abs(u)), [207, 250, 254], 1 - solta * 0.6);
      }
      ctx.restore();
    }
    // pingos voando em parábola
    PINGOS.forEach((q) => {
      const x = x0 + q.vx * esc * s * 1.4;
      const y = y0 - q.vy * esc * s * 1.6 + esc * 2.4 * s * s;
      const a = 1 - entra(s);
      if (y < y0 + 4) desenharGotinha(x, y, q.r * (1 - s * 0.5), [125, 211, 252], a);
    });
  }

  /* ---------- quadro inteiro ---------- */
  function desenhar(p, t) {
    ctx.clearRect(0, 0, W, H);
    const r0 = Math.min(W, H) * 0.12;

    // estrelinhas de bolhas subindo ao fundo (bem sutis)
    ctx.save();
    for (let k = 0; k < 26; k++) {
      const x = ((k * 97) % 100) / 100 * W;
      const y = H - (((t * 18 * (0.4 + (k % 5) * 0.15) + k * 61) % (H + 40)));
      ctx.fillStyle = `rgba(127,182,238,${0.05 + (k % 4) * 0.025})`;
      ctx.beginPath(); ctx.arc(x, y, 1.2 + (k % 3), 0, Math.PI * 2); ctx.fill();
    }
    ctx.restore();

    desenharAgua(p, t);

    // GOTA 1: flutuando -> caindo -> some no impacto
    const q = faixa(p, T.queda);
    if (p < T.impacto + 0.005) {
      const flut = Math.sin(t * 1.4) * 8 * (1 - q);
      const y = mix(H * 0.5, H * 0.7 - r0 * 0.6, entra(q)) + flut;
      const r = r0 * mix(1, 0.72, q);
      const vel = q > 0 && q < 1 ? q : 0;
      desenharGota(W / 2, y, r, 1 + vel * 0.55, t, 1);
    }
    desenharEspirro(p, t);

    // GOTA 2: no final, a água escoa e sobe uma gota nova
    const sobe = sai(faixa(p, [T.escoa[0] + 0.04, T.anel[0] + 0.04]));
    if (sobe > 0) {
      // a gota final fica no espaço livre ENTRE a frase "Água bem cuidada..." e os botões,
      // e encolhe o quanto precisar para o anel não encostar em nenhum dos dois
      const cv = canvas.getBoundingClientRect();
      const fraseP = frasesEl[4] && frasesEl[4].querySelector("p");
      let alvoY = H * 0.64, rMax = r0 * 0.82;
      if (fraseP && final) {
        const topo = fraseP.getBoundingClientRect().bottom - cv.top + 14;
        const baixo = final.offsetTop - 14;
        if (baixo > topo) {
          const meia = (baixo - topo) / 2;
          rMax = Math.min(rMax, meia / 2.15);              // anel externo = 2,05 x raio
          alvoY = topo + meia + rMax * 0.25;                // centro do anel = y - 0,25 r
        }
      }
      const y = mix(H + r0 * 2, alvoY, sobe) + Math.sin(t * 1.4) * 4 * sobe;
      const r = rMax * mix(0.6, 1, sobe);
      const estica = 1 + (1 - sobe) * 0.6;
      // anel da marca desenhando em volta
      const anel = suave(faixa(p, T.anel));
      if (anel > 0) {
        ctx.save();
        ctx.lineWidth = 3; ctx.lineCap = "round";
        ctx.strokeStyle = "rgba(56,189,248,0.9)"; ctx.shadowColor = "rgba(56,189,248,0.8)"; ctx.shadowBlur = 16;
        ctx.beginPath(); ctx.arc(W / 2, y - r * 0.25, r * 1.75, -Math.PI / 2, -Math.PI / 2 + anel * Math.PI * 2); ctx.stroke();
        ctx.shadowBlur = 0; ctx.globalAlpha = 0.35 * anel; ctx.lineWidth = 1.5;
        ctx.beginPath(); ctx.arc(W / 2, y - r * 0.25, r * 2.05, Math.PI / 2, Math.PI / 2 + anel * Math.PI * 2); ctx.stroke();
        ctx.restore();
      }
      desenharGota(W / 2, y, r, estica, t, sobe);
    }
  }

  /* ---------- textos e HTML ---------- */
  function atualizarHTML(p) {
    FRASES.forEach((f) => {
      const el = frasesEl[f.el];
      // posição medida da barra de menu para baixo (a barra fixa não cobre o texto)
      el.style.top = `calc(var(--afs-topo, 0px) + (100% - var(--afs-topo, 0px)) * ${f.y})`;
      el.querySelectorAll(".afs-linha > b").forEach((b, k) => {
        const [a, z] = f.linhas[k];
        const ent = a < 0 ? 1 : sai(lim((p - a) / 0.045));
        const sa = entra(lim((p - (z - 0.03)) / 0.04));
        b.style.transform = `translateY(${(1 - ent) * 120 - sa * 120}%)`;
        // fora da tela de vez (senão o acento de "É"/"Á" aparece por baixo de outra frase)
        b.style.visibility = ent > 0.001 && sa < 0.999 ? "visible" : "hidden";
      });
      const [pa, pz] = f.p;
      const o = (pa < 0 ? 1 : lim((p - pa) / 0.03)) * (1 - lim((p - (pz - 0.02)) / 0.025));
      const par = el.querySelector("p");
      par.style.opacity = o; par.style.transform = `translateY(${(1 - o) * 12}px)`;
    });
    // contador de vazão (sobe com o gráfico; dispara no vazamento; zera ao fechar)
    const mostra = lim((p - 0.42) / 0.03) * (1 - lim((p - 0.76) / 0.03));
    leitura.style.opacity = mostra;
    const vaz = suave(faixa(p, T.vaza)) * (1 - suave(faixa(p, T.fecha)));
    const base = 6.8 * suave(faixa(p, T.vira)) * (1 - suave(faixa(p, T.fecha)) * 0.6);
    leituraNum.textContent = (base + vaz * 11.5).toFixed(1).replace(".", ",");
    leituraNum.style.color = vaz > 0.3 ? "#ff6b80" : p > T.fecha[1] ? "#34d399" : "#eaf3ff";
    const fim = lim((p - 0.9) / 0.04);
    final.style.opacity = fim; final.style.pointerEvents = fim > 0.9 ? "auto" : "none";
    final.style.transform = `translate(-50%, ${(1 - fim) * 20}px)`;
    dica.style.opacity = 1 - lim(p / 0.03);
    barra.style.transform = `scaleX(${p})`;
  }

  /* ---------- rolagem -> progresso (suavizado) ---------- */
  let alvo = 0, atual = 0, visivel = true, rodando = false;
  const fixo = new URLSearchParams(location.search).get("afs");
  function lerRolagem() {
    if (fixo !== null) { alvo = lim(parseFloat(fixo) || 0); return; }
    const r = sec.getBoundingClientRect();
    alvo = lim(-r.top / Math.max(1, sec.offsetHeight - innerHeight));
  }
  function quadro(ms) {
    atual = reduzir ? alvo : atual + (alvo - atual) * 0.16;
    if (Math.abs(alvo - atual) < 0.0002) atual = alvo;
    const t = reduzir ? 0 : ms / 1000;
    desenhar(atual, t);
    atualizarHTML(atual);
    if (visivel) requestAnimationFrame(quadro); else rodando = false;
  }
  function ligar() { if (!rodando) { rodando = true; requestAnimationFrame(quadro); } }

  // só anima enquanto a seção está na tela (economiza bateria)
  new IntersectionObserver((e) => { visivel = e[0].isIntersecting; if (visivel) ligar(); }).observe(sec);
  addEventListener("scroll", lerRolagem, { passive: true });
  addEventListener("resize", () => { medir(); lerRolagem(); });
  medir(); lerRolagem(); atual = alvo; ligar();
})();
