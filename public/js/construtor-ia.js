/* =====================================================
   AQUAFLOW — MOTOR 3D DO CONSTRUTOR COM IA
   Recebe a "ficha" (JSON vindo da IA) e monta o imóvel em
   Three.js: lote, rua, paredes com janelas e porta, cômodos
   por dentro, telhado pelo estilo, garagem, varanda,
   piscina, jardim, caixa d'água e os pontos de água.
   ===================================================== */
import * as THREE from "three";
import { OrbitControls } from "three/addons/controls/OrbitControls.js";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";

const PE = 3.0;          // pé-direito de cada andar (m)
const LAJE = 0.25;
const PAREDE = 0.2;

/* ---------------- materiais ---------------- */
const cacheMat = new Map();
function mat(cor, op = {}) {
  const k = cor + JSON.stringify(op);
  if (!cacheMat.has(k)) cacheMat.set(k, new THREE.MeshStandardMaterial({ color: cor, roughness: 0.85, metalness: 0, ...op }));
  return cacheMat.get(k);
}
const VIDRO = () => new THREE.MeshStandardMaterial({ color: 0x9fd3f2, roughness: 0.05, metalness: 0.6, transparent: true, opacity: 0.38, envMapIntensity: 1.4 });
const COR_COMODO = { sala: 0xd9c7a8, cozinha: 0xe9e4da, quarto: 0xc8b59a, suite: 0xbda68a, banheiro: 0xdfe8ec, lavanderia: 0xe4e8ea,
  escritorio: 0xcdbb9f, loja: 0xe6e1d8, deposito: 0xb9b4ab, recepcao: 0xe8e2d6, gourmet: 0xd4b896, apartamento: 0xd8c9ae };
const NOME_COMODO = { sala: "Sala", cozinha: "Cozinha", quarto: "Quarto", suite: "Suíte", banheiro: "Banheiro", lavanderia: "Lavanderia",
  escritorio: "Escritório", loja: "Loja", deposito: "Depósito", recepcao: "Recepção", gourmet: "Área gourmet", apartamento: "Apartamento" };
const PESO = { sala: 2.2, cozinha: 1.3, quarto: 1.3, suite: 1.6, banheiro: 0.6, lavanderia: 0.6, escritorio: 1, loja: 3, deposito: 0.8, recepcao: 1.6, gourmet: 1.5, apartamento: 2 };
const TEM_AGUA = new Set(["cozinha", "banheiro", "suite", "lavanderia", "gourmet", "apartamento"]);

function caixa(w, h, d, material, x = 0, y = 0, z = 0, sombra = true) {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
  m.position.set(x, y, z);
  m.castShadow = sombra; m.receiveShadow = true;
  return m;
}

/* ---------------- cômodos a partir da ficha ---------------- */
function listarComodos(f) {
  if (f.comodos && f.comodos.length) return f.comodos.map((c) => ({ ...c }));
  const L = [];
  const add = (tipo, andar, nome) => L.push({ tipo, andar, nome: nome || NOME_COMODO[tipo] });
  if (f.tipo === "predio") {
    add("recepcao", 0); add("deposito", 0, "Garagem/Depósito");
    for (let a = 1; a < f.andares; a++) { add("apartamento", a, `Apto ${a}01`); add("apartamento", a, `Apto ${a}02`); }
    return L;
  }
  if (f.tipo === "comercial") {
    add("loja", 0); add("deposito", 0); add("banheiro", 0);
    for (let a = 1; a < f.andares; a++) { add("escritorio", a, `Escritório ${a}A`); add("escritorio", a, `Escritório ${a}B`); add("banheiro", a); }
    return L;
  }
  const cima = f.andares > 1 ? 1 : 0;
  add("sala", 0, "Sala de estar"); add("cozinha", 0); add("lavanderia", 0);
  if (f.andares > 1) add("banheiro", 0, "Lavabo");
  for (let i = 0; i < f.suites; i++) add("suite", cima, f.suites > 1 ? `Suíte ${i + 1}` : "Suíte");
  for (let i = 0; i < f.quartos - f.suites; i++) add("quarto", cima, `Quarto ${i + 1}`);
  const banh = Math.max(f.andares > 1 ? 1 : 1, f.banheiros - (f.andares > 1 ? 1 : 0));
  for (let i = 0; i < banh; i++) add("banheiro", cima, banh > 1 ? `Banheiro ${i + 1}` : "Banheiro");
  if (f.andares > 2) { add("escritorio", 2); add("gourmet", 2); }
  return L;
}

/* divide o andar em linhas e colunas proporcionais ao "peso" de cada cômodo */
function distribuir(comodos, w, d) {
  const n = comodos.length;
  if (!n) return [];
  const linhas = n <= 3 ? 1 : n <= 7 ? 2 : 3;
  const porLinha = Math.ceil(n / linhas);
  const out = [];
  for (let r = 0; r < linhas; r++) {
    const grupo = comodos.slice(r * porLinha, (r + 1) * porLinha);
    if (!grupo.length) continue;
    const total = grupo.reduce((s, c) => s + (PESO[c.tipo] || 1), 0);
    const prof = d / Math.min(linhas, Math.ceil(n / porLinha));
    let x = -w / 2;
    grupo.forEach((c) => {
      const lw = (w * (PESO[c.tipo] || 1)) / total;
      out.push({ ...c, x: x + lw / 2, z: -d / 2 + prof * (r + 0.5), w: lw, d: prof });
      x += lw;
    });
  }
  return out;
}

/* etiqueta com o nome do cômodo */
function etiqueta(texto, cor = "#ffffff", fundo = "rgba(3,17,39,0.78)") {
  const c = document.createElement("canvas");
  const ctx = c.getContext("2d");
  ctx.font = "700 44px Nunito, sans-serif";
  const larg = Math.ceil(ctx.measureText(texto).width) + 48;
  c.width = larg; c.height = 76;
  ctx.font = "700 44px Nunito, sans-serif";
  ctx.fillStyle = fundo;
  ctx.beginPath(); ctx.roundRect(0, 0, larg, 76, 38); ctx.fill();
  ctx.fillStyle = cor; ctx.textBaseline = "middle"; ctx.fillText(texto, 24, 40);
  const tex = new THREE.CanvasTexture(c);
  tex.colorSpace = THREE.SRGBColorSpace;
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, depthTest: false, transparent: true }));
  s.scale.set(larg / 76 * 0.95, 0.95, 1);
  s.renderOrder = 10;
  return s;
}

/* ---------------- fachada: parede com janelas (sem furar geometria) ----------------
   Monta a parede em pedaços: faixa de baixo, faixa de cima e pilares
   entre as janelas; o vidro e a moldura entram nos vãos. */
function fachada(comp, altura, vaos, mParede, mMoldura, grupo, transform) {
  const g = new THREE.Group();
  const ordenados = [...vaos].sort((a, b) => a.x - b.x);
  let cursor = -comp / 2;
  const pedaco = (x0, x1, y0, y1) => {
    if (x1 - x0 < 0.01 || y1 - y0 < 0.01) return;
    g.add(caixa(x1 - x0, y1 - y0, PAREDE, mParede, (x0 + x1) / 2, (y0 + y1) / 2, 0));
  };
  ordenados.forEach((v) => {
    const x0 = v.x - v.w / 2, x1 = v.x + v.w / 2;
    pedaco(cursor, x0, 0, altura);              // pilar
    pedaco(x0, x1, 0, v.base);                  // peitoril
    pedaco(x0, x1, v.topo, altura);             // verga
    if (v.porta) {
      const p = caixa(v.w - 0.08, v.topo - 0.02, 0.06, mat(v.corPorta || 0x6b4a2f, { roughness: 0.6 }), v.x, v.topo / 2, 0.02);
      g.add(p);
      g.add(caixa(0.05, 0.3, 0.08, mat(0xd9dde3, { metalness: 0.8, roughness: 0.3 }), v.x + v.w / 2 - 0.2, 1.05, 0.08, false));
    } else if (v.garagem) {
      g.add(caixa(v.w - 0.06, v.topo - v.base, 0.06, mat(0xd7dbe0, { roughness: 0.5, metalness: 0.3 }), v.x, (v.base + v.topo) / 2, 0.02));
      for (let y = v.base + 0.25; y < v.topo; y += 0.3) g.add(caixa(v.w - 0.1, 0.025, 0.08, mat(0xaeb4bb), v.x, y, 0.04, false));
    } else {
      const vidro = new THREE.Mesh(new THREE.BoxGeometry(v.w, v.topo - v.base, 0.04), VIDRO());
      vidro.position.set(v.x, (v.base + v.topo) / 2, 0);
      vidro.userData.vidro = true;
      g.add(vidro);
      // moldura
      const t = 0.06;
      g.add(caixa(v.w + t, t, 0.12, mMoldura, v.x, v.base, 0.02, false));
      g.add(caixa(v.w + t, t, 0.12, mMoldura, v.x, v.topo, 0.02, false));
      g.add(caixa(t, v.topo - v.base, 0.12, mMoldura, v.x - v.w / 2, (v.base + v.topo) / 2, 0.02, false));
      g.add(caixa(t, v.topo - v.base, 0.12, mMoldura, v.x + v.w / 2, (v.base + v.topo) / 2, 0.02, false));
      // divisões (montantes) em janelas grandes
      for (let k = 1; k < Math.round(v.w / 1.5); k++) {
        const mx = v.x - v.w / 2 + (v.w / Math.round(v.w / 1.5)) * k;
        g.add(caixa(0.04, v.topo - v.base, 0.08, mMoldura, mx, (v.base + v.topo) / 2, 0.02, false));
      }
    }
    cursor = x1;
  });
  pedaco(cursor, comp / 2, 0, altura);
  transform(g);
  g.userData.parede = true;
  grupo.add(g);
  return g;
}

/* janelas espaçadas num comprimento */
function janelas(comp, { largura = 1.4, base = 1.0, topo = 2.3, vidro = false, evitar = [] } = {}) {
  if (vidro) {
    const w = comp - 1.0;
    return [{ x: 0, w, base: 0.12, topo: PE - 0.25 }];
  }
  const n = Math.max(1, Math.floor((comp - 1) / (largura + 1.6)));
  const passo = comp / n;
  const out = [];
  for (let i = 0; i < n; i++) {
    const x = -comp / 2 + passo * (i + 0.5);
    if (evitar.some((e) => Math.abs(e - x) < largura)) continue;
    out.push({ x, w: largura, base, topo });
  }
  return out;
}

/* ---------------- telhados ---------------- */
function telhado(f, w, d, yBase, mDet) {
  const g = new THREE.Group();
  const ov = f.telhado === "embutido" ? 0 : 0.55;
  if (f.telhado === "embutido") {
    const h = 0.7, t = 0.18;
    const mP = mat(f.cor_fachada);
    g.add(caixa(w, h, t, mP, 0, yBase + h / 2, d / 2 - t / 2));
    g.add(caixa(w, h, t, mP, 0, yBase + h / 2, -d / 2 + t / 2));
    g.add(caixa(t, h, d, mP, w / 2 - t / 2, yBase + h / 2, 0));
    g.add(caixa(t, h, d, mP, -w / 2 + t / 2, yBase + h / 2, 0));
    g.add(caixa(w - 0.3, 0.1, d - 0.3, mat(0x8c9096), 0, yBase + 0.12, 0));
    g.add(caixa(w + 0.06, 0.06, d + 0.06, mDet, 0, yBase + h, 0, false)); // rufo
  } else if (f.telhado === "plano") {
    g.add(caixa(w + ov * 2, 0.28, d + ov * 2, mDet, 0, yBase + 0.14, 0));
  } else if (f.telhado === "duas_aguas") {
    const alt = Math.min(d, w) * 0.28;
    const W = w + ov * 2, D = d + ov * 2;
    const forma = new THREE.Shape();
    forma.moveTo(-D / 2, 0); forma.lineTo(D / 2, 0); forma.lineTo(0, alt); forma.lineTo(-D / 2, 0); // anti-horário: faces viradas para fora
    const geo = new THREE.ExtrudeGeometry(forma, { depth: W, bevelEnabled: false });
    geo.translate(0, 0, -W / 2);
    const corTelha = ["classico", "rustico"].includes(f.estilo) ? 0xb4553a : f.cor_detalhe;
    const m = new THREE.Mesh(geo, mat(corTelha, { roughness: 0.9 }));
    m.rotation.y = Math.PI / 2; m.position.y = yBase; m.castShadow = true; m.receiveShadow = true;
    g.add(m);
    // oitão (triângulo de parede) nas laterais
    const oit = new THREE.Shape();
    oit.moveTo(-d / 2, 0); oit.lineTo(0, alt - 0.15); oit.lineTo(d / 2, 0);
    [-1, 1].forEach((s) => {
      const og = new THREE.Mesh(new THREE.ShapeGeometry(oit), mat(f.cor_fachada, { side: THREE.DoubleSide }));
      og.rotation.y = Math.PI / 2; og.position.set(s * (w / 2), yBase, 0); g.add(og);
    });
  } else {
    const alt = Math.min(d, w) * 0.24;
    const cone = new THREE.Mesh(new THREE.ConeGeometry(1, alt, 4, 1), mat(["classico", "rustico"].includes(f.estilo) ? 0xb4553a : f.cor_detalhe, { roughness: 0.9, flatShading: true }));
    cone.rotation.y = Math.PI / 4;
    cone.scale.set((w / 2 + ov) * Math.SQRT2, 1, (d / 2 + ov) * Math.SQRT2);
    cone.position.y = yBase + alt / 2; cone.castShadow = true;
    g.add(cone);
  }
  return g;
}

/* ---------------- árvores ---------------- */
function arvore(x, z, esc = 1) {
  const g = new THREE.Group();
  g.add(caixa(0.22 * esc, 1.6 * esc, 0.22 * esc, mat(0x6b4a2f), 0, 0.8 * esc, 0));
  const copa = new THREE.Mesh(new THREE.IcosahedronGeometry(1.1 * esc, 1), mat(0x3f8f4f, { flatShading: true }));
  copa.position.y = 2.2 * esc; copa.castShadow = true;
  g.add(copa);
  const c2 = copa.clone(); c2.scale.setScalar(0.7); c2.position.set(0.5 * esc, 2.8 * esc, 0.2 * esc); g.add(c2);
  g.position.set(x, 0, z);
  return g;
}

/* ================= CONSTRUÇÃO PRINCIPAL ================= */
export function construir(f) {
  const raiz = new THREE.Group();
  const andares = [];          // um grupo por andar (para "ver por dentro")
  const pontos = [];           // pontos de água
  const etiquetas = [];
  const vidroFachada = f.fachada_vidro;
  const estiloModerno = ["moderno", "minimalista", "contemporaneo", "luxuoso"].includes(f.estilo);

  const w = f.largura, d = f.profundidade;
  const temGaragem = f.garagem_vagas > 0 && f.tipo === "casa";
  const gw = temGaragem ? Math.min(12, f.garagem_vagas * 3.1) : 0;
  const ladoGaragem = w / 2 + gw / 2;
  const frente = 7, fundos = f.piscina ? 11 : 6;
  const loteW = w + gw + 6, loteD = d + frente + fundos;
  const cz = (fundos - frente) / 2;         // centro do lote em z (frente = +z)

  const mParede = mat(f.cor_fachada, { roughness: 0.92 });
  const mDet = mat(f.cor_detalhe, { roughness: 0.6 });
  const mMoldura = mat(f.estilo === "industrial" ? 0x1d1f22 : f.estilo === "classico" ? 0xf4f1ea : 0x2b2e33, { roughness: 0.5, metalness: 0.4 });

  /* lote, calçada e rua */
  const grama = caixa(loteW, 0.1, loteD, mat(f.jardim ? 0x6fa65a : 0xb8b2a4), (gw) / 2, -0.05, cz, false);
  raiz.add(grama);
  raiz.add(caixa(loteW + 30, 0.06, 2.4, mat(0xc9c6bf), gw / 2, 0.03, d / 2 + frente + 1.2, false));         // calçada
  raiz.add(caixa(loteW + 30, 0.04, 8, mat(0x2b2f36, { roughness: 0.95 }), gw / 2, 0.0, d / 2 + frente + 6.4, false)); // rua
  for (let x = -loteW; x < loteW + 30; x += 4) raiz.add(caixa(1.8, 0.05, 0.16, mat(0xf2f2f2), x, 0.03, d / 2 + frente + 6.4, false));
  // caminho até a porta
  raiz.add(caixa(1.6, 0.06, frente, mat(0xd9d4ca), -w * 0.15, 0.03, d / 2 + frente / 2, false));
  if (temGaragem) raiz.add(caixa(gw, 0.06, frente, mat(0x9ea3a8), ladoGaragem, 0.03, d / 2 + frente / 2, false));

  /* andares */
  const listaComodos = listarComodos(f);
  const altTotal = f.andares * PE;
  for (let a = 0; a < f.andares; a++) {
    const g = new THREE.Group();
    g.userData.andar = a;
    const y0 = a * PE;
    // balanço do andar de cima no estilo moderno
    const balanco = estiloModerno && a > 0 && f.tipo === "casa" ? 0.9 : 0;
    const zA = balanco / 2, dA = d + balanco;
    g.position.set(0, y0, zA);

    // laje/piso
    g.add(caixa(w, LAJE, dA, mat(0xe8e4dc), 0, LAJE / 2 - 0.02, 0));
    if (a > 0) g.add(caixa(w + 0.08, 0.32, dA + 0.08, mDet, 0, 0.02, 0, false)); // faixa entre andares

    // cômodos (piso colorido + paredes internas + etiqueta)
    const doAndar = listaComodos.filter((c) => (c.andar || 0) === a);
    distribuir(doAndar, w - PAREDE * 2, dA - PAREDE * 2).forEach((c) => {
      const piso = caixa(c.w - 0.04, 0.03, c.d - 0.04, mat(COR_COMODO[c.tipo] || 0xd6cdbd), c.x, LAJE + 0.01, c.z, false);
      piso.userData.comodo = c; g.add(piso);
      const mInt = mat(0xf7f5f0, { roughness: 0.95 });
      g.add(caixa(0.08, PE - LAJE - 0.3, c.d, mInt, c.x + c.w / 2, LAJE + (PE - LAJE - 0.3) / 2, c.z));
      g.add(caixa(c.w, PE - LAJE - 0.3, 0.08, mInt, c.x, LAJE + (PE - LAJE - 0.3) / 2, c.z + c.d / 2));
      const et = etiqueta(c.nome);
      et.position.set(c.x, LAJE + 1.4, c.z);
      et.visible = false; et.userData.andar = a;
      g.add(et); etiquetas.push(et);
      // mobília simples para dar escala
      if (c.tipo === "sala") { g.add(caixa(Math.min(2.4, c.w * 0.5), 0.45, 0.9, mat(0x4b5563), c.x, LAJE + 0.25, c.z + c.d * 0.2)); g.add(caixa(1.2, 0.4, 0.6, mat(0x8b6b4a), c.x, LAJE + 0.2, c.z - c.d * 0.05)); }
      if (c.tipo === "quarto" || c.tipo === "suite") g.add(caixa(Math.min(1.8, c.w * 0.6), 0.5, 2.0, mat(0xf2efe8), c.x, LAJE + 0.27, c.z - c.d * 0.1));
      if (c.tipo === "cozinha" || c.tipo === "gourmet") g.add(caixa(c.w * 0.8, 0.9, 0.6, mat(0x9aa4ad, { metalness: 0.3 }), c.x, LAJE + 0.45, c.z - c.d / 2 + 0.45));
      if (c.tipo === "escritorio" || c.tipo === "loja") g.add(caixa(1.4, 0.75, 0.7, mat(0x7a5a3c), c.x, LAJE + 0.38, c.z));
      // ponto de água
      if (TEM_AGUA.has(c.tipo)) {
        pontos.push({ nome: c.nome, tipo: c.tipo, andar: a, pos: new THREE.Vector3(c.x + c.w * 0.3, y0 + LAJE + 0.6, zA + c.z - c.d * 0.25) });
      }
    });

    // paredes externas com janelas
    const porta = a === 0 ? -w * 0.15 : null;
    const vaosFrente = janelas(w, { vidro: vidroFachada && (a > 0 || f.tipo !== "casa"), evitar: porta !== null ? [porta] : [] });
    if (a === 0 && f.tipo === "comercial") vaosFrente.splice(0, vaosFrente.length, { x: w * 0.12, w: w * 0.6, base: 0.1, topo: 2.6 });
    if (porta !== null) vaosFrente.push({ x: porta, w: f.tipo === "casa" ? 1.1 : 2.0, base: 0, topo: 2.3, porta: true, corPorta: f.tipo === "casa" ? 0x6b4a2f : 0x2b2e33 });
    const H = PE;
    fachada(w, H, vaosFrente, mParede, mMoldura, g, (p) => p.position.set(0, 0, dA / 2 - PAREDE / 2));
    fachada(w, H, janelas(w, { vidro: vidroFachada && f.tipo !== "casa" }), mParede, mMoldura, g, (p) => { p.rotation.y = Math.PI; p.position.set(0, 0, -dA / 2 + PAREDE / 2); });
    const lados = janelas(dA, { largura: 1.1 });
    fachada(dA, H, temGaragem && a === 0 ? [] : lados, mParede, mMoldura, g, (p) => { p.rotation.y = Math.PI / 2; p.position.set(w / 2 - PAREDE / 2, 0, 0); });
    fachada(dA, H, lados, mParede, mMoldura, g, (p) => { p.rotation.y = -Math.PI / 2; p.position.set(-w / 2 + PAREDE / 2, 0, 0); });

    // detalhe de ripas de madeira (moderno/luxuoso) na frente
    if (estiloModerno && a === Math.min(1, f.andares - 1) && f.tipo === "casa") {
      const larg = Math.min(3.2, w * 0.25), x0 = w / 2 - larg / 2 - 0.3;
      for (let k = 0; k < larg / 0.16; k++) g.add(caixa(0.07, H - 0.3, 0.08, mat(0x9a6a43, { roughness: 0.7 }), x0 - larg / 2 + k * 0.16, H / 2, dA / 2 + 0.06, false));
    }
    // marquise sobre a porta
    if (a === 0 && f.tipo !== "predio") g.add(caixa(f.tipo === "casa" ? 2.2 : w * 0.7, 0.14, 1.2, mDet, f.tipo === "casa" ? porta : w * 0.12, 2.55, dA / 2 + 0.6));

    // varanda no andar de cima
    if (f.varanda && a === 1) {
      const vw = w * 0.55, vd = 1.6;
      g.add(caixa(vw, 0.2, vd, mat(0xe8e4dc), -w * 0.18, 0.1, dA / 2 + vd / 2));
      const gc = new THREE.Mesh(new THREE.BoxGeometry(vw, 1.05, 0.05), VIDRO());
      gc.position.set(-w * 0.18, 0.72, dA / 2 + vd); g.add(gc);
      g.add(caixa(vw, 0.05, 0.08, mMoldura, -w * 0.18, 1.25, dA / 2 + vd, false));
    }
    andares.push(g);
    raiz.add(g);
  }

  /* telhado e caixa d'água */
  const teto = telhado(f, w, d + (estiloModerno && f.andares > 1 && f.tipo === "casa" ? 0.9 : 0), 0, mDet);
  teto.position.set(0, altTotal, estiloModerno && f.andares > 1 && f.tipo === "casa" ? 0.45 : 0);
  teto.userData.telhado = true;
  raiz.add(teto);
  if (f.caixa_dagua) {
    const yCx = f.telhado === "embutido" || f.telhado === "plano" ? 0.2 : 0;
    const cx = new THREE.Mesh(new THREE.CylinderGeometry(0.75, 0.85, 1.2, 24), mat(0x2f7fd6, { roughness: 0.4 }));
    const posCx = f.telhado === "embutido" || f.telhado === "plano" ? [-w * 0.25, yCx + 0.6, -d * 0.2] : [0, -10, 0];
    cx.position.set(...posCx); cx.castShadow = true;
    if (posCx[1] > 0) { teto.add(cx); pontos.push({ nome: "Caixa d'água", tipo: "caixa", andar: f.andares, pos: new THREE.Vector3(posCx[0], altTotal + posCx[1] + 0.9, posCx[2] + teto.position.z) }); }
    else pontos.push({ nome: "Caixa d'água (no forro)", tipo: "caixa", andar: f.andares, pos: new THREE.Vector3(0, altTotal + 0.6, 0) });
  }

  /* garagem */
  if (temGaragem) {
    const gg = new THREE.Group();
    gg.userData.andar = 0;
    const gd = Math.min(d, 6.5), gz = d / 2 - gd / 2;
    gg.add(caixa(gw, LAJE, gd, mat(0xb9b6ae), ladoGaragem, LAJE / 2, gz));
    const vaos = [];
    for (let k = 0; k < f.garagem_vagas; k++) vaos.push({ x: -gw / 2 + (gw / f.garagem_vagas) * (k + 0.5), w: gw / f.garagem_vagas - 0.5, base: 0.05, topo: 2.4, garagem: true });
    fachada(gw, PE - 0.4, vaos, mParede, mMoldura, gg, (p) => p.position.set(ladoGaragem, 0, gz + gd / 2 - PAREDE / 2));
    fachada(gd, PE - 0.4, [], mParede, mMoldura, gg, (p) => { p.rotation.y = Math.PI / 2; p.position.set(ladoGaragem + gw / 2 - PAREDE / 2, 0, gz); });
    fachada(gw, PE - 0.4, [], mParede, mMoldura, gg, (p) => { p.rotation.y = Math.PI; p.position.set(ladoGaragem, 0, gz - gd / 2 + PAREDE / 2); });
    gg.add(caixa(gw + 0.3, 0.25, gd + 0.3, mDet, ladoGaragem, PE - 0.4 + 0.12, gz));
    // carrinhos
    for (let k = 0; k < Math.min(2, f.garagem_vagas); k++) {
      const x = ladoGaragem - gw / 2 + (gw / f.garagem_vagas) * (k + 0.5);
      const corCarro = [0x1e293b, 0xb91c1c, 0xe5e7eb][k % 3];
      gg.add(caixa(1.8, 0.6, 4.2, mat(corCarro, { metalness: 0.5, roughness: 0.35 }), x, 0.55, d / 2 + 2.6));
      gg.add(caixa(1.6, 0.5, 2.2, mat(0x1f2937, { metalness: 0.6, roughness: 0.2 }), x, 1.05, d / 2 + 2.4));
    }
    raiz.add(gg);
    gg.userData.garagem = true;
  }

  /* piscina nos fundos */
  if (f.piscina) {
    const pw = Math.min(w * 0.7, 9), pd = 3.6, pz = -d / 2 - fundos / 2 - 0.2;
    raiz.add(caixa(pw + 1.6, 0.12, pd + 1.6, mat(0xe7e1d4), 0, 0.06, pz, false));             // deck
    const agua = new THREE.Mesh(new THREE.BoxGeometry(pw, 0.05, pd), new THREE.MeshStandardMaterial({ color: 0x22b8f0, roughness: 0.05, metalness: 0.2, transparent: true, opacity: 0.88 }));
    agua.position.set(0, 0.13, pz); agua.userData.agua = true;
    raiz.add(agua);
    raiz.add(caixa(pw + 0.3, 0.1, 0.15, mat(0xf5f3ee), 0, 0.17, pz + pd / 2 + 0.07, false));
    raiz.add(caixa(pw + 0.3, 0.1, 0.15, mat(0xf5f3ee), 0, 0.17, pz - pd / 2 - 0.07, false));
    raiz.add(caixa(0.15, 0.1, pd, mat(0xf5f3ee), pw / 2 + 0.07, 0.17, pz, false));
    raiz.add(caixa(0.15, 0.1, pd, mat(0xf5f3ee), -pw / 2 - 0.07, 0.17, pz, false));
    for (let k = 0; k < 2; k++) raiz.add(caixa(0.7, 0.3, 1.8, mat(0xf2efe8), pw / 2 + 1.4, 0.25, pz - 0.8 + k * 1.6));
    pontos.push({ nome: "Piscina", tipo: "piscina", andar: 0, pos: new THREE.Vector3(0, 0.9, pz) });
  }

  /* jardim */
  if (f.jardim) {
    raiz.add(arvore(-w / 2 - 1.8, d / 2 + frente - 2, 1.1));
    raiz.add(arvore(w / 2 + gw + 1.6, -d / 2 - 2, 1.2));
    raiz.add(arvore(-w / 2 - 1.6, -d / 2 - fundos + 2, 0.9));
    for (let x = -w / 2 + 0.6; x < -w * 0.15 - 1.2; x += 0.9) {
      const b = new THREE.Mesh(new THREE.IcosahedronGeometry(0.45, 0), mat(0x4e9a5c, { flatShading: true }));
      b.position.set(x, 0.35, d / 2 + 0.9); b.castShadow = true; raiz.add(b);
    }
  }

  /* entrada de água (hidrômetro) */
  pontos.push({ nome: "Entrada de água (hidrômetro)", tipo: "entrada", andar: 0, pos: new THREE.Vector3(-w / 2 - 0.6, 1.0, d / 2 + frente - 0.5) });

  const encanamento = montarEncanamento(pontos, { w, d, altTotal, tetoZ: teto.position.z });
  raiz.add(encanamento.grupo);

  raiz.userData = { andares, pontos, etiquetas, telhado: teto, altura: altTotal, tamanho: Math.max(loteW, loteD), centroZ: cz, encanamento };
  return raiz;
}

/* ================= ENCANAMENTO (para o Raio-X) =================
   Caminho da água, sempre em linhas retas como num projeto hidráulico:
   hidrômetro -> sobe até a caixa d'água -> desce pela prumada ->
   um ramal por andar até cada ponto de água (e um até a piscina). */
const MAT_CANO = new THREE.MeshStandardMaterial({ color: 0x38bdf8, emissive: 0x0b5fa8, emissiveIntensity: 0.9, roughness: 0.35, metalness: 0.3 });
const MAT_CANO_ALIM = new THREE.MeshStandardMaterial({ color: 0x22d3ee, emissive: 0x0e7490, emissiveIntensity: 0.9, roughness: 0.35, metalness: 0.3 });
const MAT_CANO_VAZ = new THREE.MeshStandardMaterial({ color: 0xff4d6d, emissive: 0xb0102e, emissiveIntensity: 1.2, roughness: 0.35 });
const V = (x, y, z) => new THREE.Vector3(x, y, z);

function cano(grupo, pts, mat, raio = 0.06) {
  const pecas = [];
  for (let i = 0; i < pts.length - 1; i++) {
    const a = pts[i], b = pts[i + 1];
    const comp = a.distanceTo(b);
    if (comp < 0.01) continue;
    const m = new THREE.Mesh(new THREE.CylinderGeometry(raio, raio, comp, 10), mat);
    m.position.copy(a).add(b).multiplyScalar(0.5);
    m.quaternion.setFromUnitVectors(V(0, 1, 0), b.clone().sub(a).normalize());
    grupo.add(m); pecas.push(m);
    const j = new THREE.Mesh(new THREE.SphereGeometry(raio * 1.45, 10, 8), mat);
    j.position.copy(b); grupo.add(j); pecas.push(j);
  }
  return pecas;
}

function montarEncanamento(pontos, { w, d, altTotal }) {
  const grupo = new THREE.Group();
  grupo.visible = false;
  grupo.userData.encanamento = true;
  const caminhos = [];
  const entrada = pontos.find((p) => p.tipo === "entrada");
  const caixa = pontos.find((p) => p.tipo === "caixa");
  const sx = -w / 2 + 0.45, sz = -d / 2 + 0.45;      // prumada (canto de trás, à esquerda)
  const yChao = 0.2, yTopo = altTotal + 0.35;
  const add = (pts, ponto, tipo) => {
    const mat = tipo === "alimentacao" ? MAT_CANO_ALIM : MAT_CANO;
    caminhos.push({ pts, ponto, tipo, pecas: cano(grupo, pts, mat, tipo === "alimentacao" ? 0.075 : 0.055), mat });
  };

  // 1) rua -> hidrômetro -> caixa d'água
  const e = entrada.pos;
  const alim = [V(e.x, yChao, e.z + 1.2), V(e.x, yChao, e.z), V(e.x, yChao, sz), V(sx, yChao, sz), V(sx, yTopo, sz)];
  if (caixa) { alim.push(V(caixa.pos.x, yTopo, sz), V(caixa.pos.x, yTopo, caixa.pos.z), V(caixa.pos.x, Math.min(caixa.pos.y, yTopo + 0.6), caixa.pos.z)); }
  add(alim, entrada, "alimentacao");

  // 2) descida da caixa (prumada de distribuição)
  const px = sx + 0.3;
  const topoDesc = caixa ? V(caixa.pos.x + 0.3, yTopo - 0.15, caixa.pos.z) : V(px, yTopo - 0.15, sz);
  add([topoDesc, V(px, yTopo - 0.15, topoDesc.z), V(px, yTopo - 0.15, sz), V(px, yChao + 0.15, sz)], caixa || null, "prumada");

  // 3) ramais: um para cada ponto de água, no nível do piso do andar
  pontos.forEach((p) => {
    if (p.tipo === "entrada" || p.tipo === "caixa") return;
    const y = p.tipo === "piscina" ? yChao : p.andar * PE + 0.35;
    const alvo = p.pos;
    add([V(px, y, sz), V(px, y, alvo.z), V(alvo.x, y, alvo.z), V(alvo.x, alvo.y - 0.25, alvo.z)], p, "ramal");
  });

  // "gotinhas" correndo dentro dos canos (mostram o sentido da água)
  const fluxo = new THREE.Group();
  const matGota = new THREE.MeshBasicMaterial({ color: 0xe0f7ff });
  caminhos.forEach((c) => {
    let total = 0; const trechos = [];
    for (let i = 0; i < c.pts.length - 1; i++) { const l = c.pts[i].distanceTo(c.pts[i + 1]); trechos.push(l); total += l; }
    c.total = total; c.trechos = trechos; c.gotas = [];
    const n = Math.max(2, Math.round(total / 1.1));
    for (let k = 0; k < n; k++) {
      const g = new THREE.Mesh(new THREE.SphereGeometry(0.045, 8, 6), matGota.clone());
      g.userData.fase = k / n; fluxo.add(g); c.gotas.push(g);
    }
  });
  grupo.add(fluxo);
  return { grupo, caminhos };
}

/* ponto ao longo de um caminho (0..1) */
function posNoCaminho(c, u, alvo) {
  let dist = u * c.total;
  for (let i = 0; i < c.trechos.length; i++) {
    if (dist <= c.trechos[i] || i === c.trechos.length - 1) {
      return alvo.copy(c.pts[i]).lerp(c.pts[i + 1], Math.min(1, dist / c.trechos[i]));
    }
    dist -= c.trechos[i];
  }
  return alvo;
}

/* ================= CENA / VISUALIZADOR ================= */
export function criarVisualizador(container, aoClicarPonto) {
  const renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
  renderer.setPixelRatio(Math.min(2, devicePixelRatio));
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  container.appendChild(renderer.domElement);

  const cena = new THREE.Scene();
  // céu em degradê
  const ceu = document.createElement("canvas"); ceu.width = 2; ceu.height = 256;
  const cc = ceu.getContext("2d"); const gr = cc.createLinearGradient(0, 0, 0, 256);
  gr.addColorStop(0, "#0b2a5c"); gr.addColorStop(0.55, "#3f7fc4"); gr.addColorStop(1, "#bcd9f2");
  cc.fillStyle = gr; cc.fillRect(0, 0, 2, 256);
  const texCeu = new THREE.CanvasTexture(ceu); texCeu.colorSpace = THREE.SRGBColorSpace;
  cena.background = texCeu;
  cena.fog = new THREE.Fog(0xa9cbe9, 70, 160);
  const pmrem = new THREE.PMREMGenerator(renderer);
  cena.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;

  const camera = new THREE.PerspectiveCamera(40, 1, 0.1, 500);
  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true; controls.dampingFactor = 0.08;
  controls.maxPolarAngle = Math.PI * 0.49; controls.minDistance = 4; controls.maxDistance = 120;
  controls.autoRotate = true; controls.autoRotateSpeed = 0.6;
  controls.addEventListener("start", () => (controls.autoRotate = false));

  cena.add(new THREE.HemisphereLight(0xdbeafe, 0x5b6b3a, 0.9));
  const sol = new THREE.DirectionalLight(0xfff2dd, 2.4);
  sol.position.set(18, 30, 14); sol.castShadow = true;
  sol.shadow.mapSize.set(2048, 2048);
  Object.assign(sol.shadow.camera, { left: -40, right: 40, top: 40, bottom: -40, near: 1, far: 120 });
  sol.shadow.bias = -0.0004;
  cena.add(sol);
  const chao = new THREE.Mesh(new THREE.CircleGeometry(220, 48), mat(0x7f9a62, { roughness: 1 }));
  chao.rotation.x = -Math.PI / 2; chao.position.y = -0.12; chao.receiveShadow = true;
  cena.add(chao);

  let modelo = null, crescer = 0, marcadores = new THREE.Group(), modoDentro = null;
  let raio = false, vazReais = [], vazSimulado = null;
  const jatos = new THREE.Group(); cena.add(jatos);
  const ceuNormal = cena.background, corChao = chao.material.color.clone();
  cena.add(marcadores);

  function tamanho() {
    const w = container.clientWidth, h = container.clientHeight;
    renderer.setSize(w, h, false);
    renderer.domElement.style.width = "100%"; renderer.domElement.style.height = "100%";
    camera.aspect = w / Math.max(1, h); camera.updateProjectionMatrix();
  }
  new ResizeObserver(tamanho).observe(container);
  tamanho();

  function liberar(obj) {
    obj.traverse((o) => {
      if (o.geometry) o.geometry.dispose();
      if (o.material && o.material.map) o.material.map.dispose();
      if (o.material && (o.material.transparent || o.isSprite)) o.material.dispose();
    });
  }

  function mostrar(ficha, { manterCamera = false } = {}) {
    if (modelo) { cena.remove(modelo); liberar(modelo); }
    marcadores.clear();
    modelo = construir(ficha);
    cena.add(modelo);
    crescer = 0;
    const u = modelo.userData;
    // marcadores dos pontos de água
    u.pontos.forEach((p, i) => {
      const m = new THREE.Mesh(new THREE.SphereGeometry(0.28, 20, 16), new THREE.MeshBasicMaterial({ color: 0x22d3ee }));
      m.position.copy(p.pos); m.userData.ponto = p; m.userData.fase = i * 0.7;
      const anel = new THREE.Mesh(new THREE.RingGeometry(0.42, 0.52, 32), new THREE.MeshBasicMaterial({ color: 0x22d3ee, transparent: true, opacity: 0.6, side: THREE.DoubleSide, depthTest: false }));
      anel.userData.anel = true; m.add(anel);
      marcadores.add(m);
    });
    if (!manterCamera) {
      const dist = u.tamanho * 0.95 + u.altura * 0.8;
      camera.position.set(dist * 0.75, u.altura + dist * 0.45, u.centroZ + dist * 0.85);
      controls.target.set(0, u.altura * 0.35, u.centroZ * 0.4);
      controls.autoRotate = true;
    }
    aplicarDentro(modoDentro);
    vazSimulado = null;
    aplicarRaio();
    marcarVazamentos();
    return u;
  }

  /* ---------- RAIO-X: casa em "planta azul" + encanamento + vazamentos ---------- */
  const MAT_RX = new THREE.MeshBasicMaterial({ color: 0x60a5fa, transparent: true, opacity: 0.05, depthWrite: false });
  const MAT_RX_LINHA = new THREE.LineBasicMaterial({ color: 0x7dd3fc, transparent: true, opacity: 0.32 });
  function aplicarRaio() {
    if (!modelo) return;
    const u = modelo.userData;
    if (raio) { modoDentro = null; aplicarDentro(null); }
    modelo.traverse((o) => {
      if (!o.isMesh) return;
      let p = o; while (p && p.userData.encanamento !== true) p = p.parent;   // é cano? (só o grupo dos canos tem true)
      if (p) return;                                   // os canos ficam como estão
      if (raio) {
        if (!o.userData.matRx) o.userData.matRx = o.material;
        o.material = MAT_RX;
        if (!o.userData.borda && o.geometry.type === "BoxGeometry") {
          const l = new THREE.LineSegments(new THREE.EdgesGeometry(o.geometry), MAT_RX_LINHA);
          l.userData.borda = true; o.add(l); o.userData.borda = l;
        }
        if (o.userData.borda) o.userData.borda.visible = true;
        o.castShadow = false;
      } else if (o.userData.matRx) {
        o.material = o.userData.matRx; o.userData.matRx = null;
        if (o.userData.borda) o.userData.borda.visible = false;
        o.castShadow = true;
      }
    });
    u.encanamento.grupo.visible = raio;
    u.etiquetas.forEach((e) => (e.visible = raio));
    cena.background = raio ? new THREE.Color(0x020a17) : ceuNormal;
    cena.fog.color.set(raio ? 0x020a17 : 0xa9cbe9);
    chao.material.color.copy(raio ? new THREE.Color(0x0a1a33) : corChao);
    grade.visible = raio;
    marcarVazamentos();
  }
  const grade = new THREE.GridHelper(160, 160, 0x1e3a8a, 0x0f2a5a);
  grade.position.y = -0.1; grade.visible = false; cena.add(grade);

  /* vazamentos: os reais (do banco) casam com o tipo do cômodo; o simulado é escolhido na hora */
  const normal = (t) => String(t || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
  const SINONIMO = { copa: "cozinha", cozinha: "cozinha", gourmet: "cozinha", banheiro: "banheiro", suite: "banheiro", lavabo: "banheiro",
    lavanderia: "lavanderia", limpeza: "lavanderia", piscina: "piscina", apartamento: "apartamento", caixa: "caixa", entrada: "entrada" };
  function pontosVazando() {
    if (!modelo) return [];
    const pts = modelo.userData.pontos, lista = new Set();
    vazReais.forEach((v) => {
      const nome = normal(v.ponto || v.ambiente);
      const base = nome.replace(/[0-9]+/g, "").trim(), n = parseInt((nome.match(/[0-9]+/) || ["1"])[0], 10);
      const tipo = SINONIMO[base];
      if (!tipo) return;
      const doTipo = pts.filter((p) => (SINONIMO[normal(p.tipo)] || p.tipo) === tipo);
      const p = doTipo[Math.min(doTipo.length, n) - 1];
      if (p) lista.add(p);
    });
    if (vazSimulado) lista.add(vazSimulado);
    return [...lista];
  }
  function marcarVazamentos() {
    if (!modelo) return;
    const vaz = new Set(pontosVazando());
    modelo.userData.encanamento.caminhos.forEach((c) => {
      const ruim = raio && c.ponto && vaz.has(c.ponto);
      c.pecas.forEach((m) => (m.material = ruim ? MAT_CANO_VAZ : c.mat));
      c.vazando = ruim;
    });
    marcadores.children.forEach((m) => {
      const ruim = vaz.has(m.userData.ponto);
      m.userData.ponto.vazando = ruim;
      m.material.color.set(ruim ? 0xff4d6d : 0x22d3ee);
      m.children[0].material.color.set(ruim ? 0xff4d6d : 0x22d3ee);
    });
    jatos.clear();
    if (!raio) return;
    vaz.forEach((p) => {
      const g = new THREE.Group(); g.position.copy(p.pos);
      for (let k = 0; k < 10; k++) {
        const gt = new THREE.Mesh(new THREE.SphereGeometry(0.06, 8, 6), new THREE.MeshBasicMaterial({ color: 0x7dd3fc }));
        gt.userData = { ang: (k / 10) * Math.PI * 2, fase: k / 10 }; g.add(gt);
      }
      const poca = new THREE.Mesh(new THREE.CircleGeometry(1, 32), new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.35, depthWrite: false }));
      poca.rotation.x = -Math.PI / 2; poca.position.y = -0.55; poca.userData.poca = true; g.add(poca);
      jatos.add(g);
    });
  }

  /* "ver por dentro": esconde telhado e andares de cima, deixa paredes transparentes */
  function aplicarDentro(andar) {
    modoDentro = andar;
    if (!modelo) return;
    if (raio && andar !== null) { raio = false; aplicarRaio(); }
    const u = modelo.userData;
    u.telhado.visible = andar === null;
    u.andares.forEach((g, i) => {
      g.visible = andar === null || i <= andar;
      g.traverse((o) => {
        if (!o.isMesh || o.userData.vidro) return;
        const ehParede = o.parent && o.parent.userData.parede;
        if (ehParede) {
          if (!o.userData.matOriginal) o.userData.matOriginal = o.material;
          o.material = andar !== null && i === andar ? fantasma(o.userData.matOriginal) : o.userData.matOriginal;
        }
      });
    });
    u.etiquetas.forEach((e) => (e.visible = andar !== null && e.userData.andar === andar));
    marcadores.children.forEach((m) => (m.visible = andar === null ? true : m.userData.ponto.andar === andar || m.userData.ponto.tipo === "piscina" || m.userData.ponto.tipo === "entrada"));
  }
  const fantasmas = new Map();
  function fantasma(m) {
    if (!fantasmas.has(m)) { const f = m.clone(); f.transparent = true; f.opacity = 0.18; f.depthWrite = false; fantasmas.set(m, f); }
    return fantasmas.get(m);
  }

  /* clique num ponto de água */
  const ray = new THREE.Raycaster(), mouse = new THREE.Vector2();
  renderer.domElement.addEventListener("pointerup", (e) => {
    const r = renderer.domElement.getBoundingClientRect();
    mouse.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
    ray.setFromCamera(mouse, camera);
    const hit = ray.intersectObjects(marcadores.children.filter((m) => m.visible), false)[0];
    if (hit && aoClicarPonto) aoClicarPonto(hit.object.userData.ponto);
  });

  const relogio = new THREE.Clock();
  (function loop() {
    requestAnimationFrame(loop);
    const t = relogio.getElapsedTime();
    if (modelo && crescer < 1) {
      crescer = Math.min(1, crescer + 0.025);
      const u = modelo.userData;
      u.andares.forEach((g, i) => {
        const k = Math.min(1, Math.max(0, crescer * (u.andares.length + 1) - i));
        const e = 1 - Math.pow(1 - k, 3);
        g.scale.y = Math.max(0.001, e);
      });
      const kt = Math.max(0, crescer * (u.andares.length + 1) - u.andares.length);
      u.telhado.scale.setScalar(Math.max(0.001, 1 - Math.pow(1 - Math.min(1, kt), 3)));
    }
    marcadores.children.forEach((m) => {
      const s = 1 + Math.sin(t * 3 + m.userData.fase) * 0.15;
      m.scale.setScalar(s);
      const anel = m.children[0];
      anel.lookAt(camera.position);
      anel.scale.setScalar(1 + ((t * 0.8 + m.userData.fase) % 1) * 0.8);
      anel.material.opacity = 0.6 * (1 - ((t * 0.8 + m.userData.fase) % 1));
    });
    if (modelo) modelo.traverse((o) => { if (o.userData.agua) o.material.color.setHSL(0.54, 0.85, 0.5 + Math.sin(t * 2) * 0.03); });
    if (modelo && raio) {
      const tmp = new THREE.Vector3();
      modelo.userData.encanamento.caminhos.forEach((c) => {
        const vel = c.vazando ? 0.55 : 0.22;
        c.gotas.forEach((g) => {
          posNoCaminho(c, (t * vel * (6 / Math.max(3, c.total)) + g.userData.fase) % 1, tmp);
          g.position.copy(tmp);
          g.material.color.set(c.vazando ? 0xffb3c1 : 0xe0f7ff);
        });
      });
      jatos.children.forEach((g) => g.children.forEach((gt) => {
        if (gt.userData.poca) { const s = 0.7 + Math.sin(t * 2) * 0.08; gt.scale.set(s, s, s); return; }
        const f = (t * 1.3 + gt.userData.fase) % 1;
        const r = 0.15 + f * 0.9;
        gt.position.set(Math.cos(gt.userData.ang) * r, 0.25 + f * 0.6 - f * f * 1.4, Math.sin(gt.userData.ang) * r);
        gt.scale.setScalar(1 - f * 0.6);
      }));
    }
    controls.update();
    renderer.render(cena, camera);
  })();

  return {
    mostrar,
    verDentro: aplicarDentro,
    pontosVisiveis: (v) => (marcadores.visible = v),
    girar: (v) => (controls.autoRotate = v),
    raioX: (v) => { raio = !!v; aplicarRaio(); },
    vazamentosReais: (lista) => { vazReais = Array.isArray(lista) ? lista : []; marcarVazamentos(); return pontosVazando().map((p) => p.nome); },
    simularVazamento: () => {
      if (!modelo) return null;
      const op = modelo.userData.pontos.filter((p) => p.tipo !== "entrada" && p.tipo !== "caixa");
      const atual = vazSimulado ? op.indexOf(vazSimulado) : -1;
      vazSimulado = op.length ? op[(atual + 1) % op.length] : null;
      marcarVazamentos();
      return vazSimulado ? vazSimulado.nome : null;
    },
    pararSimulacao: () => { vazSimulado = null; marcarVazamentos(); },
    foto: () => renderer.domElement.toDataURL("image/png"),
    depurar: () => ({ cena, modelo, camera }),
  };
}
