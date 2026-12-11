<?php
/*
=========================================================
AQUAFLOW — CONTROLES EXTRAS (app e ESP32)
 - ligar / desligar o sensor (pausa as leituras)
 - fechar a válvula sozinho quando:
     * a vazão passa de um limite (L/min)
     * o consumo do dia passa de um limite (litros)
     * chega o horário programado (e abrir no horário programado)
 - vincular / desvincular um sensor (ESP32) à conta pelo código

Usado por: receber_leitura.php (ESP32) e app.php (aplicativo).
As colunas novas são criadas sozinhas no banco na primeira vez.
=========================================================
*/

require_once __DIR__ . '/aquaflow_lib.php';

function aquaColunasExtras(mysqli $c): void
{
    static $feito = false;
    if ($feito) return;
    $feito = true;
    aquaPrepararTabelas($c);
    $tem = [];
    $r = $c->query("SHOW COLUMNS FROM aquaflow_dispositivos");
    while ($l = $r->fetch_assoc()) $tem[$l['Field']] = true;
    $novas = [
        'sensor_ativo'  => "TINYINT(1) NOT NULL DEFAULT 1",
        'limite_vazao'  => "DECIMAL(6,2) NULL",
        'limite_diario' => "INT NULL",
        'fechar_as'     => "TIME NULL",
        'abrir_as'      => "TIME NULL",
        'auto_motivo'   => "VARCHAR(160) NULL",
        'auto_em'       => "DATETIME NULL",
    ];
    foreach ($novas as $col => $def) {
        if (empty($tem[$col])) $c->query("ALTER TABLE aquaflow_dispositivos ADD COLUMN $col $def");
    }
}

/** Litros gastos hoje (soma das diferenças do contador do ESP32). */
function aquaConsumoHoje(mysqli $c, int $uid, int $localId): float
{
    $st = $c->prepare("SELECT consumo FROM aquaflow_leituras WHERE usuario_id = ? AND local_id = ? AND data_leitura >= CURDATE() ORDER BY data_leitura ASC, id ASC");
    $st->bind_param('ii', $uid, $localId);
    $st->execute();
    $res = $st->get_result();
    $total = 0.0;
    $ant = null;
    while ($l = $res->fetch_assoc()) {
        $v = (float) $l['consumo'];
        if ($ant !== null) $total += $v >= $ant ? $v - $ant : max(0.0, $v);
        $ant = $v;
    }
    $st->close();
    return $total;
}

/** Tudo que a tela de controles do app precisa. */
function aquaControles(mysqli $c, int $uid, int $localId): array
{
    aquaColunasExtras($c);
    $d = aquaDispositivo($c, $uid, $localId);
    if (!$d) return ['conectado' => false];

    $st = $c->prepare("SELECT vazao, TIMESTAMPDIFF(SECOND, data_leitura, NOW()) AS seg FROM aquaflow_leituras WHERE usuario_id = ? AND local_id = ? ORDER BY data_leitura DESC, id DESC LIMIT 1");
    $st->bind_param('ii', $uid, $localId);
    $st->execute();
    $ult = $st->get_result()->fetch_assoc();
    $st->close();

    $seg = $d['seg_contato'] === null ? null : (int) $d['seg_contato'];
    return [
        'conectado' => true,
        'nome' => $d['nome'],
        'sensor' => $d['sensor'],
        'firmware' => $d['firmware'],
        'rssi' => $d['rssi'] === null ? null : (int) $d['rssi'],
        'online' => $seg !== null && $seg <= AQUA_ONLINE_SEG,
        'seg_contato' => $seg,
        'sensor_ativo' => (int) $d['sensor_ativo'] === 1,
        'vazao' => $ult ? round((float) $ult['vazao'], 2) : 0,
        'consumo_hoje' => round(aquaConsumoHoje($c, $uid, $localId), 1),
        'valvula' => aquaEstadoValvula($d),
        'limite_vazao' => $d['limite_vazao'] === null ? null : (float) $d['limite_vazao'],
        'limite_diario' => $d['limite_diario'] === null ? null : (int) $d['limite_diario'],
        'fechar_as' => $d['fechar_as'] ? substr($d['fechar_as'], 0, 5) : null,
        'abrir_as' => $d['abrir_as'] ? substr($d['abrir_as'], 0, 5) : null,
        'auto_motivo' => $d['auto_motivo'],
        'auto_em' => $d['auto_em'],
    ];
}

/** Regras automáticas: chamadas a cada leitura do ESP32. */
function aquaAplicarRegras(mysqli $c, string $th, float $vazao, int $uid, int $localId): void
{
    aquaColunasExtras($c);
    $st = $c->prepare("
        SELECT id, valvula_estado, valvula_desejado, limite_vazao, limite_diario, auto_motivo,
               TIME_FORMAT(fechar_as, '%H:%i') AS fa, TIME_FORMAT(abrir_as, '%H:%i') AS aa,
               TIME_FORMAT(NOW(), '%H:%i') AS agora,
               TIMESTAMPDIFF(SECOND, auto_em, NOW()) AS seg_auto,
               (DATE(auto_em) = CURDATE()) AS auto_hoje
        FROM aquaflow_dispositivos WHERE token_hash = ? LIMIT 1
    ");
    $st->bind_param('s', $th);
    $st->execute();
    $d = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$d) return;

    $alvo = null;
    $motivo = null;
    if ($d['limite_vazao'] !== null && $vazao > (float) $d['limite_vazao']) {
        $alvo = 'fechada';
        $motivo = sprintf('Fechada sozinha: vazão de %.1f L/min passou do limite de %.1f L/min.', $vazao, (float) $d['limite_vazao']);
    } elseif ($d['limite_diario'] !== null) {
        $jaHoje = (int) $d['auto_hoje'] === 1 && strpos((string) $d['auto_motivo'], 'consumo de hoje') !== false;
        if (!$jaHoje && aquaConsumoHoje($c, $uid, $localId) > (int) $d['limite_diario']) {
            $alvo = 'fechada';
            $motivo = 'Fechada sozinha: o consumo de hoje passou de ' . (int) $d['limite_diario'] . ' L.';
        }
    }
    if (!$alvo && $d['fa'] && $d['fa'] === $d['agora']) {
        $alvo = 'fechada';
        $motivo = 'Fechamento programado das ' . $d['fa'] . '.';
    } elseif (!$alvo && $d['aa'] && $d['aa'] === $d['agora']) {
        $alvo = 'aberta';
        $motivo = 'Abertura programada das ' . $d['aa'] . '.';
    }
    if (!$alvo) return;
    if ($d['valvula_estado'] === $alvo || $d['valvula_desejado'] === $alvo) return;
    if ($d['seg_auto'] !== null && (int) $d['seg_auto'] < 90) return; // não repete toda hora

    $id = (int) $d['id'];
    $st = $c->prepare("UPDATE aquaflow_dispositivos SET valvula_desejado = ?, comando_id = comando_id + 1, comando_em = NOW(), comando_por = 'auto', auto_motivo = ?, auto_em = NOW() WHERE id = ?");
    $st->bind_param('ssi', $alvo, $motivo, $id);
    $st->execute();
    $st->close();
}

/** Ações do app. Sempre termina com appSaida() (definida em app.php). */
function aquaAcaoApp(mysqli $c, int $uid, int $localId, string $acao, array $d): void
{
    aquaColunasExtras($c);
    if ($localId <= 0) appSaida(false, 'Cadastre um local no site primeiro.', [], 422);

    if ($acao === 'controles') {
        appSaida(true, '', ['controles' => aquaControles($c, $uid, $localId)]);
    }

    if ($acao === 'vincular') {
        $codigo = trim((string) ($d['codigo'] ?? ''));
        if (strlen($codigo) < 8) appSaida(false, 'O código do sensor tem pelo menos 8 caracteres (veja no código do ESP32).', [], 422);
        $th = hash('sha256', $codigo);
        $nome = substr(trim((string) ($d['nome'] ?? 'AquaFlow ESP32')), 0, 80) ?: 'AquaFlow ESP32';
        $st = $c->prepare("
            INSERT INTO aquaflow_dispositivos (usuario_id, local_id, token_hash, nome)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE usuario_id = VALUES(usuario_id), local_id = VALUES(local_id), nome = VALUES(nome)
        ");
        $st->bind_param('iiss', $uid, $localId, $th, $nome);
        $st->execute();
        $st->close();
        appSaida(true, 'Sensor conectado à sua conta! Assim que o ESP32 mandar a próxima leitura ele aparece online.', ['controles' => aquaControles($c, $uid, $localId)]);
    }

    $disp = aquaDispositivo($c, $uid, $localId);
    if (!$disp) appSaida(false, 'Nenhum sensor conectado. Use "Conectar sensor".', [], 409);
    $id = (int) $disp['id'];

    if ($acao === 'desvincular') {
        $st = $c->prepare("DELETE FROM aquaflow_dispositivos WHERE id = ? AND usuario_id = ?");
        $st->bind_param('ii', $id, $uid);
        $st->execute();
        $st->close();
        appSaida(true, 'Sensor removido da sua conta.', ['controles' => ['conectado' => false]]);
    }

    if ($acao === 'sensor') {
        $ligado = !empty($d['ligado']) ? 1 : 0;
        $st = $c->prepare("UPDATE aquaflow_dispositivos SET sensor_ativo = ? WHERE id = ?");
        $st->bind_param('ii', $ligado, $id);
        $st->execute();
        $st->close();
        appSaida(true, $ligado ? 'Sensor ligado: as leituras voltaram.' : 'Sensor desligado: as leituras ficam pausadas.', ['controles' => aquaControles($c, $uid, $localId)]);
    }

    if ($acao === 'config') {
        $num = fn($v, $min, $max) => ($v === null || $v === '' || !is_numeric($v)) ? null : max($min, min($max, (float) $v));
        $hora = fn($v) => (is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) ? $v . ':00' : null;
        $lv = $num($d['limite_vazao'] ?? null, 0.5, 200);
        $ld = $num($d['limite_diario'] ?? null, 10, 100000);
        $ld = $ld === null ? null : (int) round($ld);
        $fa = $hora($d['fechar_as'] ?? null);
        $aa = $hora($d['abrir_as'] ?? null);
        $st = $c->prepare("UPDATE aquaflow_dispositivos SET limite_vazao = ?, limite_diario = ?, fechar_as = ?, abrir_as = ? WHERE id = ?");
        $st->bind_param('dissi', $lv, $ld, $fa, $aa, $id);
        $st->execute();
        $st->close();
        appSaida(true, 'Regras salvas.', ['controles' => aquaControles($c, $uid, $localId)]);
    }

    appSaida(false, 'Ação desconhecida.', [], 400);
}
