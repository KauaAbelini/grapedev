
<?php
session_start();

require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/../locais/local_contexto.php';

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../../backend/auth/login.php");
    exit();
}

$usuario_id = (int) $_SESSION["usuario_id"];
$nome = $_SESSION["usuario_nome"] ?? "Usuário";
$email = $_SESSION["usuario_email"] ?? "";
$cidade = $_SESSION["usuario_cidade"] ?? "";

$localAtual = obterLocalAtual($conexao, $usuario_id);

$localId = $localAtual ? (int) $localAtual["id"] : 0;
// atualização automática (a cada 5 s) só lê dados: libera a sessão já aqui
// para não travar o resto do site enquanto o banco responde
if (($_GET["ajax"] ?? "") === "leituras") {
    session_write_close();
}
$localNome = $localAtual["nome"] ?? "Meu local";
$localTipo = $localAtual["tipo_imovel"] ?? "casa";

$primeiraLetra = strtoupper(substr($nome, 0, 1));
$primeiraLetra = $primeiraLetra ?: "U";


$modoDemo = false; // O dashboard agora utiliza somente leituras reais.
$tarifaAgua = 7.50; // Ajuste conforme a tarifa da sua concessionária.

function aquaflowObterDados(mysqli $conexao, int $usuarioId, int $localId, float $tarifa): array
{
    $agora = new DateTimeImmutable("now");
    $inicioMes = $agora->modify("first day of this month")->setTime(0, 0, 0);
    $inicioGrafico = $agora->modify("-29 days")->setTime(0, 0, 0);
    $inicioConsulta = $inicioMes < $inicioGrafico ? $inicioMes : $inicioGrafico;

    $consumoAnterior = null;
    $dataAnterior = $inicioConsulta->format("Y-m-d H:i:s");

    // Busca a última leitura anterior ao período para calcular a diferença corretamente.
    $stmtAnterior = $conexao->prepare("
        SELECT consumo
        FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura < ?
        ORDER BY data_leitura DESC, id DESC
        LIMIT 1
    ");

    if ($stmtAnterior) {
        $stmtAnterior->bind_param("iis", $usuarioId, $localId, $dataAnterior);
        $stmtAnterior->execute();
        $resultadoAnterior = $stmtAnterior->get_result();
        if ($linhaAnterior = $resultadoAnterior->fetch_assoc()) {
            $consumoAnterior = (float)$linhaAnterior["consumo"];
        }
        $stmtAnterior->close();
    }

    $leituras = [];
    $stmt = $conexao->prepare("
        SELECT id, vazao, consumo, data_leitura
        FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura >= ?
        ORDER BY data_leitura ASC, id ASC
    ");

    if ($stmt) {
        $inicioTexto = $inicioConsulta->format("Y-m-d H:i:s");
        $stmt->bind_param("iis", $usuarioId, $localId, $inicioTexto);
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($linha = $resultado->fetch_assoc()) {
            $leituras[] = [
                "vazao" => (float)$linha["vazao"],
                "consumo" => (float)$linha["consumo"],
                "data_leitura" => $linha["data_leitura"]
            ];
        }
        $stmt->close();
    }

    $consumoMes = 0.0;
    $consumoPorDia = [];
    $ultima = null;
    $anterior = $consumoAnterior;

    foreach ($leituras as $leitura) {
        $atual = $leitura["consumo"];

        if ($anterior === null) {
            // Primeira leitura vira a referência inicial; não presume que todo o contador ocorreu hoje.
            $delta = 0.0;
        } elseif ($atual >= $anterior) {
            $delta = $atual - $anterior;
        } else {
            // Se o ESP32 reiniciou e o contador voltou a zero, considera o novo contador.
            $delta = max(0, $atual);
        }

        $dataLeitura = new DateTimeImmutable($leitura["data_leitura"]);
        $dia = $dataLeitura->format("Y-m-d");

        if ($dataLeitura >= $inicioMes) {
            $consumoMes += $delta;
        }

        $consumoPorDia[$dia] = ($consumoPorDia[$dia] ?? 0) + $delta;
        $anterior = $atual;
        $ultima = $leitura;
    }

    $grafico = [];
    $rotulosGrafico = [];

    foreach ([3, 7, 30] as $periodo) {
        $valores = [];
        $rotulos = [];

        for ($i = $periodo - 1; $i >= 0; $i--) {
            $diaData = $agora->modify("-{$i} days");
            $chave = $diaData->format("Y-m-d");
            $valores[] = round((float)($consumoPorDia[$chave] ?? 0), 3);
            $rotulos[] = $periodo === 30 ? $diaData->format("d") : $diaData->format("d/m");
        }

        $grafico[(string)$periodo] = $valores;
        $rotulosGrafico[(string)$periodo] = $rotulos;
    }

    $dataUltima = null;
    $vazaoAtual = 0.0;
    $consumoAcumulado = 0.0;
    $dispositivoOnline = 0;

    if ($ultima) {
        $vazaoAtual = $ultima["vazao"];
        $consumoAcumulado = $ultima["consumo"];
        $dataUltima = $ultima["data_leitura"];

        try {
            $horarioUltima = new DateTimeImmutable($dataUltima);
            $dispositivoOnline = ($agora->getTimestamp() - $horarioUltima->getTimestamp()) <= 120 ? 1 : 0;
        } catch (Throwable $e) {
            $dispositivoOnline = 0;
        }
    }

    $gasto = ($consumoMes / 1000) * $tarifa;
    $diasDecorridos = max(1, (int)$agora->format("j"));
    $gastoMedio = $gasto / $diasDecorridos;

    return [
        "sucesso" => true,
        "consumo_mes" => round($consumoMes, 3),
        "gasto_estimado" => round($gasto, 2),
        "gasto_medio" => round($gastoMedio, 2),
        "vazao_atual" => round($vazaoAtual, 3),
        "consumo_acumulado" => round($consumoAcumulado, 3),
        "ultima_leitura" => $dataUltima,
        "dispositivo_online" => $dispositivoOnline,
        "grafico" => $grafico,
        "rotulos_grafico" => $rotulosGrafico
    ];
}

$dadosReais = [
    "sucesso" => true,
    "consumo_mes" => 0,
    "gasto_estimado" => 0,
    "gasto_medio" => 0,
    "vazao_atual" => 0,
    "consumo_acumulado" => 0,
    "ultima_leitura" => null,
    "dispositivo_online" => 0,
    "grafico" => ["3" => [], "7" => [], "30" => []],
    "rotulos_grafico" => ["3" => [], "7" => [], "30" => []]
];

try {
    if ($localId > 0) {
        $dadosReais = aquaflowObterDados($conexao, $usuario_id, $localId, $tarifaAgua);
    }
} catch (Throwable $e) {
    error_log("Erro ao carregar leituras AquaFlow: " . $e->getMessage());
}

// Endpoint AJAX do próprio dashboard: usado para atualizar os dados a cada 5 segundos.
if (isset($_GET["ajax"]) && $_GET["ajax"] === "leituras") {
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    echo json_encode($dadosReais, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$consumoMesBase = (float)$dadosReais["consumo_mes"];
$gastoEstimadoBase = (float)$dadosReais["gasto_estimado"];
$variacaoConsumo = "—";
$economia = "—";
$gastoMedio = "R$ " . number_format((float)$dadosReais["gasto_medio"], 2, ",", ".");
$dispositivosConectados = (int)$dadosReais["dispositivo_online"];
$ultimaLeitura = number_format((float)$dadosReais["vazao_atual"], 2, ",", ".") . " L/min";
$ultimaLeituraHorario = $dadosReais["ultima_leitura"]
    ? "Última atualização: " . date("d/m/Y H:i:s", strtotime($dadosReais["ultima_leitura"]))
    : "Aguardando leitura do ESP32";
$dadosGrafico = $dadosReais["grafico"];
$rotulosGrafico = $dadosReais["rotulos_grafico"];

$quantidadeAlertas = 0;
$alertas = [];

try {
    $stmt = $conexao->prepare("
        SELECT id, ambiente, ponto, vazao, inicio
        FROM aquaflow_vazamentos
        WHERE usuario_id = ?
        AND local_id = ?
        AND ativo = 1
        ORDER BY inicio DESC
    ");

    if ($stmt) {
        $stmt->bind_param("ii", $usuario_id, $localId);
        $stmt->execute();

        $resultado = $stmt->get_result();

        while ($vazamento = $resultado->fetch_assoc()) {
            $quantidadeAlertas++;

            $alertas[] = [
                "tipo" => "danger",
                "icone" => "bi-exclamation-triangle",
                "titulo" => "Vazamento detectado",
                "descricao" => ($vazamento["ambiente"] ?? "") . " — " . ($vazamento["ponto"] ?? ""),
                "tempo" => "Ativo agora"
            ];
        }

        $stmt->close();
    }
} catch (Throwable $e) {
    error_log("Erro ao carregar vazamentos: " . $e->getMessage());
}

$consumoMes = number_format($consumoMesBase, 0, ",", ".") . " L";
$gastoEstimado = "R$ " . number_format($gastoEstimadoBase, 2, ",", ".");

$nomeSeguro = htmlspecialchars($nome, ENT_QUOTES, "UTF-8");
$emailSeguro = htmlspecialchars($email, ENT_QUOTES, "UTF-8");
$cidadeSeguro = htmlspecialchars($cidade, ENT_QUOTES, "UTF-8");
$primeiraLetraSegura = htmlspecialchars($primeiraLetra, ENT_QUOTES, "UTF-8");
$localNomeSeguro = htmlspecialchars($localNome, ENT_QUOTES, "UTF-8");
$localTipoSeguro = htmlspecialchars($localTipo, ENT_QUOTES, "UTF-8");

function e($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard | AquaFlow</title>

<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<link rel="stylesheet" href="../../public/css/dashboard.css">
<link rel="stylesheet" href="../../public/css/aquaflow-painel.css">

<style>
.aquaflow-3d-button {
    width: 44px;
    height: 44px;
    border-radius: 13px;
    border: 1px solid rgba(120,90,220,.22);
    background: rgba(120,90,220,.10);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: .2s ease;
    margin-right: 10px;
    flex-shrink: 0;
}

.aquaflow-ia-button {
    min-height: 44px;
    padding: 0 15px;
    margin-right: 10px;
    border-radius: 13px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    color: #fff;
    font-weight: 900;
    letter-spacing: .06em;
    background: linear-gradient(110deg, #0a5ce0, #38bdf8);
    border: 1px solid rgba(125, 211, 252, .5);
    box-shadow: 0 8px 22px -8px rgba(56, 189, 248, .8);
    transition: .2s ease;
}

.aquaflow-ia-button i {
    font-size: 18px;
}

.aquaflow-ia-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px -8px rgba(56, 189, 248, .95);
}

.aquaflow-3d-button i {
    font-size: 21px;
}

.aquaflow-3d-button:hover {
    transform: translateY(-2px);
    background: rgba(120,90,220,.18);
    box-shadow: 0 8px 22px rgba(0,0,0,.12);
}

.grape-home-button {
    min-height: 44px;
    padding: 0 15px;
    border-radius: 13px;
    border: 1px solid rgba(120,90,220,.25);
    background: rgba(120,90,220,.12);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
    transition: .2s ease;
    white-space: nowrap;
    margin-right: 10px;
}

.grape-home-button i {
    font-size: 18px;
}

.grape-home-button:hover {
    transform: translateY(-2px);
    background: rgba(120,90,220,.22);
}

.top .profile {
    display: flex;
    align-items: center;
}

.profile-menu {
    position: relative;
    display: flex;
    align-items: center;
}

.profile-trigger {
    display: flex;
    align-items: center;
    gap: 10px;
    border: 0;
    padding: 0;
    background: transparent;
    color: inherit;
    cursor: pointer;
    font: inherit;
    text-align: left;
}

.profile-trigger > i {
    font-size: 12px;
    opacity: .65;
    transition: transform .2s ease;
}

.profile-trigger[aria-expanded="true"] > i {
    transform: rotate(180deg);
}

.profile-dropdown {
    position: absolute;
    top: calc(100% + 14px);
    right: 0;
    width: 245px;
    padding: 12px;
    border: 1px solid rgba(150,100,255,.2);
    border-radius: 16px;
    background: #100d1c;
    color: #f5f1fa;
    box-shadow: 0 15px 45px rgba(0,0,0,.4);
    z-index: 99999;
    display: none;
}

.profile-dropdown.show {
    display: block;
    animation: profileAppear .18s ease;
}

@keyframes profileAppear {
    from {
        opacity: 0;
        transform: translateY(-7px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.profile-dropdown-header {
    padding: 10px;
    border-bottom: 1px solid rgba(255,255,255,.08);
    margin-bottom: 8px;
    overflow-wrap: anywhere;
}

.profile-dropdown-header strong,
.profile-dropdown-header span {
    display: block;
}

.profile-dropdown-header span {
    font-size: 11px;
    opacity: .6;
    margin-top: 5px;
}

.profile-dropdown a {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px;
    border-radius: 10px;
    color: inherit;
    text-decoration: none;
    font-size: 13px;
    transition: .2s;
}

.profile-dropdown a:hover {
    background: rgba(150,100,255,.13);
}

.profile-dropdown .logout-link {
    color: #ff6578;
}

.aquaflow-3d-sync {
    width: 100%;
}

.sync-status-online {
    color: #20c997;
}

.sync-status-offline {
    color: #ff5b6e;
}

.sync-total {
    margin-top: 18px;
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 14px;
}

.sync-total-card {
    padding: 18px;
    border-radius: 16px;
    border: 1px solid rgba(120,90,220,.15);
    background: rgba(120,90,220,.06);
}

.sync-total-card span {
    display: block;
    font-size: 12px;
    opacity: .65;
    margin-bottom: 7px;
}

.sync-total-card strong {
    font-size: 23px;
}

.sync-leak-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 18px;
    margin-top: 12px;
    border-radius: 16px;
    border: 1px solid rgba(255,70,90,.16);
    background: rgba(255,70,90,.045);
}

.sync-leak-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.sync-leak-icon {
    width: 44px;
    height: 44px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,70,90,.12);
    color: #ff5367;
    flex-shrink: 0;
}

.sync-leak-icon i {
    font-size: 20px;
}

.sync-leak-info strong {
    display: block;
    margin-bottom: 4px;
}

.sync-leak-info span {
    display: block;
    font-size: 13px;
    opacity: .75;
}

.sync-leak-info small {
    display: block;
    margin-top: 4px;
    font-size: 11px;
    opacity: .55;
}

.sync-leak-right {
    text-align: right;
}

.sync-leak-loss {
    display: block;
    font-weight: 800;
    font-size: 17px;
    margin-bottom: 6px;
}

.sync-leak-cost {
    display: block;
    font-size: 12px;
    opacity: .7;
    margin-bottom: 8px;
}

.sync-leak-link {
    color: inherit;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
}

.sync-leak-link:hover {
    text-decoration: underline;
}

@media(max-width:1000px) {
    .grape-home-button span {
        display: none;
    }

    .grape-home-button {
        width: 44px;
        padding: 0;
    }
}

@media(max-width:800px) {
    .sync-total {
        grid-template-columns: 1fr;
    }

    .sync-leak-item {
        align-items: flex-start;
        flex-direction: column;
    }

    .sync-leak-right {
        text-align: left;
        width: 100%;
    }
}

@media(max-width:650px) {
    .profile-info {
        display: none;
    }

    .profile-trigger {
        gap: 6px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">Aqua<span>Flow</span></div>

    <nav class="menu">

        <a href="dashboard.php" class="active">
            <i class="bi bi-grid"></i> Dashboard
        </a>

        <a href="consumo.php">
            <i class="bi bi-droplet"></i> Consumo
        </a>

        <a href="gastos.php">
            <i class="bi bi-currency-dollar"></i> Gastos
        </a>

        <a href="dispositivos.php">
            <i class="bi bi-cpu"></i> Dispositivos
        </a>

        <a href="alertas.php">
            <i class="bi bi-exclamation-triangle"></i>
            Alertas

            <span class="menu-badge" id="menuAlertBadge"
                style="<?php echo $quantidadeAlertas > 0 ? '' : 'display:none;'; ?>">
                <?php echo $quantidadeAlertas; ?>
            </span>
        </a>

        <a href="historico.php">
            <i class="bi bi-clock-history"></i> Histórico
        </a>

        <a href="configuracoes.php">
            <i class="bi bi-gear"></i> Configurações
        </a>

  <a href="/grapedev/backend/dashboard/logout.php">
    <i class="bi bi-box-arrow-right"></i> Sair
</a>
    </nav>
</aside>

<main class="main">

<header class="top">

    <div class="welcome">

        <span class="page-label">AQUAFLOW / DASHBOARD</span>

        <h1>Olá, <?php echo $nomeSeguro; ?>!</h1>

        <p id="welcomeText">
            <?php echo $dadosReais["ultima_leitura"]
                ? "Aqui está o resumo atualizado do seu consumo de água."
                : "Aguardando os primeiros dados do seu ESP32."; ?>
        </p>

    </div>

    <div class="profile">

        <a href="../../public/pages/home.php"
           class="grape-home-button"
           title="Voltar para GrapeDev">

            <i class="bi bi-house-door"></i>
            <span>Voltar à GrapeDev</span>

        </a>

        <a href="../../public/3d/construtor_ia.php"
           class="aquaflow-ia-button"
           title="Criar um modelo 3D com IA: descreva o imóvel e a IA monta">

            <i class="bi bi-stars"></i>
            <span>IA</span>

        </a>

        <a href="../locais/locais.php"
           class="aquaflow-3d-button"
           title="Trocar local">

            <i class="bi bi-arrow-left-right"></i>

        </a>

        <a href="../../public/3d/3d.php"
           class="aquaflow-3d-button"
           title="Modelos 3D">

            <i class="bi bi-boxes"></i>

        </a>

        <a href="../../public/pages/cidade_3d.html"
           class="aquaflow-3d-button"
           title="Cidade 3D">

            <i class="bi bi-buildings-fill"></i>

        </a>

        <div class="notification-container">

            <button type="button"
                    class="notification-button"
                    id="notificationButton">

                <i class="bi bi-bell"></i>

                <span class="notification-badge"
                      id="notificationBadge"
                      style="<?php echo $quantidadeAlertas > 0 ? '' : 'display:none;'; ?>">

                    <?php echo $quantidadeAlertas; ?>

                </span>

            </button>

            <div class="notification-box" id="notificationBox">

                <div class="notification-header">

                    <strong>Notificações</strong>

                    <span id="notificationCount">
                        <?php echo $quantidadeAlertas; ?>
                    </span>

                </div>

                <div id="notificationItems">

                    <?php if ($alertas): ?>

                        <?php foreach ($alertas as $alert): ?>

                            <a href="alertas.php" class="notification-item">

                                <div class="notification-icon danger">
                                    <i class="bi <?php echo e($alert["icone"]); ?>"></i>
                                </div>

                                <div class="notification-content">

                                    <strong><?php echo e($alert["titulo"]); ?></strong>

                                    <p><?php echo e($alert["descricao"]); ?></p>

                                    <small><?php echo e($alert["tempo"]); ?></small>

                                </div>

                            </a>

                        <?php endforeach; ?>

                        <a href="alertas.php" class="notification-see-all">
                            Ver todos os alertas
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    <?php else: ?>

                        <div class="notification-empty">
                            <i class="bi bi-check-circle"></i>
                            <strong>Tudo tranquilo!</strong>
                            <span>Nenhuma notificação no momento.</span>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <div class="profile-menu">

            <button type="button"
                    class="profile-trigger"
                    id="profileTrigger"
                    aria-expanded="false"
                    aria-controls="profileDropdown">

                <div class="avatar">
                    <?php echo $primeiraLetraSegura; ?>
                </div>

                <div class="profile-info">

                    <strong><?php echo $nomeSeguro; ?></strong>

                    <span><?php echo $cidadeSeguro; ?></span>

                </div>

                <i class="bi bi-chevron-down"></i>

            </button>

            <div class="profile-dropdown" id="profileDropdown">

                <div class="profile-dropdown-header">

                    <strong><?php echo $nomeSeguro; ?></strong>

                    <span><?php echo $emailSeguro; ?></span>

                </div>

                <a href="configuracoes.php">
                    <i class="bi bi-person-circle"></i>
                    Meu perfil
                </a>

                <a href="configuracoes.php">
                    <i class="bi bi-gear"></i>
                    Configurações
                </a>

                <a href="../../public/pages/home.php">
                    <i class="bi bi-house-door"></i>
                    Página principal
                </a>

                <a href="/grapedev/backend/auth/logout.php" class="logout-link">
                    <i class="bi bi-box-arrow-right"></i>
                    Desconectar
                </a>

            </div>

        </div>

    </div>

</header>

<section class="cards">

    <a href="consumo.php" class="card card-link">

        <div class="card-top">
            <h3>Consumo este mês</h3>
            <div class="card-icon"><i class="bi bi-droplet"></i></div>
        </div>

        <div class="card-value" id="consumoMes">
            <?php echo $consumoMes; ?>
        </div>

        <div class="card-bottom">

            <?php echo $consumoMesBase > 0 ? "Consumo calculado pelas leituras reais do sensor" : "Aguardando consumo do sensor"; ?>

        </div>

        <div class="card-action">
            Ver detalhes <i class="bi bi-arrow-right"></i>
        </div>

    </a>

    <a href="gastos.php" class="card card-link">

        <div class="card-top">
            <h3>Gasto estimado</h3>
            <div class="card-icon"><i class="bi bi-currency-dollar"></i></div>
        </div>

        <div class="card-value" id="gastoEstimado">
            <?php echo $gastoEstimado; ?>
        </div>

        <div class="card-bottom" id="gastoDescricao">

            <?php echo $consumoMesBase > 0 ? "Estimativa deste mês" : "Aguardando consumo"; ?>

        </div>

        <div class="card-action">
            Ver gastos <i class="bi bi-arrow-right"></i>
        </div>

    </a>

    <a href="consumo.php" class="card card-link">

        <div class="card-top">
            <h3>Economia</h3>
            <div class="card-icon"><i class="bi bi-graph-down-arrow"></i></div>
        </div>

        <div class="card-value">
            —
        </div>

        <div class="card-bottom">

            Ainda sem histórico comparativo

        </div>

        <div class="card-action">
            Analisar consumo <i class="bi bi-arrow-right"></i>
        </div>

    </a>

    <a href="alertas.php" class="card card-link">

        <div class="card-top">
            <h3>Alertas</h3>
            <div class="card-icon alert-card-icon">
                <i class="bi bi-bell"></i>
            </div>
        </div>

        <div class="card-value" id="alertCountCard">
            <?php echo $quantidadeAlertas; ?>
        </div>

        <div class="card-bottom" id="alertDescription">
            <?php echo $quantidadeAlertas > 0
                ? "Possíveis problemas detectados"
                : "Nenhum alerta registrado"; ?>
        </div>

        <div class="card-action">
            Ver alertas <i class="bi bi-arrow-right"></i>
        </div>

    </a>

</section>

<section class="content-grid">

    <div class="chart-card">

        <div class="chart-header">

            <div>
                <span class="section-mini-title">MONITORAMENTO</span>
                <h2>Consumo de água</h2>
            </div>

            <select id="periodSelect" class="period-select">

                <option value="7">Últimos 7 dias</option>
                <option value="3">Últimos 3 dias</option>
                <option value="30">Últimos 30 dias</option>

            </select>

        </div>

        <div id="chart" class="chart"></div>

        <a href="consumo.php" class="see-more">
            Ver análise completa
            <i class="bi bi-arrow-right"></i>
        </a>

    </div>

    <div class="alerts">

        <div class="section-heading">

            <div>
                <span class="section-mini-title">ATENÇÃO</span>
                <h2>Alertas recentes</h2>
            </div>

            <span class="alert-count"
                  id="alertCount"
                  style="<?php echo $quantidadeAlertas > 0 ? '' : 'display:none;'; ?>">

                <?php echo $quantidadeAlertas; ?>

            </span>

        </div>

        <div id="dashboardAlerts">

            <?php if ($alertas): ?>

                <?php foreach ($alertas as $alert): ?>

                    <div class="alert">

                        <div class="alert-icon">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>

                        <div>
                            <strong><?php echo e($alert["titulo"]); ?></strong>
                            <span><?php echo e($alert["descricao"]); ?></span>
                            <small><?php echo e($alert["tempo"]); ?></small>
                        </div>

                    </div>

                <?php endforeach; ?>

                <a href="alertas.php" class="see-more">
                    Ver todos os alertas
                    <i class="bi bi-arrow-right"></i>
                </a>

            <?php else: ?>

                <div class="empty-alerts">
                    <i class="bi bi-check-circle"></i>
                    <strong>Tudo tranquilo!</strong>
                    <span>Nenhum alerta foi registrado.</span>
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- ================= CENTRO DE CONTROLE ================= -->
<section class="ac" id="centroControle" aria-labelledby="acTitulo">
    <div class="ac-cabeca">
        <div>
            <span class="section-mini-title">CONTROLE EM TEMPO REAL</span>
            <h2 id="acTitulo">Centro de controle</h2>
        </div>
        <span class="ac-status" id="acStatus">Carregando…</span>
    </div>
    <div class="ac-grade">
        <article class="ac-card ac-valvula-card" id="acValvula">
            <h3><i class="bi bi-sliders"></i> Válvula solenoide</h3>
            <div class="ac-valv-visual" aria-hidden="true"><div class="ac-cano"></div><div class="ac-roda"><b></b></div></div>
            <div class="ac-valv-estado" id="acValvEstado">—</div>
            <p class="ac-valv-sub" id="acValvSub" aria-live="polite"></p>
            <button type="button" class="ac-botao" id="acValvBotao" data-acao="fechar" disabled>Aguarde…</button>
        </article>
        <article class="ac-card">
            <h3><i class="bi bi-cpu"></i> Sensor e dispositivo <span class="ac-pill off" id="acOnline"><span></span>…</span></h3>
            <p class="ac-nome" id="acNome">AquaFlow ESP32</p>
            <ul class="ac-lista ac-info" id="acInfo"></ul>
        </article>
        <article class="ac-card">
            <h3><i class="bi bi-bell"></i> Alertas inteligentes <span class="ac-n" id="acAlertasN" hidden>0</span></h3>
            <ul class="ac-lista ac-alertas" id="acAlertas"></ul>
            <div class="ac-aparelhos">
                <h4>APARELHOS CONECTADOS</h4>
                <ul class="ac-lista" id="acAparelhos"></ul>
            </div>
        </article>
    </div>
    <div class="ac-toast" id="acToast" role="status"></div>
</section>

<section class="current-local-card" style="margin-top:24px;">

    <div>

        <span style="font-size:11px;letter-spacing:1.5px;opacity:.55;font-weight:800;">
            LOCAL MONITORADO
        </span>

        <strong style="display:block;font-size:21px;margin-top:4px;">
            <?php echo $localNomeSeguro; ?>
        </strong>

        <small style="opacity:.6;">
            <?php echo $localTipoSeguro; ?>
        </small>

    </div>

    <a href="../locais/locais.php"
       style="text-decoration:none;color:inherit;font-weight:800;font-size:12px;">

        Gerenciar locais
        <i class="bi bi-arrow-right"></i>

    </a>

</section>

<section class="bottom-grid">

    <a href="gastos.php" class="info-card">

        <div class="info-icon">
            <i class="bi bi-wallet2"></i>
        </div>

        <div>
            <span>Gasto médio diário</span>
            <strong id="gastoMedioValor"><?php echo $gastoMedio; ?></strong>

            <small>
                <?php echo $consumoMesBase > 0 ? "Média diária deste mês" : "Sem dados disponíveis"; ?>
            </small>
        </div>

    </a>

    <a href="dispositivos.php" class="info-card">

        <div class="info-icon">
            <i class="bi bi-cpu"></i>
        </div>

        <div>
            <span>Dispositivos conectados</span>

            <strong id="dispositivosValor"><?php echo $dispositivosConectados; ?></strong>

            <small class="<?php echo $dispositivosConectados ? 'online' : ''; ?>">
                <?php echo $dispositivosConectados ? "● ESP32 online" : "● ESP32 sem comunicação"; ?>
            </small>
        </div>

    </a>

    <a href="historico.php" class="info-card">

        <div class="info-icon">
            <i class="bi bi-clock-history"></i>
        </div>

        <div>
            <span>Vazão atual</span>

            <strong id="ultimaLeituraValor"><?php echo $ultimaLeitura; ?></strong>

            <small id="ultimaLeituraHorario">
                <?php echo e($ultimaLeituraHorario); ?>
            </small>
        </div>

    </a>

</section>

<section class="aquaflow-3d-sync" id="aquaflow3dSync" style="margin-top:24px;">

    <div class="section-heading">

        <div>
            <span class="section-mini-title">TEMPO REAL</span>
            <h2>Monitoramento 3D</h2>
        </div>

        <span id="syncStatus" style="font-size:12px;opacity:.75;">
            Sincronizando...
        </span>

    </div>

    <div class="sync-total">

        <div class="sync-total-card">
            <span>Vazamentos ativos</span>
            <strong id="syncActiveCount">0</strong>
        </div>

        <div class="sync-total-card">
            <span>Litros perdidos</span>
            <strong id="syncTotalLiters">0 L</strong>
        </div>

        <div class="sync-total-card">
            <span>Prejuízo estimado</span>
            <strong id="syncTotalCost">R$ 0,00</strong>
        </div>

    </div>

    <div id="syncLeaksList">

        <div class="empty-alerts">
            <i class="bi bi-hourglass-split"></i>
            <strong>Carregando vazamentos...</strong>
            <span>Os vazamentos ativos aparecerão aqui.</span>
        </div>

    </div>

</section>

</main>

<script src="../../public/js/aquaflow-painel.js"></script>
<script>
"use strict";

/* =========================================
   DADOS DO DASHBOARD
========================================= */

let dadosGrafico = <?php
echo json_encode(
    $dadosGrafico,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
?>;

let rotulosGrafico = <?php echo json_encode($rotulosGrafico, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const chart = document.getElementById("chart");
const periodSelect = document.getElementById("periodSelect");

/* =========================================
   GRÁFICO
========================================= */

function gerarGrafico(periodo) {

    if (!chart) return;

    // Gráfico escolhido pelo usuário (colunas, linha, área ou pizza)
    if (window.AquaGrafico) {
        window.AquaGrafico.desenhar(chart, dadosGrafico[periodo] || [], rotulosGrafico[String(periodo)] || []);
        return;
    }

    chart.innerHTML = "";

    const valores = dadosGrafico[periodo];

    if (!Array.isArray(valores) || valores.length === 0) {

        chart.innerHTML = `
            <div class="empty-chart">
                <i class="bi bi-bar-chart"></i>
                <strong>Nenhum dado registrado</strong>
                <span>O gráfico aparecerá quando houver consumo.</span>
            </div>
        `;

        return;
    }

    const maximo = Math.max(...valores, 1);

    valores.forEach((valor, index) => {

        const container = document.createElement("div");
        container.className = "bar-container";

        const barra = document.createElement("div");
        barra.className = "bar";

        barra.style.height = Math.max((valor / maximo) * 100, 2) + "%";
        barra.title = valor + " litros";

        const dia = document.createElement("span");
        dia.className = "day";

        const rotulos = rotulosGrafico[String(periodo)] || [];
        dia.textContent = rotulos[index] || "";

        container.appendChild(barra);
        container.appendChild(dia);

        chart.appendChild(container);

    });

}

if (periodSelect && chart) {

    periodSelect.addEventListener("change", function() {
        gerarGrafico(this.value);
    });

    gerarGrafico(periodSelect.value);

}

/* =========================================
   NOTIFICAÇÕES
========================================= */

const notificationButton = document.getElementById("notificationButton");
const notificationBox = document.getElementById("notificationBox");

if (notificationButton && notificationBox) {

    notificationButton.addEventListener("click", function(event) {

        event.stopPropagation();

        notificationBox.classList.toggle("show");

    });

}

/* =========================================
   MENU DE PERFIL
========================================= */

const profileTrigger = document.getElementById("profileTrigger");
const profileDropdown = document.getElementById("profileDropdown");

if (profileTrigger && profileDropdown) {

    profileTrigger.addEventListener("click", function(event) {

        event.stopPropagation();

        const aberto = profileDropdown.classList.toggle("show");

        profileTrigger.setAttribute("aria-expanded", String(aberto));

    });

}

/* =========================================
   FECHAR MENUS
========================================= */

document.addEventListener("click", function(event) {

    if (
        notificationBox &&
        notificationButton &&
        !notificationBox.contains(event.target) &&
        !notificationButton.contains(event.target)
    ) {

        notificationBox.classList.remove("show");

    }

    if (
        profileDropdown &&
        profileTrigger &&
        !profileDropdown.contains(event.target) &&
        !profileTrigger.contains(event.target)
    ) {

        profileDropdown.classList.remove("show");

        profileTrigger.setAttribute("aria-expanded", "false");

    }

});

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {

        if (notificationBox) {
            notificationBox.classList.remove("show");
        }

        if (profileDropdown) {
            profileDropdown.classList.remove("show");
        }

        if (profileTrigger) {
            profileTrigger.setAttribute("aria-expanded", "false");
        }

    }

});

/* =========================================
   LEITURAS REAIS DO ESP32
========================================= */

async function atualizarLeiturasReais() {
    try {
        const resposta = await fetch(window.location.pathname + "?ajax=leituras", {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store",
            headers: { "Accept": "application/json" }
        });

        if (!resposta.ok) throw new Error("HTTP " + resposta.status);

        const dados = await resposta.json();
        if (!dados || dados.sucesso !== true) throw new Error("Resposta inválida.");

        CONSUMO_BASE = numeroSeguro(dados.consumo_mes);
        GASTO_BASE = numeroSeguro(dados.gasto_estimado);
        dadosGrafico = dados.grafico || { "3": [], "7": [], "30": [] };
        rotulosGrafico = dados.rotulos_grafico || { "3": [], "7": [], "30": [] };

        const vazao = document.getElementById("ultimaLeituraValor");
        const horario = document.getElementById("ultimaLeituraHorario");
        const medio = document.getElementById("gastoMedioValor");
        const dispositivos = document.getElementById("dispositivosValor");
        const consumoDescricao = document.getElementById("consumoDescricao");
        const gastoDescricao = document.getElementById("gastoDescricao");

        if (vazao) vazao.textContent = formatarNumero(dados.vazao_atual) + " L/min";
        if (horario) {
            horario.textContent = dados.ultima_leitura
                ? "Última atualização: " + new Date(dados.ultima_leitura.replace(" ", "T")).toLocaleString("pt-BR")
                : "Aguardando leitura do ESP32";
        }
        if (medio) medio.textContent = formatarReais(dados.gasto_medio);
        if (dispositivos) {
            dispositivos.textContent = Number(dados.dispositivo_online) === 1
                ? "● ESP32 online"
                : "● ESP32 sem comunicação";
            dispositivos.classList.toggle("online", Number(dados.dispositivo_online) === 1);
        }
        if (consumoDescricao) {
            consumoDescricao.textContent = CONSUMO_BASE > 0
                ? "Consumo calculado pelas leituras reais do sensor"
                : "Aguardando consumo do sensor";
        }
        if (gastoDescricao) {
            gastoDescricao.textContent = GASTO_BASE > 0
                ? "Estimativa deste mês"
                : "Aguardando consumo";
        }

        atualizarCards(vazamentosAtuais);
        if (periodSelect) gerarGrafico(periodSelect.value);
    } catch (erro) {
        console.error("Erro ao atualizar leituras reais do AquaFlow:", erro);
    }
}

/* =========================================
   CONFIGURAÇÃO DO AQUAFLOW 3D
========================================= */

const AQUAFLOW_3D_URL = "../../public/3d/3d.php";

const AQUAFLOW_SYNC_URL = "../services/sync_vazamentos.php";

const TARIFA_AGUA = <?php echo json_encode($tarifaAgua); ?>;

let CONSUMO_BASE = <?php echo json_encode($consumoMesBase); ?>;

let GASTO_BASE = <?php echo json_encode($gastoEstimadoBase); ?>;

/* =========================================
   FUNÇÕES DE FORMATAÇÃO
========================================= */

function escapeHtml(valor) {

    return String(valor).replace(/[&<>'"]/g, function(caractere) {

        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            "'": "&#39;",
            '"': "&quot;"
        }[caractere];

    });

}

function numeroSeguro(valor) {

    const numero = Number(valor);

    return Number.isFinite(numero) ? Math.max(0, numero) : 0;

}

function formatarNumero(numero) {

    return numeroSeguro(numero).toLocaleString("pt-BR", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    });

}

function formatarLitros(numero) {

    return formatarNumero(numero) + " L";

}

function formatarReais(numero) {

    return numeroSeguro(numero).toLocaleString("pt-BR", {
        style: "currency",
        currency: "BRL"
    });

}

/* =========================================
   ATUALIZAR CARDS
========================================= */

function atualizarCards(leaks) {

    const quantidade = leaks.length;

    let litrosPerdidos = 0;

    leaks.forEach(function(leak) {

        litrosPerdidos += numeroSeguro(leak.litros_perdidos);

    });

    const prejuizo = (litrosPerdidos / 1000) * TARIFA_AGUA;

    const consumoTotal = CONSUMO_BASE + litrosPerdidos;

    const gastoTotal = GASTO_BASE + prejuizo;

    const consumoElemento = document.getElementById("consumoMes");

    const gastoElemento = document.getElementById("gastoEstimado");

    const gastoDescricao = document.getElementById("gastoDescricao");

    const alertaCard = document.getElementById("alertCountCard");

    const alertaDescricao = document.getElementById("alertDescription");

    const alertaCount = document.getElementById("alertCount");

    const menuBadge = document.getElementById("menuAlertBadge");

    const notificationBadge = document.getElementById("notificationBadge");

    const notificationCount = document.getElementById("notificationCount");

    if (consumoElemento) {
        consumoElemento.textContent = formatarLitros(consumoTotal);
    }

    if (gastoElemento) {
        gastoElemento.textContent = formatarReais(gastoTotal);
    }

    if (gastoDescricao) {

        gastoDescricao.textContent = prejuizo > 0
            ? "Incluindo " + formatarReais(prejuizo) + " de perdas"
            : <?php echo json_encode($modoDemo ? "Estimativa deste mês" : "Nenhum gasto calculado"); ?>;

    }

    if (alertaCard) {
        alertaCard.textContent = quantidade;
    }

    if (alertaCount) {

        alertaCount.textContent = quantidade;

        alertaCount.style.display = quantidade > 0 ? "" : "none";

    }

    if (menuBadge) {

        menuBadge.textContent = quantidade;

        menuBadge.style.display = quantidade > 0 ? "" : "none";

    }

    if (notificationBadge) {

        notificationBadge.textContent = quantidade;

        notificationBadge.style.display = quantidade > 0 ? "" : "none";

    }

    if (notificationCount) {
        notificationCount.textContent = quantidade;
    }

    if (alertaDescricao) {

        alertaDescricao.textContent = quantidade > 0
            ? "Possíveis problemas detectados"
            : "Nenhum alerta registrado";

    }

}

/* =========================================
   RESUMO DO MONITORAMENTO 3D
========================================= */

function atualizarResumo3D(leaks) {

    let litros = 0;

    leaks.forEach(function(leak) {

        litros += numeroSeguro(leak.litros_perdidos);

    });

    const prejuizo = (litros / 1000) * TARIFA_AGUA;

    const activeElement = document.getElementById("syncActiveCount");

    const litersElement = document.getElementById("syncTotalLiters");

    const costElement = document.getElementById("syncTotalCost");

    if (activeElement) {
        activeElement.textContent = leaks.length;
    }

    if (litersElement) {
        litersElement.textContent = formatarLitros(litros);
    }

    if (costElement) {
        costElement.textContent = formatarReais(prejuizo);
    }

}

/* =========================================
   ATUALIZAR ALERTAS
========================================= */

function atualizarAlertas(leaks) {

    const container = document.getElementById("dashboardAlerts");

    if (!container) return;

    if (!leaks.length) {

        container.innerHTML = `
            <div class="empty-alerts">
                <i class="bi bi-check-circle"></i>
                <strong>Tudo tranquilo!</strong>
                <span>Nenhum alerta foi registrado.</span>
            </div>
        `;

        return;

    }

    let html = "";

    leaks.slice(0, 3).forEach(function(leak) {

        html += `
            <div class="alert">

                <div class="alert-icon">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>

                <div>

                    <strong>Vazamento detectado</strong>

                    <span>
                        ${escapeHtml(leak.ambiente || "")}
                        —
                        ${escapeHtml(leak.ponto || "")}
                    </span>

                    <small>
                        ${numeroSeguro(leak.vazao).toFixed(2).replace(".", ",")}
                        L/min • ativo agora
                    </small>

                </div>

            </div>
        `;

    });

    html += `
        <a href="alertas.php" class="see-more">
            Ver todos os alertas
            <i class="bi bi-arrow-right"></i>
        </a>
    `;

    container.innerHTML = html;

}

/* =========================================
   ATUALIZAR NOTIFICAÇÕES
========================================= */

function atualizarNotificacoes(leaks) {

    const container = document.getElementById("notificationItems");

    if (!container) return;

    if (!leaks.length) {

        container.innerHTML = `
            <div class="notification-empty">
                <i class="bi bi-check-circle"></i>
                <strong>Tudo tranquilo!</strong>
                <span>Nenhuma notificação no momento.</span>
            </div>
        `;

        return;

    }

    let html = "";

    leaks.slice(0, 5).forEach(function(leak) {

        html += `
            <a href="alertas.php" class="notification-item">

                <div class="notification-icon danger">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>

                <div class="notification-content">

                    <strong>Vazamento detectado</strong>

                    <p>
                        ${escapeHtml(leak.ambiente || "")}
                        —
                        ${escapeHtml(leak.ponto || "")}
                    </p>

                    <small>Ativo agora</small>

                </div>

            </a>
        `;

    });

    html += `
        <a href="alertas.php" class="notification-see-all">
            Ver todos os alertas
            <i class="bi bi-arrow-right"></i>
        </a>
    `;

    container.innerHTML = html;

}

/* =========================================
   LISTA DE VAZAMENTOS 3D
========================================= */

function atualizarLista3D(leaks) {

    const list = document.getElementById("syncLeaksList");

    if (!list) return;

    if (!leaks.length) {

        list.innerHTML = `
            <div class="empty-alerts">
                <i class="bi bi-check-circle"></i>
                <strong>Nenhum vazamento ativo</strong>
                <span>O sistema 3D está sem perdas no momento.</span>
            </div>
        `;

        return;

    }

    let html = "";

    leaks.forEach(function(leak) {

        const litros = numeroSeguro(leak.litros_perdidos);

        const custo = (litros / 1000) * TARIFA_AGUA;

        const ambiente = encodeURIComponent(leak.ambiente || "");

        const ponto = encodeURIComponent(leak.ponto || "");

        html += `
            <div class="sync-leak-item">

                <div class="sync-leak-left">

                    <div class="sync-leak-icon">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>

                    <div class="sync-leak-info">

                        <strong>
                            ${escapeHtml(leak.ambiente || "")}
                            —
                            ${escapeHtml(leak.ponto || "")}
                        </strong>

                        <span>
                            Vazão:
                            ${numeroSeguro(leak.vazao).toFixed(2).replace(".", ",")}
                            L/min
                        </span>

                        <small>Vazamento ativo em tempo real</small>

                    </div>

                </div>

                <div class="sync-leak-right">

                    <span class="sync-leak-loss">
                        ${formatarLitros(litros)}
                    </span>

                    <span class="sync-leak-cost">
                        Perda: ${formatarReais(custo)}
                    </span>

                    <a href="${AQUAFLOW_3D_URL}?env=${ambiente}&ponto=${ponto}"
                       class="sync-leak-link">

                        Ver no 3D
                        <i class="bi bi-box-arrow-up-right"></i>

                    </a>

                </div>

            </div>
        `;

    });

    list.innerHTML = html;

}

/* =========================================
   SINCRONIZAÇÃO COM O SERVIDOR
========================================= */

let sincronizando = false;
let vazamentosAtuais = [];

async function carregarVazamentos3D() {

    if (sincronizando) return;

    const list = document.getElementById("syncLeaksList");

    const status = document.getElementById("syncStatus");

    if (!list) return;

    sincronizando = true;

    try {

        const response = await fetch(AQUAFLOW_SYNC_URL, {

            method: "GET",

            credentials: "same-origin",

            cache: "no-store",

            headers: {
                "Accept": "application/json"
            }

        });

        if (!response.ok) {

            throw new Error("HTTP " + response.status);

        }

        const respostaTexto = await response.text();

        let data;

        try {

            data = JSON.parse(respostaTexto);

        } catch (erroJson) {

            console.error(
                "Resposta recebida de sync_vazamentos.php:",
                respostaTexto
            );

            throw new Error(
                "O sync_vazamentos.php não retornou JSON válido."
            );

        }

        if (!data || typeof data !== "object" || Array.isArray(data)) {

            throw new Error("Resposta inválida do servidor.");

        }

        if (data.sucesso === false || data.erro) {

            throw new Error(data.erro || "Erro retornado pelo servidor.");

        }

        const leaks = Array.isArray(data.vazamentos)
            ? data.vazamentos
            : [];
        vazamentosAtuais = leaks;

        if (status) {

            status.textContent = "● 3D conectado";

            status.classList.remove("sync-status-offline");

            status.classList.add("sync-status-online");

        }

        atualizarCards(leaks);

        atualizarResumo3D(leaks);

        atualizarLista3D(leaks);

        atualizarAlertas(leaks);

        atualizarNotificacoes(leaks);

    } catch (error) {

        console.error("Erro ao sincronizar AquaFlow:", error);

        if (status) {

            status.textContent = "● 3D offline";

            status.classList.remove("sync-status-online");

            status.classList.add("sync-status-offline");

        }

        // não deixa a lista travada em "Carregando..."
        if (!vazamentosAtuais.length) {
            list.innerHTML = `
                <div class="empty-alerts">
                    <i class="bi bi-wifi-off"></i>
                    <strong>Não consegui ler os vazamentos agora</strong>
                    <span>Vou tentar de novo sozinho em alguns segundos.</span>
                </div>`;
        }

    } finally {

        sincronizando = false;

    }

}

/* =========================================
   INICIAR MONITORAMENTO
========================================= */

carregarVazamentos3D();
atualizarLeiturasReais();

setInterval(carregarVazamentos3D, 2500);
setInterval(atualizarLeiturasReais, 5000);

</script>

<script src="../../public/js/grapedev-tour.js?v=3"></script>
<script>
GrapeTour.iniciar({
    id: "dashboard",
    conviteTitulo: "PRIMEIRA VEZ NO DASHBOARD?",
    conviteTexto: "Te mostro onde ficam o consumo, os alertas e o controle da válvula. Leva 30 segundos.",
    passos: [
        { alvo: ".cards|.dashboard-cards|main section", titulo: "Resumo do mês", texto: "Consumo, gasto estimado e alertas do local selecionado, atualizados a cada 5 segundos." },
        { alvo: "#agTipos", titulo: "Escolha o gráfico", texto: "Veja o consumo em colunas, linha, área ou pizza. O site lembra a sua escolha." },
        { alvo: "#periodSelect", titulo: "Período", texto: "Troque entre os últimos 3, 7 ou 30 dias." },
        { alvo: "#acValvula", titulo: "Válvula", texto: "Abra ou feche a água à distância. O botão espera o ESP32 confirmar que a válvula mudou de verdade." },
        { alvo: "#centroControle .ac-card:nth-child(2)", titulo: "Sensor e ESP32", texto: "Mostra qual sensor está ligado, o IP, o sinal do Wi-Fi e quando foi a última comunicação." },
        { alvo: "#centroControle .ac-card:nth-child(3)", titulo: "Alertas inteligentes", texto: "Avisos de possível vazamento, consumo fora do normal e sensor desconectado, além dos aparelhos que acessaram sua conta." },
    ],
});
</script>
</body>
</html>
