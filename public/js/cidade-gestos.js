/* =====================================================
   CIDADE 3D — CONTROLE POR GESTOS (câmera do computador)
   Usa o MediaPipe Hand Landmarker (roda no navegador; o
   vídeo não sai do computador).

   Gestos:
   Palma aberta + mover para os lados  -> girar a cidade
   Pinça (polegar + indicador)         -> afastar (menos zoom)
   Abrir os dedos rápido               -> aproximar (mais zoom)
   Dois dedos + mover para cima/baixo  -> inclinar a câmera
   Mão fechada por 1 s                 -> voltar à vista inicial

   "Aprender com o Nex": janela em que o Nex mostra cada gesto,
   com as imagens de storage/expressoes/ (mao_aberta, pinça,
   abrir_fechar, sinal_paz, mao_fechada). Se alguma imagem
   faltar, aparece o Nex padrão com a animação por cima.
   ===================================================== */

const VISION = "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14";
const MODELO = "https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task";

const CSS = `
.gs-botao{position:fixed;right:calc(var(--panel-w,0px) + 18px);bottom:18px;z-index:60;display:inline-flex;align-items:center;gap:9px;height:48px;padding:0 18px;border-radius:15px;border:1px solid rgba(192,132,252,.5);background:linear-gradient(120deg,rgba(124,58,237,.9),rgba(168,85,247,.9));color:#fff;font:800 14px Nunito,sans-serif;cursor:pointer;box-shadow:0 12px 30px -10px rgba(168,85,247,.9);backdrop-filter:blur(8px)}
.gs-botao.on{background:linear-gradient(120deg,#15803d,#22c55e)}
.gs-painel{position:fixed;right:calc(var(--panel-w,0px) + 18px);bottom:78px;z-index:60;width:260px;border-radius:18px;overflow:hidden;background:rgba(10,4,24,.92);border:1px solid rgba(192,132,252,.45);box-shadow:0 20px 50px -18px rgba(124,58,237,.8);color:#f3e8ff;font-family:Nunito,sans-serif;display:none}
.gs-painel.on{display:block}
.gs-video{position:relative;aspect-ratio:4/3;background:#000}
.gs-video video,.gs-video canvas{position:absolute;inset:0;width:100%;height:100%;transform:scaleX(-1);object-fit:cover}
.gs-gesto{position:absolute;left:8px;bottom:8px;padding:5px 10px;border-radius:9px;background:rgba(10,4,24,.85);font:800 13px Nunito,sans-serif}
.gs-ajuda{list-style:none;margin:0;padding:10px 12px 12px;display:grid;gap:5px;font-size:12.5px}
.gs-ajuda li{display:flex;gap:8px;align-items:center;opacity:.65;transition:opacity .2s}
.gs-ajuda li.ativo{opacity:1;color:#e9d5ff;font-weight:800}
.gs-ajuda li i{width:22px;text-align:center;color:#c084fc;font-size:15px}
.gs-msg{padding:10px 12px;font-size:12.5px;color:#d8b4fe}
.gs-aprender{display:flex;align-items:center;justify-content:center;gap:8px;width:calc(100% - 24px);margin:0 12px 12px;height:38px;border-radius:12px;border:1px solid rgba(34,211,238,.45);background:rgba(34,211,238,.1);color:#cffafe;font:800 12.5px Nunito,sans-serif;cursor:pointer}
.gs-aprender:hover{background:rgba(34,211,238,.2)}
.gs-ajuda-btn{position:fixed;right:calc(var(--panel-w,0px) + 18px);bottom:76px;z-index:60;display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 14px;border-radius:13px;border:1px solid rgba(34,211,238,.5);background:rgba(10,4,24,.85);color:#cffafe;font:800 13px Nunito,sans-serif;cursor:pointer;backdrop-filter:blur(8px)}
body.gs-painel-aberto .gs-ajuda-btn{display:none}
.gs-modal{position:fixed;inset:0;z-index:90;display:none;place-items:center;background:rgba(5,2,14,.72);backdrop-filter:blur(6px)}
.gs-modal.on{display:grid}
.gs-caixa{width:min(860px,94vw);max-height:92vh;overflow:auto;display:grid;grid-template-columns:260px 1fr;border-radius:24px;background:linear-gradient(160deg,#160a30,#0b0618);border:1px solid rgba(192,132,252,.45);box-shadow:0 30px 80px -20px rgba(124,58,237,.8);color:#f3e8ff;font-family:Nunito,sans-serif}
.gs-lista{padding:22px 16px;border-right:1px solid rgba(192,132,252,.2);display:grid;align-content:start;gap:8px}
.gs-lista h3{margin:0 0 6px;font:400 26px "Bebas Neue",sans-serif;letter-spacing:1px;color:#e9d5ff}
.gs-lista button{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:14px;border:1px solid rgba(192,132,252,.25);background:rgba(168,85,247,.07);color:inherit;font:700 13.5px Nunito,sans-serif;text-align:left;cursor:pointer;transition:.15s}
.gs-lista button i{font-size:18px;color:#c084fc}
.gs-lista button:hover{background:rgba(168,85,247,.18)}
.gs-lista button.on{border-color:#c084fc;background:rgba(168,85,247,.28);box-shadow:0 0 0 2px rgba(192,132,252,.3)}
.gs-palco{position:relative;padding:22px;display:grid;gap:14px;align-content:start}
.gs-fechar{position:absolute;z-index:5;right:30px;top:30px;width:38px;height:38px;display:grid;place-items:center;backdrop-filter:blur(6px);box-shadow:0 4px 14px rgba(0,0,0,.45);border-radius:11px;border:1px solid rgba(192,132,252,.35);background:rgba(22,10,48,.85);color:#f3e8ff;cursor:pointer;font-size:16px}
.gs-cena{position:relative;aspect-ratio:5/4;border-radius:18px;overflow:hidden;background:radial-gradient(circle at 50% 30%,rgba(168,85,247,.35),transparent 60%),#0b0618;border:1px solid rgba(192,132,252,.25)}
.gs-cena img{position:absolute;left:50%;bottom:0;height:96%;transform:translateX(-50%);object-fit:contain;filter:drop-shadow(0 14px 30px rgba(124,58,237,.6));animation:gsRespira 3.2s ease-in-out infinite}
@keyframes gsRespira{50%{transform:translateX(-50%) translateY(-6px)}}
.gs-cena.real img{left:0;top:0;bottom:auto;width:100%;height:100%;transform:none;object-fit:cover;filter:none;animation:gsZoom 4s ease-in-out infinite}
.gs-cena.real .gs-mov{display:none}
@keyframes gsZoom{50%{transform:scale(1.03)}}
.gs-mov{position:absolute;inset:0;pointer-events:none}
.gs-mov span{position:absolute;color:#22d3ee;font-size:34px;filter:drop-shadow(0 0 10px rgba(34,211,238,.9))}
.gs-mov[data-g=girar] .a1{left:12%;top:42%;animation:gsEsq 1.6s ease-in-out infinite}
.gs-mov[data-g=girar] .a2{right:12%;top:42%;animation:gsDir 1.6s ease-in-out infinite}
.gs-mov[data-g=inclinar] .a1{right:14%;top:18%;animation:gsCima 1.6s ease-in-out infinite}
.gs-mov[data-g=inclinar] .a2{right:14%;bottom:20%;animation:gsBaixo 1.6s ease-in-out infinite}
.gs-mov[data-g=afastar] .a1,.gs-mov[data-g=aproximar] .a1{right:12%;top:30%;width:70px;height:70px;border-radius:50%;border:3px solid #22d3ee}
.gs-mov[data-g=afastar] .a1{animation:gsEncolhe 1.4s ease-in-out infinite}
.gs-mov[data-g=aproximar] .a1{animation:gsCresce 1.4s ease-in-out infinite}
.gs-mov[data-g=resetar] .a1{right:12%;top:30%;width:70px;height:70px;border-radius:50%;border:4px solid rgba(34,211,238,.25);border-top-color:#22d3ee;animation:gsGira 1s linear infinite}
.gs-mov .a2:empty,.gs-mov .a1:empty{font-size:0}
@keyframes gsEsq{50%{transform:translateX(-18px);opacity:.4}}
@keyframes gsDir{50%{transform:translateX(18px);opacity:.4}}
@keyframes gsCima{50%{transform:translateY(-14px);opacity:.4}}
@keyframes gsBaixo{50%{transform:translateY(14px);opacity:.4}}
@keyframes gsEncolhe{0%{transform:scale(1.25)}100%{transform:scale(.45);opacity:.3}}
@keyframes gsCresce{0%{transform:scale(.45);opacity:.3}100%{transform:scale(1.25)}}
@keyframes gsGira{to{transform:rotate(360deg)}}
.gs-fala{display:grid;gap:4px;padding:14px 16px;border-radius:16px;background:rgba(168,85,247,.1);border:1px solid rgba(192,132,252,.25)}
.gs-fala strong{font:400 24px "Bebas Neue",sans-serif;letter-spacing:1px;color:#e9d5ff}
.gs-fala p{margin:0;font-size:14px;line-height:1.5;color:#ddd0f7}
.gs-fala small{color:#a5f3fc;font-weight:700}
@media (max-width:700px){.gs-caixa{grid-template-columns:1fr}.gs-lista{border-right:0;border-bottom:1px solid rgba(192,132,252,.2);grid-template-columns:1fr 1fr}.gs-lista h3{grid-column:1/-1}}
@media (prefers-reduced-motion:reduce){.gs-cena img,.gs-mov span{animation:none!important}}
`;

function estilo() {
  const s = document.createElement("style");
  s.textContent = CSS;
  document.head.appendChild(s);
}

const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y, (a.z || 0) - (b.z || 0));

/** Quais dedos estão esticados (polegar, indicador, médio, anelar, mínimo). */
function dedos(l) {
  const pulso = l[0];
  const est = (ponta, junta) => dist(l[ponta], pulso) > dist(l[junta], pulso) * 1.12;
  return [
    dist(l[4], l[17]) > dist(l[3], l[17]) * 1.05,
    est(8, 6), est(12, 10), est(16, 14), est(20, 18),
  ];
}

/* ---------------- aula de gestos com o Nex ---------------- */
const IMG_GESTOS = "../../storage/expressoes/";
const IMG_NEX = "../../storage/expressoes/Nex.png";
const GESTOS = [
  { id: "girar", img: "mao_aberta.png", icone: "bi-hand-index", nome: "Girar a cidade", curto: "Palma aberta + lados: girar",
    texto: "Abra a mão inteira, com a palma virada para a câmera, e mova para a esquerda ou para a direita. A cidade gira junto com a sua mão.",
    dica: "Movimentos devagar funcionam melhor." },
  { id: "afastar", img: "pinça.png", icone: "bi-arrows-angle-contract", nome: "Afastar (menos zoom)", curto: "Pinça: afastar",
    texto: "Junte a ponta do polegar com a ponta do indicador, como se fosse pegar algo pequeno. Enquanto segurar a pinça, a câmera vai se afastando.",
    dica: "Solte os dedos para parar." },
  { id: "aproximar", img: "abrir_fechar.png", icone: "bi-arrows-angle-expand", nome: "Aproximar (mais zoom)", curto: "Abrir os dedos: aproximar",
    texto: "Comece com a mão meio fechada e abra todos os dedos de uma vez, bem rápido. Cada abertura dá um impulso de zoom para perto.",
    dica: "Repita o gesto para chegar mais perto." },
  { id: "inclinar", img: "sinal_paz.png", icone: "bi-arrows-vertical", nome: "Inclinar a câmera", curto: "Dois dedos + cima/baixo: inclinar",
    texto: "Levante só o indicador e o dedo do meio (o sinal de paz) e mova a mão para cima ou para baixo. A câmera inclina para ver a cidade de cima ou de lado.",
    dica: "Deixe os outros dedos dobrados." },
  { id: "resetar", img: "mao_fechada.png", icone: "bi-arrow-counterclockwise", nome: "Voltar à vista inicial", curto: "Mão fechada 1 s: vista inicial",
    texto: "Feche a mão (punho) e segure parado por 1 segundo. A câmera volta para a vista inicial da cidade.",
    dica: "Bom para quando você se perder." },
];

function montarAula() {
  const el = document.createElement("div");
  el.className = "gs-modal";
  el.setAttribute("role", "dialog");
  el.setAttribute("aria-label", "Aprenda os gestos com o Nex");
  el.innerHTML = `
    <div class="gs-caixa">
      <div class="gs-lista">
        <h3>Aprenda com o Nex</h3>
        ${GESTOS.map((g) => `<button type="button" data-g="${g.id}"><i class="bi ${g.icone}"></i>${g.nome}</button>`).join("")}
      </div>
      <div class="gs-palco">
        <button type="button" class="gs-fechar" title="Fechar"><i class="bi bi-x-lg"></i></button>
        <div class="gs-cena">
          <img alt="Nex fazendo o gesto" />
          <div class="gs-mov"><span class="a1"></span><span class="a2"></span></div>
        </div>
        <div class="gs-fala"><strong></strong><p></p><small></small></div>
      </div>
    </div>`;
  const img = el.querySelector(".gs-cena img");
  const mov = el.querySelector(".gs-mov");
  const a1 = mov.querySelector(".a1"), a2 = mov.querySelector(".a2");
  const SETAS = {
    girar: ['<i class="bi bi-chevron-double-left"></i>', '<i class="bi bi-chevron-double-right"></i>'],
    inclinar: ['<i class="bi bi-chevron-double-up"></i>', '<i class="bi bi-chevron-double-down"></i>'],
  };
  const cena = el.querySelector(".gs-cena");
  img.addEventListener("load", () => cena.classList.toggle("real", !img.src.endsWith("Nex.png")));
  img.addEventListener("error", () => { cena.classList.remove("real"); if (!img.src.endsWith("Nex.png")) img.src = IMG_NEX; });

  function mostrar(id) {
    const g = GESTOS.find((x) => x.id === id) || GESTOS[0];
    el.querySelectorAll(".gs-lista button").forEach((b) => b.classList.toggle("on", b.dataset.g === g.id));
    img.src = IMG_GESTOS + encodeURIComponent(g.img);
    mov.dataset.g = g.id;
    const [s1, s2] = SETAS[g.id] || ["", ""];
    a1.innerHTML = s1; a2.innerHTML = s2;
    el.querySelector(".gs-fala strong").textContent = g.nome;
    el.querySelector(".gs-fala p").textContent = g.texto;
    el.querySelector(".gs-fala small").textContent = g.dica;
  }
  function fechar() { el.classList.remove("on"); }
  el.addEventListener("click", (e) => {
    if (e.target === el) return fechar();
    const b = e.target.closest(".gs-lista button");
    if (b) mostrar(b.dataset.g);
  });
  el.querySelector(".gs-fechar").addEventListener("click", fechar);
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") fechar(); });
  return { el, abrir(id) { mostrar(id || "girar"); el.classList.add("on"); } };
}

export function iniciarGestos() {
  const C = window.Cidade3D;
  if (!C) return;
  const { THREE, camera, controls } = C;
  estilo();

  const botao = document.createElement("button");
  botao.type = "button";
  botao.className = "gs-botao";
  botao.innerHTML = '<i class="bi bi-hand-index-thumb"></i> Controle por gestos';
  botao.title = "Controle a cidade com as mãos pela câmera";
  const painel = document.createElement("div");
  painel.className = "gs-painel";
  painel.innerHTML = `
    <div class="gs-video"><video playsinline muted></video><canvas></canvas><span class="gs-gesto">Procurando a mão…</span></div>
    <div class="gs-msg" hidden></div>
    <ul class="gs-ajuda">
      ${GESTOS.map((g) => `<li data-g="${g.id}"><i class="bi ${g.icone}"></i> ${g.curto}</li>`).join("")}
    </ul>
    <button type="button" class="gs-aprender"><i class="bi bi-play-circle"></i> Aprender os gestos com o Nex</button>`;
  const ajudaBtn = document.createElement("button");
  ajudaBtn.type = "button";
  ajudaBtn.className = "gs-ajuda-btn";
  ajudaBtn.innerHTML = '<i class="bi bi-question-circle"></i> Como fazer os gestos';
  const modal = montarAula();
  document.body.append(botao, painel, ajudaBtn, modal.el);
  ajudaBtn.addEventListener("click", () => modal.abrir());
  painel.querySelector(".gs-aprender").addEventListener("click", () => modal.abrir());
  painel.querySelectorAll(".gs-ajuda li").forEach((li) => {
    li.style.cursor = "pointer";
    li.title = "Ver o Nex fazendo este gesto";
    li.addEventListener("click", () => modal.abrir(li.dataset.g));
  });

  const video = painel.querySelector("video");
  const tela = painel.querySelector("canvas");
  const ctx = tela.getContext("2d");
  const rotulo = painel.querySelector(".gs-gesto");
  const msg = painel.querySelector(".gs-msg");

  let ligado = false, detector = null, stream = null, ultimoVideo = -1;
  let anterior = null, aberturaHist = [], punhoDesde = 0, pulsoZoom = 0;
  const vistaInicial = { pos: camera.position.clone(), alvo: controls.target.clone() };

  function marcar(g, texto) {
    rotulo.textContent = texto;
    painel.querySelectorAll(".gs-ajuda li").forEach((li) => li.classList.toggle("ativo", li.dataset.g === g));
  }

  async function carregar() {
    const { FilesetResolver, HandLandmarker } = await import(VISION + "/vision_bundle.mjs");
    const arquivos = await FilesetResolver.forVisionTasks(VISION + "/wasm");
    return HandLandmarker.createFromOptions(arquivos, {
      baseOptions: { modelAssetPath: MODELO, delegate: "GPU" },
      runningMode: "VIDEO",
      numHands: 1,
    });
  }

  async function ligar() {
    painel.classList.add("on");
    document.body.classList.add("gs-painel-aberto");
    msg.hidden = false;
    msg.textContent = "Carregando o reconhecimento de mãos…";
    try {
      detector = detector || (await carregar());
      stream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480, facingMode: "user" } });
      video.srcObject = stream;
      await video.play();
      tela.width = video.videoWidth;
      tela.height = video.videoHeight;
      msg.hidden = true;
      ligado = true;
      controls.autoRotate = false;
      botao.classList.add("on");
      botao.innerHTML = '<i class="bi bi-hand-index-thumb-fill"></i> Gestos ligados';
      requestAnimationFrame(quadro);
    } catch (e) {
      msg.textContent = e && e.name === "NotAllowedError"
        ? "Permita o uso da câmera no navegador para usar os gestos."
        : "Não foi possível iniciar a câmera ou baixar o reconhecimento (precisa de internet).";
      desligar(false);
    }
  }

  function desligar(fecharPainel = true) {
    ligado = false;
    if (stream) stream.getTracks().forEach((t) => t.stop());
    stream = null;
    botao.classList.remove("on");
    botao.innerHTML = '<i class="bi bi-hand-index-thumb"></i> Controle por gestos';
    if (fecharPainel) {
      painel.classList.remove("on");
      document.body.classList.remove("gs-painel-aberto");
    }
  }

  botao.addEventListener("click", () => (ligado ? desligar() : ligar()));

  /* ---------- movimentos da câmera ---------- */
  const tmp = new THREE.Vector3();
  function girar(angulo) {
    tmp.copy(camera.position).sub(controls.target);
    tmp.applyAxisAngle(new THREE.Vector3(0, 1, 0), angulo);
    camera.position.copy(controls.target).add(tmp);
  }
  function zoom(fator) {
    tmp.copy(camera.position).sub(controls.target);
    const d = THREE.MathUtils.clamp(tmp.length() * fator, controls.minDistance, controls.maxDistance);
    tmp.setLength(d);
    camera.position.copy(controls.target).add(tmp);
  }
  function inclinar(delta) {
    tmp.copy(camera.position).sub(controls.target);
    const s = new THREE.Spherical().setFromVector3(tmp);
    s.phi = THREE.MathUtils.clamp(s.phi + delta, 0.15, controls.maxPolarAngle);
    tmp.setFromSpherical(s);
    camera.position.copy(controls.target).add(tmp);
  }

  function desenharMao(l) {
    ctx.clearRect(0, 0, tela.width, tela.height);
    if (!l) return;
    const lig = [[0, 1], [1, 2], [2, 3], [3, 4], [0, 5], [5, 6], [6, 7], [7, 8], [5, 9], [9, 10], [10, 11], [11, 12], [9, 13], [13, 14], [14, 15], [15, 16], [13, 17], [17, 18], [18, 19], [19, 20], [0, 17]];
    ctx.strokeStyle = "#c084fc";
    ctx.lineWidth = 3;
    lig.forEach(([a, b]) => { ctx.beginPath(); ctx.moveTo(l[a].x * tela.width, l[a].y * tela.height); ctx.lineTo(l[b].x * tela.width, l[b].y * tela.height); ctx.stroke(); });
    ctx.fillStyle = "#22d3ee";
    l.forEach((p) => { ctx.beginPath(); ctx.arc(p.x * tela.width, p.y * tela.height, 4, 0, 6.3); ctx.fill(); });
  }

  function quadro() {
    if (!ligado) return;
    requestAnimationFrame(quadro);
    if (video.currentTime === ultimoVideo) return;
    ultimoVideo = video.currentTime;
    const r = detector.detectForVideo(video, performance.now());
    const l = r.landmarks && r.landmarks[0];
    desenharMao(l);
    if (!l) { anterior = null; aberturaHist = []; punhoDesde = 0; marcar("", "Procurando a mão…"); return; }

    const agora = performance.now();
    const tam = dist(l[0], l[9]) || 0.1;                  // tamanho da mão (para normalizar)
    const centro = l[9];
    const d = dedos(l);
    const n = d.filter(Boolean).length;
    const pinca = dist(l[4], l[8]) / tam < 0.35;
    const abertura = [4, 8, 12, 16, 20].reduce((a, i) => a + dist(l[i], centro), 0) / (5 * tam);

    aberturaHist.push([agora, abertura]);
    aberturaHist = aberturaHist.filter(([t]) => agora - t < 350);

    const dx = anterior ? centro.x - anterior.x : 0;
    const dy = anterior ? centro.y - anterior.y : 0;
    anterior = { x: centro.x, y: centro.y };

    // punho: segura 1 s para voltar à vista inicial
    if (n <= 1 && !pinca) {
      punhoDesde = punhoDesde || agora;
      const falta = Math.max(0, 1000 - (agora - punhoDesde));
      marcar("resetar", falta ? `Segure… ${(falta / 1000).toFixed(1)} s` : "Vista inicial");
      if (!falta) {
        camera.position.lerp(vistaInicial.pos, 0.12);
        controls.target.lerp(vistaInicial.alvo, 0.12);
      }
      return;
    }
    punhoDesde = 0;

    // pinça: afasta enquanto segurar
    if (pinca && n <= 3) {
      zoom(1.025);
      marcar("afastar", "Afastando");
      return;
    }

    // abrir os dedos rápido: aproxima (impulso)
    const ganho = aberturaHist.length > 2 ? abertura - aberturaHist[0][1] : 0;
    if (ganho > 0.35 && n >= 4) pulsoZoom = 18;
    if (pulsoZoom > 0) {
      pulsoZoom--;
      zoom(0.965);
      marcar("aproximar", "Aproximando");
      return;
    }

    // dois dedos: inclinar com movimento vertical
    if (d[1] && d[2] && !d[3] && !d[4]) {
      if (Math.abs(dy) > 0.004) inclinar(dy * 2.2);
      marcar("inclinar", "Inclinando");
      return;
    }

    // palma aberta: girar com movimento horizontal (imagem espelhada)
    if (n >= 4) {
      if (Math.abs(dx) > 0.003) girar(-dx * 4.5);
      marcar("girar", "Girando");
      return;
    }
    marcar("", "Mão detectada");
  }

  document.addEventListener("visibilitychange", () => { if (document.hidden && ligado) desligar(); });
}

if (window.Cidade3D) iniciarGestos();
else window.addEventListener("cidade3d-pronta", iniciarGestos, { once: true });
