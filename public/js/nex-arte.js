/* =====================================================
   NEX — ARTE VETORIAL
   Expressões (olhos no visor) e o Nex de costas / celular.
   Coordenadas dos olhos medidas no Nex.png (1024 x 1536).
   ===================================================== */
(function () {
  "use strict";

  const OLHO_E = { x: 422, y: 360 };
  const OLHO_D = { x: 602, y: 360 };

  function arco(cx, cy, larg, alt, para = "cima") {
    // "cima" = sorriso de olho fechado feliz (∩), "baixo" = olho dormindo (∪)
    const s = para === "cima" ? -1 : 1;
    return `M${cx - larg} ${cy + (s * -alt) / 2} Q${cx} ${cy + s * alt * 1.1} ${cx + larg} ${cy + (s * -alt) / 2}`;
  }

  function estrela(cx, cy, r) {
    let d = "";
    for (let i = 0; i < 10; i++) {
      const ang = -Math.PI / 2 + (i * Math.PI) / 5;
      const rr = i % 2 === 0 ? r : r * 0.45;
      d += (i ? "L" : "M") + (cx + rr * Math.cos(ang)).toFixed(1) + " " + (cy + rr * Math.sin(ang)).toFixed(1);
    }
    return d + "Z";
  }

  function coracao(cx, cy, r) {
    return `M${cx} ${cy + r * 0.9} C${cx - r * 1.6} ${cy - r * 0.2} ${cx - r * 0.7} ${cy - r * 1.3} ${cx} ${cy - r * 0.35} C${cx + r * 0.7} ${cy - r * 1.3} ${cx + r * 1.6} ${cy - r * 0.2} ${cx} ${cy + r * 0.9}Z`;
  }

  const L = OLHO_E, R = OLHO_D;
  const traco = 'fill="none" stroke="url(#nxEyeGrad)" stroke-width="24" stroke-linecap="round" filter="url(#nxEyeGlow)"';
  const preench = 'fill="url(#nxEyeGrad)" filter="url(#nxEyeGlow)"';

  const EXPRESSOES = {
    // olhos originais da arte (sem cobertura)
    feliz: "",
    fechado: `<path d="${arco(L.x, L.y + 10, 46, 26, "baixo")}" ${traco}/><path d="${arco(R.x, R.y + 10, 46, 26, "baixo")}" ${traco}/>`,
    sono: `<path d="M${L.x - 44} ${L.y + 14} L${L.x + 44} ${L.y + 18}" ${traco}/><path d="M${R.x - 44} ${R.y + 18} L${R.x + 44} ${R.y + 14}" ${traco}/>`,
    entediado: `<path d="M${L.x - 46} ${L.y} L${L.x + 46} ${L.y} Q${L.x + 44} ${L.y + 36} ${L.x} ${L.y + 38} Q${L.x - 44} ${L.y + 36} ${L.x - 46} ${L.y}Z" ${preench}/>
                <path d="M${R.x - 46} ${R.y} L${R.x + 46} ${R.y} Q${R.x + 44} ${R.y + 36} ${R.x} ${R.y + 38} Q${R.x - 44} ${R.y + 36} ${R.x - 46} ${R.y}Z" ${preench}/>`,
    surpreso: `<ellipse cx="${L.x}" cy="${L.y}" rx="34" ry="44" ${preench}/><ellipse cx="${R.x}" cy="${R.y}" rx="34" ry="44" ${preench}/>`,
    animado: `<path d="${estrela(L.x, L.y, 52)}" ${preench}/><path d="${estrela(R.x, R.y, 52)}" ${preench}/>`,
    amor: `<path d="${coracao(L.x, L.y, 40)}" ${preench}/><path d="${coracao(R.x, R.y, 40)}" ${preench}/>`,
    pensando: `<path d="${arco(L.x, L.y, 44, 30, "cima")}" ${traco}/><ellipse cx="${R.x + 14}" cy="${R.y - 14}" rx="26" ry="32" ${preench}/>`,
    concentrado: `<ellipse cx="${L.x - 14}" cy="${L.y + 26}" rx="34" ry="16" ${preench}/><ellipse cx="${R.x - 14}" cy="${R.y + 26}" rx="34" ry="16" ${preench}/>`,
    triste: `<path d="M${L.x - 44} ${L.y + 6} Q${L.x} ${L.y - 30} ${L.x + 44} ${L.y + 22}" ${traco}/><path d="M${R.x - 44} ${R.y + 22} Q${R.x} ${R.y - 30} ${R.x + 44} ${R.y + 6}" ${traco}/>`,
    piscadinha: `<path d="${arco(L.x, L.y, 46, 34, "cima")}" ${traco}/><path d="M${R.x - 44} ${R.y + 12} L${R.x + 44} ${R.y + 12}" ${traco}/>`,
    olhar_esq: `<ellipse cx="${L.x - 22}" cy="${L.y}" rx="28" ry="34" ${preench}/><ellipse cx="${R.x - 22}" cy="${R.y}" rx="28" ry="34" ${preench}/>`,
    olhar_dir: `<ellipse cx="${L.x + 22}" cy="${L.y}" rx="28" ry="34" ${preench}/><ellipse cx="${R.x + 22}" cy="${R.y}" rx="28" ry="34" ${preench}/>`,
  };

  function svgRosto() {
    let grupos = "";
    for (const nome in EXPRESSOES) {
      if (!EXPRESSOES[nome]) continue;
      grupos += `<g class="nx-eye nx-eye-${nome}">${EXPRESSOES[nome]}</g>`;
    }
    return `
<svg class="nx-face" viewBox="0 0 1024 1536" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
  <defs>
    <radialGradient id="nxVisor" cx="50%" cy="40%" r="60%">
      <stop offset="0" stop-color="#0b0814"/><stop offset="1" stop-color="#020104"/>
    </radialGradient>
    <linearGradient id="nxEyeGrad" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#f6d9ff"/><stop offset="0.55" stop-color="#d79bff"/><stop offset="1" stop-color="#b55cff"/>
    </linearGradient>
    <filter id="nxEyeGlow" x="-50%" y="-50%" width="200%" height="200%">
      <feGaussianBlur stdDeviation="9" result="b"/>
      <feMerge><feMergeNode in="b"/><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
    </filter>
    <filter id="nxSoft"><feGaussianBlur stdDeviation="6"/></filter>
  </defs>
  <g class="nx-cover">
    <ellipse cx="${L.x}" cy="${L.y + 4}" rx="74" ry="62" fill="url(#nxVisor)" filter="url(#nxSoft)"/>
    <ellipse cx="${R.x}" cy="${R.y + 4}" rx="74" ry="62" fill="url(#nxVisor)" filter="url(#nxSoft)"/>
  </g>
  ${grupos}
  <rect class="nx-phone-light" x="330" y="250" width="380" height="230" rx="110" fill="#38d6ff" opacity="0"/>
</svg>`;
  }

  /* Nex de costas (em pé ou sentado). viewBox 0 0 300 440 */
  function svgCostas() {
    return `
<svg class="nx-back-svg" viewBox="0 0 300 440" aria-hidden="true">
  <defs>
    <linearGradient id="nxBkBody" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2d2347"/><stop offset="0.55" stop-color="#191230"/><stop offset="1" stop-color="#0b0816"/></linearGradient><linearGradient id="nxBkRim" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#38e0ff"/><stop offset="1" stop-color="#a259ff"/></linearGradient>
    <radialGradient id="nxBkHead" cx="42%" cy="30%" r="75%"><stop offset="0" stop-color="#3d3159"/><stop offset="0.55" stop-color="#1a1330"/><stop offset="1" stop-color="#07050e"/></radialGradient>
    <filter id="nxBkGlow" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="2.6" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
  </defs>
  <g class="bk-legs">
    <path d="M108 318 L104 392 Q104 400 112 400 L138 400 Q144 400 144 392 L146 318Z" fill="#1a1428"/>
    <path d="M154 318 L156 392 Q156 400 162 400 L188 400 Q196 400 196 392 L192 318Z" fill="#1a1428"/>
    <rect x="96" y="392" width="56" height="34" rx="12" fill="#120d1c"/><rect x="96" y="418" width="56" height="9" rx="4" fill="#8f3dff" filter="url(#nxBkGlow)"/>
    <rect x="148" y="392" width="56" height="34" rx="12" fill="#120d1c"/><rect x="148" y="418" width="56" height="9" rx="4" fill="#8f3dff" filter="url(#nxBkGlow)"/>
    <rect x="104" y="402" width="20" height="4" rx="2" fill="#38e0ff" filter="url(#nxBkGlow)"/><rect x="176" y="402" width="20" height="4" rx="2" fill="#38e0ff" filter="url(#nxBkGlow)"/>
  </g>
  <g class="bk-arm bk-arm-l"><path d="M70 196 Q48 236 54 292 Q56 306 70 306 Q82 304 82 290 L88 210Z" fill="url(#nxBkBody)" stroke="#6b4bb0" stroke-width="2"/><path d="M56 270 L80 268" stroke="#38e0ff" stroke-width="4" stroke-linecap="round" filter="url(#nxBkGlow)"/></g>
  <g class="bk-arm bk-arm-r"><path d="M230 196 Q252 236 246 292 Q244 306 230 306 Q218 304 218 290 L212 210Z" fill="url(#nxBkBody)" stroke="#6b4bb0" stroke-width="2"/><path d="M244 270 L220 268" stroke="#38e0ff" stroke-width="4" stroke-linecap="round" filter="url(#nxBkGlow)"/></g>
  <path class="bk-torso" d="M78 192 Q150 168 222 192 L232 312 Q150 334 68 312Z" fill="url(#nxBkBody)" stroke="url(#nxBkRim)" stroke-width="2.5" filter="url(#nxBkGlow)"/><path d="M92 214 L100 300 M208 214 L200 300" stroke="#38e0ff" stroke-width="3" stroke-linecap="round" opacity="0.7" filter="url(#nxBkGlow)"/>
  <path d="M74 300 Q150 322 226 300" stroke="#8f3dff" stroke-width="3" fill="none" opacity="0.7" filter="url(#nxBkGlow)"/>
  <rect x="112" y="206" width="76" height="86" rx="18" fill="#0d0a15" stroke="#3b2a5c" stroke-width="2"/>
  <path d="M120 214 L180 214" stroke="#a259ff" stroke-width="3" stroke-linecap="round" filter="url(#nxBkGlow)"/>
  <g fill="#a259ff" filter="url(#nxBkGlow)" opacity="0.95">
    <circle cx="150" cy="240" r="6"/><circle cx="138" cy="250" r="6"/><circle cx="150" cy="252" r="6"/><circle cx="162" cy="250" r="6"/><circle cx="144" cy="262" r="6"/><circle cx="156" cy="262" r="6"/><circle cx="150" cy="273" r="6"/>
    <path d="M150 234 Q156 224 166 226" stroke="#a259ff" stroke-width="3" fill="none"/>
  </g>
  <ellipse cx="150" cy="186" rx="62" ry="18" fill="#221a38" stroke="#6b4bb0" stroke-width="2"/>
  <g class="bk-head">
    <circle cx="150" cy="108" r="80" fill="url(#nxBkHead)" stroke="url(#nxBkRim)" stroke-width="3" filter="url(#nxBkGlow)"/>
    <path d="M78 96 Q150 20 222 96" fill="#0c0913" stroke="#3b2a5c" stroke-width="2"/>
    <path d="M84 100 Q150 80 216 100" stroke="#a259ff" stroke-width="5" fill="none" filter="url(#nxBkGlow)"/>
    <rect x="132" y="88" width="36" height="16" rx="7" fill="#05040a" stroke="#a259ff" stroke-width="3" filter="url(#nxBkGlow)"/>
    <path d="M64 112 Q70 36 150 26 Q230 36 236 112" fill="none" stroke="#8f3dff" stroke-width="9" stroke-linecap="round" filter="url(#nxBkGlow)"/>
    <ellipse cx="66" cy="120" rx="18" ry="34" fill="#0b0912" stroke="#38e0ff" stroke-width="4" filter="url(#nxBkGlow)"/>
    <ellipse cx="234" cy="120" rx="18" ry="34" fill="#0b0912" stroke="#38e0ff" stroke-width="4" filter="url(#nxBkGlow)"/>
    <ellipse cx="150" cy="168" rx="58" ry="10" fill="#38e0ff" opacity="0.18"/>
  </g>
</svg>`;
  }

  /* celular na mão */
  function htmlCelular() {
    return `<div class="nx-phone"><div class="nx-phone-screen"><span></span><span></span><span></span><span></span><span></span><span></span></div></div>`;
  }

  window.NexArte = { svgRosto, svgCostas, htmlCelular, nomes: Object.keys(EXPRESSOES) };
})();
