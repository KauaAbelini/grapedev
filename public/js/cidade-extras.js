/* =====================================================
   CIDADE 3D — EXTRAS
   1) Brilho neon (bloom) — mais forte à noite
   2) Navegação pelo teclado: WASD/setas movem, Q/E giram,
      + / − aproximam, R volta ao centro
   (o catálogo de construções foi removido)
   B liga/desliga o brilho neon
   ===================================================== */
import { EffectComposer } from "three/addons/postprocessing/EffectComposer.js";
import { RenderPass } from "three/addons/postprocessing/RenderPass.js";
import { UnrealBloomPass } from "three/addons/postprocessing/UnrealBloomPass.js";
import { OutputPass } from "three/addons/postprocessing/OutputPass.js";

function iniciar() {
  const C = window.Cidade3D;
  if (!C || !C.scene) return;
  const { THREE, camera, controls, scene, renderer } = C;

  /* ================= 1) BLOOM ================= */
  const composer = new EffectComposer(renderer);
  composer.addPass(new RenderPass(scene, camera));
  const bloom = new UnrealBloomPass(new THREE.Vector2(innerWidth, innerHeight), 0.35, 0.55, 0.82);
  composer.addPass(bloom);
  composer.addPass(new OutputPass());
  let bloomLigado = true;
  try { bloomLigado = localStorage.getItem("cidade-bloom") !== "0"; } catch (_) {}
  C.render = () => {
    const noite = C.noite ? C.noite() : false;
    // à noite os neons brilham mais; de dia é bem sutil
    bloom.strength += ((noite ? 0.7 : 0.2) - bloom.strength) * 0.08;
    bloom.threshold = noite ? 0.78 : 0.9; // mais alto: só neons e telões brilham, sem névoa branca
    if (bloomLigado) composer.render();
    else renderer.render(scene, camera);
  };
  addEventListener("resize", () => {
    composer.setSize(innerWidth, innerHeight);
    bloom.setSize(innerWidth, innerHeight);
  });

  /* ================= 2) TECLADO ================= */
  const teclas = new Set();
  const ehCampo = (e) => /INPUT|TEXTAREA|SELECT/.test(e.target.tagName);
  addEventListener("keydown", (e) => {
    if (ehCampo(e)) return;
    const k = e.key.toLowerCase();
    if (["w", "a", "s", "d", "q", "e", "+", "=", "-", "arrowup", "arrowdown", "arrowleft", "arrowright"].includes(k)) {
      teclas.add(k);
      controls.autoRotate = false;
      if (k.startsWith("arrow")) e.preventDefault();
    }
    if (k === "r") document.getElementById("reset")?.click();
    if (k === "b") {
      bloomLigado = !bloomLigado;
      try { localStorage.setItem("cidade-bloom", bloomLigado ? "1" : "0"); } catch (_) {}
    }
  });
  addEventListener("keyup", (e) => teclas.delete(e.key.toLowerCase()));
  addEventListener("blur", () => teclas.clear());

  const frente = new THREE.Vector3(), lado = new THREE.Vector3(), mov = new THREE.Vector3();
  function moverPeloTeclado(dt) {
    if (!teclas.size) return;
    const dist = camera.position.distanceTo(controls.target);
    const vel = dist * 0.9 * dt;
    camera.getWorldDirection(frente);
    frente.y = 0;
    frente.normalize();
    lado.crossVectors(frente, camera.up).normalize();
    mov.set(0, 0, 0);
    if (teclas.has("w") || teclas.has("arrowup")) mov.add(frente);
    if (teclas.has("s") || teclas.has("arrowdown")) mov.sub(frente);
    if (teclas.has("d") || teclas.has("arrowright")) mov.add(lado);
    if (teclas.has("a") || teclas.has("arrowleft")) mov.sub(lado);
    if (mov.lengthSq()) {
      mov.normalize().multiplyScalar(vel);
      camera.position.add(mov);
      controls.target.add(mov);
    }
    const giro = (teclas.has("q") ? 1 : 0) - (teclas.has("e") ? 1 : 0);
    if (giro) {
      const v = camera.position.clone().sub(controls.target).applyAxisAngle(new THREE.Vector3(0, 1, 0), giro * dt * 1.2);
      camera.position.copy(controls.target).add(v);
    }
    const zoom = (teclas.has("+") || teclas.has("=") ? -1 : 0) + (teclas.has("-") ? 1 : 0);
    if (zoom) {
      const v = camera.position.clone().sub(controls.target);
      const d = THREE.MathUtils.clamp(v.length() * (1 + zoom * dt * 1.4), controls.minDistance, controls.maxDistance);
      camera.position.copy(controls.target).add(v.setLength(d));
    }
  }

  // limpa o que o antigo catálogo de construções tinha salvo
  try { localStorage.removeItem("cidade-construcoes"); } catch (_) {}

  /* ---------- loop próprio (teclado) ---------- */
  const relogio = new THREE.Clock();
  (function loop() {
    requestAnimationFrame(loop);
    moverPeloTeclado(Math.min(relogio.getDelta(), 0.05));
  })();
}

if (window.Cidade3D && window.Cidade3D.scene) iniciar();
else window.addEventListener("cidade3d-pronta", iniciar, { once: true });
