<?php
/*
=========================================================
AQUAFLOW — funções compartilhadas
(dashboard, aplicativo e ESP32)

Tabelas criadas automaticamente:
- aquaflow_dispositivos : ESP32 + sensor + estado da válvula
- aquaflow_acessos      : celulares/computadores/tablets que
                          abriram o dashboard ou o app
=========================================================
*/

const AQUA_ONLINE_SEG = 120;          // sem contato há mais que isso = offline
const AQUA_CMD_TIMEOUT_SEG = 45;      // tempo para o ESP32 confirmar a válvula
const AQUA_FLUXO_MIN = 0.05;          // L/min considerado "água passando"
const AQUA_FLUXO_CONTINUO_MIN = 30;   // minutos de fluxo sem parar = possível vazamento

function aquaPrepararTabelas(mysqli $c): void
{
    static $feito = false;
    if ($feito) return;
    $feito = true;

    $c->query("
        CREATE TABLE IF NOT EXISTS aquaflow_dispositivos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            local_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            nome VARCHAR(80) NOT NULL DEFAULT 'AquaFlow ESP32',
            sensor VARCHAR(80) NOT NULL DEFAULT 'Sensor de fluxo YF-S201',
            firmware VARCHAR(40) NULL,
            ip VARCHAR(45) NULL,
            rssi INT NULL,
            valvula_estado VARCHAR(12) NOT NULL DEFAULT 'desconhecido',
            valvula_desejado VARCHAR(12) NULL,
            comando_id INT NOT NULL DEFAULT 0,
            comando_em DATETIME NULL,
            comando_por VARCHAR(20) NULL,
            confirmado_em DATETIME NULL,
            ultimo_contato DATETIME NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_token (token_hash),
            INDEX idx_dono (usuario_id, local_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $c->query("
        CREATE TABLE IF NOT EXISTS aquaflow_acessos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            chave CHAR(40) NOT NULL,
            tipo VARCHAR(12) NOT NULL,
            sistema VARCHAR(40) NOT NULL,
            navegador VARCHAR(40) NOT NULL,
            origem VARCHAR(10) NOT NULL DEFAULT 'site',
            ultimo_acesso DATETIME NOT NULL,
            UNIQUE KEY uk_acesso (usuario_id, chave)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/** Lê celular / computador / tablet a partir do navegador. */
function aquaIdentificarAparelho(string $ua, string $origem = 'site'): array
{
    $tipo = 'computador';
    if (preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua)) $tipo = 'tablet';
    elseif (preg_match('/Mobi|iPhone|Android|Dart/i', $ua)) $tipo = 'celular';
    if ($origem === 'app' && $tipo === 'computador') $tipo = 'celular';

    $sistema = 'Outro';
    foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone|iPad|iOS' => 'iOS', 'Mac OS X|Macintosh' => 'macOS', 'Linux' => 'Linux', 'CrOS' => 'ChromeOS'] as $re => $nome) {
        if (preg_match("/$re/i", $ua)) { $sistema = $nome; break; }
    }
    $navegador = $origem === 'app' ? 'App AquaFlow' : 'Navegador';
    if ($origem !== 'app') {
        foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'SamsungBrowser' => 'Samsung Internet', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'] as $k => $nome) {
            if (stripos($ua, $k) !== false) { $navegador = $nome; break; }
        }
    }
    return ['tipo' => $tipo, 'sistema' => $sistema, 'navegador' => $navegador];
}

function aquaRegistrarAcesso(mysqli $c, int $usuarioId, string $origem = 'site'): void
{
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
    $ap = aquaIdentificarAparelho($ua, $origem);
    $chave = sha1($origem . '|' . $ap['tipo'] . '|' . $ap['sistema'] . '|' . $ap['navegador']);
    $st = $c->prepare("
        INSERT INTO aquaflow_acessos (usuario_id, chave, tipo, sistema, navegador, origem, ultimo_acesso)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE ultimo_acesso = NOW()
    ");
    $st->bind_param('isssss', $usuarioId, $chave, $ap['tipo'], $ap['sistema'], $ap['navegador'], $origem);
    $st->execute();
    $st->close();
}

/** Dispositivo (ESP32) do usuário/local. */
function aquaDispositivo(mysqli $c, int $usuarioId, int $localId): ?array
{
    // idades calculadas pelo relógio do banco (evita diferença de fuso entre PHP e MySQL)
    $st = $c->prepare("
        SELECT *,
            TIMESTAMPDIFF(SECOND, ultimo_contato, NOW()) AS seg_contato,
            TIMESTAMPDIFF(SECOND, comando_em, NOW()) AS seg_comando,
            TIMESTAMPDIFF(SECOND, confirmado_em, NOW()) AS seg_confirmado
        FROM aquaflow_dispositivos
        WHERE usuario_id = ? AND local_id = ?
        ORDER BY ultimo_contato DESC LIMIT 1
    ");
    $st->bind_param('ii', $usuarioId, $localId);
    $st->execute();
    $d = $st->get_result()->fetch_assoc();
    $st->close();
    return $d ?: null;
}

/** Pede para abrir/fechar. O ESP32 recebe na próxima leitura que enviar. */
function aquaComandarValvula(mysqli $c, int $usuarioId, int $localId, string $acao, string $origem): array
{
    $desejado = $acao === 'abrir' ? 'aberta' : 'fechada';
    $d = aquaDispositivo($c, $usuarioId, $localId);
    if (!$d) {
        return [false, 'Nenhum ESP32 conectado a este local ainda. Ligue o dispositivo para ele se registrar.'];
    }
    $id = (int) $d['id'];
    $st = $c->prepare("
        UPDATE aquaflow_dispositivos
        SET valvula_desejado = ?, comando_id = comando_id + 1, comando_em = NOW(), comando_por = ?
        WHERE id = ?
    ");
    $st->bind_param('ssi', $desejado, $origem, $id);
    $st->execute();
    $st->close();
    return [true, $desejado === 'aberta' ? 'Comando para abrir enviado.' : 'Comando para fechar enviado.'];
}

/** Estado da válvula pronto para a tela. */
function aquaEstadoValvula(?array $d): array
{
    if (!$d) {
        return ['estado' => 'desconhecido', 'pendente' => false, 'falhou' => false, 'desejado' => null, 'comando_id' => 0, 'confirmado_em' => null, 'confirmado_seg' => null];
    }
    $pendente = $d['valvula_desejado'] !== null && $d['valvula_desejado'] !== $d['valvula_estado'];
    $falhou = false;
    if ($pendente && $d['seg_comando'] !== null) {
        $falhou = (int) $d['seg_comando'] > AQUA_CMD_TIMEOUT_SEG;
    }
    return [
        'estado' => $d['valvula_estado'],
        'pendente' => $pendente,
        'falhou' => $falhou,
        'desejado' => $d['valvula_desejado'],
        'comando_id' => (int) $d['comando_id'],
        'comando_por' => $d['comando_por'],
        'confirmado_em' => $d['confirmado_em'],
        'confirmado_seg' => $d['seg_confirmado'] === null ? null : (int) $d['seg_confirmado'],
    ];
}

/** Segundos desde o último sinal do ESP32 (ou null se nunca enviou). */
function aquaSegundosSemContato(mysqli $c, int $usuarioId, int $localId, ?array $disp): ?int
{
    if ($disp && $disp['seg_contato'] !== null) return (int) $disp['seg_contato'];
    $st = $c->prepare("SELECT TIMESTAMPDIFF(SECOND, data_leitura, NOW()) AS seg FROM aquaflow_leituras WHERE usuario_id = ? AND local_id = ? ORDER BY data_leitura DESC, id DESC LIMIT 1");
    $st->bind_param('ii', $usuarioId, $localId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    return $r ? (int) $r['seg'] : null;
}

/**
 * Alertas inteligentes a partir das leituras.
 * @return array<int, array{nivel:string, icone:string, titulo:string, texto:string}>
 */
function aquaAlertasInteligentes(mysqli $c, int $usuarioId, int $localId, ?array $disp): array
{
    $alertas = [];

    // 1) sensor sem comunicação
    $seg = aquaSegundosSemContato($c, $usuarioId, $localId, $disp);
    if ($seg === null) {
        $alertas[] = ['nivel' => 'info', 'icone' => 'bi-wifi-off', 'titulo' => 'Aguardando o primeiro sinal', 'texto' => 'Ligue o ESP32 do AquaFlow para começar a receber as leituras.'];
    } elseif ($seg > AQUA_ONLINE_SEG) {
        $min = (int) round($seg / 60);
        $quando = $min < 60 ? "há {$min} min" : 'há ' . round($min / 60) . ' h';
        $alertas[] = ['nivel' => 'aviso', 'icone' => 'bi-wifi-off', 'titulo' => 'Sensor sem comunicação', 'texto' => "O AquaFlow não envia leituras {$quando}. Verifique a energia e o Wi-Fi do ESP32."];
    }

    // 2) fluxo contínuo (possível vazamento): água passando sem parar
    $janela = AQUA_FLUXO_CONTINUO_MIN;
    $st = $c->prepare("
        SELECT COUNT(*) AS n, SUM(vazao < ?) AS parado, MIN(vazao) AS minimo
        FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura >= (NOW() - INTERVAL $janela MINUTE)
    ");
    $lim = AQUA_FLUXO_MIN;
    $st->bind_param('dii', $lim, $usuarioId, $localId);
    $st->execute();
    $f = $st->get_result()->fetch_assoc();
    $st->close();
    if ((int) $f['n'] >= 6 && (int) $f['parado'] === 0) {
        $alertas[] = ['nivel' => 'perigo', 'icone' => 'bi-droplet-half', 'titulo' => 'Possível vazamento', 'texto' => "A água está passando sem parar há mais de {$janela} minutos (mínimo de " . number_format((float) $f['minimo'], 2, ',', '.') . " L/min). Confira torneiras e descargas ou feche a válvula."];
    }

    // 3) consumo fora do normal: hoje acima do dobro da média dos 7 dias anteriores
    $st = $c->prepare("
        SELECT DATE(data_leitura) AS dia, MAX(consumo) - MIN(consumo) AS litros
        FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura >= (CURDATE() - INTERVAL 7 DAY)
        GROUP BY DATE(data_leitura)
    ");
    $st->bind_param('ii', $usuarioId, $localId);
    $st->execute();
    $res = $st->get_result();
    $hoje = 0.0; $outros = [];
    while ($l = $res->fetch_assoc()) {
        $v = max(0, (float) $l['litros']);
        if ($l['dia'] === date('Y-m-d')) $hoje = $v; else $outros[] = $v;
    }
    $st->close();
    if (count($outros) >= 3) {
        $media = array_sum($outros) / count($outros);
        if ($media >= 1 && $hoje > 2 * $media) {
            $alertas[] = ['nivel' => 'aviso', 'icone' => 'bi-graph-up-arrow', 'titulo' => 'Consumo fora do normal', 'texto' => 'Hoje já foram ' . number_format($hoje, 0, ',', '.') . ' L, mais que o dobro da sua média (' . number_format($media, 0, ',', '.') . ' L/dia).'];
        }
    }

    // 4) vazamentos marcados no sistema (tabela já existente)
    try {
        $st = $c->prepare("SELECT ambiente, ponto FROM aquaflow_vazamentos WHERE usuario_id = ? AND local_id = ? AND ativo = 1 ORDER BY inicio DESC LIMIT 5");
        $st->bind_param('ii', $usuarioId, $localId);
        $st->execute();
        $r = $st->get_result();
        while ($v = $r->fetch_assoc()) {
            $alertas[] = ['nivel' => 'perigo', 'icone' => 'bi-exclamation-triangle', 'titulo' => 'Vazamento detectado', 'texto' => trim(($v['ambiente'] ?? '') . ' — ' . ($v['ponto'] ?? ''), ' —')];
        }
        $st->close();
    } catch (Throwable $e) {
        // tabela pode não existir em instalações novas
    }

    // 5) válvula não respondeu
    $valv = aquaEstadoValvula($disp);
    if ($valv['falhou']) {
        $alertas[] = ['nivel' => 'aviso', 'icone' => 'bi-exclamation-octagon', 'titulo' => 'Válvula não confirmou', 'texto' => 'O ESP32 não confirmou o último comando. Ele será repetido assim que o dispositivo se comunicar.'];
    }

    return $alertas;
}
