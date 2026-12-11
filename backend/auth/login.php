<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/_layout.php';

iniciarSessao();

$redirect = destinoSeguro(
    $_GET['redirect']
    ?? $_POST['redirect']
    ?? (rtrim((string)preg_replace('#/backend/auth/[^/]*$#', '', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/public/pages/home.php?logou=1')   // depois de entrar, continua no site (o atalho do dashboard fica à vista)
);

if (isset($_SESSION['usuario_id'])) {
    header('Location: ' . $redirect);
    exit;
}

$erro = '';
$aviso = '';
$email = trim((string) ($_GET['email'] ?? ''));

if (($_GET['senha'] ?? '') === 'alterada') {
    $aviso = 'Senha alterada com sucesso! Entre com a nova senha.';
}

// Limite de tentativas: 5 erros seguidos = espera de 2 minutos.
$_SESSION['login_falhas'] = $_SESSION['login_falhas'] ?? 0;
$_SESSION['login_bloqueio'] = $_SESSION['login_bloqueio'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if (time() < (int) $_SESSION['login_bloqueio']) {
        $falta = (int) $_SESSION['login_bloqueio'] - time();
        $erro = "Muitas tentativas. Tente de novo em {$falta} segundos.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Digite um e-mail válido.';

    } elseif ($senha === '') {
        $erro = 'Digite sua senha.';

    } else {

        $stmt = $conexao->prepare(
            "SELECT
                id, nome, email, senha, cidade, telefone,
                tipo_usuario, tipo_imovel, endereco, numero,
                bairro, cep, empresa, tipo_estabelecimento
             FROM usuarios
             WHERE email = ?
             LIMIT 1"
        );

        if (!$stmt) {
            error_log('Erro ao preparar login: ' . $conexao->error);
            $erro = 'Não foi possível realizar o login. Tente novamente.';

        } else {

            $stmt->bind_param('s', $email);
            $stmt->execute();
            $usuario = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $senhaOk = false;

            if ($usuario) {
                $senhaBanco = (string) $usuario['senha'];
                $senhaOk = password_verify($senha, $senhaBanco);

                // Migração de senhas antigas em texto puro.
                if (!$senhaOk && $senhaBanco !== '' && hash_equals($senhaBanco, $senha)) {
                    $senhaOk = true;
                    $novoHash = password_hash($senha, PASSWORD_DEFAULT);
                    $up = $conexao->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                    if ($up) {
                        $idUsuario = (int) $usuario['id'];
                        $up->bind_param('si', $novoHash, $idUsuario);
                        $up->execute();
                        $up->close();
                    }
                }
            }

            if (!$usuario || !$senhaOk) {

                $_SESSION['login_falhas']++;
                if ($_SESSION['login_falhas'] >= 5) {
                    $_SESSION['login_bloqueio'] = time() + 120;
                    $_SESSION['login_falhas'] = 0;
                }
                $erro = 'E-mail ou senha incorretos.';

            } else {

                session_regenerate_id(true);
                $_SESSION['login_falhas'] = 0;

                $_SESSION['usuario_id'] = (int) $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_cidade'] = $usuario['cidade'];
                $_SESSION['usuario_telefone'] = $usuario['telefone'];
                $_SESSION['usuario_tipo'] = $usuario['tipo_usuario'];
                $_SESSION['usuario_tipo_imovel'] = $usuario['tipo_imovel'] ?? '';
                $_SESSION['usuario_endereco'] = $usuario['endereco'] ?? '';
                $_SESSION['usuario_numero'] = $usuario['numero'] ?? '';
                $_SESSION['usuario_bairro'] = $usuario['bairro'] ?? '';
                $_SESSION['usuario_cep'] = $usuario['cep'] ?? '';
                $_SESSION['usuario_empresa'] = $usuario['empresa'] ?? '';
                $_SESSION['usuario_tipo_estabelecimento'] = $usuario['tipo_estabelecimento'] ?? '';

                header('Location: ' . $redirect);
                exit;
            }
        }
    }
}

$cadastroUrl = '/grapedev/backend/auth/cadastro.php?redirect=' . urlencode($redirect);
$esqueciUrl = '/grapedev/backend/auth/esqueci_senha.php' . ($email !== '' ? '?email=' . urlencode($email) : '');

authTopo(
    'Entrar',
    'Grape Account',
    'BEM-VINDO',
    'DE VOLTA.',
    'Entre para acompanhar o consumo de água no AquaFlow, conversar com o Nex e acessar tudo da GrapeDev em um só lugar.'
);
?>
    <h2>ENTRAR</h2>
    <p class="au-sub">Use o e-mail e a senha da sua conta GrapeDev.</p>

    <?php if ($aviso !== ''): ?>
        <div class="au-alerta ok" role="status"><i class="bi bi-check-circle-fill"></i><span><?= e($aviso) ?></span></div>
    <?php endif; ?>
    <?php if ($erro !== ''): ?>
        <div class="au-alerta erro" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($erro) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="" data-trava novalidate>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

        <div class="au-campo">
            <label for="email">E-mail</label>
            <div class="au-input">
                <i class="bi bi-envelope"></i>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="seu@email.com"
                       value="<?= e($email) ?>" required <?= $email === '' ? 'autofocus' : '' ?>>
            </div>
        </div>

        <?php campoSenha('senha', 'senha', 'Senha', 'Digite sua senha', 'current-password'); ?>

        <div class="au-entre">
            <label class="au-check"><input type="checkbox" id="lembrar"> Lembrar meu e-mail</label>
            <a class="au-link" id="linkEsqueci" href="<?= e($esqueciUrl) ?>">Esqueci minha senha</a>
        </div>

        <button type="submit" class="au-botao">ENTRAR NA MINHA CONTA</button>
    </form>

    <div class="au-rodape-card">
        Ainda não tem conta? <a class="au-link" href="<?= e($cadastroUrl) ?>">Criar cadastro</a>
    </div>
<?php
authRodape(<<<'JS'
<script>
(function () {
    var email = document.getElementById("email");
    var lembrar = document.getElementById("lembrar");
    var link = document.getElementById("linkEsqueci");
    try {
        var salvo = localStorage.getItem("grape_email");
        if (salvo && !email.value) { email.value = salvo; lembrar.checked = true; document.getElementById("senha").focus(); }
    } catch (_) {}
    document.querySelector("form").addEventListener("submit", function () {
        try {
            if (lembrar.checked) localStorage.setItem("grape_email", email.value.trim());
            else localStorage.removeItem("grape_email");
        } catch (_) {}
    });
    // leva o e-mail digitado para a tela de recuperação
    link.addEventListener("click", function () {
        var v = email.value.trim();
        if (v) link.href = "/grapedev/backend/auth/esqueci_senha.php?email=" + encodeURIComponent(v);
    });
})();
</script>
JS);
