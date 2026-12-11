<?php
/*
 * ESQUECI MINHA SENHA — passo 1
 * A pessoa informa o e-mail e recebe um link + código de 6 dígitos.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/recuperacao.php';
require_once __DIR__ . '/../services/email.php';

iniciarSessao();

if (empty($_SESSION['csrf_recuperar'])) {
    $_SESSION['csrf_recuperar'] = bin2hex(random_bytes(32));
}

$email = trim((string) ($_POST['email'] ?? $_GET['email'] ?? ''));
$erro = '';
$enviado = false;
$linkDev = '';
$codigoDev = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_recuperar'], (string) ($_POST['csrf'] ?? ''))) {
        $erro = 'Sessão expirada. Atualize a página e tente de novo.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Digite um e-mail válido.';

    } else {
        try {
            $pedido = recuperacaoCriar($conexao, $email);
        } catch (Throwable $e) {
            error_log('Recuperação: ' . $e->getMessage());
            $pedido = null;
            $erro = 'Não foi possível processar o pedido agora. Tente novamente.';
        }

        if ($erro === '') {
            if ($pedido) {
                $link = urlBaseSite() . '/backend/auth/redefinir_senha.php?token=' . $pedido['token'];
                $nome = e(explode(' ', trim($pedido['nome']))[0] ?: 'tudo bem');
                $codigo = $pedido['codigo'];
                $html = modeloEmail('Recuperação de senha', "
                    <p>Oi, {$nome}! Recebemos um pedido para trocar a senha da sua conta GrapeDev.</p>
                    <p style=\"margin:22px 0;text-align:center;\">
                      <a href=\"" . e($link) . "\" style=\"display:inline-block;padding:14px 26px;border-radius:12px;background:#8b5cf6;color:#fff;text-decoration:none;font-weight:bold;\">Criar nova senha</a>
                    </p>
                    <p>Ou digite este código na tela de recuperação:</p>
                    <p style=\"font-size:30px;letter-spacing:8px;font-weight:bold;color:#e9d5ff;text-align:center;margin:10px 0 18px;\">{$codigo}</p>
                    <p style=\"color:#a99fc4;font-size:13px;\">O link e o código valem por " . RECUP_VALIDADE_MIN . " minutos e só podem ser usados uma vez.</p>
                ");
                $texto = "Oi! Para criar uma nova senha na GrapeDev, acesse: {$link}\n\nOu use o código: {$codigo}\n\nVálido por " . RECUP_VALIDADE_MIN . " minutos.";

                [$ok, $motivo] = enviarEmail($pedido['email'], 'Recuperação de senha · GrapeDev', $html, $texto);

                // Sem SMTP configurado e acessando do próprio PC: mostra o link para testar/apresentar.
                if (!$ok && configEmail()['modo_dev'] && acessoLocal()) {
                    $linkDev = $link;
                    $codigoDev = $codigo;
                }
            }
            // Mesma resposta para e-mail cadastrado ou não.
            $enviado = true;
            $_SESSION['recuperar_email'] = $email;
        }
    }
}

authTopo(
    'Recuperar senha',
    'Recuperação segura',
    'ESQUECEU',
    'A SENHA?',
    'Sem problema. Enviamos um link e um código para o seu e-mail para você criar uma senha nova, sem precisar fazer outra conta.'
);

if ($enviado): ?>
    <div class="au-sucesso">
        <div class="au-icone roxo"><i class="bi bi-envelope-check"></i></div>
        <h2>CONFIRA SEU E-MAIL</h2>
        <p class="au-sub">Se <strong><?= e($email) ?></strong> estiver cadastrado, você vai receber um link e um código de 6 dígitos em instantes. Olhe também a caixa de spam.</p>
    </div>

    <?php if ($linkDev !== ''): ?>
        <div class="au-alerta info">
            <i class="bi bi-tools"></i>
            <span><strong>Modo de teste (localhost):</strong> o envio de e-mail ainda não foi configurado, então o link aparece aqui.<br>
                Código: <code><?= e($codigoDev) ?></code><br>
                <a class="au-link" href="<?= e($linkDev) ?>">Abrir o link de recuperação</a></span>
        </div>
    <?php endif; ?>

    <a class="au-botao" style="display:grid;place-items:center;text-decoration:none;" href="/grapedev/backend/auth/redefinir_senha.php?email=<?= urlencode($email) ?>">JÁ TENHO O CÓDIGO</a>
    <div class="au-rodape-card">
        Não chegou? Espere 1 minuto e <a class="au-link" href="?email=<?= urlencode($email) ?>">peça de novo</a>.
    </div>
<?php else: ?>
    <h2>RECUPERAR ACESSO</h2>
    <p class="au-sub">Informe o e-mail usado no cadastro.</p>

    <?php if ($erro !== ''): ?>
        <div class="au-alerta erro" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= e($erro) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="" data-trava>
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_recuperar']) ?>">
        <div class="au-campo">
            <label for="email">E-mail cadastrado</label>
            <div class="au-input">
                <i class="bi bi-envelope"></i>
                <input id="email" name="email" type="email" autocomplete="email" placeholder="seu@email.com" value="<?= e($email) ?>" required autofocus>
            </div>
        </div>
        <button type="submit" class="au-botao">ENVIAR LINK DE RECUPERAÇÃO</button>
    </form>

    <div class="au-rodape-card">
        Lembrou? <a class="au-link" href="/grapedev/backend/auth/login.php">Voltar para o login</a>
    </div>
<?php endif;

authRodape();
