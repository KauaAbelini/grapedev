<?php
/*
=========================================================
AQUAFLOW — ENDPOINT DO ESP32
POST JSON (cabeçalho X-Device-Token):
  {
    "vazao": 1.25,              // L/min   (obrigatório)
    "consumo": 532.8,           // L total (obrigatório)
    "valvula": "aberta",        // estado real: "aberta" | "fechada"  (opcional)
    "comando_ok": 12,           // id do comando que acabou de executar (opcional)
    "rssi": -61,                // sinal do Wi-Fi (opcional)
    "firmware": "1.3.0",        // versão do código (opcional)
    "sensor": "YF-S201"         // modelo do sensor (opcional)
  }

Consulta rápida da válvula (sem gravar leitura), a cada 1 s:
  { "apenas_valvula": true, "valvula": "aberta" }

Resposta:
  { "sucesso": true, ..., "valvula": { "comando": "fechar", "id": 13 } }
  -> "comando" vem null quando não há nada para fazer.
  O ESP32 executa e, no próximo envio, manda "valvula" com o estado
  real e "comando_ok": 13. Assim o Dashboard e o app confirmam a ação.
=========================================================
*/

header('Content-Type: application/json; charset=utf-8');

ob_start();
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/aquaflow_lib.php';
require_once __DIR__ . '/aquaflow_regras.php';
ob_end_clean();

// Identificação do sensor
$TOKEN_SENSOR = 'AquaFlow-ESP32-Grape-2026-8f72';

// Usuário e residência vinculados ao sensor
$USUARIO_ID = 8;
$LOCAL_ID = 4;

function responderEsp(int $status, array $corpo): void
{
    http_response_code($status);
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderEsp(405, ['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}

$token = $_SERVER['HTTP_X_DEVICE_TOKEN'] ?? '';

// sensores conectados pelo app ("Conectar sensor") ficam ligados à conta de quem conectou
$dono = null;
if ($token !== '') {
    try {
        aquaColunasExtras($conexao);
        $thBusca = hash('sha256', $token);
        $st = $conexao->prepare("SELECT usuario_id, local_id, sensor_ativo FROM aquaflow_dispositivos WHERE token_hash = ? LIMIT 1");
        $st->bind_param('s', $thBusca);
        $st->execute();
        $dono = $st->get_result()->fetch_assoc() ?: null;
        $st->close();
    } catch (Throwable $e) {
        $dono = null;
    }
}
if (!$dono && !hash_equals($TOKEN_SENSOR, $token)) {
    responderEsp(401, ['sucesso' => false, 'mensagem' => 'Sensor não autorizado.']);
}
if ($dono) {
    $USUARIO_ID = (int) $dono['usuario_id'];
    $LOCAL_ID = (int) $dono['local_id'];
}
$sensorAtivo = $dono ? (int) $dono['sensor_ativo'] === 1 : true;

$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    responderEsp(400, ['sucesso' => false, 'mensagem' => 'Dados inválidos.']);
}

// consulta rápida: só quer saber se tem comando para a válvula
$soValvula = !empty($dados['apenas_valvula']);
if ($soValvula) {
    $dados['vazao'] = 0;
    $dados['consumo'] = 0;
}

if (
    !isset($dados['vazao'], $dados['consumo']) ||
    !is_numeric($dados['vazao']) ||
    !is_numeric($dados['consumo'])
) {
    responderEsp(400, ['sucesso' => false, 'mensagem' => 'Dados inválidos.']);
}

$vazao = (float) $dados['vazao'];
$consumo = (float) $dados['consumo'];

if (!is_finite($vazao) || !is_finite($consumo) || $vazao < 0 || $consumo < 0) {
    responderEsp(400, ['sucesso' => false, 'mensagem' => 'Valores inválidos.']);
}

try {
    // sensor desligado pelo app: não grava a leitura (só mantém o contato e a válvula)
    if ($sensorAtivo && !$soValvula) {
    $stmt = $conexao->prepare("INSERT INTO aquaflow_leituras (usuario_id, local_id, vazao, consumo) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iidd", $USUARIO_ID, $LOCAL_ID, $vazao, $consumo);
    $stmt->execute();
    $stmt->close();
    }
} catch (Throwable $e) {
    error_log('Erro ao salvar leitura AquaFlow: ' . $e->getMessage());
    responderEsp(500, ['sucesso' => false, 'mensagem' => 'Erro ao salvar leitura.']);
}

/* ---------- dispositivo + válvula ---------- */
$comando = null;
try {
    aquaPrepararTabelas($conexao);

    $th = hash('sha256', $token);
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $rssi = isset($dados['rssi']) && is_numeric($dados['rssi']) ? (int) $dados['rssi'] : null;
    $firmware = isset($dados['firmware']) ? substr(preg_replace('/[^\w.\-]/', '', (string) $dados['firmware']), 0, 40) : null;
    $sensor = isset($dados['sensor']) ? substr(trim((string) $dados['sensor']), 0, 80) : null;
    $estado = in_array($dados['valvula'] ?? null, ['aberta', 'fechada'], true) ? $dados['valvula'] : null;

    // cria o registro do ESP32 na primeira vez
    $st = $conexao->prepare("
        INSERT INTO aquaflow_dispositivos (usuario_id, local_id, token_hash, ultimo_contato)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE ultimo_contato = NOW(), usuario_id = VALUES(usuario_id), local_id = VALUES(local_id)
    ");
    $st->bind_param('iis', $USUARIO_ID, $LOCAL_ID, $th);
    $st->execute();
    $st->close();

    $st = $conexao->prepare("
        UPDATE aquaflow_dispositivos SET
            ip = ?,
            rssi = COALESCE(?, rssi),
            firmware = COALESCE(?, firmware),
            sensor = COALESCE(?, sensor)
        WHERE token_hash = ?
    ");
    $st->bind_param('sisss', $ip, $rssi, $firmware, $sensor, $th);
    $st->execute();
    $st->close();

    if ($estado !== null) {
        // estado real informado pelo ESP32; confirma o comando se bater
        $st = $conexao->prepare("
            UPDATE aquaflow_dispositivos SET
                confirmado_em = IF(valvula_desejado = ?, NOW(), confirmado_em),
                valvula_desejado = IF(valvula_desejado = ?, NULL, valvula_desejado),
                valvula_estado = ?
            WHERE token_hash = ?
        ");
        // comando cumprido: limpa o pedido (se alguém mexer na válvula à mão, o servidor não "desfaz")
        $st->bind_param('ssss', $estado, $estado, $estado, $th);
        $st->execute();
        $st->close();
    }

    // regras automáticas (limite de vazão, limite diário, horários)
    if (!$soValvula) try {
        aquaAplicarRegras($conexao, $th, $vazao, $USUARIO_ID, $LOCAL_ID);
    } catch (Throwable $e) {
        error_log('AquaFlow regras: ' . $e->getMessage());
    }

    $st = $conexao->prepare("SELECT valvula_estado, valvula_desejado, comando_id FROM aquaflow_dispositivos WHERE token_hash = ? LIMIT 1");
    $st->bind_param('s', $th);
    $st->execute();
    $d = $st->get_result()->fetch_assoc();
    $st->close();

    if ($d && $d['valvula_desejado'] !== null && $d['valvula_desejado'] !== $d['valvula_estado']) {
        $comando = ['comando' => $d['valvula_desejado'] === 'aberta' ? 'abrir' : 'fechar', 'id' => (int) $d['comando_id']];
    }
} catch (Throwable $e) {
    // a leitura já foi salva; problemas aqui não podem derrubar o sensor
    error_log('AquaFlow dispositivo: ' . $e->getMessage());
}

responderEsp(200, [
    'sucesso' => true,
    'mensagem' => $soValvula ? 'ok' : 'Leitura recebida com sucesso!',
    'vazao' => $vazao,
    'consumo' => $consumo,
    'valvula' => $comando ?? ['comando' => null, 'id' => 0],
    // o ESP32 pode usar para pausar a medição quando o sensor estiver desligado no app
    'config' => ['sensor_ativo' => $sensorAtivo],
]);
