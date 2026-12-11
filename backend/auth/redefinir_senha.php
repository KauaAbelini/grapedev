<?php
/*
 * ESQUECI MINHA SENHA — passo 2
 * Entra pelo link do e-mail (?token=...) ou com e-mail + código de 6 dígitos.
 * Só depois de validar mostra o formulário da nova senha.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/recuperacao.php';

iniciarSessao();

if (empty($_SESSION['csrf_recuperar'])) {
    $_SESSION['csrf_recuperar'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_recuperar'];

$erro = '';
$etapa = 'codigo';          // codigo | senha | invalido
$email = trim((string) ($_POST['email'] ?? $_GET['email'] ?? $_SESSION['recuperar_email'] ?? ''));
$token = (string) ($_GET['token'] ?? '');

function csrfOk(string $csrf): bool
{
    return hash_equals($csrf, (string) ($_POST['csrf'] ?? ''));
}

// 1) Chegou pelo link do e-mail
if ($token !== '') {
    $pedido = recuperacaoPorToken($conexao, $token);
    if ($pedido) {
        $_SESSION['recuperar_pedido'] = ['id' => (int) $pedido['id'], 'usuario_id' => (int) $pedido['usuario_id'], 'email' => $pedido['email'], 'ate' => time() + 900];
        // tira o token da barra de endereço
        header('Location: redefinir_senha.php');
        exit;
    }
    $etapa = 'invalido';
}

$liberado = $_SESSION['recuperar_pedido'] ?? null;
if ($liberado && $liberado['ate'] < time()) {
    unset($_SESSION['recuperar_pedido']);
    $liberado = null;
}
if ($liberado && $etapa !== 'invalido') {
    $etapa = 'senha';
    $email = $liberado['email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');

    if (!csrfOk($csrf)) {
        $erro = 'Sessão expirada. Atualize a página e tente de novo.';

    } elseif ($acao === 'codigo') {
        // 2) Validou com e-mail + código
        $codigo = preg_replace('/\D/', '', (string) ($_POST['codigo'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Digite o e-mail cadastrado.';
        } else {
            [$pedido, $erro] = recuperacaoPorCodigo($conexao, $email, $codigo);
            if ($pedido) {
                $_SESSION['recuperar_pedido'] = ['id' => (int) $pedido['id'], 'usuario_id' => (int) $pedido['usuario_id'], 'email' => $pedido['email'], 'ate' => time() + 900];
                header('Location: redefinir_senha.php');
                exit;
            }
        }

    } elseif ($acao === 'senha' && $liberado) {
        // 3) Grava a nova senha
        $senha = (string) ($_POST['senha'] ?? '');
        $confirmar = (string) ($_POST['confirmar'] ?? '');
        $erro = validarSenhaNova($senha, $confirmar);

        if ($erro === '') {
            // confere de novo se o pedido continua aberto (uso único)
            $st = $conexao->prepare("SELECT id FROM recuperacao_senha WHERE id = ? AND usado_em IS NULL AND expira_em > NOW() LIMIT 1");
            $pid = (int) $liberado['id'];
            $st->bind_param('i', $pid);
            $st->execute();
            $aberto = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$aberto) {
                unset($_SESSION['recuperar_pedido']);
                $etapa = 'invalido';
            } elseif (recuperacaoConcluir($conexao, $liberado, $senha)) {
                unset($_SESSION['recuperar_pedido'], $_SESSION['recuperar_email']);
                $_SESSION['csrf_recuperar'] = bin2hex(random_bytes(32));
                header('Location: login.php?senha=alterada&email=' . urlencode($liberado['email']));
                exit;
            } else {
                $erro = 'Não foi possível salvar a nova senha. Tente novamente.';
            }
        }
    }
}

authTopo(
    'Nova senha',
    'Recuperação segura',
    'NOVA',
    'SENHA.',
    'Crie uma senha forte: pelo menos 8 caracteres, misturando letras e números. Depois é só entrar normalmente.'
);

if ($etapa === 'invalido'): ?>
    <div class="au-sucesso">
        <div class="au-icone" style="background:rgba(248,113,113,.1);border-color:rgba(248,113,113,.5);color:#f87171;box-shadow:none;"><i class="bi bi-link-45deg"></i></div>
        <h2>LINK EXPIRADO</h2>
        <p class="au-sub">Esse link já foi usado ou passou dos <?= RECUP_VALIDADE_MIN ?> minutos de validade. Peça um novo, leva só alguns segundos.</p>
    </div>
    <a class="au-botao" style="display:grid;place-items:center;text-decoration:none;" href="esqueci_senha.php?email=<?= urlencode($email) ?>">PEDIR NOVO LINK</a>

<?php elseif ($etapa === 'senha'): ?>
    <h2>CRIAR NOVA SENHA</h2>
    <p class="au-sub">Conta: <strong><?= e($email) ?></strong></p>

    <?php if ($erro !== ''): ?>
        <div class="au-alerta erro" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($erro) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="redefinir_senha.php" data-trava>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="acao" value="senha">
        <input type="email" name="usuario" value="<?= e($email) ?>" autocomplete="username" hidden>
        <?php campoSenha('senha', 'senha', 'Nova senha', 'Mínimo de 8 caracteres', 'new-password', true); ?>
        <?php campoSenha('confirmar', 'confirmar', 'Repita a nova senha', 'Digite de novo', 'new-password'); ?>
        <div class="au-dica" id="conferir" style="margin:-6px 0 14px;"></div>
        <button type="submit" class="au-botao">SALVAR NOVA SENHA</button>
    </form>

<?php else: ?>
    <h2>DIGITE O CÓDIGO</h2>
    <p class="au-sub">Enviamos um código de 6 dígitos para o seu e-mail. Ele vale por <?= RECUP_VALIDADE_MIN ?> minutos.</p>

    <?php if ($erro !== ''): ?>
        <div class="au-alerta erro" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($erro) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="redefinir_senha.php" data-trava id="formCodigo">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="acao" value="codigo">
        <input type="hidden" name="codigo" id="codigoFinal">
        <div class="au-campo">
            <label for="email">E-mail</label>
            <div class="au-input">
                <i class="bi bi-envelope"></i>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="seu@email.com" value="<?= e($email) ?>" required>
            </div>
        </div>
        <label style="display:block;margin-bottom:7px;color:var(--lilas);font-size:13px;font-weight:800;">Código</label>
        <div class="au-codigo" id="codigo">
            <?php for ($i = 0; $i < 6; $i++): ?>
                <input inputmode="numeric" maxlength="1" aria-label="Dígito <?= $i + 1 ?>" <?= $i === 0 ? 'autocomplete="one-time-code"' : '' ?>>
            <?php endfor; ?>
        </div>
        <button type="submit" class="au-botao">VALIDAR CÓDIGO</button>
    </form>
    <div class="au-rodape-card">
        Não recebeu? <a class="au-link" href="esqueci_senha.php?email=<?= urlencode($email) ?>">Enviar outro código</a>
    </div>
<?php endif;

authRodape(<<<'JS'
<script>
(function () {
    // caixinhas do código: pula sozinho, aceita colar
    var caixa = document.getElementById("codigo");
    if (caixa) {
        var ins = Array.prototype.slice.call(caixa.querySelectorAll("input"));
        var juntar = function () { document.getElementById("codigoFinal").value = ins.map(function (i) { return i.value; }).join(""); };
        ins.forEach(function (inp, i) {
            inp.addEventListener("input", function () {
                var d = inp.value.replace(/\D/g, "");
                if (d.length > 1) {
                    d.split("").slice(0, 6 - i).forEach(function (c, k) { ins[i + k].value = c; });
                    ins[Math.min(5, i + d.length)].focus();
                } else {
                    inp.value = d;
                    if (d && ins[i + 1]) ins[i + 1].focus();
                }
                juntar();
                if (ins.every(function (x) { return x.value; })) document.getElementById("formCodigo").requestSubmit();
            });
            inp.addEventListener("keydown", function (e) {
                if (e.key === "Backspace" && !inp.value && ins[i - 1]) ins[i - 1].focus();
            });
        });
        document.getElementById("formCodigo").addEventListener("submit", juntar);
        var email = document.getElementById("email");
        (email.value ? ins[0] : email).focus();
    }
    // confere se as senhas batem
    var s = document.getElementById("senha"), c = document.getElementById("confirmar"), out = document.getElementById("conferir");
    if (s && c && out) {
        var ver = function () {
            if (!c.value) { out.textContent = ""; return; }
            var ok = s.value === c.value;
            out.textContent = ok ? "✓ As senhas conferem" : "As senhas ainda não conferem";
            out.className = "au-dica" + (ok ? "" : " erro");
        };
        s.addEventListener("input", ver); c.addEventListener("input", ver);
        s.focus();
    }
})();
</script>
JS);
