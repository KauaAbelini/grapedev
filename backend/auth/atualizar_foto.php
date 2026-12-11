<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../database/conexao.php';

iniciarSessao();

function voltarHome(string $status): void
{
    header('Location: /grapedev/public/pages/home.php?foto=' . rawurlencode($status));
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: /grapedev/backend/auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    voltarHome('metodo-invalido');
}

$csrfRecebido = (string) ($_POST['csrf'] ?? '');
$csrfSalvo = (string) ($_SESSION['csrf_foto_perfil'] ?? '');

if ($csrfRecebido === '' || $csrfSalvo === '' || !hash_equals($csrfSalvo, $csrfRecebido)) {
    voltarHome('sessao-expirada');
}

if (!isset($_FILES['foto_perfil']) || !is_array($_FILES['foto_perfil'])) {
    voltarHome('arquivo-ausente');
}

$arquivo = $_FILES['foto_perfil'];
if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    voltarHome('falha-upload');
}

$limiteBytes = 5 * 1024 * 1024;
if (($arquivo['size'] ?? 0) <= 0 || $arquivo['size'] > $limiteBytes) {
    voltarHome('tamanho-invalido');
}

$tmp = (string) ($arquivo['tmp_name'] ?? '');
if ($tmp === '' || !is_uploaded_file($tmp)) {
    voltarHome('arquivo-invalido');
}

$infoImagem = @getimagesize($tmp);
if ($infoImagem === false) {
    voltarHome('imagem-invalida');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp);
$extensoes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

if (!isset($extensoes[$mime])) {
    voltarHome('formato-invalido');
}

$diretorio = __DIR__ . '/../../storage/images/perfil';
if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
    voltarHome('pasta-indisponivel');
}

$nomeArquivo = 'usuario_' . (int) $_SESSION['usuario_id'] . '_' . bin2hex(random_bytes(12)) . '.' . $extensoes[$mime];
$caminhoAbsoluto = $diretorio . DIRECTORY_SEPARATOR . $nomeArquivo;
$caminhoBanco = '/grapedev/storage/images/perfil/' . $nomeArquivo;

if (!move_uploaded_file($tmp, $caminhoAbsoluto)) {
    voltarHome('falha-ao-salvar');
}

$idUsuario = (int) $_SESSION['usuario_id'];
$fotoAnterior = '';
$consultaAnterior = $conexao->prepare('SELECT foto_perfil FROM usuarios WHERE id = ? LIMIT 1');
if ($consultaAnterior) {
    $consultaAnterior->bind_param('i', $idUsuario);
    $consultaAnterior->execute();
    $registroAnterior = $consultaAnterior->get_result()->fetch_assoc();
    $fotoAnterior = (string) ($registroAnterior['foto_perfil'] ?? '');
    $consultaAnterior->close();
}

$stmt = $conexao->prepare('UPDATE usuarios SET foto_perfil = ? WHERE id = ? LIMIT 1');
if (!$stmt) {
    @unlink($caminhoAbsoluto);
    voltarHome('erro-banco');
}

$stmt->bind_param('si', $caminhoBanco, $idUsuario);
$sucesso = $stmt->execute();
$stmt->close();

if (!$sucesso) {
    @unlink($caminhoAbsoluto);
    voltarHome('erro-banco');
}

// Remove a foto anterior somente se ela estiver dentro da pasta gerenciada de perfis.
$prefixoPermitido = '/grapedev/storage/images/perfil/';
if ($fotoAnterior !== '' && str_starts_with($fotoAnterior, $prefixoPermitido)) {
    $nomeAntigo = basename($fotoAnterior);
    $caminhoAntigo = $diretorio . DIRECTORY_SEPARATOR . $nomeAntigo;
    if (is_file($caminhoAntigo) && $caminhoAntigo !== $caminhoAbsoluto) {
        @unlink($caminhoAntigo);
    }
}

$_SESSION['csrf_foto_perfil'] = bin2hex(random_bytes(32));
voltarHome('atualizada');
