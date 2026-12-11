<?php
require_once __DIR__ . '/../../backend/auth/auth.php';
require_once __DIR__ . '/../../backend/database/conexao.php';

iniciarSessao();

$usuarioLogado = isset($_SESSION['usuario_id']);
$nomeUsuario = trim((string)($_SESSION['usuario_nome'] ?? 'Usuário'));
$fotoPerfil = '';
$inicialUsuario = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($nomeUsuario, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($nomeUsuario, 0, 1));

if ($usuarioLogado) {
    $idUsuario = (int) $_SESSION['usuario_id'];
    $consultaFoto = $conexao->prepare('SELECT foto_perfil FROM usuarios WHERE id = ? LIMIT 1');
    if ($consultaFoto) {
        $consultaFoto->bind_param('i', $idUsuario);
        $consultaFoto->execute();
        $dadosFoto = $consultaFoto->get_result()->fetch_assoc();
        $consultaFoto->close();
        if (!empty($dadosFoto['foto_perfil'])) {
            $fotoPerfil = (string) $dadosFoto['foto_perfil'];
        }
    }
    if (empty($_SESSION['csrf_foto_perfil'])) {
        $_SESSION['csrf_foto_perfil'] = bin2hex(random_bytes(32));
    }
}

function grapeE($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>

<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title>GrapeDev</title>

    <link rel="icon" href="/favicon-32x32.png" type="image/png" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@400;500;600;700;800;900&family=Orbitron:wght@500;700;900&family=JetBrains+Mono:wght@400;600&display=swap"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    />

    <link rel="stylesheet" href="/grapedev/nex/assets/nex-jarvis.css" />
    <script src="/grapedev/nex/assets/nex-jarvis.js" defer></script>

    <style>
      /* =====================================================
         GRAPEDEV — HOME
         Paleta: azul profundo + azul elétrico + ciano (AquaFlow)
         ===================================================== */

      :root {
        --bg: #030a14;
        --bg-2: #051222;
        --surface: rgba(10, 28, 52, 0.55);
        --surface-strong: rgba(9, 25, 46, 0.85);
        --border: rgba(24, 124, 255, 0.22);
        --border-strong: rgba(24, 124, 255, 0.45);
        --text: #eef5ff;
        --muted: #859cb9;
        --input-bg: rgba(2, 12, 24, 0.75);

        --blue: #006af5;
        --blue-2: #1178ff;
        --blue-deep: #0953b4;
        --cyan: #00d9ff;
        --purple: #1178ff;
        --violet: #2b87ff;
        --pink: #20b5ff;
        --green: #2dffa6;
        --gold: #ffcf3f;

        --grad: linear-gradient(110deg, #22d3ee 0%, #006af5 45%, #1178ff 100%);
        --grad-btn: linear-gradient(100deg, #0065e8 0%, #0571ff 45%, #1178ff 100%);
        --glow-blue: 0 0 40px rgba(0, 106, 245, 0.35);

        --font-display: "Bebas Neue", sans-serif;
        --font-tech: "Orbitron", "Nunito", sans-serif;
        --font-mono: "JetBrains Mono", monospace;
      }

      body.light {
        --bg: #f2f8ff;
        --bg-2: #e7f1ff;
        --surface: rgba(255, 255, 255, 0.78);
        --surface-strong: rgba(255, 255, 255, 0.95);
        --border: rgba(0, 106, 245, 0.16);
        --border-strong: rgba(0, 106, 245, 0.4);
        --text: #0b1c33;
        --muted: #4d5b80;
        --input-bg: #f6faff;
      }

      @property --angle {
        syntax: "<angle>";
        initial-value: 0deg;
        inherits: false;
      }

      * { margin: 0; padding: 0; box-sizing: border-box; }
      html { scroll-behavior: smooth; }
      body {
        width: 100%;
        min-height: 100vh;
        overflow-x: hidden;
        background: var(--bg);
        color: var(--text);
        font-family: "Nunito", sans-serif;
        transition: background 0.5s ease, color 0.5s ease;
      }
      img { max-width: 100%; }
      ::selection { background: rgba(0, 106, 245, 0.5); color: #fff; }
      html::-webkit-scrollbar { width: 9px; }
      html::-webkit-scrollbar-track { background: var(--bg); }
      html::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, var(--cyan), var(--blue), var(--purple));
        border-radius: 10px;
        border: 2px solid var(--bg);
      }

      /* ---------- utilidades ---------- */
      .container { position: relative; z-index: 2; width: min(1280px, 88%); margin: 0 auto; }
      .grad-text {
        background: var(--grad);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
      }
      .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        color: var(--cyan);
        font-family: var(--font-tech);
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 3.5px;
        text-transform: uppercase;
        text-shadow: 0 0 14px rgba(0, 217, 255, 0.55);
      }
      .eyebrow::before,
      .eyebrow::after {
        content: "";
        width: 26px;
        height: 1px;
        background: var(--grad);
      }
      body.light .eyebrow { color: var(--blue); text-shadow: none; }
      .section-head { max-width: 760px; margin: 0 auto 56px; text-align: center; }
      .section-title {
        margin-top: 14px;
        font-family: var(--font-display);
        font-size: clamp(46px, 6vw, 78px);
        font-weight: 400;
        line-height: 0.92;
        letter-spacing: 1px;
      }
      .section-head p { margin-top: 14px; color: var(--muted); font-size: 15px; line-height: 1.8; }

      /* ---------- botões ---------- */
      .btn {
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        height: 52px;
        padding: 0 24px;
        border: 1px solid transparent;
        border-radius: 12px;
        font-family: var(--font-tech);
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.6px;
        text-transform: uppercase;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease, background 0.25s ease;
      }
      .btn i { font-size: 15px; transition: transform 0.25s ease; }
      .btn:hover { transform: translateY(-3px); }
      .btn:hover i { transform: translateX(4px); }
      .btn-primary {
        color: #fff;
        background: var(--grad-btn);
        box-shadow: 0 0 0 1px rgba(85, 158, 255, 0.4), 0 14px 36px rgba(0, 106, 245, 0.45), 0 0 50px rgba(0, 106, 245, 0.25);
      }
      .btn-primary:hover {
        box-shadow: 0 0 0 1px rgba(110, 173, 255, 0.7), 0 18px 44px rgba(0, 106, 245, 0.6), 0 0 70px rgba(0, 106, 245, 0.45);
      }
      .btn-primary::after,
      .feedback-submit::after {
        content: "";
        position: absolute;
        top: 0;
        left: -80%;
        width: 50%;
        height: 100%;
        background: linear-gradient(100deg, transparent, rgba(255, 255, 255, 0.45), transparent);
        transform: skewX(-20deg);
        animation: shine 3.6s ease-in-out infinite;
      }
      @keyframes shine { 0%, 60% { left: -80%; } 100% { left: 140%; } }
      .btn-ghost {
        color: #cde3ff;
        border-color: rgba(0, 217, 255, 0.4);
        background: rgba(0, 217, 255, 0.06);
        backdrop-filter: blur(8px);
      }
      .btn-ghost i { color: var(--cyan); }
      .btn-ghost:hover { border-color: var(--cyan); box-shadow: 0 0 28px rgba(0, 217, 255, 0.35); }
      body.light .btn-ghost { color: #09499e; border-color: rgba(0, 106, 245, 0.35); background: rgba(0, 106, 245, 0.06); }
      body.light .btn-ghost i { color: var(--blue); }

      /* ---------- efeito de luz que segue o mouse ---------- */
      .spot {
        --mx: -500px;
        --my: -500px;
        position: relative;
        isolation: isolate;
      }
      .spot::before {
        content: "";
        position: absolute;
        inset: 0;
        z-index: -1;
        border-radius: inherit;
        background: radial-gradient(420px circle at var(--mx) var(--my), rgba(0, 106, 245, 0.2), transparent 55%);
        opacity: 0;
        transition: opacity 0.35s ease;
        pointer-events: none;
      }
      .spot::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 0;
        padding: 1px;
        border-radius: inherit;
        background: radial-gradient(260px circle at var(--mx) var(--my), rgba(0, 217, 255, 0.95), rgba(0, 106, 245, 0.55) 35%, transparent 65%);
        -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
        -webkit-mask-composite: xor;
        mask: linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0);
        pointer-events: none;
      }
      .spot:hover::before { opacity: 1; }

      /* grade que aparece sob o cursor */
      .grid-reveal {
        --mx: -500px;
        --my: -500px;
        position: absolute;
        inset: 0;
        z-index: 1;
        pointer-events: none;
        background-image:
          linear-gradient(rgba(16, 120, 255, 0.35) 1px, transparent 1px),
          linear-gradient(90deg, rgba(16, 120, 255, 0.35) 1px, transparent 1px);
        background-size: 56px 56px;
        -webkit-mask-image: radial-gradient(300px circle at var(--mx) var(--my), #000, transparent 75%);
        mask-image: radial-gradient(300px circle at var(--mx) var(--my), #000, transparent 75%);
      }
      body.light .grid-reveal {
        background-image:
          linear-gradient(rgba(0, 106, 245, 0.2) 1px, transparent 1px),
          linear-gradient(90deg, rgba(0, 106, 245, 0.2) 1px, transparent 1px);
      }

      .cursor-glow {
        position: fixed;
        left: 0;
        top: 0;
        z-index: 9000;
        width: 520px;
        height: 520px;
        margin: -260px 0 0 -260px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(0, 106, 245, 0.16), rgba(0, 217, 255, 0.05) 40%, transparent 68%);
        pointer-events: none;
        mix-blend-mode: screen;
        opacity: 0;
        transition: opacity 0.4s ease;
        will-change: transform;
      }
      body.cursor-active .cursor-glow { opacity: 1; }
      body.light .cursor-glow { display: none; }

      .scroll-progress {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 10000;
        width: 100%;
        height: 2px;
        transform: scaleX(0);
        transform-origin: left;
        background: linear-gradient(90deg, var(--cyan), var(--blue), var(--purple));
        box-shadow: 0 0 12px rgba(0, 106, 245, 0.9);
      }

      /* =====================================================
         HEADER
         ===================================================== */
      .header {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 100;
        width: 100%;
        height: 92px;
        padding: 0 5%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid transparent;
        transition: height 0.35s ease, background 0.35s ease, box-shadow 0.35s ease, border-color 0.35s ease;
      }
      .header.scrolled {
        height: 72px;
        background: rgba(3, 11, 22, 0.7);
        backdrop-filter: blur(18px) saturate(150%);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        border-bottom-color: rgba(16, 120, 255, 0.2);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.35);
      }
      body.light .header.scrolled { background: rgba(245, 249, 255, 0.82); }

      .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
      .logo-grape {
        width: 38px;
        height: 42px;
        object-fit: contain;
        filter: drop-shadow(0 0 10px rgba(24, 124, 255, 0.8));
      }
      .logo:hover .logo-grape { animation: logoSpin 0.9s ease; }
      @keyframes logoSpin { 50% { transform: rotate(-14deg) scale(1.12); } }
      .logo-text {
        font-family: var(--font-tech);
        font-size: 17px;
        font-weight: 900;
        letter-spacing: 1px;
        background: linear-gradient(90deg, #fff 25%, #4a98ff 60%, var(--cyan));
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
      }
      body.light .logo-text { background: linear-gradient(90deg, #0b1c33 30%, var(--blue)); -webkit-background-clip: text; background-clip: text; }

      .menu { display: flex; align-items: center; gap: 30px; }
      .menu a {
        position: relative;
        color: #b9c6e4;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 2.4px;
        text-transform: uppercase;
        text-decoration: none;
        white-space: nowrap;
        transition: color 0.25s ease, text-shadow 0.25s ease;
      }
      .menu a::after {
        content: "";
        position: absolute;
        left: 0;
        bottom: -8px;
        width: 0;
        height: 2px;
        background: linear-gradient(90deg, var(--cyan), var(--blue));
        box-shadow: 0 0 12px rgba(0, 180, 255, 0.9);
        transition: width 0.25s ease;
      }
      .menu a:hover, .menu a.active { color: #fff; text-shadow: 0 0 14px rgba(16, 120, 255, 0.9); }
      .menu a:hover::after, .menu a.active::after { width: 100%; }
      body.light .menu a { color: #4d5b80; }
      body.light .menu a:hover, body.light .menu a.active { color: var(--blue); text-shadow: none; }

      .header-actions { display: flex; align-items: center; gap: 12px; }
      .search {
        width: 36px;
        height: 40px;
        border: 0;
        background: none;
        color: #c9dbf2;
        font-size: 18px;
        cursor: pointer;
        transition: color 0.2s ease;
      }
      .search:hover { color: var(--cyan); }
      body.light .search { color: #4d5b80; }

      .login,
      .nex-button {
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 16px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 900;
        text-decoration: none;
        transition: 0.25s ease;
      }
      .login { border: 1px solid rgba(16, 120, 255, 0.55); color: #dbebff; }
      .login:hover { border-color: var(--cyan); box-shadow: 0 0 22px rgba(0, 180, 255, 0.35); }
      .nex-button {
        border: 1px solid rgba(42, 134, 255, 0.55);
        background: linear-gradient(135deg, rgba(17, 120, 255, 0.22), rgba(0, 106, 245, 0.12));
        color: #cce2ff;
      }
      .nex-button i { color: var(--violet); font-size: 14px; transition: 0.25s ease; }
      .nex-button:hover { transform: translateY(-2px); color: #fff; border-color: var(--violet); box-shadow: 0 0 24px rgba(17, 120, 255, 0.4); }
      .nex-button:hover i { transform: rotate(8deg) scale(1.1); }
      body.light .login { color: #09499e; }
      body.light .nex-button { color: #1f61b8; }

      /* atalho do dashboard: sempre à vista quando a pessoa está logada */
      .dash-atalho {
        height: 40px; display: flex; align-items: center; gap: 7px; padding: 0 16px; border-radius: 10px;
        font-size: 11px; font-weight: 900; letter-spacing: .04em; text-decoration: none; color: #fff;
        border: 1px solid rgba(0, 200, 255, 0.6);
        background: linear-gradient(135deg, rgba(0, 150, 255, 0.55), rgba(17, 90, 255, 0.45));
        box-shadow: 0 8px 22px -8px rgba(0, 170, 255, 0.8); transition: 0.25s ease;
      }
      .dash-atalho i { font-size: 14px; }
      .dash-atalho:hover { transform: translateY(-2px); box-shadow: 0 12px 28px -8px rgba(0, 190, 255, 1); }
      .dash-atalho.destaque { animation: dashPulso 1.2s ease-out 4; }
      @keyframes dashPulso { 0% { box-shadow: 0 0 0 0 rgba(0, 200, 255, 0.8); } 100% { box-shadow: 0 0 0 20px rgba(0, 200, 255, 0); } }
      .dash-aviso {
        position: fixed; z-index: 2000; top: 92px; right: 24px; max-width: 300px; padding: 14px 16px 14px 18px;
        border-radius: 14px; border: 1px solid rgba(0, 200, 255, 0.5); background: rgba(3, 12, 36, 0.95); color: #e6f4ff;
        font: 700 14px/1.5 "Nunito", sans-serif; box-shadow: 0 18px 40px -12px rgba(0, 0, 0, 0.7);
        opacity: 0; transform: translateY(-8px); transition: opacity .35s, transform .35s;
      }
      .dash-aviso.on { opacity: 1; transform: none; }
      .dash-aviso::before { content: ""; position: absolute; top: -7px; right: 60px; width: 12px; height: 12px; background: inherit;
        border-left: 1px solid rgba(0, 200, 255, 0.5); border-top: 1px solid rgba(0, 200, 255, 0.5); transform: rotate(45deg); }
      body.light .dash-aviso { background: #fff; color: #0b2a55; }

      .theme-button {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        border-radius: 10px;
        background: linear-gradient(145deg, #0571ff, #106ce4);
        box-shadow: 0 0 0 1px rgba(93, 163, 255, 0.4), 0 7px 24px rgba(0, 106, 245, 0.45);
        cursor: pointer;
        transition: 0.25s ease;
      }
      .theme-button:hover { transform: translateY(-2px); box-shadow: 0 0 0 1px rgba(110, 173, 255, 0.7), 0 0 30px rgba(0, 106, 245, 0.6); }
      .theme-button img { width: 24px; height: 24px; object-fit: contain; filter: brightness(0) invert(1); }

      .mobile-menu {
        display: none;
        width: 40px;
        height: 40px;
        border: 1px solid rgba(16, 120, 255, 0.55);
        border-radius: 10px;
        background: transparent;
        color: var(--text);
        font-size: 20px;
        cursor: pointer;
      }

      /* ---------- perfil ---------- */
      .profile-menu { position: relative; display: flex; align-items: center; }
      .profile-trigger {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 42px;
        padding: 4px 10px 4px 5px;
        border: 1px solid rgba(16, 120, 255, 0.45);
        border-radius: 12px;
        background: rgba(6, 21, 40, 0.72);
        color: #eef5ff;
        font: inherit;
        cursor: pointer;
        transition: 0.25s ease;
      }
      .profile-trigger:hover,
      .profile-menu.open .profile-trigger { border-color: var(--cyan); background: rgba(0, 106, 245, 0.16); box-shadow: 0 0 22px rgba(0, 95, 219, 0.25); }
      .profile-avatar {
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        display: grid;
        place-items: center;
        overflow: hidden;
        border: 1px solid rgba(85, 158, 255, 0.7);
        border-radius: 50%;
        background: var(--grad);
        color: #fff;
        font-size: 13px;
        font-weight: 900;
      }
      .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
      .profile-name { max-width: 125px; overflow: hidden; font-size: 11px; font-weight: 900; text-overflow: ellipsis; white-space: nowrap; }
      .profile-chevron { color: #4a98ff; font-size: 12px; transition: transform 0.25s ease; }
      .profile-menu.open .profile-chevron { transform: rotate(180deg); }
      .profile-dropdown {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        z-index: 500;
        width: 250px;
        padding: 10px;
        border: 1px solid rgba(24, 124, 255, 0.3);
        border-radius: 15px;
        background: rgba(5, 17, 32, 0.97);
        box-shadow: 0 18px 55px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 106, 245, 0.15);
        backdrop-filter: blur(22px);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-7px) scale(0.98);
        transform-origin: top right;
        transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
      }
      .profile-menu.open .profile-dropdown { opacity: 1; visibility: visible; transform: none; }
      .profile-dropdown-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 7px;
        padding: 10px 9px 13px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.09);
      }
      .profile-dropdown-head strong,
      .profile-dropdown-head small { display: block; max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .profile-dropdown-head strong { color: #fff; font-size: 12px; }
      .profile-dropdown-head small { margin-top: 3px; color: #8ea2cc; font-size: 10px; }
      .profile-dropdown a,
      .profile-upload-label {
        width: 100%;
        min-height: 39px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 10px;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: #cfdff3;
        font-family: "Nunito", sans-serif;
        font-size: 11px;
        font-weight: 800;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        transition: 0.2s ease;
      }
      .profile-dropdown a:hover,
      .profile-upload-label:hover { background: rgba(0, 106, 245, 0.18); color: #fff; }
      .profile-dropdown a i,
      .profile-upload-label i { width: 17px; color: #2e89ff; font-size: 14px; }
      .profile-dropdown .profile-logout { color: #ff9baf; }
      .profile-dropdown .profile-logout i { color: #ff809a; }
      .profile-upload-form { margin: 0; }
      .profile-upload-input { display: none; }
      body.light .profile-trigger { color: #0b1c33; background: rgba(255, 255, 255, 0.85); }
      body.light .profile-dropdown { background: rgba(250, 252, 255, 0.98); border-color: rgba(0, 106, 245, 0.2); }
      body.light .profile-dropdown-head strong { color: #0b1c33; }
      body.light .profile-dropdown a,
      body.light .profile-upload-label { color: #3c4a6e; }
      body.light .profile-dropdown a:hover,
      body.light .profile-upload-label:hover { color: var(--blue); background: rgba(0, 106, 245, 0.08); }

      /* =====================================================
         HERO
         ===================================================== */
      .hero {
        position: relative;
        width: 100%;
        height: 100vh;
        min-height: 720px;
        overflow: hidden;
        isolation: isolate;
        background:
          radial-gradient(circle at 76% 48%, rgba(0, 106, 245, 0.3), transparent 32%),
          radial-gradient(circle at 92% 20%, rgba(17, 120, 255, 0.2), transparent 30%),
          radial-gradient(circle at 15% 85%, rgba(0, 217, 255, 0.1), transparent 32%),
          var(--bg);
      }
      body.light .hero {
        background:
          radial-gradient(circle at 76% 48%, rgba(0, 106, 245, 0.16), transparent 34%),
          radial-gradient(circle at 92% 20%, rgba(17, 120, 255, 0.1), transparent 30%),
          var(--bg);
      }
      .hero::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 3;
        pointer-events: none;
        background: repeating-linear-gradient(0deg, rgba(255, 255, 255, 0.018) 0 1px, transparent 1px 3px);
      }
      body.light .hero::after { display: none; }

      .hero-canvas { position: absolute; inset: 0; z-index: 1; width: 100%; height: 100%; pointer-events: none; }
      body.light .hero-canvas { opacity: 0.45; }

      .hero-floor {
        position: absolute;
        left: -25%;
        right: -25%;
        bottom: -2px;
        z-index: 2;
        height: 40%;
        pointer-events: none;
        perspective: 340px;
        -webkit-mask-image: linear-gradient(to top, #000 10%, transparent 95%);
        mask-image: linear-gradient(to top, #000 10%, transparent 95%);
      }
      .hero-floor::before {
        content: "";
        position: absolute;
        inset: -100% 0 0;
        transform: rotateX(62deg);
        transform-origin: bottom;
        background-image:
          linear-gradient(rgba(0, 110, 254, 0.55) 1px, transparent 1px),
          linear-gradient(90deg, rgba(0, 110, 254, 0.55) 1px, transparent 1px);
        background-size: 64px 64px;
        animation: floorMove 3.2s linear infinite;
      }
      @keyframes floorMove { to { background-position: 0 64px; } }
      body.light .hero-floor::before {
        background-image:
          linear-gradient(rgba(0, 106, 245, 0.22) 1px, transparent 1px),
          linear-gradient(90deg, rgba(0, 106, 245, 0.22) 1px, transparent 1px);
      }

      .hud-corner {
        position: absolute;
        z-index: 30;
        width: 26px;
        height: 26px;
        border: 0 solid rgba(16, 120, 255, 0.7);
        pointer-events: none;
      }
      .hud-tl { top: 110px; left: 3%; border-top-width: 2px; border-left-width: 2px; }
      .hud-tr { top: 110px; right: 3%; border-top-width: 2px; border-right-width: 2px; }
      .hud-bl { bottom: 30px; left: 3%; border-bottom-width: 2px; border-left-width: 2px; }
      .hud-readout {
        position: absolute;
        z-index: 30;
        left: calc(3% + 38px);
        bottom: 32px;
        display: flex;
        gap: 22px;
        color: rgba(121, 169, 231, 0.65);
        font-family: var(--font-mono);
        font-size: 10px;
        letter-spacing: 1.5px;
        pointer-events: none;
      }
      .hud-readout b { color: var(--green); font-weight: 600; text-shadow: 0 0 8px rgba(45, 255, 166, 0.7); }
      body.light .hud-readout { color: #6c7aa0; }

      .hero-content {
        position: absolute;
        z-index: 20;
        left: 8%;
        top: 50%;
        width: 46%;
        max-width: 620px;
        transform: translateY(-44%);
      }
      .hero-content > * { animation: heroIn 0.9s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
      .hero-content > *:nth-child(2) { animation-delay: 0.1s; }
      .hero-content > *:nth-child(3) { animation-delay: 0.2s; }
      .hero-content > *:nth-child(4) { animation-delay: 0.3s; }
      .hero-content > *:nth-child(5) { animation-delay: 0.4s; }
      .hero-content > *:nth-child(6) { animation-delay: 0.5s; }
      @keyframes heroIn {
        from { opacity: 0; transform: translateY(24px); filter: blur(6px); }
        to { opacity: 1; transform: none; filter: none; }
      }

      .tag {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        height: 32px;
        padding: 0 15px;
        border: 1px solid rgba(16, 120, 255, 0.55);
        border-radius: 30px;
        background: rgba(0, 106, 245, 0.1);
        backdrop-filter: blur(8px);
        color: #4a98ff;
        font-family: var(--font-tech);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 2px;
      }
      .tag b { color: var(--violet); }
      body.light .tag { color: var(--blue); }
      .pulse-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--green);
        box-shadow: 0 0 10px var(--green);
        animation: dotBlink 1.6s ease-in-out infinite;
      }
      @keyframes dotBlink { 50% { opacity: 0.25; } }

      .hero-code {
        display: block;
        min-height: 18px;
        margin-top: 18px;
        color: var(--cyan);
        font-family: var(--font-mono);
        font-size: 13px;
        text-shadow: 0 0 10px rgba(0, 217, 255, 0.5);
      }
      .hero-code .prompt { color: var(--violet); }
      .caret {
        display: inline-block;
        width: 8px;
        height: 15px;
        margin-left: 3px;
        vertical-align: -2px;
        background: var(--cyan);
        animation: caretBlink 1s steps(1) infinite;
      }
      @keyframes caretBlink { 50% { opacity: 0; } }
      body.light .hero-code { color: #0955ba; text-shadow: none; }
      body.light .caret { background: #0955ba; }

      h1 {
        margin-top: 14px;
        display: flex;
        flex-direction: column;
        font-family: var(--font-display);
        font-size: clamp(86px, 7.4vw, 126px);
        font-weight: 400;
        line-height: 0.8;
        letter-spacing: 1px;
      }
      h1 .white { color: #f5f9ff; white-space: nowrap; text-shadow: 0 0 30px rgba(68, 149, 255, 0.18); }
      body.light h1 .white { color: #0b1c33; }
      h1 .future {
        position: relative;
        display: inline-block;
        width: max-content;
        margin-top: 12px;
        background: linear-gradient(100deg, #7fe9ff 0%, #0571ff 30%, #006af5 50%, #1178ff 80%, #00d9ff 100%);
        background-size: 220% 100%;
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        filter: drop-shadow(0 0 14px rgba(0, 106, 245, 0.6)) drop-shadow(0 6px 24px rgba(26, 97, 189, 0.3));
        animation: gradientShift 6s ease-in-out infinite;
      }
      @keyframes gradientShift { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
      h1 .future::before,
      h1 .future::after {
        content: attr(data-text);
        position: absolute;
        inset: 0;
        background: none;
        opacity: 0;
        pointer-events: none;
      }
      h1 .future::before { -webkit-text-fill-color: var(--cyan); animation: glitchA 5s infinite steps(1); }
      h1 .future::after { -webkit-text-fill-color: var(--pink); animation: glitchB 5s infinite steps(1); }
      @keyframes glitchA {
        0%, 88%, 100% { opacity: 0; transform: none; clip-path: inset(0); }
        89% { opacity: 0.8; transform: translate(-4px, 1px); clip-path: inset(10% 0 60% 0); }
        91% { opacity: 0.8; transform: translate(3px, -1px); clip-path: inset(55% 0 15% 0); }
        93% { opacity: 0.8; transform: translate(-2px, 0); clip-path: inset(30% 0 40% 0); }
        95% { opacity: 0; }
      }
      @keyframes glitchB {
        0%, 88%, 100% { opacity: 0; transform: none; clip-path: inset(0); }
        90% { opacity: 0.75; transform: translate(4px, -1px); clip-path: inset(65% 0 5% 0); }
        92% { opacity: 0.75; transform: translate(-3px, 1px); clip-path: inset(5% 0 70% 0); }
        94% { opacity: 0; }
      }

      .description { max-width: 520px; margin-top: 26px; color: #96b4dc; font-size: 15px; font-weight: 500; line-height: 1.65; }
      body.light .description { color: var(--muted); }
      .hero-buttons { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 28px; }

      .hero-stats { display: flex; gap: 12px; margin-top: 30px; }
      .hero-stat {
        min-width: 116px;
        padding: 12px 15px;
        border: 1px solid var(--border);
        border-radius: 14px;
        background: var(--surface);
        backdrop-filter: blur(12px);
      }
      .hero-stat strong {
        display: block;
        font-family: var(--font-tech);
        font-size: 19px;
        font-weight: 900;
        background: linear-gradient(180deg, #fff, #57a0ff);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
      }
      body.light .hero-stat strong { background: linear-gradient(180deg, #0b1c33, var(--blue)); -webkit-background-clip: text; background-clip: text; }
      .hero-stat span { display: block; margin-top: 3px; color: var(--muted); font-size: 10px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; }

      .grape-area { position: absolute; z-index: 5; top: 0; right: 0; width: 58%; height: 100%; pointer-events: none; }
      .grape-glow {
        position: absolute;
        right: 0;
        top: 50%;
        width: 720px;
        height: 720px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(0, 106, 245, 0.3), rgba(7, 115, 255, 0.12) 40%, transparent 70%);
        filter: blur(30px);
        transform: translateY(-50%);
        animation: glowPulse 4.5s ease-in-out infinite;
      }
      @keyframes glowPulse {
        0%, 100% { opacity: 0.65; transform: translateY(-50%) scale(0.96); }
        50% { opacity: 1; transform: translateY(-50%) scale(1.05); }
      }
      .grape-floating { position: absolute; inset: 0; animation: grapeFloat 5.5s ease-in-out infinite; will-change: transform; }
      @keyframes grapeFloat { 50% { transform: translateY(-12px); } }
      .grape-image {
        position: absolute;
        right: -4%;
        top: 50%;
        width: min(930px, 66vw);
        max-width: none;
        object-fit: contain;
        transform: translateY(-50%);
        filter: drop-shadow(0 0 18px rgba(33, 122, 255, 0.6)) drop-shadow(0 0 70px rgba(0, 106, 245, 0.35)) saturate(1.15);
      }
      .hud-rings,
      .grape-particles {
        position: absolute;
        right: -1%;
        top: 50%;
        width: 730px;
        height: 730px;
        transform: translateY(-50%);
      }
      .grape-particles { animation: particleOrbit 25s linear infinite; }
      @keyframes particleOrbit {
        from { transform: translateY(-50%) rotate(0deg); }
        to { transform: translateY(-50%) rotate(360deg); }
      }
      .gp {
        position: absolute;
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: #7fd8ff;
        box-shadow: 0 0 5px var(--cyan), 0 0 15px rgba(0, 106, 245, 0.9);
        animation: particlePulse 2.8s ease-in-out infinite;
      }
      .gp1 { left: 13%; top: 40%; }
      .gp2 { left: 21%; top: 25%; animation-delay: 0.4s; }
      .gp3 { left: 39%; top: 13%; animation-delay: 0.8s; }
      .gp4 { left: 61%; top: 15%; animation-delay: 1.2s; }
      .gp5 { left: 80%; top: 31%; animation-delay: 1.6s; }
      .gp6 { left: 87%; top: 56%; animation-delay: 2s; }
      .gp7 { left: 73%; top: 76%; animation-delay: 0.7s; }
      .gp8 { left: 51%; top: 87%; animation-delay: 1.5s; }
      .gp9 { left: 29%; top: 78%; animation-delay: 2.2s; }
      .gp10 { left: 12%; top: 60%; animation-delay: 1s; }
      @keyframes particlePulse {
        0%, 100% { opacity: 0.18; transform: scale(0.7); }
        50% { opacity: 1; transform: scale(1.5); }
      }
      .hud-ring { position: absolute; inset: 0; border-radius: 50%; }
      .hud-ring-1 { inset: 4%; border: 1px dashed rgba(16, 120, 255, 0.4); animation: spin 40s linear infinite; }
      .hud-ring-2 {
        inset: 12%;
        border: 2px solid transparent;
        border-top-color: rgba(0, 217, 255, 0.7);
        border-bottom-color: rgba(17, 120, 255, 0.5);
        filter: drop-shadow(0 0 6px rgba(0, 217, 255, 0.6));
        animation: spin 14s linear infinite reverse;
      }
      .hud-ring-3 {
        inset: -3%;
        background: conic-gradient(from 0deg, transparent 0 80%, rgba(0, 106, 245, 0.5) 92%, transparent);
        -webkit-mask: radial-gradient(circle, transparent 69%, #000 69.4%, #000 70%, transparent 70.4%);
        mask: radial-gradient(circle, transparent 69%, #000 69.4%, #000 70%, transparent 70.4%);
        animation: spin 6s linear infinite;
      }
      @keyframes spin { to { transform: rotate(360deg); } }

      .scroll-indicator {
        position: absolute;
        z-index: 50;
        right: 3%;
        bottom: 27px;
        width: 55px;
        display: flex;
        flex-direction: column;
        align-items: center;
      }
      .scroll-line { width: 1px; height: 34px; margin-bottom: 10px; background: linear-gradient(to bottom, transparent, var(--cyan)); }
      .mouse { position: relative; width: 18px; height: 29px; border: 1.5px solid #789ecf; border-radius: 12px; }
      .mouse-wheel {
        position: absolute;
        top: 5px;
        left: 50%;
        width: 2px;
        height: 6px;
        border-radius: 5px;
        background: var(--cyan);
        transform: translateX(-50%);
        animation: mouseScroll 1.5s infinite ease-in-out;
      }
      @keyframes mouseScroll {
        50% { transform: translate(-50%, 6px); opacity: 0.3; }
      }
      .scroll-text { margin-top: 6px; color: #8ea2cc; font-family: var(--font-mono); font-size: 9px; line-height: 1.3; text-align: center; }

      /* =====================================================
         FAIXA DE TECNOLOGIAS
         ===================================================== */
      .tech-ticker {
        position: relative;
        z-index: 5;
        overflow: hidden;
        padding: 17px 0;
        background: linear-gradient(90deg, #094390, #006af5 50%, #106ce4);
        box-shadow: 0 0 50px rgba(0, 106, 245, 0.45);
      }
      .ticker-track { display: flex; width: max-content; animation: tickerMove 32s linear infinite; }
      .tech-ticker:hover .ticker-track { animation-play-state: paused; }
      .ticker-track span {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        padding: 0 26px;
        color: #fff;
        font-family: var(--font-tech);
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 3px;
        white-space: nowrap;
      }
      .ticker-track span i { color: #9ff0ff; font-size: 15px; text-shadow: 0 0 10px rgba(160, 240, 255, 0.9); }
      @keyframes tickerMove { to { transform: translateX(-50%); } }

      /* =====================================================
         AQUAFLOW — DESTAQUE
         ===================================================== */
      .aqua {
        position: relative;
        overflow: hidden;
        padding: 130px 0 190px;
        color: #eef5ff;
        background:
          radial-gradient(ellipse at 75% 28%, rgba(0, 106, 245, 0.4), transparent 45%),
          radial-gradient(ellipse at 8% 75%, rgba(0, 217, 255, 0.16), transparent 40%),
          radial-gradient(ellipse at 50% 100%, rgba(0, 106, 245, 0.25), transparent 50%),
          linear-gradient(180deg, #021226 0%, #032045 55%, #062a58 100%);
      }
      .aqua::before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background-image:
          linear-gradient(rgba(16, 120, 255, 0.06) 1px, transparent 1px),
          linear-gradient(90deg, rgba(16, 120, 255, 0.06) 1px, transparent 1px);
        background-size: 56px 56px;
        -webkit-mask-image: radial-gradient(ellipse at 60% 40%, #000 15%, transparent 70%);
        mask-image: radial-gradient(ellipse at 60% 40%, #000 15%, transparent 70%);
      }
      .aqua .grid-reveal {
        background-image:
          linear-gradient(rgba(80, 200, 255, 0.45) 1px, transparent 1px),
          linear-gradient(90deg, rgba(80, 200, 255, 0.45) 1px, transparent 1px);
      }
      .bubbles { position: absolute; inset: 0; z-index: 1; pointer-events: none; overflow: hidden; }
      .bubbles span {
        position: absolute;
        bottom: -30px;
        border-radius: 50%;
        border: 1px solid rgba(140, 220, 255, 0.5);
        background: radial-gradient(circle at 30% 30%, rgba(200, 245, 255, 0.5), rgba(0, 106, 245, 0.08) 60%);
        animation: bubbleUp linear infinite;
      }
      @keyframes bubbleUp {
        0% { transform: translateY(0) translateX(0); opacity: 0; }
        10% { opacity: 0.9; }
        100% { transform: translateY(-1100px) translateX(40px); opacity: 0; }
      }

      .aqua-hero { display: grid; grid-template-columns: 1fr 1.05fr; align-items: center; gap: 60px; }
      .badge-blue {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 9px 15px;
        border: 1px solid rgba(33, 129, 255, 0.5);
        border-radius: 30px;
        background: rgba(0, 106, 245, 0.16);
        box-shadow: 0 0 24px rgba(0, 106, 245, 0.25);
        color: #a9e4ff;
        font-family: var(--font-tech);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 2.2px;
      }
      .badge-blue .pulse-dot { background: var(--cyan); box-shadow: 0 0 10px var(--cyan); }
      .aqua-title {
        display: flex;
        flex-wrap: wrap;
        margin: 22px 0 10px;
        font-family: var(--font-display);
        font-size: clamp(96px, 11vw, 176px);
        font-weight: 400;
        line-height: 0.8;
        letter-spacing: 2px;
      }
      .aqua-title .aqua-word { color: #fff; text-shadow: 0 0 40px rgba(68, 149, 255, 0.35); }
      .aqua-title .flow-word {
        background: linear-gradient(180deg, #a6f1ff 0%, #0571ff 40%, #006af5 75%, #0953b4 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        filter: drop-shadow(0 0 22px rgba(0, 106, 245, 0.7));
      }
      .aqua-sub { color: #7fdcff; font-family: var(--font-tech); font-size: 12px; font-weight: 700; letter-spacing: 3px; }
      .aqua-desc { max-width: 520px; margin-top: 18px; color: #89aee0; font-size: 16px; line-height: 1.8; }
      .aqua-checks { display: grid; gap: 12px; margin: 26px 0 32px; list-style: none; }
      .aqua-checks li { display: flex; align-items: center; gap: 12px; color: #e6f1ff; font-size: 14px; font-weight: 700; }
      .aqua-checks i {
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        display: grid;
        place-items: center;
        border: 1px solid rgba(16, 120, 255, 0.5);
        border-radius: 10px;
        background: rgba(0, 106, 245, 0.18);
        box-shadow: 0 0 16px rgba(0, 106, 245, 0.35);
        color: #6fe0ff;
        font-size: 15px;
      }
      .aqua-buttons { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
      .text-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-left: 6px;
        color: #7fdcff;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
      }
      .text-link:hover { color: #fff; }

      /* painel */
      .aqua-visual { position: relative; display: grid; place-items: center; min-height: 600px; }
      .aqua-orbit {
        position: absolute;
        left: 50%;
        top: 50%;
        border-radius: 50%;
        transform: translate(-50%, -50%);
        pointer-events: none;
      }
      .aqua-orbit.o1 { width: 620px; height: 620px; border: 1px dashed rgba(33, 129, 255, 0.3); animation: spinCenter 50s linear infinite; }
      .aqua-orbit.o2 {
        width: 520px;
        height: 520px;
        border: 2px solid transparent;
        border-left-color: rgba(0, 217, 255, 0.6);
        border-right-color: rgba(0, 106, 245, 0.5);
        animation: spinCenter 18s linear infinite reverse;
      }
      @keyframes spinCenter { to { transform: translate(-50%, -50%) rotate(360deg); } }
      .aqua-drop {
        position: absolute;
        z-index: 0;
        right: -8%;
        top: -10%;
        width: min(400px, 75%);
        filter: drop-shadow(0 0 40px rgba(0, 106, 245, 0.8));
        animation: dropFloat 6s ease-in-out infinite;
        pointer-events: none;
      }
      @keyframes dropFloat { 50% { transform: translateY(-16px) rotate(3deg); } }

      .aqua-panel {
        position: relative;
        z-index: 2;
        width: min(520px, 100%);
        padding: 22px;
        border-radius: 24px;
        background: linear-gradient(160deg, rgba(18, 57, 108, 0.82), rgba(4, 20, 40, 0.92));
        border: 1px solid rgba(33, 129, 255, 0.35);
        box-shadow: 0 30px 80px rgba(0, 17, 40, 0.65), 0 0 70px rgba(0, 106, 245, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(18px);
        transform: perspective(1200px) rotateY(-7deg) rotateX(3deg);
        transition: transform 0.25s ease;
      }
      .panel-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
      .panel-title { display: flex; align-items: center; gap: 10px; color: #dbebff; font-family: var(--font-tech); font-size: 11px; font-weight: 700; letter-spacing: 1.5px; }
      .panel-title i { color: var(--cyan); font-size: 16px; filter: drop-shadow(0 0 6px var(--cyan)); }
      .live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border: 1px solid rgba(45, 255, 166, 0.35);
        border-radius: 20px;
        background: rgba(45, 255, 166, 0.08);
        color: var(--green);
        font-family: var(--font-mono);
        font-size: 10px;
        font-weight: 600;
      }
      .live .pulse-dot { width: 6px; height: 6px; }
      .panel-main { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
      .panel-main small { color: #6a93c9; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
      .panel-big {
        display: block;
        margin-top: 4px;
        color: #fff;
        font-family: var(--font-tech);
        font-size: 46px;
        font-weight: 900;
        line-height: 1;
        text-shadow: 0 0 24px rgba(16, 120, 255, 0.6);
      }
      .panel-big em { color: #7fdcff; font-size: 18px; font-style: normal; margin-left: 4px; }
      .delta {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 10px;
        border-radius: 9px;
        background: rgba(45, 255, 166, 0.1);
        color: var(--green);
        font-family: var(--font-mono);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
      }
      .chart { width: 100%; height: auto; margin: 16px 0 6px; overflow: visible; }
      .chart-line { stroke-dasharray: 1000; stroke-dashoffset: 0; }
      .reveal .chart-line { stroke-dashoffset: 1000; }
      .reveal.visible .chart-line { stroke-dashoffset: 0; transition: stroke-dashoffset 2.4s ease 0.4s; }
      .chart-dot { animation: dotPing 1.8s ease-out infinite; transform-origin: center; transform-box: fill-box; }
      @keyframes dotPing { 0% { transform: scale(1); opacity: 0.9; } 100% { transform: scale(3.2); opacity: 0; } }
      .chart-labels { display: flex; justify-content: space-between; color: #6f86b5; font-family: var(--font-mono); font-size: 9px; }
      .panel-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
      .mini {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px;
        border: 1px solid rgba(33, 129, 255, 0.2);
        border-radius: 14px;
        background: rgba(2, 16, 34, 0.55);
      }
      .mini small { display: block; color: #6a93c9; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; }
      .mini strong { display: block; margin-top: 2px; color: #fff; font-family: var(--font-tech); font-size: 17px; }
      .gauge { width: 54px; height: 54px; flex: 0 0 54px; transform: rotate(-90deg); }
      .gauge-fill { stroke-dasharray: 213.6; stroke-dashoffset: 51.3; }
      .reveal .gauge-fill { stroke-dashoffset: 213.6; }
      .reveal.visible .gauge-fill { stroke-dashoffset: 51.3; transition: stroke-dashoffset 2s ease 0.6s; }
      .mini-bar { width: 100%; height: 6px; margin-top: 8px; border-radius: 6px; background: rgba(33, 129, 255, 0.18); overflow: hidden; }
      .mini-bar span { display: block; width: 68%; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--cyan), var(--blue)); box-shadow: 0 0 10px var(--cyan); }
      .mini-eco { flex-direction: column; align-items: stretch; gap: 0; }
      .panel-alert {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid rgba(255, 170, 60, 0.4);
        border-radius: 14px;
        background: linear-gradient(90deg, rgba(255, 140, 40, 0.14), rgba(255, 140, 40, 0.03));
      }
      .panel-alert > i {
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        display: grid;
        place-items: center;
        border-radius: 10px;
        background: rgba(255, 160, 50, 0.18);
        color: #ffb44d;
        font-size: 17px;
        animation: alertBlink 1.4s ease-in-out infinite;
      }
      @keyframes alertBlink { 50% { box-shadow: 0 0 18px rgba(255, 170, 60, 0.7); } }
      .panel-alert strong { display: block; color: #ffd9a6; font-size: 12px; }
      .panel-alert small { display: block; margin-top: 2px; color: #c7a98a; font-size: 10px; }
      .panel-alert span.alert-btn {
        margin-left: auto;
        padding: 6px 11px;
        border-radius: 8px;
        background: rgba(255, 170, 60, 0.18);
        color: #ffcf8a;
        font-size: 10px;
        font-weight: 900;
      }
      .panel-caption {
        position: absolute;
        bottom: -34px;
        left: 50%;
        transform: translateX(-50%);
        color: #6f86b5;
        font-family: var(--font-mono);
        font-size: 10px;
        letter-spacing: 1px;
        white-space: nowrap;
      }
      .float-chip {
        position: absolute;
        z-index: 3;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        border: 1px solid rgba(50, 139, 255, 0.4);
        border-radius: 14px;
        background: rgba(6, 28, 56, 0.85);
        backdrop-filter: blur(14px);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35), 0 0 26px rgba(0, 106, 245, 0.25);
        color: #eaf3ff;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
        animation: chipFloat 5s ease-in-out infinite;
      }
      .float-chip i {
        width: 30px;
        height: 30px;
        display: grid;
        place-items: center;
        border-radius: 9px;
        background: rgba(0, 106, 245, 0.2);
        color: var(--cyan);
        font-size: 15px;
      }
      .float-chip small { display: block; color: #6a93c9; font-size: 9px; font-weight: 700; }
      .chip-1 { left: -6%; top: 2%; }
      .chip-2 { right: -4%; bottom: 0; animation-delay: 1.4s; }
      .chip-2 i { background: rgba(45, 255, 166, 0.15); color: var(--green); }
      @keyframes chipFloat { 50% { transform: translateY(-10px); } }

      /* recursos */
      .aqua-features { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-top: 110px; }
      .feature {
        padding: 28px 24px;
        border: 1px solid rgba(33, 129, 255, 0.2);
        border-radius: 20px;
        background: linear-gradient(160deg, rgba(16, 52, 98, 0.55), rgba(4, 20, 40, 0.7));
        backdrop-filter: blur(12px);
        transition: transform 0.3s ease;
      }
      .feature:hover { transform: translateY(-6px); }
      .feature-icon {
        width: 54px;
        height: 54px;
        display: grid;
        place-items: center;
        margin-bottom: 20px;
        border-radius: 16px;
        background: linear-gradient(145deg, #006af5, #0953b4);
        box-shadow: 0 10px 26px rgba(0, 106, 245, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        color: #fff;
        font-size: 24px;
      }
      .feature:nth-child(2) .feature-icon { background: linear-gradient(145deg, #00c6ff, #0955ba); box-shadow: 0 10px 26px rgba(0, 190, 255, 0.45); }
      .feature:nth-child(3) .feature-icon { background: linear-gradient(145deg, #2b80ff, #245eb4); box-shadow: 0 10px 26px rgba(33, 122, 255, 0.45); }
      .feature:nth-child(4) .feature-icon { background: linear-gradient(145deg, #1178ff, #1b5db4); box-shadow: 0 10px 26px rgba(17, 120, 255, 0.45); }
      .feature h3 { margin-bottom: 10px; color: #fff; font-family: var(--font-tech); font-size: 14px; font-weight: 700; letter-spacing: 0.8px; }
      .feature p { color: #7fa5d5; font-size: 13.5px; line-height: 1.7; }

      /* etapas */
      .aqua-steps { position: relative; display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-top: 80px; }
      .aqua-steps::before {
        content: "";
        position: absolute;
        top: 30px;
        left: 12.5%;
        right: 12.5%;
        height: 2px;
        background: linear-gradient(90deg, var(--cyan), var(--blue), var(--purple), var(--cyan));
        background-size: 200% 100%;
        box-shadow: 0 0 14px rgba(0, 106, 245, 0.8);
        animation: gradientShift 4s linear infinite;
      }
      .step { position: relative; text-align: center; }
      .step-num {
        position: relative;
        z-index: 1;
        width: 60px;
        height: 60px;
        display: grid;
        place-items: center;
        margin: 0 auto 18px;
        border: 2px solid rgba(33, 129, 255, 0.7);
        border-radius: 50%;
        background: #06254e;
        box-shadow: 0 0 0 6px rgba(0, 106, 245, 0.12), 0 0 26px rgba(0, 106, 245, 0.55);
        color: #8fe4ff;
        font-size: 22px;
      }
      .step h4 { color: #fff; font-family: var(--font-tech); font-size: 12px; letter-spacing: 1px; }
      .step p { max-width: 230px; margin: 8px auto 0; color: #789ecf; font-size: 13px; line-height: 1.6; }

      .aqua-waves { position: absolute; left: 0; right: 0; bottom: -1px; z-index: 2; height: 120px; overflow: hidden; pointer-events: none; }
      .aqua-waves svg { position: absolute; bottom: 0; left: 0; width: 200%; height: 100%; }
      .wave-back { fill: rgba(0, 106, 245, 0.35); animation: waveMove 14s linear infinite; }
      .wave-front { color: var(--bg); fill: currentColor; animation: waveMove 9s linear infinite reverse; }
      @keyframes waveMove { from { transform: translateX(0); } to { transform: translateX(-50%); } }

      /* =====================================================
         OUTROS PROJETOS
         ===================================================== */
      .projects {
        position: relative;
        overflow: hidden;
        padding: 100px 0 110px;
        background:
          radial-gradient(ellipse at 50% 0%, rgba(0, 106, 245, 0.12), transparent 50%),
          var(--bg);
      }
      .projects-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
      .projects-grid.aqua-recursos { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
      .project-card {
        --c: #006af5;
        display: flex;
        min-height: 300px;
        flex-direction: column;
        align-items: flex-start;
        padding: 34px;
        border: 1px solid color-mix(in srgb, var(--c) 35%, transparent);
        border-radius: 24px;
        background:
          radial-gradient(ellipse at 100% 0%, color-mix(in srgb, var(--c) 22%, transparent), transparent 55%),
          var(--surface);
        backdrop-filter: blur(12px);
        color: var(--text);
        text-decoration: none;
        transition: transform 0.2s ease, box-shadow 0.3s ease;
      }
      .project-card:hover { box-shadow: 0 24px 60px color-mix(in srgb, var(--c) 22%, transparent); }
      .project-card.r-cidade { --c: #38bdf8; }
      .project-card.r-valvula { --c: #22d3ee; }
      .project-card.r-nex { --c: #60a5fa; }
      .project-card.spot::before { background: radial-gradient(420px circle at var(--mx) var(--my), color-mix(in srgb, var(--c) 22%, transparent), transparent 55%); }
      .project-card.spot::after { background: radial-gradient(260px circle at var(--mx) var(--my), var(--c), transparent 65%); }
      .project-icon {
        width: 58px;
        height: 58px;
        display: grid;
        place-items: center;
        margin-bottom: 24px;
        border: 1px solid color-mix(in srgb, var(--c) 50%, transparent);
        border-radius: 17px;
        background: color-mix(in srgb, var(--c) 14%, transparent);
        box-shadow: 0 0 26px color-mix(in srgb, var(--c) 35%, transparent);
        color: var(--c);
        font-size: 26px;
      }
      .project-label { margin-bottom: 9px; color: var(--c); font-family: var(--font-tech); font-size: 9px; font-weight: 700; letter-spacing: 2.5px; text-transform: uppercase; }
      .project-card h3 { margin-bottom: 12px; font-family: var(--font-display); font-size: 46px; font-weight: 400; letter-spacing: 1px; }
      .project-card p { max-width: 470px; margin-bottom: 26px; color: var(--muted); font-size: 14px; line-height: 1.75; }
      .project-link { display: inline-flex; align-items: center; gap: 9px; margin-top: auto; color: var(--c); font-size: 12px; font-weight: 900; }
      .project-link i { transition: transform 0.25s ease; }
      .project-card:hover .project-link i { transform: translate(3px, -3px); }
      .projects-more { margin-top: 34px; text-align: center; }

      /* =====================================================
         AVALIAÇÕES
         ===================================================== */
      .feedback {
        position: relative;
        overflow: hidden;
        padding: 110px 0;
        background:
          radial-gradient(ellipse at 0% 30%, rgba(0, 106, 245, 0.18), transparent 40%),
          radial-gradient(ellipse at 100% 90%, rgba(17, 120, 255, 0.14), transparent 40%),
          var(--bg-2);
      }
      .comment-edited { margin-left: 6px; padding: 2px 8px; border-radius: 999px; background: rgba(41, 129, 245, 0.16); border: 1px solid rgba(41, 129, 245, 0.4); color: #b4d4fe; font-size: 11px; font-weight: 800; white-space: nowrap; }
      .comment-edited i { font-size: 9px; }
      .comment-card.is-mine { border-color: rgba(41, 129, 245, 0.45); }
      .comment-editor { display: grid; gap: 10px; margin-top: 10px; }
      .comment-edit-stars { display: flex; gap: 6px; }
      .comment-edit-stars i { color: rgba(125, 155, 193, 0.55); font-size: 22px; cursor: pointer; transition: transform 0.15s; }
      .comment-edit-stars i:hover { transform: scale(1.15); }
      .comment-edit-stars i.bi-star-fill { color: var(--gold); filter: drop-shadow(0 0 6px rgba(255, 207, 63, 0.7)); }
      .comment-edit-text { width: 100%; min-height: 96px; padding: 12px 14px; border-radius: 12px; border: 1px solid rgba(41, 129, 245, 0.45); background: rgba(3, 8, 15, 0.7); color: inherit; font: inherit; resize: vertical; }
      .comment-edit-text:focus { outline: none; box-shadow: 0 0 0 3px rgba(41, 129, 245, 0.25); }
      .comment-save, .comment-cancel { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; border: 1px solid rgba(41, 129, 245, 0.45); background: rgba(41, 129, 245, 0.18); color: #e8f2ff; font-weight: 800; cursor: pointer; }
      .comment-save { background: linear-gradient(120deg, #1571e8, #2981f5); border-color: transparent; }
      .feedback-layout { display: grid; grid-template-columns: 0.9fr 1.1fr; align-items: start; gap: 26px; }
      .card {
        border: 1px solid var(--border);
        border-radius: 22px;
        background: var(--surface);
        backdrop-filter: blur(16px);
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
      }
      body.light .card { box-shadow: 0 20px 50px rgba(26, 74, 138, 0.1); }
      .fb-form { padding: 30px; }
      /* comentário anônimo */
      .fb-anon { display: flex; align-items: center; gap: 12px; margin: 14px 0 16px; padding: 12px 14px; border-radius: 14px; cursor: pointer;
        border: 1px dashed rgba(168, 85, 247, 0.45); background: rgba(168, 85, 247, 0.06); transition: background 0.25s, border-color 0.25s; }
      .fb-anon:hover { background: rgba(168, 85, 247, 0.12); }
      .fb-anon input { position: absolute; opacity: 0; pointer-events: none; }
      .fb-anon-sw { position: relative; flex: none; width: 44px; height: 24px; border-radius: 99px; background: rgba(255, 255, 255, 0.14); transition: background 0.25s; }
      .fb-anon-sw::after { content: ""; position: absolute; left: 3px; top: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform 0.25s cubic-bezier(0.2, 0.8, 0.2, 1); }
      .fb-anon input:checked + .fb-anon-sw { background: linear-gradient(120deg, #7c3aed, #d946ef); }
      .fb-anon input:checked + .fb-anon-sw::after { transform: translateX(20px); }
      .fb-anon input:focus-visible + .fb-anon-sw { outline: 2px solid #22d3ee; outline-offset: 2px; }
      .fb-anon-txt strong { display: block; font-size: 13.5px; }
      .fb-anon-txt small { color: var(--muted); font-size: 12px; }
      .fb-form.anon-on { border-color: rgba(168, 85, 247, 0.55) !important; }
      .fb-form.anon-on .fb-anon { border-style: solid; border-color: rgba(217, 70, 239, 0.7); background: rgba(168, 85, 247, 0.16); }
      .fb-form .feedback-fields { transition: opacity 0.3s, max-height 0.35s; max-height: 300px; overflow: hidden; }
      .fb-form.anon-on .feedback-fields { opacity: 0; max-height: 0; pointer-events: none; }
      .fb-form.anon-on #fbNote { display: none; }
      .comment-avatar.anon { background: linear-gradient(135deg, #312e81, #6d28d9) !important; color: #e9d5ff; font-size: 18px; }
      .comment-anon-tag { display: inline-block; margin-left: 6px; padding: 2px 8px; border-radius: 99px; font-size: 10px; font-weight: 800; letter-spacing: 0.5px;
        color: #e9d5ff; background: rgba(168, 85, 247, 0.22); border: 1px solid rgba(168, 85, 247, 0.4); vertical-align: middle; }
      .fb-form-head { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
      .fb-form-head > i {
        width: 48px;
        height: 48px;
        display: grid;
        place-items: center;
        border-radius: 14px;
        background: var(--grad-btn);
        box-shadow: 0 10px 26px rgba(0, 106, 245, 0.45);
        color: #fff;
        font-size: 21px;
      }
      .fb-form-head h3,
      .comments-head h3 { font-family: var(--font-tech); font-size: 15px; font-weight: 700; letter-spacing: 1px; }
      .fb-form-head p { margin-top: 4px; color: var(--muted); font-size: 13px; }
      .feedback-fields { display: grid; gap: 12px; }
      .field { position: relative; }
      .field > i {
        position: absolute;
        left: 16px;
        top: 50%;
        z-index: 1;
        color: #2e89ff;
        font-size: 15px;
        transform: translateY(-50%);
        pointer-events: none;
      }
      .feedback-input,
      .feedback-textarea {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: 12px;
        outline: none;
        background: var(--input-bg);
        color: var(--text);
        font-family: "Nunito", sans-serif;
        font-size: 13px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
      }
      .feedback-input { height: 50px; padding: 0 16px 0 44px; }
      .feedback-textarea { min-height: 130px; padding: 14px 16px; resize: vertical; }
      .feedback-input::placeholder,
      .feedback-textarea::placeholder { color: #6f80a8; }
      .feedback-input:focus,
      .feedback-textarea:focus { border-color: var(--blue-2); box-shadow: 0 0 0 4px rgba(0, 106, 245, 0.15), 0 0 26px rgba(0, 106, 245, 0.25); }
      .rating-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 20px 0 14px; }
      .rating-row > span { color: var(--muted); font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; }
      .feedback-stars { display: flex; gap: 6px; }
      .feedback-stars i { color: rgba(95, 139, 197, 0.5); font-size: 26px; cursor: pointer; transition: transform 0.15s ease, color 0.15s ease, filter 0.15s ease; }
      .feedback-stars i:hover { transform: scale(1.18); }
      .feedback-stars i.bi-star-fill { color: var(--gold); filter: drop-shadow(0 0 8px rgba(255, 207, 63, 0.75)); }
      .feedback-stars i:focus-visible { outline: 2px solid var(--cyan); outline-offset: 3px; border-radius: 4px; }
      .rating-label {
        display: block;
        min-height: 16px;
        margin: -6px 0 14px;
        color: var(--cyan);
        font-family: var(--font-mono);
        font-size: 11px;
        text-align: right;
      }
      body.light .rating-label { color: var(--blue); }
      .char-count { display: block; margin-top: 6px; color: #6f80a8; font-family: var(--font-mono); font-size: 10px; text-align: right; }
      .feedback-submit {
        position: relative;
        overflow: hidden;
        width: 100%;
        height: 52px;
        margin-top: 16px;
        border: none;
        border-radius: 12px;
        background: var(--grad-btn);
        box-shadow: 0 0 0 1px rgba(85, 158, 255, 0.35), 0 14px 34px rgba(0, 106, 245, 0.45);
        color: #fff;
        font-family: var(--font-tech);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
      }
      .feedback-submit:hover { transform: translateY(-2px); box-shadow: 0 0 0 1px rgba(110, 173, 255, 0.7), 0 0 44px rgba(0, 106, 245, 0.6); }
      .feedback-submit:disabled { opacity: 0.6; cursor: wait; }
      .fb-note { display: flex; align-items: center; gap: 7px; margin-top: 14px; color: var(--muted); font-size: 11px; }
      .fb-note i { color: #2e89ff; }

      .fb-summary { display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 30px; padding: 26px 30px; }
      .avg-box { text-align: center; }
      .avg-number {
        display: block;
        font-family: var(--font-tech);
        font-size: 56px;
        font-weight: 900;
        line-height: 1;
        background: var(--grad);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        filter: drop-shadow(0 0 16px rgba(0, 106, 245, 0.45));
      }
      .avg-stars { display: flex; justify-content: center; gap: 3px; margin: 8px 0 6px; }
      .avg-stars i { color: var(--gold); font-size: 14px; filter: drop-shadow(0 0 4px rgba(255, 207, 63, 0.6)); }
      .comments-count { color: var(--muted); font-family: var(--font-mono); font-size: 11px; }
      .rating-bars { display: grid; gap: 8px; }
      .bar-row { display: grid; grid-template-columns: 30px 1fr 26px; align-items: center; gap: 10px; color: var(--muted); font-family: var(--font-mono); font-size: 11px; }
      .bar-row i { color: var(--gold); font-size: 10px; }
      .bar { height: 8px; overflow: hidden; border-radius: 8px; background: rgba(33, 129, 255, 0.15); }
      .bar span { display: block; width: 0; height: 100%; border-radius: inherit; background: var(--grad); box-shadow: 0 0 10px rgba(0, 180, 255, 0.6); transition: width 1s cubic-bezier(0.2, 0.7, 0.2, 1); }

      .comments-head { display: flex; align-items: center; justify-content: space-between; margin: 26px 4px 14px; }
      .comments-head span { color: var(--cyan); font-family: var(--font-mono); font-size: 11px; }
      body.light .comments-head span { color: var(--blue); }
      .comments-list { display: flex; flex-direction: column; gap: 12px; max-height: 470px; padding-right: 6px; overflow-y: auto; }
      .comments-list::-webkit-scrollbar { width: 4px; }
      .comments-list::-webkit-scrollbar-thumb { background: var(--blue); border-radius: 10px; }
      .comment-card { padding: 18px 20px; border: 1px solid var(--border); border-radius: 18px; background: var(--surface); backdrop-filter: blur(12px); }
      .comment-top { display: flex; align-items: center; gap: 12px; }
      .comment-avatar {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--grad);
        box-shadow: 0 0 16px rgba(0, 106, 245, 0.45);
        color: #fff;
        font-family: var(--font-tech);
        font-size: 15px;
        font-weight: 900;
      }
      .comment-meta { flex: 1; min-width: 0; }
      .comment-name { display: block; overflow: hidden; color: var(--text); font-size: 14px; font-weight: 900; text-overflow: ellipsis; white-space: nowrap; }
      .comment-date { display: block; margin-top: 2px; color: #6f80a8; font-family: var(--font-mono); font-size: 10px; }
      .comment-stars { display: flex; gap: 3px; }
      .comment-stars i { color: var(--gold); font-size: 12px; filter: drop-shadow(0 0 4px rgba(255, 207, 63, 0.5)); }
      .comment-stars .bi-star { color: rgba(95, 139, 197, 0.45); filter: none; }
      .comment-text { margin-top: 12px; color: var(--muted); font-size: 13.5px; line-height: 1.65; word-break: break-word; }
      .comment-actions { display: flex; gap: 9px; margin-top: 14px; }
      .comment-actions button {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 12px;
        border: 1px solid rgba(16, 120, 255, 0.35);
        border-radius: 9px;
        background: rgba(0, 106, 245, 0.1);
        color: #65a8ff;
        font: 800 10px "Nunito", sans-serif;
        cursor: pointer;
        transition: 0.2s ease;
      }
      .comment-actions button:hover { background: rgba(0, 106, 245, 0.24); }
      .comment-actions button:disabled { opacity: 0.55; cursor: wait; }
      .comment-actions .comment-delete { color: #ff9baf; border-color: rgba(255, 90, 125, 0.3); background: rgba(255, 90, 125, 0.06); }
      body.light .comment-actions button { color: var(--blue); }
      body.light .comment-actions .comment-delete { color: #c32950; }
      .comment-empty {
        padding: 40px 20px;
        border: 1px dashed var(--border-strong);
        border-radius: 18px;
        color: var(--muted);
        font-size: 13px;
        text-align: center;
      }
      .comment-empty i { display: block; margin-bottom: 10px; color: var(--blue-2); font-size: 28px; }

      /* =====================================================
         CHAMADA FINAL
         ===================================================== */
      .cta { padding: 0 0 110px; background: var(--bg-2); }
      .cta-card {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 30px;
        padding: 56px 60px;
        border-radius: 30px;
        border: 1px solid rgba(50, 139, 255, 0.4);
        background:
          radial-gradient(circle at 0% 0%, rgba(0, 217, 255, 0.35), transparent 40%),
          radial-gradient(circle at 100% 100%, rgba(17, 120, 255, 0.45), transparent 45%),
          linear-gradient(120deg, #094390, #006af5 55%, #255eb4);
        box-shadow: 0 30px 80px rgba(0, 106, 245, 0.35);
        color: #fff;
      }
      .cta-card.spot::before { background: radial-gradient(420px circle at var(--mx) var(--my), rgba(255, 255, 255, 0.2), transparent 55%); }
      .cta-card.spot::after { background: radial-gradient(260px circle at var(--mx) var(--my), #fff, transparent 65%); }
      .cta-card h2 { font-family: var(--font-display); font-size: clamp(40px, 5vw, 66px); font-weight: 400; line-height: 0.95; letter-spacing: 1px; }
      .cta-card p { max-width: 480px; margin-top: 12px; color: #d6e8ff; font-size: 15px; line-height: 1.7; }
      .cta-actions { display: flex; flex-wrap: wrap; gap: 12px; }
      .btn-white { color: #094390; background: #fff; box-shadow: 0 14px 34px rgba(1, 26, 59, 0.35); }
      .btn-white:hover { box-shadow: 0 0 40px rgba(255, 255, 255, 0.55); }
      .btn-outline-white { color: #fff; border-color: rgba(255, 255, 255, 0.55); background: rgba(255, 255, 255, 0.08); }
      .btn-outline-white:hover { border-color: #fff; background: rgba(255, 255, 255, 0.16); }

      /* =====================================================
         FOOTER
         ===================================================== */
      .footer { position: relative; padding: 60px 4% 22px; background: #02070e; }
      .footer::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--cyan), var(--blue), var(--purple), transparent);
        background-size: 200% 100%;
        box-shadow: 0 0 18px rgba(0, 106, 245, 0.8);
        animation: gradientShift 6s ease-in-out infinite;
      }
      body.light .footer { background: #0c2e5a; }
      .footer-content {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr 1.2fr;
        gap: 70px;
        max-width: 1800px;
        margin: auto;
        padding: 0 2% 45px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07);
      }
      .footer-brand { max-width: 390px; }
      .footer-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 22px;
        color: #fff;
        font-family: var(--font-display);
        font-size: 31px;
        letter-spacing: 1px;
      }
      .footer-logo img { width: 34px; height: 38px; object-fit: contain; filter: drop-shadow(0 0 8px rgba(42, 127, 255, 0.7)); }
      .footer-logo span { margin-left: 2px; color: var(--cyan); font-family: "Nunito", sans-serif; font-size: 13px; font-weight: 900; letter-spacing: 3px; }
      .footer-description { max-width: 390px; color: #9fb0d6; font-size: 14px; line-height: 1.7; }
      .footer-title { margin-bottom: 25px; color: #fff; font-family: var(--font-display); font-size: 23px; letter-spacing: 0.7px; }
      .footer-links { display: flex; flex-direction: column; gap: 14px; }
      .footer-links a { width: max-content; color: #9fb0d6; font-size: 14px; font-weight: 500; text-decoration: none; transition: 0.2s ease; }
      .footer-links a:hover { color: var(--cyan); transform: translateX(3px); text-shadow: 0 0 10px rgba(0, 217, 255, 0.6); }
      .footer-socials { display: flex; align-items: center; gap: 14px; margin-bottom: 35px; }
      .footer-social {
        width: 54px;
        height: 54px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(16, 120, 255, 0.25);
        border-radius: 50%;
        background: rgba(10, 28, 52, 0.8);
        color: #fff;
        font-size: 22px;
        text-decoration: none;
        transition: 0.25s ease;
      }
      .footer-social:hover { border-color: var(--cyan); background: var(--blue); transform: translateY(-3px); box-shadow: 0 0 24px rgba(0, 106, 245, 0.6); }
      .payment-icons { display: flex; flex-wrap: wrap; gap: 10px; max-width: 380px; }
      .payment-icons span {
        width: 82px;
        height: 54px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #fff;
        color: #13171d;
        font-size: 10px;
        font-weight: 900;
        transition: 0.2s ease;
      }
      .payment-icons span:hover { transform: translateY(-2px); }
      .payment-icons .master { color: #e32929; }
      .payment-icons .visa { color: #1b4174; font-size: 17px; }
      .payment-icons .amex { color: #1c5bac; font-size: 9px; }
      .payment-icons .elo { color: #111; }
      .payment-icons .hiper { color: #c92727; }
      .payment-icons .discover { color: #333; }
      .payment-icons .pix { color: #53b99e; font-size: 15px; }
      .footer-bottom { display: flex; justify-content: center; max-width: 1800px; margin: 0 auto; padding: 25px 2% 0; }
      .copyright { color: #7d8db3; font-family: var(--font-mono); font-size: 11px; text-align: center; }

      /* =====================================================
         PESQUISA
         ===================================================== */
      .search-overlay {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 120px 20px 40px;
        background: rgba(2, 9, 18, 0.88);
        backdrop-filter: blur(18px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: 0.25s ease;
      }
      .search-overlay.active { opacity: 1; visibility: visible; pointer-events: auto; }
      .search-box {
        width: min(720px, 100%);
        height: 60px;
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 0 16px;
        border: 1px solid rgba(16, 120, 255, 0.6);
        border-radius: 16px;
        background: rgba(6, 21, 40, 0.92);
        box-shadow: 0 0 0 4px rgba(0, 106, 245, 0.1), 0 0 50px rgba(0, 106, 245, 0.35);
      }
      .search-box > i { color: var(--cyan); font-size: 20px; }
      .search-box input { flex: 1; border: 0; outline: 0; background: transparent; color: #fff; font: 600 14px var(--font-mono); }
      .search-box input::placeholder { color: #6f80a8; }
      .search-box button {
        width: 38px;
        height: 38px;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: #9fb0d6;
        font-size: 17px;
        cursor: pointer;
      }
      .search-box button:hover { color: #fff; background: rgba(255, 255, 255, 0.06); }
      .search-results { display: flex; flex-direction: column; gap: 9px; width: min(720px, 100%); max-height: 65vh; margin-top: 14px; overflow: auto; }
      .search-result {
        display: flex;
        flex-direction: column;
        gap: 5px;
        padding: 16px 18px;
        border: 1px solid rgba(16, 120, 255, 0.25);
        border-radius: 14px;
        background: rgba(6, 21, 40, 0.94);
        color: #fff;
        text-decoration: none;
        transition: 0.2s ease;
      }
      .search-result:hover { border-color: var(--cyan); transform: translateY(-2px); box-shadow: 0 0 24px rgba(0, 106, 245, 0.3); }
      .search-result strong { color: #7fd8ff; font-size: 14px; }
      .search-result span { color: #9fb0d6; font-size: 12px; line-height: 1.4; }
      .search-empty {
        padding: 20px;
        border: 1px solid rgba(16, 120, 255, 0.2);
        border-radius: 14px;
        background: rgba(6, 21, 40, 0.8);
        color: #9fb0d6;
        font-size: 13px;
        text-align: center;
      }
      body.light .search-overlay { background: rgba(240, 246, 255, 0.9); }
      body.light .search-box,
      body.light .search-result,
      body.light .search-empty { background: #fff; color: #0b1c33; }
      body.light .search-box input { color: #0b1c33; }
      body.light .search-result strong { color: var(--blue); }
      body.light .search-result span { color: var(--muted); }

      /* =====================================================
         ANIMAÇÃO DE ENTRADA
         ===================================================== */
      .reveal { opacity: 0; translate: 0 36px; transition: opacity 0.8s ease, translate 0.8s cubic-bezier(0.2, 0.7, 0.2, 1); }
      .reveal.visible { opacity: 1; translate: 0 0; }

      /* =====================================================
         RESPONSIVO
         ===================================================== */
      @media (max-width: 1200px) {
        .header { padding: 0 4%; }
        .menu { gap: 20px; }
        .hero-content { left: 6%; }
        .aqua-features { grid-template-columns: repeat(2, 1fr); }
        .footer-content { gap: 35px; }
      }

      @media (max-width: 1000px) {
        .aqua-hero { grid-template-columns: 1fr; gap: 40px; }
        .aqua-visual { min-height: 560px; }
        .feedback-layout { grid-template-columns: 1fr; }
        .cta-card { flex-direction: column; align-items: flex-start; padding: 44px 36px; }
      }

      @media (max-width: 900px) {
        .menu { display: none; }
        .mobile-menu { display: flex; align-items: center; justify-content: center; }
        .mobile-menu.open { background: var(--blue); }
        .header-actions { gap: 8px; }
        .header.mobile-open .menu {
          position: absolute;
          top: 74px;
          left: 20px;
          right: 20px;
          display: flex;
          flex-direction: column;
          align-items: flex-start;
          gap: 0;
          padding: 15px;
          border: 1px solid rgba(16, 120, 255, 0.3);
          border-radius: 16px;
          background: rgba(4, 14, 28, 0.97);
          backdrop-filter: blur(20px);
        }
        body.light .header.mobile-open .menu { background: rgba(255, 255, 255, 0.98); }
        .header.mobile-open .menu a { width: 100%; padding: 14px; }
        .header.mobile-open .menu a.active::after { display: none; }
        .hud-tr, .hud-readout { display: none; }
        .hero-content { width: 58%; }
        h1 { font-size: 82px; }
        .grape-area { width: 60%; }
        .grape-image { width: 700px; right: -20%; }
        .footer-content { grid-template-columns: 1fr 1fr; }
        .footer-brand { grid-column: 1 / -1; }
      }

      @media (max-width: 700px) {
        .aqua-steps { grid-template-columns: 1fr 1fr; row-gap: 40px; }
        .aqua-steps::before { display: none; }
        .projects-grid { grid-template-columns: 1fr; gap: 16px; }
        .fb-summary { grid-template-columns: 1fr; gap: 20px; }
      }

      @media (max-width: 600px) {
        .header { height: 75px; padding: 0 18px; }
        .header.scrolled { height: 66px; }
        .logo-text { font-size: 15px; }
        .logo-grape { width: 32px; height: 36px; }
        .login { padding: 0 12px; height: 36px; }
        .nex-button { width: 36px; height: 36px; padding: 0; }
        .nex-button span { display: none; }
        .dash-atalho { width: 36px; height: 36px; padding: 0; justify-content: center; }
        .dash-atalho span { display: none; }
        .theme-button, .mobile-menu { width: 36px; height: 36px; }
        .profile-name { display: none; }
        .profile-trigger { gap: 5px; padding-right: 8px; }
        .profile-dropdown { right: -48px; }

        .hud-corner { display: none; }
        .hero { min-height: 760px; }
        .hero-content { left: 20px; top: 46%; width: calc(100% - 40px); }
        h1 { font-size: 64px; }
        .hero-code { font-size: 11px; }
        .description { font-size: 13px; }
        .hero-buttons { gap: 10px; }
        .hero-buttons .btn { flex: 1 1 100%; height: 48px; }
        .hero-stats { gap: 8px; margin-top: 22px; }
        .hero-stat { flex: 1; min-width: 0; padding: 10px; }
        .hero-stat strong { font-size: 15px; }
        .hero-stat span { font-size: 8px; }
        .grape-area { top: 240px; width: 100%; height: 450px; opacity: 0.25; }
        .grape-image { top: 0; right: -190px; width: 570px; transform: none; }
        .grape-particles, .hud-rings { top: 20px; right: -150px; width: 500px; height: 500px; transform: none; }
        .grape-particles { animation: none; }
        .scroll-indicator { display: none; }
        .hero-floor { height: 28%; }
        .ticker-track span { padding: 0 18px; font-size: 10px; }

        .aqua { padding: 90px 0 150px; }
        .aqua-title { font-size: 92px; }
        .aqua-desc { font-size: 14px; }
        .aqua-buttons .btn { flex: 1 1 100%; }
        .aqua-visual { min-height: 0; padding: 30px 0 50px; }
        .aqua-orbit, .aqua-drop { display: none; }
        .aqua-panel { padding: 16px; transform: none; }
        .panel-big { font-size: 36px; }
        .panel-grid { grid-template-columns: 1fr; }
        .float-chip { display: none; }
        .aqua-features { grid-template-columns: 1fr; margin-top: 60px; }
        .aqua-steps { grid-template-columns: 1fr; }

        .projects, .feedback { padding: 80px 0; }
        .project-card { min-height: 260px; padding: 26px; }
        .fb-form { padding: 22px; }
        .rating-row { flex-direction: column; align-items: flex-start; }
        .rating-label { text-align: left; margin-top: -4px; }
        .cta { padding-bottom: 80px; }
        .cta-card { padding: 36px 24px; border-radius: 22px; }
        .cta-actions .btn { flex: 1 1 100%; }

        .footer { padding: 40px 25px 20px; }
        .footer-content { grid-template-columns: 1fr; gap: 35px; padding-bottom: 30px; }
        .footer-brand { grid-column: auto; }
        .footer-social { width: 48px; height: 48px; font-size: 20px; }
        .payment-icons span { width: 70px; height: 48px; }
        .search-overlay { padding: 90px 15px 25px; }
      }

      @media (pointer: coarse) {
        .cursor-glow, .grid-reveal { display: none; }
      }

      @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
          animation-duration: 0.001ms !important;
          animation-iteration-count: 1 !important;
          transition-duration: 0.001ms !important;
        }
        .reveal { opacity: 1; translate: none; }
        html { scroll-behavior: auto; }
      }
    </style>
      <link rel="stylesheet" href="../css/loja.css?v=3" />
    <link rel="stylesheet" href="../css/aquaflow-scroll.css?v=5" />
  <link rel="stylesheet" href="../css/mobile.css?v=2" />
  </head>

  <body>
    <div class="scroll-progress" id="scrollProgress"></div>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>

    <!-- ================= HEADER ================= -->
    <header class="header" id="header">
      <a href="home.php" class="logo">
        <img src="../../storage/images/icone_uva_sem_fundo.png" class="logo-grape" alt="GrapeDev" />
        <span class="logo-text">GrapeDev</span>
      </a>

      <nav class="menu">
        <a href="home.php" class="active">Início</a>
        <a href="aquaflow.html">AquaFlow</a>
        <a href="sobre_nos.html">Sobre nós</a>
        <a href="cartao.html">Cartão de Visita</a>
        <a href="contato.html">Contato</a>
      </nav>

      <div class="header-actions">
        <button class="search" id="searchButton" type="button" aria-label="Abrir pesquisa">
          <i class="bi bi-search"></i>
        </button>

        <a href="nex.html" class="nex-button" title="Ir para o Nex">
          <i class="bi bi-stars"></i>
          <span>Nex</span>
        </a>

        <?php if ($usuarioLogado): ?>
          <a href="../../backend/dashboard/dashboard.php" class="dash-atalho" id="atalhoDashboard" title="Abrir o meu dashboard">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
          </a>
          <div class="profile-menu" id="profileMenu">
            <button class="profile-trigger" id="profileTrigger" type="button" aria-expanded="false" aria-haspopup="true">
              <span class="profile-avatar">
                <?php if ($fotoPerfil !== ''): ?>
                  <img src="<?= grapeE($fotoPerfil) ?>" alt="Foto de perfil de <?= grapeE($nomeUsuario) ?>">
                <?php else: ?>
                  <?= grapeE($inicialUsuario) ?>
                <?php endif; ?>
              </span>
              <span class="profile-name"><?= grapeE($nomeUsuario) ?></span>
              <i class="bi bi-chevron-down profile-chevron"></i>
            </button>

            <div class="profile-dropdown" id="profileDropdown">
              <div class="profile-dropdown-head">
                <span class="profile-avatar">
                  <?php if ($fotoPerfil !== ''): ?>
                    <img src="<?= grapeE($fotoPerfil) ?>" alt="">
                  <?php else: ?>
                    <?= grapeE($inicialUsuario) ?>
                  <?php endif; ?>
                </span>
                <span>
                  <strong><?= grapeE($nomeUsuario) ?></strong>
                  <small><?= grapeE($_SESSION['usuario_email'] ?? '') ?></small>
                </span>
              </div>

              <form class="profile-upload-form" action="../../backend/auth/atualizar_foto.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= grapeE($_SESSION['csrf_foto_perfil']) ?>">
                <input class="profile-upload-input" id="profilePhotoInput" type="file" name="foto_perfil" accept="image/png,image/jpeg,image/webp">
                <label class="profile-upload-label" for="profilePhotoInput"><i class="bi bi-camera"></i> Trocar foto de perfil</label>
              </form>
              <a href="../../backend/dashboard/configuracoes.php"><i class="bi bi-person-circle"></i> Meu perfil</a>
              <a href="../../backend/dashboard/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
              <a href="../../backend/loja/pedidos.php"><i class="bi bi-receipt"></i> Meus pedidos</a>
              <a href="../../backend/dashboard/configuracoes.php"><i class="bi bi-key"></i> Alterar senha</a>
              <a href="../../backend/dashboard/configuracoes.php"><i class="bi bi-gear"></i> Configurações</a>
              <a class="profile-logout" href="../../backend/dashboard/logout.php"><i class="bi bi-box-arrow-right"></i> Sair da conta</a>
            </div>
          </div>
        <?php else: ?>
          <a href="../../backend/auth/login.php" class="login">Login</a>
        <?php endif; ?>

        <button class="theme-button" id="themeButton" type="button" aria-label="Alternar tema">
          <img src="../../storage/images/icone_uva_sem_fundo.png" alt="" />
        </button>

        <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Abrir menu">
          <i class="bi bi-list"></i>
        </button>
      </div>
    </header>

    <div class="search-overlay" id="searchOverlay">
      <div class="search-box">
        <i class="bi bi-search"></i>
        <input type="search" id="searchInput" placeholder="Pesquisar no site..." autocomplete="off" />
        <button type="button" id="closeSearch" aria-label="Fechar pesquisa">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
      <div class="search-results" id="searchResults"></div>
    </div>

    <main>
      <!-- ================= HERO ================= -->
      <section class="hero" id="hero">
        <canvas class="hero-canvas" id="heroCanvas" aria-hidden="true"></canvas>
        <div class="grid-reveal" data-spot aria-hidden="true"></div>
        <div class="hero-floor" aria-hidden="true"></div>

        <span class="hud-corner hud-tl" aria-hidden="true"></span>
        <span class="hud-corner hud-tr" aria-hidden="true"></span>
        <span class="hud-corner hud-bl" aria-hidden="true"></span>
        <div class="hud-readout" aria-hidden="true">
          <span>SYS: <b>ONLINE</b></span>
          <span>GRAPEDEV // v2.0</span>
          <span id="hudClock">--:--:--</span>
        </div>

        <div class="hero-content">
          <div class="tag">
            <span class="pulse-dot"></span>
            <span>TECNOLOGIA</span><b>•</b><span>INOVAÇÃO</span><b>•</b><span>RESULTADOS</span>
          </div>

          <span class="hero-code" aria-hidden="true">
            <span class="prompt">&gt;</span> <span id="typedText"></span><span class="caret"></span>
          </span>

          <h1>
            <span class="white">CREATE THE</span>
            <span class="future" data-text="FUTURE">FUTURE</span>
          </h1>

          <p class="description">
            Desenvolvemos soluções digitais que unem tecnologia, criatividade e
            propósito. Nosso foco: o AquaFlow, monitoramento inteligente de água.
          </p>

          <div class="hero-buttons">
            <a href="#projetos" class="btn btn-primary"><i class="bi bi-droplet-half"></i> Conheça o AquaFlow <i class="bi bi-arrow-right"></i></a>
            <a href="nex.html" class="btn btn-ghost"><i class="bi bi-stars"></i> Falar com o Nex</a>
          </div>

          <div class="hero-stats">
            <div class="hero-stat"><strong>ESP32</strong><span>Sensores</span></div>
            <div class="hero-stat"><strong>IoT</strong><span>Monitoramento</span></div>
            <div class="hero-stat"><strong>24/7</strong><span>Inovação</span></div>
          </div>
        </div>

        <div class="grape-area">
          <div class="grape-glow"></div>
          <div class="hud-rings" aria-hidden="true">
            <span class="hud-ring hud-ring-1"></span>
            <span class="hud-ring hud-ring-2"></span>
            <span class="hud-ring hud-ring-3"></span>
          </div>
          <div class="grape-particles">
            <span class="gp gp1"></span><span class="gp gp2"></span><span class="gp gp3"></span>
            <span class="gp gp4"></span><span class="gp gp5"></span><span class="gp gp6"></span>
            <span class="gp gp7"></span><span class="gp gp8"></span><span class="gp gp9"></span>
            <span class="gp gp10"></span>
          </div>
          <div class="grape-floating">
            <img src="../../storage/images/fundo_uva_sem_fundo.png" class="grape-image" id="grape3d" alt="Uva GrapeDev" />
          </div>
        </div>

        <div class="scroll-indicator">
          <div class="scroll-line"></div>
          <div class="mouse"><div class="mouse-wheel"></div></div>
          <span class="scroll-text">Role<br />para baixo</span>
        </div>
      </section>


      <!-- ================= AQUAFLOW: ANIMAÇÃO COM A ROLAGEM =================
           Desenho e ritmo em ../js/aquaflow-scroll.js · estilo em ../css/aquaflow-scroll.css -->
      <section class="afs" id="afs" aria-label="Como o AquaFlow cuida da sua água">
        <div class="afs-palco">
          <div class="afs-frase"><h2><span class="afs-linha"><b>CADA GOTA</b></span><span class="afs-linha l2"><b>CONTA</b></span></h2><p>Role para ver o caminho da água</p></div>
          <div class="afs-frase"><h2><span class="afs-linha"><b>40% DA ÁGUA</b></span><span class="afs-linha l2"><b>SE PERDE</b></span></h2><p>Da água tratada no Brasil se perde antes de chegar às torneiras</p></div>
          <div class="afs-frase"><h2><span class="afs-linha"><b>A ÁGUA</b></span><span class="afs-linha l2"><b>VIRA DADO</b></span></h2><p>Sensor de fluxo + ESP32 medindo o consumo em tempo real</p></div>
          <div class="afs-frase"><h2><span class="afs-linha vermelho"><b>VAZOU?</b></span><span class="afs-linha l2"><b>FECHOU.</b></span></h2><p>A válvula inteligente corta a água na hora</p></div>
          <div class="afs-frase"><h2><span class="afs-linha"><b>ESSE É O</b></span><span class="afs-linha l2"><b>AQUAFLOW</b></span></h2><p>Água bem cuidada. Dados sob controle.</p></div>
          <canvas class="afs-canvas" aria-hidden="true"></canvas>
          <div class="afs-leitura"><span class="afs-num">0,0</span><small>LITROS / MIN</small></div>
          <div class="afs-final"><a class="afs-a1" href="aquaflow.html">Conheça o AquaFlow</a><a class="afs-a2" href="../../backend/dashboard/dashboard.php">Acessar dashboard</a></div>
          <div class="afs-dica">ROLE</div>
          <div class="afs-barra"></div>
        </div>
      </section>
      <script src="../js/aquaflow-scroll.js?v=6"></script>

      <!-- ================= FAIXA ================= -->
      <div class="tech-ticker" aria-hidden="true">
        <div class="ticker-track">
          <span><i class="bi bi-droplet-half"></i> AQUAFLOW</span>
          <span><i class="bi bi-cpu"></i> INTELIGÊNCIA</span>
          <span><i class="bi bi-wifi"></i> IoT</span>
          <span><i class="bi bi-code-slash"></i> DESENVOLVIMENTO WEB</span>
          <span><i class="bi bi-graph-up-arrow"></i> DADOS EM TEMPO REAL</span>
          <span><i class="bi bi-shield-lock"></i> SEGURANÇA</span>
          <span><i class="bi bi-stars"></i> NEX IA</span>
          <span><i class="bi bi-lightning-charge"></i> INOVAÇÃO</span>
          <span><i class="bi bi-droplet-half"></i> AQUAFLOW</span>
          <span><i class="bi bi-cpu"></i> INTELIGÊNCIA</span>
          <span><i class="bi bi-wifi"></i> IoT</span>
          <span><i class="bi bi-code-slash"></i> DESENVOLVIMENTO WEB</span>
          <span><i class="bi bi-graph-up-arrow"></i> DADOS EM TEMPO REAL</span>
          <span><i class="bi bi-shield-lock"></i> SEGURANÇA</span>
          <span><i class="bi bi-stars"></i> NEX IA</span>
          <span><i class="bi bi-lightning-charge"></i> INOVAÇÃO</span>
        </div>
      </div>

      <!-- ================= AQUAFLOW ================= -->
      <section class="aqua" id="projetos">
        <div class="grid-reveal" data-spot aria-hidden="true"></div>
        <div class="bubbles" id="bubbles" aria-hidden="true"></div>

        <div class="container">
          <div class="aqua-hero">
            <div class="aqua-copy" data-reveal>
              <span class="badge-blue"><span class="pulse-dot"></span> PROJETO DESTAQUE · TCC GRAPEDEV</span>
              <h2 class="aqua-title"><span class="aqua-word">AQUA</span><span class="flow-word">FLOW</span></h2>
              <p class="aqua-sub">ÁGUA BEM CUIDADA. DADOS SOB CONTROLE.</p>
              <p class="aqua-desc">
                Uma plataforma inteligente para acompanhar o consumo de água,
                identificar possíveis vazamentos e ajudar a usar cada recurso com
                mais consciência.
              </p>
              <ul class="aqua-checks">
                <li><i class="bi bi-graph-up-arrow"></i> Acompanhe o consumo em tempo real</li>
                <li><i class="bi bi-bell"></i> Receba alertas de possíveis vazamentos</li>
                <li><i class="bi bi-geo-alt"></i> Gerencie todos os seus locais em um só painel</li>
              </ul>
              <div class="aqua-buttons">
                <a href="aquaflow.html" class="btn btn-primary">Conheça o AquaFlow <i class="bi bi-arrow-up-right"></i></a>
                <a href="../../backend/dashboard/dashboard.php" class="btn btn-ghost"><i class="bi bi-speedometer2"></i> Acessar dashboard</a>
                <a href="produtosaquaflow.html" class="text-link">Ver produtos <i class="bi bi-chevron-right"></i></a>
              </div>
            </div>

            <div class="aqua-visual" aria-hidden="true">
              <div class="aqua-orbit o1"></div>
              <div class="aqua-orbit o2"></div>
             
              <div class="float-chip chip-1">
                <i class="bi bi-wifi"></i>
                <span>Sensor conectado<small>Cozinha · sinal forte</small></span>
              </div>

              <div class="aqua-panel spot tilt" data-spot data-reveal>
                <div class="panel-top">
                  <span class="panel-title"><i class="bi bi-droplet-fill"></i> AQUAFLOW · PAINEL</span>
                  <span class="live"><span class="pulse-dot"></span> AO VIVO</span>
                </div>

                <div class="panel-main">
                  <div>
                    <small>Consumo hoje</small>
                    <span class="panel-big"><span data-count="248" id="liveLiters">0</span><em>L</em></span>
                  </div>
                  <span class="delta"><i class="bi bi-arrow-down-right"></i> 12% vs ontem</span>
                </div>

                <svg class="chart" viewBox="0 0 460 140" preserveAspectRatio="none">
                  <defs>
                    <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stop-color="#1e8bff" stop-opacity="0.55" />
                      <stop offset="100%" stop-color="#2981f5" stop-opacity="0" />
                    </linearGradient>
                    <linearGradient id="lineGrad" x1="0" y1="0" x2="1" y2="0">
                      <stop offset="0%" stop-color="#00d9ff" />
                      <stop offset="60%" stop-color="#3d8bff" />
                      <stop offset="100%" stop-color="#1178ff" />
                    </linearGradient>
                  </defs>
                  <g stroke="rgba(110,150,230,0.12)" stroke-width="1">
                    <line x1="0" y1="35" x2="460" y2="35" />
                    <line x1="0" y1="70" x2="460" y2="70" />
                    <line x1="0" y1="105" x2="460" y2="105" />
                  </g>
                  <path d="M0,110 C30,104 50,80 80,84 C110,88 125,50 160,46 C195,42 210,78 245,74 C280,70 295,30 330,28 C365,26 380,62 410,56 C430,52 445,40 460,36 L460,140 L0,140 Z" fill="url(#areaGrad)" />
                  <path class="chart-line" d="M0,110 C30,104 50,80 80,84 C110,88 125,50 160,46 C195,42 210,78 245,74 C280,70 295,30 330,28 C365,26 380,62 410,56 C430,52 445,40 460,36" fill="none" stroke="url(#lineGrad)" stroke-width="3" stroke-linecap="round" style="filter: drop-shadow(0 0 6px rgba(0,200,255,0.8))" />
                  <circle cx="460" cy="36" r="5" fill="#00d9ff" />
                  <circle class="chart-dot" cx="460" cy="36" r="5" fill="#00d9ff" />
                </svg>
                <div class="chart-labels"><span>06h</span><span>09h</span><span>12h</span><span>15h</span><span>18h</span><span>21h</span></div>

                <div class="panel-grid">
                  <div class="mini">
                    <svg class="gauge" viewBox="0 0 80 80">
                      <circle cx="40" cy="40" r="34" fill="none" stroke="rgba(80,140,255,0.18)" stroke-width="8" />
                      <circle class="gauge-fill" cx="40" cy="40" r="34" fill="none" stroke="#00c8ff" stroke-width="8" stroke-linecap="round" style="filter: drop-shadow(0 0 4px #00d9ff)" />
                    </svg>
                    <div><small>Reservatório</small><strong>76%</strong></div>
                  </div>
                  <div class="mini mini-eco">
                    <small>Meta de economia</small>
                    <strong>68%</strong>
                    <div class="mini-bar"><span></span></div>
                  </div>
                </div>

                <div class="panel-alert">
                  <i class="bi bi-exclamation-triangle-fill"></i>
                  <div>
                    <strong>Possível vazamento</strong>
                    <small>Banheiro · fluxo contínuo detectado</small>
                  </div>
                  <span class="alert-btn">VER</span>
                </div>

                <span class="panel-caption">// prévia ilustrativa do painel</span>
              </div>

              <div class="float-chip chip-2">
                <i class="bi bi-bell-fill"></i>
                <span>Alerta enviado<small>Notificação no celular</small></span>
              </div>
            </div>
          </div>

          <div class="aqua-features">
            <article class="feature spot" data-spot data-reveal>
              <div class="feature-icon"><i class="bi bi-activity"></i></div>
              <h3>Tempo real</h3>
              <p>Veja quanto está sendo consumido agora, por dia e por mês, com gráficos claros.</p>
            </article>
            <article class="feature spot" data-spot data-reveal>
              <div class="feature-icon"><i class="bi bi-shield-exclamation"></i></div>
              <h3>Alertas de vazamento</h3>
              <p>Fluxo fora do normal? O AquaFlow avisa antes que o problema vire desperdício.</p>
            </article>
            <article class="feature spot" data-spot data-reveal>
              <div class="feature-icon"><i class="bi bi-buildings"></i></div>
              <h3>Vários locais</h3>
              <p>Casa, escola ou empresa: cadastre cada local e acompanhe tudo em um só lugar.</p>
            </article>
            <article class="feature spot" data-spot data-reveal>
              <div class="feature-icon"><i class="bi bi-droplet"></i></div>
              <h3>Consumo consciente</h3>
              <p>Metas e histórico ajudam a entender hábitos e economizar água todos os dias.</p>
            </article>
          </div>

          <div class="aqua-steps">
            <div class="step" data-reveal>
              <div class="step-num"><i class="bi bi-broadcast"></i></div>
              <h4>01 · SENSOR</h4>
              <p>O sensor mede o fluxo de água no ponto instalado.</p>
            </div>
            <div class="step" data-reveal>
              <div class="step-num"><i class="bi bi-cloud-arrow-up"></i></div>
              <h4>02 · NUVEM</h4>
              <p>Os dados são enviados e organizados automaticamente.</p>
            </div>
            <div class="step" data-reveal>
              <div class="step-num"><i class="bi bi-bar-chart-line"></i></div>
              <h4>03 · PAINEL</h4>
              <p>Você acompanha tudo no dashboard, de qualquer lugar.</p>
            </div>
            <div class="step" data-reveal>
              <div class="step-num"><i class="bi bi-bell"></i></div>
              <h4>04 · ALERTA</h4>
              <p>Algo estranho? Você é avisado na hora.</p>
            </div>
          </div>
        </div>

        <div class="aqua-waves" aria-hidden="true">
          <svg viewBox="0 0 2880 120" preserveAspectRatio="none">
            <path class="wave-back" d="M0,60 C240,110 480,10 720,60 C960,110 1200,10 1440,60 C1680,110 1920,10 2160,60 C2400,110 2640,10 2880,60 L2880,120 L0,120 Z" />
          </svg>
          <svg viewBox="0 0 2880 120" preserveAspectRatio="none">
            <path class="wave-front" d="M0,75 C240,40 480,105 720,75 C960,40 1200,105 1440,75 C1680,40 1920,105 2160,75 C2400,40 2640,105 2880,75 L2880,120 L0,120 Z" />
          </svg>
        </div>
      </section>

      <!-- ================= AQUAFLOW EM AÇÃO ================= -->
      <section class="projects" aria-labelledby="aquaRecursosTitle">
        <div class="grid-reveal" data-spot aria-hidden="true"></div>
        <div class="container">
          <div class="section-head" data-reveal>
            <span class="eyebrow">AquaFlow em ação</span>
            <h2 class="section-title" id="aquaRecursosTitle">Cada gota, <span class="grad-text">sob controle</span></h2>
            <p>Sensores, válvula inteligente, uma cidade 3D e o Nex trabalhando juntos para você economizar água.</p>
          </div>

          <div class="projects-grid aqua-recursos">
            <a href="cidade_3d.html" class="project-card r-cidade spot tilt" data-spot data-reveal>
              <span class="project-icon"><i class="bi bi-buildings" aria-hidden="true"></i></span>
              <span class="project-label">Experiência 3D</span>
              <h3>Cidade 3D</h3>
              <p>Explore a cidade do AquaFlow em 3D, com rio, reservatórios e usina — dá até para controlar com gestos da mão.</p>
              <span class="project-link">Explorar a cidade <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
            </a>

            <a href="../../backend/dashboard/dashboard.php" class="project-card r-valvula spot tilt" data-spot data-reveal>
              <span class="project-icon"><i class="bi bi-toggles" aria-hidden="true"></i></span>
              <span class="project-label">Controle remoto</span>
              <h3>Válvula inteligente</h3>
              <p>Viu um vazamento? Feche a válvula solenoide pelo dashboard, de onde você estiver, e acompanhe o consumo em tempo real.</p>
              <span class="project-link">Abrir dashboard <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
            </a>

            <a href="nex.html" class="project-card r-nex spot tilt" data-spot data-reveal>
              <span class="project-icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
              <span class="project-label">Assistente virtual</span>
              <h3>Nex</h3>
              <p>Pergunte "Nex, como está meu consumo?" e ele responde com os dados reais do seu AquaFlow — por voz ou texto.</p>
              <span class="project-link">Falar com o Nex <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
            </a>
          </div>

          <div class="projects-more" data-reveal>
            <a href="produtosaquaflow.html" class="btn btn-ghost">Ver produtos AquaFlow <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </section>

      <!-- ================= AVALIAÇÕES ================= -->
      <section class="feedback" id="avaliacoes">
        <div class="grid-reveal" data-spot aria-hidden="true"></div>
        <div class="container">
          <div class="section-head" data-reveal>
            <span class="eyebrow">Feedback da comunidade</span>
            <h2 class="section-title">O que estão falando da <span class="grad-text">GrapeDev?</span></h2>
            <p>Compartilhe sua experiência com nossos projetos e soluções.</p>
          </div>

          <div class="feedback-layout">
            <div class="card fb-form spot" data-spot data-reveal>
              <div class="fb-form-head">
                <i class="bi bi-chat-heart"></i>
                <div>
                  <h3>DEIXE SUA AVALIAÇÃO</h3>
                  <p>Conte para a gente o que você achou.</p>
                </div>
              </div>

              <div class="feedback-fields">
                <div class="field">
                  <i class="bi bi-person"></i>
                  <input class="feedback-input" type="text" id="feedbackNome" placeholder="Seu nome" autocomplete="name" maxlength="120">
                </div>
                <div class="field">
                  <i class="bi bi-envelope"></i>
                  <input class="feedback-input" type="email" id="feedbackEmail" placeholder="Seu e-mail" autocomplete="email" maxlength="180">
                </div>
              </div>

              <div class="rating-row">
                <span>Sua nota</span>
                <div class="feedback-stars" aria-label="Escolha uma nota de 1 a 5 estrelas">
                  <i class="bi bi-star" data-rating="1" role="button" tabindex="0" aria-label="1 estrela"></i>
                  <i class="bi bi-star" data-rating="2" role="button" tabindex="0" aria-label="2 estrelas"></i>
                  <i class="bi bi-star" data-rating="3" role="button" tabindex="0" aria-label="3 estrelas"></i>
                  <i class="bi bi-star" data-rating="4" role="button" tabindex="0" aria-label="4 estrelas"></i>
                  <i class="bi bi-star" data-rating="5" role="button" tabindex="0" aria-label="5 estrelas"></i>
                </div>
              </div>
              <span class="rating-label" id="ratingLabel">Escolha uma nota</span>

              <textarea class="feedback-textarea" id="feedbackComentario" placeholder="Escreva sua avaliação..." maxlength="1500"></textarea>
              <span class="char-count" id="charCount">0 / 1500</span>

              <label class="fb-anon" for="feedbackAnonimo">
                <input type="checkbox" id="feedbackAnonimo">
                <span class="fb-anon-sw" aria-hidden="true"></span>
                <span class="fb-anon-txt"><strong><i class="bi bi-incognito"></i> Publicar como anônimo</strong><small>Seu nome não aparece e não precisa fazer login.</small></span>
              </label>

              <button class="feedback-submit" id="feedbackSubmit" type="button">Publicar avaliação</button>
              <p class="fb-note" id="fbNote"><i class="bi bi-lock"></i> Entre na sua conta para publicar com seu nome, ou marque "anônimo".</p>
            </div>

            <div class="comments-area" data-reveal>
              <div class="card fb-summary spot" data-spot>
                <div class="avg-box">
                  <span class="avg-number" id="avgRating">0.0</span>
                  <div class="avg-stars" id="avgStars"></div>
                  <span class="comments-count" id="commentsCount">Carregando...</span>
                </div>
                <div class="rating-bars" id="ratingBars"></div>
              </div>

              <div class="comments-head">
                <h3>AVALIAÇÕES RECENTES</h3>
                <span><i class="bi bi-arrow-down-up"></i> mais recentes</span>
              </div>

              <div class="comments-list" id="commentsList" aria-live="polite">
                <div class="comment-empty"><i class="bi bi-hourglass-split"></i>Carregando avaliações...</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ================= CHAMADA FINAL ================= -->
      <section class="cta">
        <div class="container">
          <div class="cta-card spot" data-spot data-reveal>
            <div>
              <h2>Pronto para criar o futuro com a gente?</h2>
              <p>Fale com a equipe GrapeDev ou tire suas dúvidas agora mesmo com o Nex, nosso assistente virtual.</p>
            </div>
            <div class="cta-actions">
              <a href="contato.html" class="btn btn-white">Entrar em contato <i class="bi bi-arrow-right"></i></a>
              <a href="nex.html" class="btn btn-outline-white"><i class="bi bi-stars"></i> Falar com o Nex</a>
            </div>
          </div>
        </div>
      </section>
    </main>

    <!-- ================= FOOTER ================= -->
    <footer class="footer">
      <div class="footer-content">
        <div class="footer-brand">
          <div class="footer-logo">
            <img src="../../storage/images/icone_uva_sem_fundo.png" alt="GrapeDev" />
            GrapeDev
            <span>BR</span>
          </div>
          <p class="footer-description">Desenvolvendo soluções inteligentes para transformar ideias em tecnologia real.</p>
        </div>

        <div>
          <h3 class="footer-title">Links rápidos</h3>
          <div class="footer-links">
            <a href="home.php">Início</a>
            <a href="empresa.html">Empresa</a>
            <a href="aquaflow.html">AquaFlow</a>
            <a href="sobre_nos.html">Sobre nós</a>
            <a href="cartao.html">Cartão de Visita</a>
          </div>
        </div>

        <div>
          <h3 class="footer-title">AquaFlow</h3>
          <div class="footer-links">
            <a href="aquaflow.html">Conheça o AquaFlow</a>
            <a href="produtosaquaflow.html">Produtos AquaFlow</a>
            <a href="cidade_3d.html">Cidade 3D</a>
            <a href="../../backend/dashboard/dashboard.php">Dashboard</a>
            <a href="nex.html">Nex</a>
          </div>
        </div>

        <div>
          <h3 class="footer-title">Sigam-nos</h3>
          <div class="footer-socials">
            <a href="#" class="footer-social" title="Instagram"><i class="bi bi-instagram"></i></a>
            <a href="#" class="footer-social" title="Facebook"><i class="bi bi-facebook"></i></a>
            <a href="#" class="footer-social" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
            <a href="#" class="footer-social" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
          </div>

          <h3 class="footer-title">Formas de pagamento</h3>
          <div class="payment-icons">
            <span class="master">Mastercard</span>
            <span class="visa">VISA</span>
            <span class="amex">AMERICAN EXPRESS</span>
            <span class="elo">ELO</span>
            <span class="hiper">Hipercard</span>
            <span class="discover">DISCOVER</span>
            <span class="pix">PIX</span>
          </div>
        </div>
      </div>

      <div class="footer-bottom">
        <div class="copyright">© 2026 Grape BR. Todos os direitos reservados.</div>
      </div>
    </footer>

    <script>
      const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

      /* ================= MENU DE PERFIL ================= */
      const profileMenu = document.getElementById("profileMenu");
      const profileTrigger = document.getElementById("profileTrigger");
      const profilePhotoInput = document.getElementById("profilePhotoInput");

      if (profileMenu && profileTrigger) {
        profileTrigger.addEventListener("click", (event) => {
          event.stopPropagation();
          const aberto = profileMenu.classList.toggle("open");
          profileTrigger.setAttribute("aria-expanded", aberto ? "true" : "false");
        });
        document.addEventListener("click", (event) => {
          if (!profileMenu.contains(event.target)) {
            profileMenu.classList.remove("open");
            profileTrigger.setAttribute("aria-expanded", "false");
          }
        });
        document.addEventListener("keydown", (event) => {
          if (event.key === "Escape") {
            profileMenu.classList.remove("open");
            profileTrigger.setAttribute("aria-expanded", "false");
          }
        });
      }

      if (profilePhotoInput) {
        profilePhotoInput.addEventListener("change", () => {
          if (profilePhotoInput.files && profilePhotoInput.files.length) {
            profilePhotoInput.form.submit();
          }
        });
      }

      /* ================= TEMA ================= */
      const themeButton = document.getElementById("themeButton");
      const body = document.body;
      if (localStorage.getItem("grapedev-theme") === "light") body.classList.add("light");
      themeButton.addEventListener("click", () => {
        body.classList.toggle("light");
        localStorage.setItem("grapedev-theme", body.classList.contains("light") ? "light" : "dark");
      });

      /* ================= MENU MOBILE ================= */
      const mobileMenu = document.getElementById("mobileMenu");
      const header = document.getElementById("header");
      mobileMenu.addEventListener("click", () => {
        const aberto = header.classList.toggle("mobile-open");
        mobileMenu.classList.toggle("open", aberto);
        const icon = mobileMenu.querySelector("i");
        icon.classList.toggle("bi-list", !aberto);
        icon.classList.toggle("bi-x-lg", aberto);
      });

      /* ================= ANIMAÇÃO DA UVA ================= */
      const grape = document.getElementById("grape3d");
      let mouseX = 0, mouseY = 0, currentX = 0, currentY = 0;
      document.addEventListener("mousemove", (event) => {
        mouseX = (event.clientX / window.innerWidth - 0.5) * 2;
        mouseY = (event.clientY / window.innerHeight - 0.5) * 2;
      });
      function animateGrape() {
        currentX += (mouseX - currentX) * 0.035;
        currentY += (mouseY - currentY) * 0.035;
        grape.style.marginLeft = currentX * 15 + "px";
        grape.style.marginTop = currentY * 8 + "px";
        requestAnimationFrame(animateGrape);
      }
      if (grape) animateGrape();

      /* ================= FEEDBACK ================= */
      const API_FEEDBACK = "/grapedev/backend/api/feedback.php";
      const feedbackNome = document.getElementById("feedbackNome");
      const feedbackEmail = document.getElementById("feedbackEmail");
      const feedbackComentario = document.getElementById("feedbackComentario");
      const feedbackSubmit = document.getElementById("feedbackSubmit");
      const feedbackAnonimo = document.getElementById("feedbackAnonimo");
      if (feedbackAnonimo) {
        feedbackAnonimo.addEventListener("change", () => {
          const on = feedbackAnonimo.checked;
          feedbackSubmit.closest(".fb-form").classList.toggle("anon-on", on);
          feedbackSubmit.textContent = on ? "Publicar anonimamente" : "Publicar avaliação";
        });
      }
      const commentsList = document.getElementById("commentsList");
      const commentsCount = document.getElementById("commentsCount");
      const ratingLabel = document.getElementById("ratingLabel");
      const charCount = document.getElementById("charCount");
      const avgRating = document.getElementById("avgRating");
      const avgStars = document.getElementById("avgStars");
      const ratingBars = document.getElementById("ratingBars");
      const stars = document.querySelectorAll(".feedback-stars i");
      const textosNota = ["Escolha uma nota", "Ruim", "Regular", "Bom", "Muito bom", "Excelente!"];

      let rating = 0;
      let usuarioLogadoId = null;
      let csrfFeedback = "";

      async function requisicaoFeedback(opcoes = {}) {
        const resposta = await fetch(API_FEEDBACK, { credentials: "same-origin", ...opcoes });
        let resultado;
        try {
          resultado = await resposta.json();
        } catch (_) {
          throw new Error("A API de avaliações não retornou um JSON válido. Verifique o arquivo feedback.php.");
        }
        if (!resposta.ok || !resultado.sucesso) {
          throw new Error(resultado.mensagem || "Não foi possível concluir a operação.");
        }
        return resultado;
      }

      function escaparHTML(texto) {
        const div = document.createElement("div");
        div.textContent = texto ?? "";
        return div.innerHTML;
      }

      function pintarEstrelas(valor) {
        stars.forEach((star) => {
          const numero = Number(star.dataset.rating);
          star.classList.toggle("bi-star-fill", numero <= valor);
          star.classList.toggle("bi-star", numero > valor);
        });
        ratingLabel.textContent = textosNota[valor] || textosNota[0];
      }

      function atualizarEstrelas(valor) {
        rating = Number(valor);
        pintarEstrelas(rating);
      }

      stars.forEach((star) => {
        const selecionar = () => atualizarEstrelas(star.dataset.rating);
        star.addEventListener("click", selecionar);
        star.addEventListener("mouseenter", () => pintarEstrelas(Number(star.dataset.rating)));
        star.addEventListener("keydown", (evento) => {
          if (evento.key === "Enter" || evento.key === " ") {
            evento.preventDefault();
            selecionar();
          }
        });
      });
      document.querySelector(".feedback-stars").addEventListener("mouseleave", () => pintarEstrelas(rating));

      feedbackComentario.addEventListener("input", () => {
        charCount.textContent = feedbackComentario.value.length + " / 1500";
      });

      function montarEstrelas(valor) {
        const nota = Math.max(0, Math.min(5, Number(valor) || 0));
        let html = "";
        for (let i = 1; i <= 5; i++) {
          html += i <= nota ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
        }
        return html;
      }

      function renderizarResumo(comentarios) {
        const total = comentarios.length;
        const contagem = [0, 0, 0, 0, 0, 0];
        let soma = 0;
        comentarios.forEach((c) => {
          const n = Math.max(0, Math.min(5, Math.round(Number(c.rating) || 0)));
          contagem[n]++;
          soma += n;
        });
        const media = total ? soma / total : 0;
        avgRating.textContent = media.toFixed(1);

        let estrelas = "";
        for (let i = 1; i <= 5; i++) {
          if (media >= i) estrelas += '<i class="bi bi-star-fill"></i>';
          else if (media >= i - 0.5) estrelas += '<i class="bi bi-star-half"></i>';
          else estrelas += '<i class="bi bi-star"></i>';
        }
        avgStars.innerHTML = estrelas;
        commentsCount.textContent = `${total} ${total === 1 ? "avaliação" : "avaliações"}`;

        ratingBars.innerHTML = "";
        for (let n = 5; n >= 1; n--) {
          const pct = total ? (contagem[n] / total) * 100 : 0;
          const linha = document.createElement("div");
          linha.className = "bar-row";
          linha.innerHTML = `<span>${n} <i class="bi bi-star-fill"></i></span><div class="bar"><span></span></div><span>${contagem[n]}</span>`;
          ratingBars.appendChild(linha);
          requestAnimationFrame(() => {
            setTimeout(() => { linha.querySelector(".bar span").style.width = pct + "%"; }, 60);
          });
        }
      }

      function souDonoDe(c) {
        if (c.meu) return true; // inclui comentários anônimos feitos por você
        return usuarioLogadoId !== null && c.usuario_id !== null && Number(c.usuario_id) === Number(usuarioLogadoId);
      }

      function renderizarComentarios(comentarios) {
        renderizarResumo(comentarios);
        commentsList.innerHTML = "";

        if (!comentarios.length) {
          commentsList.innerHTML = '<div class="comment-empty"><i class="bi bi-chat-square-text"></i><p>Ainda não existem avaliações. Seja o primeiro a compartilhar sua opinião!</p></div>';
          return;
        }

        comentarios.forEach((comentario) => {
          const card = document.createElement("article");
          card.className = "comment-card spot" + (souDonoDe(comentario) ? " is-mine" : "");
          card.dataset.id = Number(comentario.id);
          card.dataset.rating = Number(comentario.rating);
          card.setAttribute("data-spot", "");
          const souDono = souDonoDe(comentario);
          const inicial = (String(comentario.nome || "?").trim().charAt(0) || "?").toUpperCase();

          card.innerHTML = `
            <div class="comment-top">
              ${comentario.anonimo ? '<span class="comment-avatar anon"><i class="bi bi-incognito"></i></span>' : `<span class="comment-avatar">${escaparHTML(inicial)}</span>`}
              <div class="comment-meta">
                <span class="comment-name">${escaparHTML(comentario.nome)}${comentario.anonimo ? ' <span class="comment-anon-tag">anônimo</span>' : ""}</span>
                <span class="comment-date">${escaparHTML(comentario.data)}${comentario.editado ? ` <span class="comment-edited" title="Editado em ${escaparHTML(comentario.editado_em || "")}"><i class="bi bi-pencil-fill"></i> editado</span>` : ""}</span>
              </div>
              <div class="comment-stars">${montarEstrelas(comentario.rating)}</div>
            </div>
            <p class="comment-text">${escaparHTML(comentario.comentario)}</p>
            ${souDono ? `
              <div class="comment-actions">
                <button type="button" class="comment-edit" data-action="editar" data-id="${Number(comentario.id)}"><i class="bi bi-pencil"></i> Editar</button>
                <button type="button" class="comment-delete" data-action="excluir" data-id="${Number(comentario.id)}"><i class="bi bi-trash3"></i> Excluir</button>
              </div>` : ""}
          `;
          commentsList.appendChild(card);
        });
      }

      async function carregarComentarios() {
        try {
          const resultado = await requisicaoFeedback();
          const dados = resultado.dados || {};
          usuarioLogadoId = dados.usuario_id == null ? null : Number(dados.usuario_id);
          csrfFeedback = dados.csrf || "";

          if (usuarioLogadoId !== null) {
            feedbackNome.value = dados.nome || "";
            feedbackEmail.value = dados.email || "";
          } else {
            feedbackNome.value = "";
            feedbackEmail.value = "";
          }
          feedbackNome.readOnly = false;
          feedbackEmail.readOnly = false;
          renderizarComentarios(Array.isArray(dados.feedbacks) ? dados.feedbacks : []);
        } catch (erro) {
          console.error("Erro ao carregar avaliações:", erro);
          renderizarResumo([]);
          commentsCount.textContent = "Avaliações";
          commentsList.innerHTML = '<div class="comment-empty"><i class="bi bi-chat-square-text"></i><p>Ainda não existem avaliações para exibir.</p></div>';
        }
      }

      async function enviarAcaoFeedback(dados) {
        const resultado = await requisicaoFeedback({
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ...dados, csrf: csrfFeedback }),
        });
        if (resultado.dados && Array.isArray(resultado.dados.feedbacks)) {
          renderizarComentarios(resultado.dados.feedbacks);
        } else {
          await carregarComentarios();
        }
        return resultado;
      }


      /* =====================================================
         LOGIN DAS AVALIAÇÕES
         Quem não está logado entra por esta janelinha e o
         comentário é publicado na hora, sem sair da página.
         Se preferir a página de login (ou criar conta), ela
         volta para cá e o comentário continua escrito.
      ===================================================== */
      const FeedbackLogin = (function () {
        const CHAVE = "gd-feedback-rascunho";
        const VOLTA = "/grapedev/public/pages/home.php#avaliacoes";
        let caixa = null;

        function guardar(comentario, nota) {
          try { sessionStorage.setItem(CHAVE, JSON.stringify({ comentario, nota })); } catch (_) {}
        }
        function ler() {
          try { return JSON.parse(sessionStorage.getItem(CHAVE)) || null; } catch (_) { return null; }
        }
        function limpar() {
          try { sessionStorage.removeItem(CHAVE); } catch (_) {}
        }

        function montar() {
          if (caixa) return caixa;
          const css = document.createElement("style");
          css.textContent = `
            .fl-fundo{position:fixed;inset:0;z-index:9800;display:grid;place-items:center;padding:16px;background:rgba(1, 5, 10,.7);backdrop-filter:blur(6px);opacity:0;pointer-events:none;transition:opacity .25s}
            .fl-fundo.on{opacity:1;pointer-events:auto}
            .fl-caixa{position:relative;width:min(420px,100%);padding:28px 26px 22px;border-radius:26px;background:radial-gradient(120% 70% at 100% 0%,rgba(41, 129, 245,.28),transparent 60%),#051121;border:1px solid rgba(41, 129, 245,.4);box-shadow:0 30px 80px -20px rgba(21, 113, 232,.8);color:#f0f6ff;font-family:Nunito,sans-serif;transform:translateY(14px) scale(.98);transition:transform .3s cubic-bezier(.2,.8,.2,1)}
            .fl-fundo.on .fl-caixa{transform:none}
            .fl-x{position:absolute;top:14px;right:14px;width:36px;height:36px;border:0;border-radius:11px;background:rgba(255,255,255,.06);color:inherit;cursor:pointer}
            .fl-ic{width:58px;height:58px;display:grid;place-items:center;border-radius:18px;background:linear-gradient(120deg,#1571e8,#2161b5);font-size:26px;margin-bottom:14px;box-shadow:0 12px 28px -10px rgba(41, 129, 245,.9)}
            .fl-caixa h3{margin:0;font:400 32px/1 "Bebas Neue",sans-serif;letter-spacing:1px}
            .fl-caixa p{margin:6px 0 18px;color:#8aa3c4;font-size:14px;line-height:1.5}
            .fl-campo{display:flex;align-items:center;gap:10px;height:50px;margin-bottom:10px;padding:0 14px;border-radius:14px;background:rgba(2, 6, 12,.6);border:1px solid rgba(41, 129, 245,.3)}
            .fl-campo:focus-within{border-color:#2981f5;box-shadow:0 0 0 4px rgba(41, 129, 245,.15)}
            .fl-campo i{color:#579df8}
            .fl-campo input{flex:1;min-width:0;height:100%;border:0;outline:0;background:transparent;color:#fff;font:700 15px Nunito,sans-serif}
            .fl-campo button{border:0;background:none;color:#579df8;cursor:pointer;font-size:16px}
            .fl-erro{display:none;margin:4px 0 8px;padding:10px 12px;border-radius:12px;background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.4);color:#fecaca;font-size:13px;font-weight:700}
            .fl-erro.on{display:block}
            .fl-entrar{width:100%;height:52px;margin-top:6px;border:0;border-radius:15px;background:linear-gradient(110deg,#2164bc,#176dde 50%,#2161b5);color:#fff;font:900 14.5px Nunito,sans-serif;letter-spacing:.4px;cursor:pointer;box-shadow:0 14px 30px -12px rgba(41, 129, 245,1)}
            .fl-entrar:disabled{opacity:.6;cursor:wait}
            .fl-links{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:14px;font-size:13px;font-weight:700}
            .fl-links a{color:#b4d4fe;text-decoration:none}
            .fl-links a:hover{text-decoration:underline}
            .fl-aviso{display:flex;gap:10px;align-items:center;margin:0 0 12px;padding:12px 14px;border-radius:14px;background:rgba(34,211,238,.08);border:1px solid rgba(34,211,238,.35);color:#cffafe;font:700 13.5px Nunito,sans-serif}`;
          document.head.appendChild(css);
          caixa = document.createElement("div");
          caixa.className = "fl-fundo";
          caixa.setAttribute("role", "dialog");
          caixa.setAttribute("aria-modal", "true");
          caixa.setAttribute("aria-labelledby", "flTitulo");
          const volta = encodeURIComponent(VOLTA);
          caixa.innerHTML = `
            <form class="fl-caixa" novalidate>
              <button type="button" class="fl-x" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
              <div class="fl-ic"><i class="bi bi-chat-heart"></i></div>
              <h3 id="flTitulo">ENTRE PARA PUBLICAR</h3>
              <p>Seu comentário já está guardado. Entre na sua conta GrapeDev e ele é publicado na hora, sem sair desta página.</p>
              <div class="fl-campo"><i class="bi bi-envelope"></i><input type="email" id="flEmail" placeholder="seu@email.com" autocomplete="email" required></div>
              <div class="fl-campo"><i class="bi bi-lock"></i><input type="password" id="flSenha" placeholder="Sua senha" autocomplete="current-password" required><button type="button" class="fl-olho" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button></div>
              <div class="fl-erro" role="alert"></div>
              <button type="submit" class="fl-entrar">ENTRAR E PUBLICAR</button>
              <div class="fl-links">
                <a href="/grapedev/backend/auth/cadastro.php?redirect=${volta}">Ainda não tem conta? <b>Criar conta</b></a>
                <a href="/grapedev/backend/auth/esqueci_senha.php">Esqueci a senha</a>
              </div>
            </form>`;
          document.body.appendChild(caixa);
          caixa.addEventListener("click", (e) => { if (e.target === caixa || e.target.closest(".fl-x")) fechar(); });
          document.addEventListener("keydown", (e) => { if (e.key === "Escape") fechar(); });
          caixa.querySelector(".fl-olho").addEventListener("click", () => {
            const s = caixa.querySelector("#flSenha");
            s.type = s.type === "password" ? "text" : "password";
            caixa.querySelector(".fl-olho i").className = s.type === "password" ? "bi bi-eye" : "bi bi-eye-slash";
          });
          caixa.querySelector("form").addEventListener("submit", entrar);
          return caixa;
        }

        function abrir() {
          montar().classList.add("on");
          setTimeout(() => caixa.querySelector("#flEmail").focus(), 80);
        }
        function fechar() {
          if (caixa) caixa.classList.remove("on");
        }
        function erro(msg) {
          const e = caixa.querySelector(".fl-erro");
          e.textContent = msg || "";
          e.classList.toggle("on", !!msg);
        }

        async function entrar(ev) {
          ev.preventDefault();
          erro("");
          const botao = caixa.querySelector(".fl-entrar");
          botao.disabled = true;
          botao.textContent = "ENTRANDO…";
          try {
            const r = await fetch("/grapedev/backend/auth/login_rapido.php", {
              method: "POST",
              credentials: "same-origin",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({ email: caixa.querySelector("#flEmail").value.trim(), senha: caixa.querySelector("#flSenha").value }),
            });
            const j = await r.json().catch(() => ({ sucesso: false, mensagem: "O servidor não respondeu direito." }));
            if (!j.sucesso) throw new Error(j.mensagem || "Não foi possível entrar.");
            // agora logado: pega o novo token e publica o comentário guardado
            await carregarComentarios();
            const rascunho = ler();
            if (rascunho && usuarioLogadoId !== null) {
              const resultado = await enviarAcaoFeedback({ acao: "criar", comentario: rascunho.comentario, rating: rascunho.nota });
              limpar();
              feedbackComentario.value = "";
              charCount.textContent = "0 / 1500";
              atualizarEstrelas(0);
              fechar();
              alert(resultado.mensagem || "Avaliação publicada com sucesso!");
            } else {
              fechar();
            }
            // o resto da página (menu, botão Login) passa a mostrar a conta
            setTimeout(() => location.reload(), 300);
          } catch (e) {
            erro(e.message);
          } finally {
            botao.disabled = false;
            botao.textContent = "ENTRAR E PUBLICAR";
          }
        }

        /* voltou da página de login/cadastro: o comentário continua escrito */
        function restaurar() {
          const r = ler();
          if (!r) return;
          if (!feedbackComentario.value) feedbackComentario.value = r.comentario || "";
          charCount.textContent = feedbackComentario.value.length + " / 1500";
          if (r.nota) atualizarEstrelas(r.nota);
          if (usuarioLogadoId !== null) {
            const form = feedbackSubmit.parentElement;
            if (form && !document.getElementById("flAviso")) {
              const aviso = document.createElement("div");
              aviso.id = "flAviso";
              aviso.className = "fl-aviso";
              aviso.innerHTML = '<i class="bi bi-check2-circle"></i> Você entrou! Seu comentário está pronto, é só clicar em "Publicar avaliação".';
              form.insertBefore(aviso, feedbackSubmit);
              montar(); // carrega o estilo do aviso
            }
            document.getElementById("avaliacoes")?.scrollIntoView({ behavior: "smooth" });
          }
        }

        return { guardar, limpar, abrir, fechar, restaurar };
      })();

      feedbackSubmit.addEventListener("click", async () => {
        const comentario = feedbackComentario.value.trim();
        if (!comentario) {
          alert("Escreva seu comentário.");
          feedbackComentario.focus();
          return;
        }
        if (rating < 1 || rating > 5) {
          alert("Escolha uma avaliação de 1 a 5 estrelas.");
          return;
        }
        const anonimo = !!(feedbackAnonimo && feedbackAnonimo.checked);
        // Sem login e sem "anônimo": guarda o comentário e abre o login AQUI MESMO (sem sair da página)
        if (usuarioLogadoId === null && !anonimo) {
          FeedbackLogin.guardar(comentario, rating);
          FeedbackLogin.abrir();
          return;
        }

        feedbackSubmit.disabled = true;
        try {
          const resultado = await enviarAcaoFeedback({ acao: "criar", comentario, rating, anonimo });
          feedbackComentario.value = "";
          charCount.textContent = "0 / 1500";
          atualizarEstrelas(0);
          FeedbackLogin.limpar();
          alert(resultado.mensagem || "Avaliação publicada com sucesso!");
        } catch (erro) {
          alert(erro.message);
        } finally {
          feedbackSubmit.disabled = false;
        }
      });

      commentsList.addEventListener("click", async (evento) => {
        const botao = evento.target.closest("button[data-action]");
        if (!botao || botao.disabled) return;

        const id = Number(botao.dataset.id);
        const acao = botao.dataset.action;
        const card = botao.closest(".comment-card");
        if (!card || !Number.isInteger(id) || id <= 0) return;
        if (!card.classList.contains("is-mine")) return;

        // Proteção visual adicional; a API também precisa validar a propriedade no servidor.
        if (usuarioLogadoId === null) return;

        if (acao === "excluir") {
          if (!confirm("Tem certeza de que deseja excluir sua avaliação?")) return;
          botao.disabled = true;
          try {
            const resultado = await enviarAcaoFeedback({ acao: "excluir", id });
            alert(resultado.mensagem || "Avaliação excluída.");
          } catch (erro) {
            alert(erro.message);
            botao.disabled = false;
          }
          return;
        }

        if (acao === "editar") {
          abrirEditor(card, id);
          return;
        }

        if (acao === "cancelar-edicao") {
          fecharEditor(card);
          return;
        }

        if (acao === "salvar-edicao") {
          const texto = card.querySelector(".comment-edit-text").value.trim();
          const nota = Number(card.querySelector(".comment-edit-stars").dataset.valor);
          if (!texto) { alert("O comentário não pode ficar vazio."); return; }
          if (nota < 1 || nota > 5) { alert("Escolha uma nota de 1 a 5 estrelas."); return; }
          botao.disabled = true;
          try {
            await enviarAcaoFeedback({ acao: "editar", id, comentario: texto, rating: nota });
          } catch (erro) {
            alert(erro.message);
            botao.disabled = false;
          }
        }
      });

      function abrirEditor(card, id) {
        if (card.classList.contains("editing")) return;
        const textoEl = card.querySelector(".comment-text");
        const original = textoEl.textContent;
        const nota = Number(card.dataset.rating) || 5;
        card.classList.add("editing");
        const editor = document.createElement("div");
        editor.className = "comment-editor";
        editor.innerHTML = `
          <div class="comment-edit-stars" data-valor="${nota}" aria-label="Nova nota">
            ${[1, 2, 3, 4, 5].map((n) => `<i class="bi ${n <= nota ? "bi-star-fill" : "bi-star"}" data-n="${n}" role="button" tabindex="0" aria-label="${n} estrela${n > 1 ? "s" : ""}"></i>`).join("")}
          </div>
          <textarea class="comment-edit-text" maxlength="1500"></textarea>
          <div class="comment-actions">
            <button type="button" class="comment-save" data-action="salvar-edicao" data-id="${id}"><i class="bi bi-check2"></i> Salvar</button>
            <button type="button" class="comment-cancel" data-action="cancelar-edicao" data-id="${id}"><i class="bi bi-x"></i> Cancelar</button>
          </div>`;
        editor.querySelector("textarea").value = original;
        const caixa = editor.querySelector(".comment-edit-stars");
        const pintar = (v) => caixa.querySelectorAll("i").forEach((i) => {
          const n = Number(i.dataset.n);
          i.classList.toggle("bi-star-fill", n <= v);
          i.classList.toggle("bi-star", n > v);
        });
        caixa.addEventListener("click", (e) => {
          const i = e.target.closest("i[data-n]");
          if (!i) return;
          caixa.dataset.valor = i.dataset.n;
          pintar(Number(i.dataset.n));
        });
        caixa.addEventListener("keydown", (e) => {
          const i = e.target.closest("i[data-n]");
          if (i && (e.key === "Enter" || e.key === " ")) { e.preventDefault(); i.click(); }
        });
        textoEl.hidden = true;
        const acoes = card.querySelector(":scope > .comment-actions");
        if (acoes) acoes.hidden = true;
        textoEl.after(editor);
        const area = editor.querySelector("textarea");
        area.focus();
        area.setSelectionRange(area.value.length, area.value.length);
      }

      function fecharEditor(card) {
        card.classList.remove("editing");
        const editor = card.querySelector(".comment-editor");
        if (editor) editor.remove();
        card.querySelector(".comment-text").hidden = false;
        const acoes = card.querySelector(":scope > .comment-actions");
        if (acoes) acoes.hidden = false;
      }

      carregarComentarios().then(() => FeedbackLogin.restaurar());

      /* ================= PESQUISA ================= */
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
          ["Sobre nós", "Conheça a equipe e a história da GrapeDev.", "sobre_nos.html"],
          ["Cartão de Visita", "Conheça o cartão digital da GrapeDev.", "cartao.html"],
          ["Contato", "Entre em contato com a equipe GrapeDev.", "contato.html"],
          ["Produtos AquaFlow", "Conheça os produtos e soluções do AquaFlow.", "produtosaquaflow.html"],
          ["Cidade 3D", "Explore a cidade do AquaFlow em 3D.", "cidade_3d.html"],
          ["Dashboard", "Acesse o painel do AquaFlow.", "../../backend/dashboard/dashboard.php"],
          ["Nex", "Conheça o Nex, o assistente virtual da GrapeDev.", "nex.html"],
        ];

        function escapar(texto) {
          const div = document.createElement("div");
          div.textContent = texto;
          return div.innerHTML;
        }

        function mostrarResultados() {
          const termo = campo.value.trim().toLowerCase();
          resultados.innerHTML = "";
          if (!termo) {
            resultados.innerHTML = '<div class="search-empty">Digite algo para pesquisar no site.</div>';
            return;
          }
          const encontrados = paginas.filter((p) => p[0].toLowerCase().includes(termo) || p[1].toLowerCase().includes(termo));
          if (!encontrados.length) {
            resultados.innerHTML = '<div class="search-empty">Nenhum resultado encontrado para "' + escapar(campo.value) + '".</div>';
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
          document.body.style.overflow = "hidden";
          campo.value = "";
          mostrarResultados();
          setTimeout(() => campo.focus(), 100);
        }

        function fechar() {
          overlay.classList.remove("active");
          document.body.style.overflow = "";
          campo.value = "";
          resultados.innerHTML = "";
        }

        botao.addEventListener("click", abrir);
        fecharBotao.addEventListener("click", fechar);
        campo.addEventListener("input", mostrarResultados);
        overlay.addEventListener("click", (e) => { if (e.target === overlay) fechar(); });
        document.addEventListener("keydown", (e) => {
          if (e.key === "Escape" && overlay.classList.contains("active")) fechar();
        });
      })();

      /* ================= EFEITOS VISUAIS ================= */
      (function () {
        /* Header de vidro + barra de progresso */
        const barra = document.getElementById("scrollProgress");
        function aoRolar() {
          header.classList.toggle("scrolled", window.scrollY > 30);
          const total = document.documentElement.scrollHeight - window.innerHeight;
          barra.style.transform = "scaleX(" + (total > 0 ? window.scrollY / total : 0) + ")";
        }
        window.addEventListener("scroll", aoRolar, { passive: true });
        aoRolar();

        /* Luz que segue o mouse (cursor + cards + grades) */
        const glow = document.getElementById("cursorGlow");
        const ponteiroFino = window.matchMedia("(pointer: fine)").matches;
        let px = -9999, py = -9999, agendado = false;

        function atualizarLuz() {
          agendado = false;
          if (glow) glow.style.transform = "translate(" + px + "px," + py + "px)";
          document.querySelectorAll("[data-spot]").forEach((el) => {
            const r = el.getBoundingClientRect();
            if (r.bottom < -300 || r.top > window.innerHeight + 300) return;
            el.style.setProperty("--mx", px - r.left + "px");
            el.style.setProperty("--my", py - r.top + "px");
          });
        }

        if (ponteiroFino) {
          document.addEventListener("pointermove", (e) => {
            px = e.clientX;
            py = e.clientY;
            body.classList.add("cursor-active");
            if (!agendado) { agendado = true; requestAnimationFrame(atualizarLuz); }
          });
          window.addEventListener("scroll", () => {
            if (!agendado) { agendado = true; requestAnimationFrame(atualizarLuz); }
          }, { passive: true });
          document.addEventListener("mouseleave", () => body.classList.remove("cursor-active"));
        }

        /* Inclinação 3D */
        if (ponteiroFino && !reduzirMovimento) {
          document.querySelectorAll(".tilt").forEach((card) => {
            card.addEventListener("mousemove", (e) => {
              const r = card.getBoundingClientRect();
              const rx = ((e.clientY - r.top) / r.height - 0.5) * -8;
              const ry = ((e.clientX - r.left) / r.width - 0.5) * 8;
              card.style.transform = "perspective(1000px) rotateX(" + rx + "deg) rotateY(" + ry + "deg) translateY(-6px)";
            });
            card.addEventListener("mouseleave", () => { card.style.transform = ""; });
          });
        }

        /* Relógio do HUD */
        const relogio = document.getElementById("hudClock");
        if (relogio) {
          const tick = () => { relogio.textContent = new Date().toLocaleTimeString("pt-BR"); };
          tick();
          setInterval(tick, 1000);
        }

        /* Texto digitando */
        const alvo = document.getElementById("typedText");
        const frases = [
          "iniciando_futuro()",
          "cada_gota_conta = true",
          "if (vazamento) valvula.fechar();",
          "while (agua.corre) sensor.medir();",
          "esp32.conectar(\"grapedev.com.br\")",
          "litros_desperdicados = 0",
          "await nex.acordar()",
          "SELECT litros FROM leituras;",
          "git commit -m \"menos agua no ralo\"",
          "cidade3d.luzes.ligar()",
          "return agua.economizada;",
        ];
        if (alvo) {
          // digita, espera, apaga e passa para a próxima (no PC e no celular)
          let f = 0, c = 0, apagando = false, ultimaTecla = 0;
          const letras = (s) => Array.from(s);          // não quebra emoji ao meio
          (function digitar() {
            const frase = letras(frases[f]);
            c += apagando ? -1 : 1;
            alvo.textContent = frase.slice(0, c).join("");
            ultimaTecla = performance.now();
            let espera = apagando ? 32 : 60 + Math.random() * 45;    // digitando num ritmo natural
            if (!apagando && c >= frase.length) { apagando = true; espera = 3500; }   // frase fica uns segundos na tela
            else if (apagando && c <= 0) { apagando = false; c = 0; f = (f + 1) % frases.length; espera = 900; }
            setTimeout(digitar, espera);
          })();

          // cursor piscando igual terminal (por JS: pisca até no celular com economia de bateria)
          const cursor = alvo.parentElement && alvo.parentElement.querySelector(".caret");
          if (cursor) {
            cursor.style.animation = "none";
            let aceso = true;
            setInterval(() => {
              if (performance.now() - ultimaTecla < 400) aceso = true;   // fica aceso enquanto digita
              else aceso = !aceso;
              cursor.style.opacity = aceso ? "1" : "0";
            }, 400);
          }
        }

        /* Bolhas no AquaFlow */
        const bolhas = document.getElementById("bubbles");
        if (bolhas && !reduzirMovimento) {
          for (let i = 0; i < 18; i++) {
            const b = document.createElement("span");
            const tamanho = 6 + Math.random() * 22;
            b.style.width = b.style.height = tamanho + "px";
            b.style.left = Math.random() * 100 + "%";
            b.style.animationDuration = 9 + Math.random() * 12 + "s";
            b.style.animationDelay = -Math.random() * 20 + "s";
            bolhas.appendChild(b);
          }
        }

        /* Rede de partículas no hero */
        const canvas = document.getElementById("heroCanvas");
        if (canvas && !reduzirMovimento) {
          const ctx = canvas.getContext("2d");
          const hero = canvas.parentElement;
          let pontos = [], w = 0, h = 0, visivel = true;
          const mouse = { x: -9999, y: -9999 };

          function redimensionar() {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            w = hero.clientWidth;
            h = hero.clientHeight;
            canvas.width = w * dpr;
            canvas.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const qtd = Math.min(90, Math.floor((w * h) / 16000));
            pontos = Array.from({ length: qtd }, () => ({
              x: Math.random() * w,
              y: Math.random() * h,
              vx: (Math.random() - 0.5) * 0.35,
              vy: (Math.random() - 0.5) * 0.35,
              r: Math.random() * 1.6 + 0.4,
            }));
          }

          hero.addEventListener("mousemove", (e) => {
            const r = hero.getBoundingClientRect();
            mouse.x = e.clientX - r.left;
            mouse.y = e.clientY - r.top;
          });
          hero.addEventListener("mouseleave", () => { mouse.x = mouse.y = -9999; });
          new IntersectionObserver((ent) => { visivel = ent[0].isIntersecting; }).observe(hero);

          function desenhar() {
            requestAnimationFrame(desenhar);
            if (!visivel) return;
            ctx.clearRect(0, 0, w, h);
            const cor = body.classList.contains("light") ? "30, 107, 255" : "70, 150, 255";

            for (let i = 0; i < pontos.length; i++) {
              const p = pontos[i];
              p.x += p.vx;
              p.y += p.vy;
              if (p.x < 0 || p.x > w) p.vx *= -1;
              if (p.y < 0 || p.y > h) p.vy *= -1;

              const dm = Math.hypot(p.x - mouse.x, p.y - mouse.y);
              if (dm < 140) {
                ctx.strokeStyle = "rgba(0, 217, 255," + (1 - dm / 140) * 0.6 + ")";
                ctx.lineWidth = 0.9;
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
                ctx.lineTo(mouse.x, mouse.y);
                ctx.stroke();
              }

              for (let j = i + 1; j < pontos.length; j++) {
                const q = pontos[j];
                const d = Math.hypot(p.x - q.x, p.y - q.y);
                if (d < 110) {
                  ctx.strokeStyle = "rgba(" + cor + "," + (1 - d / 110) * 0.25 + ")";
                  ctx.lineWidth = 0.6;
                  ctx.beginPath();
                  ctx.moveTo(p.x, p.y);
                  ctx.lineTo(q.x, q.y);
                  ctx.stroke();
                }
              }

              ctx.fillStyle = "rgba(" + cor + ",0.9)";
              ctx.beginPath();
              ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
              ctx.fill();
            }
          }

          redimensionar();
          window.addEventListener("resize", redimensionar);
          desenhar();
        }

        /* Contador animado (litros) */
        function animarContador(el) {
          const alvoNum = Number(el.dataset.count) || 0;
          if (reduzirMovimento) { el.textContent = alvoNum; return; }
          const inicio = performance.now();
          (function passo(agora) {
            const t = Math.min(1, (agora - inicio) / 1800);
            el.textContent = Math.round(alvoNum * (1 - Math.pow(1 - t, 3)));
            if (t < 1) requestAnimationFrame(passo);
            else {
              let atual = alvoNum;
              setInterval(() => { atual += Math.floor(Math.random() * 3); el.textContent = atual; }, 2600);
            }
          })(inicio);
        }

        /* Revelar ao rolar */
        const revelar = document.querySelectorAll("[data-reveal]");
        const contadores = document.querySelectorAll("[data-count]");
        if ("IntersectionObserver" in window && !reduzirMovimento) {
          const obs = new IntersectionObserver((entradas) => {
            entradas.forEach((ent) => {
              if (!ent.isIntersecting) return;
              ent.target.classList.add("visible");
              obs.unobserve(ent.target);
              setTimeout(() => { ent.target.style.transitionDelay = ""; }, 1200);
              ent.target.querySelectorAll("[data-count]").forEach(animarContador);
            });
          }, { threshold: 0.15 });
          revelar.forEach((el) => {
            const irmaos = Array.from(el.parentElement.querySelectorAll(":scope > [data-reveal]"));
            el.classList.add("reveal");
            el.style.transitionDelay = Math.max(0, irmaos.indexOf(el)) * 0.1 + "s";
            obs.observe(el);
          });
        } else {
          contadores.forEach(animarContador);
        }
      })();
    </script>
    <script src="../js/grapedev-tour.js?v=3"></script>
    <script>
      // acabou de entrar na conta: continua aqui e mostra onde fica o dashboard
      (function () {
        if (!/[?&]logou=1/.test(location.search)) return;
        try { history.replaceState(null, "", location.pathname + location.hash); } catch (e) {}
        var btn = document.getElementById("atalhoDashboard");
        if (!btn) return;
        btn.classList.add("destaque");
        var aviso = document.createElement("div");
        aviso.className = "dash-aviso";
        aviso.innerHTML = "<strong>Pronto, você entrou!</strong><br>Seu dashboard fica neste botão aqui em cima, sempre à vista.";
        document.body.appendChild(aviso);
        var r = btn.getBoundingClientRect();
        aviso.style.top = (r.bottom + 14) + "px";
        aviso.style.right = Math.max(12, window.innerWidth - r.right - 40) + "px";
        requestAnimationFrame(function () { aviso.classList.add("on"); });
        setTimeout(function () { aviso.classList.remove("on"); setTimeout(function () { aviso.remove(); }, 400); }, 7000);
        aviso.addEventListener("click", function () { aviso.remove(); });
      })();
    </script>
    <script>
      GrapeTour.iniciar({
        id: "home-v2",   // tour atualizado: aparece de novo uma vez para quem já tinha visto
        passos: [
          { alvo: null, titulo: "Oi, eu sou o Nex!", texto: "Vou te mostrar o site da GrapeDev em menos de um minuto. Use as setas do teclado ou os botões para avançar." },
          { alvo: "#header .menu", titulo: "Menu principal", texto: "Daqui você vai para o AquaFlow, Sobre nós (com o vídeo onde eu apresento a equipe), Cartão de Visita e Contato." },
          { alvo: "#afs .afs-palco|#afs", titulo: "A história da gota", texto: "Role devagar por aqui: a animação acompanha a sua rolagem e mostra o AquaFlow funcionando — o sensor mede, e se vazar, a válvula fecha. Subindo, ela volta." },
          { alvo: "#projetos .section-head|#projetos", titulo: "AquaFlow", texto: "Nosso projeto: monitoramento inteligente de água com ESP32, sensor de fluxo, válvula remota e alertas de vazamento." },
          { alvo: "a[href*='dashboard.php'].btn|#projetos .btn", titulo: "Dashboard", texto: "Consumo em tempo real, gráficos, alertas e o botão para abrir ou fechar a válvula à distância." },
          { alvo: "a[href='cidade_3d.html']", titulo: "Cidade 3D", texto: "Uma cidade inteira com o AquaFlow instalado, com telões e luzes à noite. Dá para explorar com o mouse ou com gestos das mãos pela câmera." },
          { alvo: ".nex-button", titulo: "Minha página", texto: "Bata uma palma ou clique no abajur para me acordar. Depois é só falar \"Nex, ...\" — por exemplo \"Nex, abre meu dashboard\". O que eu abrir aparece ali mesmo, e eu continuo ouvindo pela ilha no topo da tela." },
          { alvo: "#searchButton", titulo: "Pesquisa", texto: "Procure qualquer página do site por aqui." },
          { alvo: "#profileTrigger|.header-actions .login", titulo: "Sua conta", texto: "Entre ou crie sua conta para usar o dashboard e o app. Depois de entrar, você continua aqui no site. Esqueceu a senha? Dá para recuperar pelo e-mail." },
          { alvo: "#atalhoDashboard|#profileTrigger|.header-actions .login", titulo: "Seu dashboard", texto: "Com a conta aberta, o botão Dashboard fica sempre aqui em cima: consumo, gastos, alertas e a válvula do AquaFlow. Também dá para pedir para mim: \"Nex, abre meu dashboard\"." },
          { alvo: "#themeButton", titulo: "Tema claro ou escuro", texto: "Clique na uva: o site troca de tema com uma animação saindo dela." },
          { alvo: ".fb-anon|#avaliacoes .section-head|#avaliacoes", titulo: "Avaliações", texto: "Dê estrelas e comente. Não quer aparecer? Marque \"Publicar como anônimo\" — nem precisa fazer login." },
          { alvo: null, titulo: "App AquaFlow", texto: "No Catálogo tem o app para Android: baixe o APK ou aponte a câmera para o QR code. Ele usa a mesma conta do site." },
          { alvo: "#gtAjuda", titulo: "Pronto!", texto: "Quer ver de novo? É só clicar neste botão. Bom passeio pela GrapeDev!" },
        ],
      });
    </script>
      <script src="../js/loja.js?v=3"></script>
    <script src="../js/tema.js?v=1"></script>
  </body>
</html>
