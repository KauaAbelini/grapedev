<?php
/*
=========================================================
LOGIN RÁPIDO (JSON) — entra na conta sem sair da página.
Usado pela janelinha de login das avaliações (home.php).
POST {email, senha}  ->  {sucesso, mensagem, dados: {nome}}
Mesmas regras do login.php (limite de tentativas incluso).
=========================================================
*/
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/auth.php';
ob_start();
require_once __DIR__ . '/../database/conexao.php';
ob_end_clean();

iniciarSessao();

function loginSaida(bool $ok, string $msg, array $dados = [], int $st = 200): void
{
    http_response_code($st);
    echo json_encode(['sucesso' => $ok, 'mensagem' => $msg, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    loginSaida(false, 'Método não permitido.', [], 405);
}
if (isset($_SESSION['usuario_id'])) {
    loginSaida(true, 'Você já está conectado.', ['nome' => $_SESSION['usuario_nome'] ?? '']);
}

$d = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
$email = trim((string) ($d['email'] ?? ''));
$senha = (string) ($d['senha'] ?? '');

$_SESSION['login_falhas'] = $_SESSION['login_falhas'] ?? 0;
$_SESSION['login_bloqueio'] = $_SESSION['login_bloqueio'] ?? 0;

if (time() < (int) $_SESSION['login_bloqueio']) {
    $falta = (int) $_SESSION['login_bloqueio'] - time();
    loginSaida(false, "Muitas tentativas. Tente de novo em {$falta} segundos.", [], 429);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) loginSaida(false, 'Digite um e-mail válido.', [], 422);
if ($senha === '') loginSaida(false, 'Digite sua senha.', [], 422);

$st = $conexao->prepare("
    SELECT id, nome, email, senha, cidade, telefone, tipo_usuario, tipo_imovel,
           endereco, numero, bairro, cep, empresa, tipo_estabelecimento
    FROM usuarios WHERE email = ? LIMIT 1
");
if (!$st) loginSaida(false, 'Não foi possível entrar agora.', [], 500);
$st->bind_param('s', $email);
$st->execute();
$u = $st->get_result()->fetch_assoc();
$st->close();

$ok = false;
if ($u) {
    $hash = (string) $u['senha'];
    $ok = password_verify($senha, $hash);
    if (!$ok && $hash !== '' && hash_equals($hash, $senha)) {
        // senha antiga em texto puro: troca por hash
        $ok = true;
        $novo = password_hash($senha, PASSWORD_DEFAULT);
        $up = $conexao->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        if ($up) {
            $id = (int) $u['id'];
            $up->bind_param('si', $novo, $id);
            $up->execute();
            $up->close();
        }
    }
}

if (!$ok) {
    $_SESSION['login_falhas']++;
    if ($_SESSION['login_falhas'] >= 5) {
        $_SESSION['login_bloqueio'] = time() + 120;
        $_SESSION['login_falhas'] = 0;
    }
    usleep(300000);
    loginSaida(false, 'E-mail ou senha incorretos.', [], 401);
}

session_regenerate_id(true);
$_SESSION['login_falhas'] = 0;
$_SESSION['usuario_id'] = (int) $u['id'];
$_SESSION['usuario_nome'] = $u['nome'];
$_SESSION['usuario_email'] = $u['email'];
$_SESSION['usuario_cidade'] = $u['cidade'];
$_SESSION['usuario_telefone'] = $u['telefone'];
$_SESSION['usuario_tipo'] = $u['tipo_usuario'];
$_SESSION['usuario_tipo_imovel'] = $u['tipo_imovel'] ?? '';
$_SESSION['usuario_endereco'] = $u['endereco'] ?? '';
$_SESSION['usuario_numero'] = $u['numero'] ?? '';
$_SESSION['usuario_bairro'] = $u['bairro'] ?? '';
$_SESSION['usuario_cep'] = $u['cep'] ?? '';
$_SESSION['usuario_empresa'] = $u['empresa'] ?? '';
$_SESSION['usuario_tipo_estabelecimento'] = $u['tipo_estabelecimento'] ?? '';

loginSaida(true, 'Pronto, você entrou!', ['nome' => $u['nome']]);
