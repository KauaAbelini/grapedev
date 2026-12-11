<?php
/* Vazamentos ativos do local atual (usado pelo "Monitoramento 3D" do dashboard). */
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once __DIR__ . "/../auth/auth.php";
ob_start();
require_once __DIR__ . "/../database/conexao.php";
require_once __DIR__ . "/../locais/local_contexto.php";
ob_end_clean();
iniciarSessao();
session_write_close(); // só lê a sessão: não trava as outras chamadas do dashboard

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    echo json_encode(["sucesso" => false, "mensagem" => "Sessão expirada."]);
    exit;
}

$usuarioId = (int)$_SESSION["usuario_id"];
$local = obterLocalAtual($conexao, $usuarioId);

if (!$local) {
    echo json_encode([
        "sucesso" => true,
        "vazamentos" => [],
        "quantidade" => 0,
        "litros_totais" => 0,
        "local_id" => 0
    ]);
    exit;
}

$stmt = $conexao->prepare("SELECT id,ambiente,ponto,vazao,inicio,TIMESTAMPDIFF(SECOND,inicio,NOW()) AS segundos_ativos FROM
aquaflow_vazamentos WHERE usuario_id=? AND local_id=? AND ativo=1 ORDER BY inicio ASC");
$stmt->bind_param("ii", $usuarioId, $local["id"]);
$stmt->execute();
$res = $stmt->get_result();
$vazamentos = [];
$litrosTotais = 0;

while ($row = $res->fetch_assoc()) {
    $litros = (float)$row["vazao"] * ((int)$row["segundos_ativos"] / 60);
    $row["litros_perdidos"] = $litros;
    $vazamentos[] = $row;
    $litrosTotais += $litros;
}
$stmt->close();

echo json_encode([
    "sucesso" => true,
    "local_id" => (int)$local["id"],
    "local_nome" => $local["nome"],
    "vazamentos" => $vazamentos,
    "quantidade" => count($vazamentos),
    "litros_totais" => $litrosTotais
]);
