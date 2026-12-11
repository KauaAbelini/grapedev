<?php
/*
=========================================================
NEX — DADOS DO DASHBOARD DO USUÁRIO LOGADO
Mesma lógica de cálculo do dashboard.php, em formato resumido
para o Nex conseguir responder perguntas sobre a conta.
=========================================================
*/

function nexConsumoDoLocal(mysqli $conexao, int $usuarioId, int $localId, float $tarifa): array
{
    $agora = new DateTimeImmutable('now');
    $inicioMes = $agora->modify('first day of this month')->setTime(0, 0, 0);
    $inicio7 = $agora->modify('-6 days')->setTime(0, 0, 0);
    $inicioConsulta = $inicioMes < $inicio7 ? $inicioMes : $inicio7;

    $anterior = null;
    $stmt = $conexao->prepare('
        SELECT consumo FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura < ?
        ORDER BY data_leitura DESC, id DESC LIMIT 1
    ');
    if ($stmt) {
        $txt = $inicioConsulta->format('Y-m-d H:i:s');
        $stmt->bind_param('iis', $usuarioId, $localId, $txt);
        $stmt->execute();
        if ($l = $stmt->get_result()->fetch_assoc()) {
            $anterior = (float)$l['consumo'];
        }
        $stmt->close();
    }

    $consumoMes = 0.0;
    $porDia = [];
    $ultima = null;

    $stmt = $conexao->prepare('
        SELECT vazao, consumo, data_leitura FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura >= ?
        ORDER BY data_leitura ASC, id ASC
    ');
    if ($stmt) {
        $txt = $inicioConsulta->format('Y-m-d H:i:s');
        $stmt->bind_param('iis', $usuarioId, $localId, $txt);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($l = $res->fetch_assoc()) {
            $atual = (float)$l['consumo'];
            if ($anterior === null) {
                $delta = 0.0;
            } elseif ($atual >= $anterior) {
                $delta = $atual - $anterior;
            } else {
                $delta = max(0, $atual);
            }
            $data = new DateTimeImmutable($l['data_leitura']);
            if ($data >= $inicioMes) {
                $consumoMes += $delta;
            }
            $dia = $data->format('Y-m-d');
            $porDia[$dia] = ($porDia[$dia] ?? 0) + $delta;
            $anterior = $atual;
            $ultima = $l;
        }
        $stmt->close();
    }

    $ultimos7 = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = $agora->modify("-{$i} days");
        $ultimos7[$d->format('d/m')] = round((float)($porDia[$d->format('Y-m-d')] ?? 0), 2);
    }

    $online = false;
    if ($ultima) {
        $online = ($agora->getTimestamp() - strtotime($ultima['data_leitura'])) <= 120;
    }

    $gasto = ($consumoMes / 1000) * $tarifa;

    return [
        'consumo_mes_litros' => round($consumoMes, 2),
        'consumo_hoje_litros' => round((float)($porDia[$agora->format('Y-m-d')] ?? 0), 2),
        'consumo_ultimos_7_dias_litros' => $ultimos7,
        'gasto_estimado_mes_reais' => round($gasto, 2),
        'vazao_atual_l_min' => $ultima ? round((float)$ultima['vazao'], 2) : 0,
        'ultima_leitura' => $ultima ? date('d/m/Y H:i', strtotime($ultima['data_leitura'])) : 'nenhuma leitura ainda',
        'sensor_online' => $online,
    ];
}

function nexDadosDoUsuario(mysqli $conexao, int $usuarioId): array
{
    $tarifa = 7.50; // mesma tarifa usada no dashboard.php

    $dados = [
        'nome' => $_SESSION['usuario_nome'] ?? 'Usuário',
        'email' => $_SESSION['usuario_email'] ?? '',
        'cidade' => $_SESSION['usuario_cidade'] ?? '',
    ];

    $localAtual = function_exists('obterLocalAtual') ? obterLocalAtual($conexao, $usuarioId) : null;
    $localId = $localAtual ? (int)$localAtual['id'] : 0;

    $locais = [];
    $stmt = $conexao->prepare('SELECT id, nome, tipo_imovel FROM locais WHERE usuario_id = ? AND ativo = 1 ORDER BY id ASC');
    if ($stmt) {
        $stmt->bind_param('i', $usuarioId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($l = $res->fetch_assoc()) {
            $locais[] = $l['nome'] . ' (' . $l['tipo_imovel'] . ')' . ((int)$l['id'] === $localId ? ' [selecionado]' : '');
        }
        $stmt->close();
    }
    $dados['locais'] = $locais;
    $dados['local_selecionado'] = $localAtual['nome'] ?? 'nenhum';

    if ($localId > 0) {
        $dados['aquaflow'] = nexConsumoDoLocal($conexao, $usuarioId, $localId, $tarifa);

        $vaz = [];
        $stmt = $conexao->prepare('
            SELECT ambiente, ponto, vazao, inicio FROM aquaflow_vazamentos
            WHERE usuario_id = ? AND local_id = ? AND ativo = 1
            ORDER BY inicio DESC LIMIT 10
        ');
        if ($stmt) {
            $stmt->bind_param('ii', $usuarioId, $localId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($v = $res->fetch_assoc()) {
                $vaz[] = trim(($v['ambiente'] ?? '') . ' — ' . ($v['ponto'] ?? '')) .
                    ' (vazão ' . round((float)$v['vazao'], 2) . ' L/min, desde ' . date('d/m H:i', strtotime($v['inicio'])) . ')';
            }
            $stmt->close();
        }
        $dados['vazamentos_ativos'] = $vaz;
    }

    return $dados;
}
