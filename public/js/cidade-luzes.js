/* =====================================================
   CIDADE 3D — LUZES
   1) Centro empresarial estilo Times Square: telões de LED
      animados nas torres, letreiro corrido na torre redonda
      e luz colorida refletindo na praça (forte à noite).
   2) Área agrícola iluminada: postes na estrada de terra,
      holofotes no celeiro, torre de luz no pivô e nos campos.
   Liga sozinho com o botão Dia/Noite da página.
   ===================================================== */

function iniciar() {
  const C = window.Cidade3D;
  if (!C || !C.scene) return;
  const { THREE, scene } = C;
  const noite = () => (C.noite ? C.noite() : false);

  const FONTE = "'Orbitron', 'Bebas Neue', Arial Black, sans-serif";
  const telas = [];        // telões que precisam ser redesenhados
  const brilhos = [];      // manchas de luz no chão (só à noite)
  const luzes = [];        // PointLights novas: { l, max }
  const lampadas = [];     // materiais das lâmpadas (acendem à noite)

  /* ---------------- utilidades ---------------- */
  function telaCanvas(w, h) {
    const cv = document.createElement("canvas");
    cv.width = w; cv.height = h;
    const tex = new THREE.CanvasTexture(cv);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 4;
    return { cv, g: cv.getContext("2d"), tex };
  }
  function matTela(tex) {
    // MeshBasic + sem tone mapping: o LED fica realmente brilhante (e pega o bloom)
    return new THREE.MeshBasicMaterial({ map: tex, toneMapped: false, side: THREE.DoubleSide });
  }
  function moldura(w, h, x, y, z, ry) {
    const m = new THREE.Mesh(new THREE.BoxGeometry(w + 1.4, h + 1.4, 0.8), new THREE.MeshStandardMaterial({ color: 0x0d1018, roughness: 0.6, metalness: 0.4 }));
    m.position.set(x, y, z);
    m.rotation.y = ry;
    m.translateZ(-0.5);
    m.castShadow = true;
    scene.add(m);
  }

  /* ---------------- anúncios dos telões ---------------- */
  const ANUNCIOS = [
    function aquaflow(g, w, h, t) {
      const gr = g.createLinearGradient(0, 0, 0, h);
      gr.addColorStop(0, "#021a3d"); gr.addColorStop(1, "#0a5bd8");
      g.fillStyle = gr; g.fillRect(0, 0, w, h);
      // ondas
      for (let k = 0; k < 3; k++) {
        g.beginPath();
        g.moveTo(0, h);
        for (let x = 0; x <= w; x += 8) g.lineTo(x, h * (0.72 + k * 0.08) + Math.sin(x / 40 + t * 2.4 + k) * 10);
        g.lineTo(w, h); g.closePath();
        g.fillStyle = `rgba(56,189,248,${0.35 - k * 0.08})`; g.fill();
      }
      // gota
      const cx = w * 0.5, cy = h * 0.3 + Math.sin(t * 3) * 6;
      g.beginPath(); g.moveTo(cx, cy - 46);
      g.bezierCurveTo(cx + 40, cy + 4, cx + 30, cy + 42, cx, cy + 42);
      g.bezierCurveTo(cx - 30, cy + 42, cx - 40, cy + 4, cx, cy - 46);
      g.fillStyle = "#7dd3fc"; g.fill();
      g.textAlign = "center";
      g.fillStyle = "#ffffff"; g.font = `900 ${h * 0.17}px ${FONTE}`; g.fillText("AQUAFLOW", w / 2, h * 0.66);
      g.fillStyle = "#bae6fd"; g.font = `700 ${h * 0.065}px ${FONTE}`; g.fillText("CADA GOTA CONTA", w / 2, h * 0.78);
    },
    function grapedev(g, w, h, t) {
      g.fillStyle = "#12002b"; g.fillRect(0, 0, w, h);
      for (let i = 0; i < 9; i++) {
        const a = t * 0.8 + i * 0.7;
        g.beginPath(); g.arc(w / 2 + Math.cos(a) * w * 0.38, h / 2 + Math.sin(a * 1.3) * h * 0.32, 30 + (i % 3) * 14, 0, Math.PI * 2);
        g.fillStyle = `hsla(${270 + i * 8},90%,60%,0.35)`; g.fill();
      }
      // cacho de uva
      const cx = w / 2, cy = h * 0.3, r = h * 0.045;
      [[0, 0], [-2, 0], [2, 0], [-1, 1.7], [1, 1.7], [0, 3.4]].forEach(([dx, dy]) => {
        g.beginPath(); g.arc(cx + dx * r, cy + dy * r, r, 0, Math.PI * 2); g.fillStyle = "#c084fc"; g.fill();
      });
      g.textAlign = "center";
      g.fillStyle = "#fff"; g.font = `900 ${h * 0.16}px ${FONTE}`; g.fillText("GRAPEDEV", w / 2, h * 0.7);
      g.fillStyle = "#e9d5ff"; g.font = `700 ${h * 0.058}px ${FONTE}`; g.fillText("INOVANDO HOJE · CRIANDO O AMANHÃ", w / 2, h * 0.82);
    },
    function nex(g, w, h, t) {
      const gr = g.createRadialGradient(w / 2, h * 0.4, 10, w / 2, h * 0.4, w * 0.6);
      gr.addColorStop(0, "#3b0f7a"); gr.addColorStop(1, "#05010f");
      g.fillStyle = gr; g.fillRect(0, 0, w, h);
      // visor do Nex
      const cx = w / 2, cy = h * 0.36, vw = h * 0.42, vh = h * 0.26;
      g.fillStyle = "#05010f"; g.strokeStyle = "#22d3ee"; g.lineWidth = 6;
      g.beginPath(); g.roundRect(cx - vw / 2, cy - vh / 2, vw, vh, vh / 2); g.fill(); g.stroke();
      const piscar = (t % 4) < 0.15 ? 0.15 : 1;
      g.strokeStyle = "#e0e7ff"; g.lineWidth = 9; g.lineCap = "round";
      for (const s of [-1, 1]) { g.beginPath(); g.ellipse(cx + s * vw * 0.2, cy + 6, vw * 0.1, vh * 0.22 * piscar, 0, Math.PI * 1.1, Math.PI * 1.9); g.stroke(); }
      g.textAlign = "center";
      g.fillStyle = "#fff"; g.font = `900 ${h * 0.15}px ${FONTE}`; g.fillText("NEX", w / 2, h * 0.72);
      g.fillStyle = "#a5f3fc"; g.font = `700 ${h * 0.06}px ${FONTE}`; g.fillText("É SÓ CHAMAR: \"NEX!\"", w / 2, h * 0.84);
    },
    function perdas(g, w, h, t) {
      g.fillStyle = (Math.floor(t * 2) % 2) ? "#2a0004" : "#3a0008"; g.fillRect(0, 0, w, h);
      g.textAlign = "center";
      g.fillStyle = "#fecaca"; g.font = `900 ${h * 0.34}px ${FONTE}`; g.fillText("40%", w / 2, h * 0.5);
      g.fillStyle = "#fff"; g.font = `700 ${h * 0.065}px ${FONTE}`;
      g.fillText("DA ÁGUA TRATADA SE PERDE", w / 2, h * 0.68);
      g.fillStyle = "#fca5a5"; g.fillText("O AQUAFLOW AVISA ANTES", w / 2, h * 0.8);
    },
    function equalizador(g, w, h, t) {
      g.fillStyle = "#020617"; g.fillRect(0, 0, w, h);
      const n = 16, bw = w / n;
      for (let i = 0; i < n; i++) {
        const v = 0.25 + 0.7 * Math.abs(Math.sin(t * 3 + i * 0.55) * Math.cos(t * 1.7 + i * 0.3));
        g.fillStyle = `hsl(${180 + i * 9},95%,55%)`;
        g.fillRect(i * bw + 4, h * (1 - v), bw - 8, h * v);
      }
      g.textAlign = "center";
      g.fillStyle = "#fff"; g.font = `900 ${h * 0.13}px ${FONTE}`; g.fillText("CIDADE 3D", w / 2, h * 0.22);
    },
  ];

  function telao(w, h, x, y, z, ry, inicio) {
    const { cv, g, tex } = telaCanvas(320, Math.round((320 * h) / w));
    const m = new THREE.Mesh(new THREE.PlaneGeometry(w, h), matTela(tex));
    m.position.set(x, y, z);
    m.rotation.y = ry;
    scene.add(m);
    moldura(w, h, x, y, z, ry);
    telas.push({ m, cv, g, tex, w: cv.width, h: cv.height, ad: inicio % ANUNCIOS.length, fase: inicio * 1.7 });
  }

  /* ================= 1) TIMES SQUARE ================= */
  // torres retas do centro empresarial: [x, z, largura, profundidade]
  // as de z=-205 olham para a praça pelo lado +z; as de z=-63 pelo lado -z
  const TORRES = [
    [-250, -205, 38, 38, 1], [-90, -205, 40, 34, 1],
    [-250, -63, 36, 40, -1], [-170, -63, 44, 36, -1], [-90, -63, 36, 36, -1],
  ];
  let k = 0;
  for (const [x, z, w, d, lado] of TORRES) {
    const fz = z + lado * (d / 2 + 1.6), ry = lado > 0 ? 0 : Math.PI;
    telao(w - 6, (w - 6) * 0.62, x, 26, fz, ry, k++);        // telão grande
    telao((w - 6) * 0.7, (w - 6) * 0.28, x, 49, fz, ry, k++); // faixa menor acima
    // telão vertical na esquina, virado para a rua lateral
    const sx = x < -170 ? -1 : 1;
    if (x !== -170) telao(10, 26, x + sx * (w / 2 + 1.6), 30, z, sx > 0 ? Math.PI / 2 : -Math.PI / 2, k++);
  }

  // letreiro corrido (ticker) em volta da torre redonda
  const ticker = (() => {
    const { cv, g, tex } = telaCanvas(2048, 64);
    tex.wrapS = THREE.RepeatWrapping;
    tex.repeat.set(2, 1);
    g.fillStyle = "#000"; g.fillRect(0, 0, cv.width, cv.height);
    g.font = `900 40px ${FONTE}`; g.textBaseline = "middle";
    const frase = "  AQUAFLOW • MONITORAMENTO EM TEMPO REAL • GRAPEDEV • CADA GOTA CONTA • NEX ONLINE • ECONOMIZE ÁGUA •";
    let x = 0;
    const cores = ["#22d3ee", "#facc15", "#f472b6", "#a78bfa", "#4ade80"];
    frase.split("•").forEach((p, i) => {
      g.fillStyle = cores[i % cores.length];
      g.fillText(p + "•", x, 34);
      x += g.measureText(p + "•").width;
    });
    const r = 21.4;
    for (const y of [34, 96]) {
      const m = new THREE.Mesh(new THREE.CylinderGeometry(r, r, 4.2, 64, 1, true), matTela(tex));
      m.position.set(-170, y, -207);
      scene.add(m);
    }
    return tex;
  })();

  // luz colorida da praça (rosa, ciano, âmbar) — o "banho" de cor da Times Square
  for (const [cor, x, z] of [[0xff3fa4, -210, -150], [0x22d3ee, -130, -150], [0xffb020, -170, -110]]) {
    const l = new THREE.PointLight(cor, 0, 170, 1.5);
    l.position.set(x, 14, z);
    scene.add(l);
    luzes.push({ l, max: 900, dia: 0 });
  }

  /* ================= 2) ÁREA AGRÍCOLA ================= */
  const texBrilho = (() => {
    const { cv, g, tex } = telaCanvas(128, 128);
    const gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
    gr.addColorStop(0, "rgba(255,255,255,1)"); gr.addColorStop(0.35, "rgba(255,255,255,.45)"); gr.addColorStop(1, "rgba(255,255,255,0)");
    g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
    return tex;
  })();
  function manchaLuz(x, z, raio, cor, forca = 0.55) {
    const mat = new THREE.MeshBasicMaterial({ map: texBrilho, color: cor, transparent: true, opacity: 0, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false });
    const m = new THREE.Mesh(new THREE.PlaneGeometry(raio * 2, raio * 2), mat);
    m.rotation.x = -Math.PI / 2;
    m.position.set(x, 0.9, z);
    m.renderOrder = 2;
    scene.add(m);
    brilhos.push({ mat, forca });
  }
  const matPoste = new THREE.MeshStandardMaterial({ color: 0x3a3f47, roughness: 0.6, metalness: 0.5 });
  const geoPoste = new THREE.CylinderGeometry(0.45, 0.6, 1, 8);
  function poste(x, z, alt, cor = 0xffd59a, raio = 26) {
    const p = new THREE.Mesh(geoPoste, matPoste);
    p.scale.y = alt; p.position.set(x, alt / 2, z); p.castShadow = true;
    scene.add(p);
    const braco = new THREE.Mesh(new THREE.BoxGeometry(4, 0.4, 0.4), matPoste);
    braco.position.set(x + 1.8, alt, z);
    scene.add(braco);
    const lm = new THREE.MeshStandardMaterial({ color: 0xfff6dc, emissive: cor, emissiveIntensity: 0 });
    const lamp = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.7, 1.4), lm);
    lamp.position.set(x + 3.4, alt - 0.4, z);
    scene.add(lamp);
    lampadas.push(lm);
    manchaLuz(x + 3.4, z, raio, cor);
  }
  // postes ao longo da estrada de terra (z ≈ 312), do lado oposto à cerca
  for (let x = 165; x <= 600; x += 48) poste(x, 303, 13);
  // postes entre os talhões
  for (const z of [392, 467, 543]) poste(150, z, 13);
  // holofotes altos: celeiro, pivô central e campos (luz branca fria de lavoura)
  const torreLuz = (x, z, alt, cor, max, raioMancha) => {
    poste(x, z, alt, cor, raioMancha);
    const l = new THREE.PointLight(cor, 0, 260, 1.5);
    l.position.set(x + 3.4, alt + 4, z);
    scene.add(l);
    luzes.push({ l, max, dia: 0 });
  };
  torreLuz(497, 336, 24, 0xffe2b0, 1400, 40);   // celeiro
  torreLuz(606, 470, 28, 0xe8f4ff, 1600, 55);   // pivô de irrigação
  torreLuz(295, 415, 26, 0xf1f7ff, 1400, 60);   // campos de cima
  torreLuz(295, 518, 26, 0xf1f7ff, 1400, 60);   // campos de baixo

  /* ================= LOOP ================= */
  let nivel = noite() ? 1 : 0;       // 0 = dia, 1 = noite (transição suave)
  let ultimoDesenho = 0;
  const relogio = new THREE.Clock();
  (function loop() {
    requestAnimationFrame(loop);
    const dt = Math.min(relogio.getDelta(), 0.05), t = relogio.elapsedTime;
    nivel += ((noite() ? 1 : 0) - nivel) * Math.min(1, dt * 3);

    // telões: de dia ficam acesos mas mais fracos; à noite, brilho total
    const brilho = 0.62 + 0.38 * nivel;
    for (const s of telas) s.m.material.color.setScalar(brilho);
    ticker.offset.x = (t * 0.035) % 1;

    for (const { l, max, dia } of luzes) l.intensity = dia + (max - dia) * nivel;
    for (const b of brilhos) b.mat.opacity = b.forca * nivel;
    for (const m of lampadas) m.emissiveIntensity = 3.2 * nivel;

    // redesenha os telões ~10x por segundo (leve para o computador)
    if (t - ultimoDesenho > 0.1) {
      ultimoDesenho = t;
      for (const s of telas) {
        const tt = t + s.fase;
        const ad = Math.floor(tt / 5 + s.ad) % ANUNCIOS.length;
        s.g.save();
        ANUNCIOS[ad](s.g, s.w, s.h, tt);
        s.g.restore();
        // transição: faixa clara varrendo a tela na troca de anúncio
        const troca = (tt / 5) % 1;
        if (troca < 0.06) { s.g.fillStyle = "rgba(255,255,255,.85)"; s.g.fillRect(0, 0, s.w * (troca / 0.06), s.h); }
        // textura de pixels de LED
        s.g.fillStyle = "rgba(0,0,0,.18)";
        for (let y = 0; y < s.h; y += 4) s.g.fillRect(0, y, s.w, 1);
        s.tex.needsUpdate = true;
      }
    }
  })();
}

if (window.Cidade3D && window.Cidade3D.scene) iniciar();
else window.addEventListener("cidade3d-pronta", iniciar, { once: true });
