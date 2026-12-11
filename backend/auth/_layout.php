<?php
/*
 * Moldura comum das telas de conta (login, cadastro, recuperação).
 * Uso: authTopo('Título da aba', 'Tag', 'LINHA 1', 'LINHA 2', 'Texto'); ... authRodape();
 */

if (!function_exists('e')) {
    function e($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

function authTopo(string $tituloAba, string $tag, string $linha1, string $linha2, string $texto): void
{
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloAba) ?> · GrapeDev</title>
    <link rel="icon" href="/grapedev/storage/images/icone_uva_sem_fundo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@400;600;700;800;900&family=Orbitron:wght@600;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/grapedev/public/css/auth.css">
</head>
<body>
    <div class="au-grade" aria-hidden="true"></div>
    <div class="au">
        <aside class="au-visual">
            <div class="au-topo">
                <a class="au-marca" href="/grapedev/public/pages/home.php">
                    <img src="/grapedev/storage/images/icone_uva_sem_fundo.png" alt="">
                    GRAPEDEV
                </a>
                <a class="au-voltar" href="/grapedev/public/pages/home.php"><i class="bi bi-arrow-left"></i> Voltar ao site</a>
            </div>
            <div class="au-chamada">
                <span class="au-tag"><?= e($tag) ?></span>
                <h1><?= e($linha1) ?><span><?= e($linha2) ?></span></h1>
                <p><?= e($texto) ?></p>
            </div>
            <div class="au-rodape">
                <span><i class="bi bi-shield-lock"></i> Senhas criptografadas</span>
                <span><i class="bi bi-droplet-half"></i> AquaFlow</span>
                <span><i class="bi bi-stars"></i> Nex</span>
            </div>
            <span class="au-anel" aria-hidden="true"></span>
            <span class="au-anel a2" aria-hidden="true"></span>
            <img class="au-nex" src="/grapedev/storage/expressoes/Nex.png" alt="" aria-hidden="true">
        </aside>
        <main class="au-lado">
            <div class="au-card">
    <?php
}

function authRodape(string $scripts = ''): void
{
    ?>
            </div>
        </main>
    </div>
    <script>
        // mostrar/ocultar senha
        document.querySelectorAll(".au-olho").forEach(function (b) {
            b.addEventListener("click", function () {
                var campo = document.getElementById(b.dataset.alvo);
                var mostrar = campo.type === "password";
                campo.type = mostrar ? "text" : "password";
                b.innerHTML = mostrar ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
                b.setAttribute("aria-label", mostrar ? "Ocultar senha" : "Mostrar senha");
            });
        });
        // força da senha
        window.forcaSenha = function (s) {
            var n = 0;
            if (s.length >= 8) n++;
            if (/[a-z]/.test(s) && /[A-Z]/.test(s)) n++;
            if (/\d/.test(s)) n++;
            if (/[^A-Za-z0-9]/.test(s) || s.length >= 12) n++;
            return s ? Math.max(1, n) : 0;
        };
        document.querySelectorAll("[data-forca]").forEach(function (campo) {
            var barra = document.getElementById(campo.dataset.forca);
            campo.addEventListener("input", function () { barra.dataset.n = window.forcaSenha(campo.value); });
        });
        // evita duplo envio
        document.querySelectorAll("form[data-trava]").forEach(function (f) {
            f.addEventListener("submit", function () {
                var b = f.querySelector("button[type=submit]");
                if (b) setTimeout(function () { b.disabled = true; }, 0);
            });
        });
    </script>
    <?= $scripts ?>
</body>
</html>
    <?php
}

/** Campo de senha com olho e (opcional) barra de força. */
function campoSenha(string $id, string $nome, string $rotulo, string $placeholder, string $autocomplete, bool $forca = false): void
{
    ?>
    <div class="au-campo">
        <label for="<?= e($id) ?>"><?= e($rotulo) ?></label>
        <div class="au-input">
            <i class="bi bi-lock"></i>
            <input id="<?= e($id) ?>" name="<?= e($nome) ?>" type="password" autocomplete="<?= e($autocomplete) ?>"
                   placeholder="<?= e($placeholder) ?>" required <?= $forca ? 'minlength="8" data-forca="forca_' . e($id) . '"' : '' ?>>
            <button type="button" class="au-olho" data-alvo="<?= e($id) ?>" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
        </div>
        <?php if ($forca): ?>
            <div class="au-forca" id="forca_<?= e($id) ?>" data-n="0"><span></span><span></span><span></span><span></span></div>
            <div class="au-dica">Mínimo de 8 caracteres, com letras e números.</div>
        <?php endif; ?>
    </div>
    <?php
}

/** Regra de senha usada no cadastro e na redefinição. Retorna mensagem de erro ou ''. */
function validarSenhaNova(string $senha, string $confirmar): string
{
    if (strlen($senha) < 8) return 'A senha deve ter pelo menos 8 caracteres.';
    if (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) return 'A senha precisa ter letras e números.';
    if ($senha !== $confirmar) return 'As senhas não conferem.';
    return '';
}
