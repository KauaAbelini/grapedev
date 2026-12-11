<?php
/*
=========================================================
AQUAFLOW — CENTRO DE CONTROLE (dashboard)
GET   -> sensor, ESP32, válvula, alertas inteligentes e aparelhos
POST  {acao:"abrir"|"fechar", csrf} -> comanda a válvula
Só funciona logado; cada pessoa vê apenas os próprios dados.
=========================================================
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// (local_contexto.php começa com espaços; o buffer evita sujar o JSON)
ob_start();
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/../locais/local_contexto.php';
require_once __DIR__ . '/aquaflow_lib.php';
ob_end_clean();

iniciarSessao();

function saida(bool $ok, string $msg = '', array $dados = [], int $st = 200): void
{
    http_response_code($st);
    echo json_encode(['sucesso' => $ok, 'mensagem' => $msg, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    saida(false, 'Faça login.', [], 401);
}
$usuarioId = (int) $_SESSION['usuario_id'];
$local = obterLocalAtual($conexao, $usuarioId);
$localId = $local ? (int) $local['id'] : 0;

if (empty($_SESSION['csrf_aquaflow'])) {
    $_SESSION['csrf_aquaflow'] = bin2hex(random_bytes(32));
}

try {
    aquaPrepararTabelas($conexao);
} catch (Throwable $e) {
    error_log('aquaflow_controle: ' . $e->getMessage());
    saida(false, 'Erro ao preparar o banco.', [], 500);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!hash_equals($_SESSION['csrf_aquaflow'], (string) ($d['csrf'] ?? ''))) {
        saida(false, 'Sessão expirada. Atualize a página.', [], 403);
    }
    $acao = (string) ($d['acao'] ?? '');
    if (!in_array($acao, ['abrir', 'fechar'], true)) {
        saida(false, 'Ação inválida.', [], 400);
    }
    if ($localId <= 0) {
        saida(false, 'Cadastre um local primeiro.', [], 422);
    }
    [$ok, $msg] = aquaComandarValvula($conexao, $usuarioId, $localId, $acao, 'dashboard');
    if (!$ok) saida(false, $msg, [], 409);
    saida(true, $msg, ['valvula' => aquaEstadoValvula(aquaDispositivo($conexao, $usuarioId, $localId))]);
}

// ---------- GET: status completo ----------
// só leitura daqui pra frente: libera a sessão para não travar o resto do site
session_write_close();
try {
    aquaRegistrarAcesso($conexao, $usuarioId, 'site');
} catch (Throwable $e) {
    error_log('aquaflow acesso: ' . $e->getMessage());
}

$disp = $localId > 0 ? aquaDispositivo($conexao, $usuarioId, $localId) : null;

$segContato = $localId > 0 ? aquaSegundosSemContato($conexao, $usuarioId, $localId, $disp) : null;
$online = $segContato !== null && $segContato <= AQUA_ONLINE_SEG;

$sinal = null;
if ($disp && $disp['rssi'] !== null) {
    $r = (int) $disp['rssi'];
    $sinal = ['rssi' => $r, 'nivel' => $r >= -60 ? 'ótimo' : ($r >= -70 ? 'bom' : ($r >= -80 ? 'fraco' : 'muito fraco'))];
}

$aparelhos = [];
$st = $conexao->prepare("SELECT tipo, sistema, navegador, origem, ultimo_acesso, TIMESTAMPDIFF(SECOND, ultimo_acesso, NOW()) AS seg FROM aquaflow_acessos WHERE usuario_id = ? ORDER BY ultimo_acesso DESC LIMIT 6");
$st->bind_param('i', $usuarioId);
$st->execute();
$res = $st->get_result();
$agoraUa = aquaIdentificarAparelho((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
while ($a = $res->fetch_assoc()) {
    $a['seg'] = (int) $a['seg'];
    $a['ativo'] = $a['seg'] <= 300;
    $a['este'] = $a['origem'] === 'site' && $a['tipo'] === $agoraUa['tipo'] && $a['sistema'] === $agoraUa['sistema'] && $a['navegador'] === $agoraUa['navegador'];
    $aparelhos[] = $a;
}
$st->close();

saida(true, '', [
    'csrf' => $_SESSION['csrf_aquaflow'],
    'local' => $local ? ['id' => $localId, 'nome' => $local['nome'] ?? 'Meu local'] : null,
    'dispositivo' => [
        'registrado' => (bool) $disp,
        'nome' => $disp['nome'] ?? 'AquaFlow ESP32',
        'sensor' => $disp['sensor'] ?? 'Sensor de fluxo',
        'firmware' => $disp['firmware'] ?? null,
        'ip' => $disp['ip'] ?? null,
        'sinal' => $sinal,
        'online' => $online,
        'contato_seg' => $segContato,
    ],
    'valvula' => aquaEstadoValvula($disp),
    'alertas' => $localId > 0 ? aquaAlertasInteligentes($conexao, $usuarioId, $localId, $disp) : [],
    'aparelhos' => $aparelhos,
    'agora' => date('Y-m-d H:i:s'),
]);
