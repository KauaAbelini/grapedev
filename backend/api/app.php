<?php
/*
=========================================================
API DO APLICATIVO AQUAFLOW (Flutter)
Autenticação por token (Authorization: Bearer <token>).

POST {acao:"login", email, senha}      -> {token, usuario}
POST {acao:"cadastro", nome, email, senha, telefone, cidade} -> {token, usuario}
GET  ?acao=dados                       -> consumo, vazão, válvula, alertas...
POST {acao:"valvula", comando:"abrir"|"fechar"}
POST {acao:"nex", mensagem}            -> conversa com o Nex (resposta, acoes)
POST {acao:"logout"}

Cada token pertence a um usuário: o app só vê os dados dele.
Os dados são os mesmos do Dashboard (aquaflow_leituras).
=========================================================
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') exit;

ob_start();
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/aquaflow_lib.php';
ob_end_clean();

function appSaida(bool $ok, string $msg = '', array $dados = [], int $st = 200): void
{
    http_response_code($st);
    echo json_encode(['sucesso' => $ok, 'mensagem' => $msg, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
    exit;
}

function appTabelas(mysqli $c): void
{
    $c->query("
        CREATE TABLE IF NOT EXISTS app_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ultimo_uso DATETIME NULL,
            UNIQUE KEY uk_token (token_hash),
            INDEX idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

try {
    appTabelas($conexao);
    aquaPrepararTabelas($conexao);
} catch (Throwable $e) {
    error_log('app api: ' . $e->getMessage());
    appSaida(false, 'Erro no servidor.', [], 500);
}

$metodo = $_SERVER['REQUEST_METHOD'];
$d = $metodo === 'POST' ? (json_decode(file_get_contents('php://input'), true) ?: []) : [];
$acao = $metodo === 'GET' ? (string) ($_GET['acao'] ?? '') : (string) ($d['acao'] ?? '');

/* ---------------- login ---------------- */
if ($acao === 'login') {
    $email = trim((string) ($d['email'] ?? ''));
    $senha = (string) ($d['senha'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
        appSaida(false, 'Digite e-mail e senha.', [], 422);
    }
    $st = $conexao->prepare("SELECT id, nome, email, senha, cidade FROM usuarios WHERE email = ? LIMIT 1");
    $st->bind_param('s', $email);
    $st->execute();
    $u = $st->get_result()->fetch_assoc();
    $st->close();
    $ok = $u && (password_verify($senha, (string) $u['senha']) || ($u['senha'] !== '' && hash_equals((string) $u['senha'], $senha)));
    if (!$ok) {
        usleep(400000); // freia tentativas em sequência
        appSaida(false, 'E-mail ou senha incorretos.', [], 401);
    }
    $token = bin2hex(random_bytes(32));
    $th = hash('sha256', $token);
    $uid = (int) $u['id'];
    $st = $conexao->prepare("INSERT INTO app_tokens (usuario_id, token_hash, ultimo_uso) VALUES (?, ?, NOW())");
    $st->bind_param('is', $uid, $th);
    $st->execute();
    $st->close();
    appSaida(true, 'Bem-vindo!', [
        'token' => $token,
        'usuario' => ['id' => $uid, 'nome' => $u['nome'], 'email' => $u['email'], 'cidade' => $u['cidade'] ?? ''],
    ]);
}

/* ---------------- cadastro pelo app ---------------- */
if ($acao === 'cadastro') {
    $nome = trim((string) ($d['nome'] ?? ''));
    $email = trim((string) ($d['email'] ?? ''));
    $senha = (string) ($d['senha'] ?? '');
    $telefone = trim((string) ($d['telefone'] ?? ''));
    $cidade = trim((string) ($d['cidade'] ?? ''));
    if (mb_strlen($nome) < 3 || !preg_match('/\s/', $nome)) appSaida(false, 'Digite nome e sobrenome.', [], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) appSaida(false, 'E-mail inválido.', [], 422);
    if (strlen($senha) < 8 || !preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) appSaida(false, 'A senha precisa de 8 caracteres, com letras e números.', [], 422);
    $st = $conexao->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
    $st->bind_param('s', $email);
    $st->execute();
    $existe = $st->get_result()->fetch_assoc();
    $st->close();
    if ($existe) appSaida(false, 'Este e-mail já tem cadastro. Entre com sua senha.', [], 409);

    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $tipo = 'residencial';
    $vazio = '';
    try {
        $st = $conexao->prepare("INSERT INTO usuarios (nome, email, senha, cidade, telefone, tipo_usuario, endereco, numero, bairro, cep, empresa, tipo_estabelecimento) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $st->bind_param('ssssssssssss', $nome, $email, $hash, $cidade, $telefone, $tipo, $vazio, $vazio, $vazio, $vazio, $vazio, $vazio);
        $st->execute();
        $uid = (int) $conexao->insert_id;
        $st->close();
    } catch (Throwable $e) {
        error_log('app cadastro: ' . $e->getMessage());
        appSaida(false, 'Não foi possível criar a conta agora.', [], 500);
    }
    $token = bin2hex(random_bytes(32));
    $th = hash('sha256', $token);
    $st = $conexao->prepare("INSERT INTO app_tokens (usuario_id, token_hash, ultimo_uso) VALUES (?, ?, NOW())");
    $st->bind_param('is', $uid, $th);
    $st->execute();
    $st->close();
    appSaida(true, 'Conta criada!', ['token' => $token, 'usuario' => ['id' => $uid, 'nome' => $nome, 'email' => $email, 'cidade' => $cidade]]);
}

/* ---------------- daqui pra frente: token ---------------- */
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($auth === '' && function_exists('apache_request_headers')) {
    foreach (apache_request_headers() as $k => $v) {
        if (strcasecmp($k, 'Authorization') === 0) $auth = $v;
    }
}
$token = preg_match('/Bearer\s+([a-f0-9]{64})/i', $auth, $m) ? strtolower($m[1]) : '';
if ($token === '') appSaida(false, 'Faça login no app.', [], 401);

$th = hash('sha256', $token);
$st = $conexao->prepare("SELECT t.usuario_id, u.nome, u.email, u.cidade FROM app_tokens t JOIN usuarios u ON u.id = t.usuario_id WHERE t.token_hash = ? AND t.criado_em > (NOW() - INTERVAL 60 DAY) LIMIT 1");
$st->bind_param('s', $th);
$st->execute();
$sessao = $st->get_result()->fetch_assoc();
$st->close();
if (!$sessao) appSaida(false, 'Sessão expirada. Entre de novo.', [], 401);
$uid = (int) $sessao['usuario_id'];

$st = $conexao->prepare("UPDATE app_tokens SET ultimo_uso = NOW() WHERE token_hash = ?");
$st->bind_param('s', $th);
$st->execute();
$st->close();

// local principal do usuário
// prefere o local onde o ESP32 está ligado (o mesmo que o Dashboard e o sensor usam)
$st = $conexao->prepare("
    SELECT l.id, l.nome, l.tipo_imovel
    FROM locais l
    LEFT JOIN aquaflow_dispositivos d ON d.local_id = l.id AND d.usuario_id = l.usuario_id
    WHERE l.usuario_id = ? AND l.ativo = 1
    ORDER BY (d.id IS NULL), d.ultimo_contato DESC, l.id ASC
    LIMIT 1
");
$st->bind_param('i', $uid);
$st->execute();
$local = $st->get_result()->fetch_assoc();
$st->close();
$localId = $local ? (int) $local['id'] : 0;

if ($acao === 'logout') {
    $st = $conexao->prepare("DELETE FROM app_tokens WHERE token_hash = ?");
    $st->bind_param('s', $th);
    $st->execute();
    $st->close();
    appSaida(true, 'Até logo!');
}

if ($acao === 'valvula') {
    $cmd = (string) ($d['comando'] ?? '');
    if (!in_array($cmd, ['abrir', 'fechar'], true)) appSaida(false, 'Comando inválido.', [], 422);
    if ($localId <= 0) appSaida(false, 'Nenhum local cadastrado.', [], 422);
    [$ok, $msg] = aquaComandarValvula($conexao, $uid, $localId, $cmd, 'app');
    appSaida($ok, $msg, ['valvula' => aquaEstadoValvula(aquaDispositivo($conexao, $uid, $localId))], $ok ? 200 : 409);
}

/* ---------------- Nex (assistente) dentro do app ----------------
   Usa o mesmo cérebro do site (backend/nex/api/nex_chat.php),
   já sabendo quem é o usuário pelo token. */
if ($acao === 'nex') {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        // sessão própria por token: o Nex lembra da conversa do app
        session_id(substr(hash('sha256', 'nex-app|' . $th), 0, 48));
        session_start();
    }
    $_SESSION['usuario_id'] = $uid;
    $_SESSION['usuario_nome'] = $sessao['nome'];
    require __DIR__ . '/../nex/api/nex_chat.php';
    exit;
}

/* ---------------- loja dentro do app (mesmos pedidos do site) ---------------- */
if ($acao === 'loja') {
    session_id(substr(hash('sha256', 'loja-app|' . $th), 0, 48));
    session_start();
    $_SESSION['usuario_id'] = $uid;
    $_SESSION['usuario_nome'] = $sessao['nome'];
    if (empty($_SESSION['csrf_loja'])) $_SESSION['csrf_loja'] = bin2hex(random_bytes(32));
    $entrada = is_array($d['dados'] ?? null) ? $d['dados'] : [];
    $entrada['csrf'] = $_SESSION['csrf_loja'];
    $GLOBALS['LOJA_ENTRADA'] = $entrada;
    require __DIR__ . '/../loja/api.php';
    exit;
}

/* ---------------- controles: sensor, regras da válvula, conectar sensor ---------------- */
if (in_array($acao, ['controles', 'sensor', 'config', 'vincular', 'desvincular'], true)) {
    require_once __DIR__ . '/aquaflow_regras.php';
    aquaAcaoApp($conexao, $uid, $localId, $acao, $d);
}

if ($acao !== 'dados') appSaida(false, 'Ação desconhecida.', [], 400);

/* ---------------- dados ---------------- */
try {
    aquaRegistrarAcesso($conexao, $uid, 'app');
} catch (Throwable $e) {
}

$dias = 34;
$porDia = array_fill(0, $dias + 1, 0.0);   // índice 0 = 34 dias atrás ... último = hoje
$fluxo = [];
$vazao = 0.0;
$segLeitura = null;

if ($localId > 0) {
    // consumo por dia = soma das diferenças do contador (trata reinício do ESP32)
    $st = $conexao->prepare("
        SELECT vazao, consumo, DATEDIFF(CURDATE(), DATE(data_leitura)) AS atras
        FROM aquaflow_leituras
        WHERE usuario_id = ? AND local_id = ? AND data_leitura >= (CURDATE() - INTERVAL $dias DAY)
        ORDER BY data_leitura ASC, id ASC
    ");
    $st->bind_param('ii', $uid, $localId);
    $st->execute();
    $res = $st->get_result();
    $ant = null;
    while ($l = $res->fetch_assoc()) {
        $c = (float) $l['consumo'];
        $delta = $ant === null ? 0.0 : ($c >= $ant ? $c - $ant : max(0.0, $c));
        $ant = $c;
        $i = $dias - (int) $l['atras'];
        if ($i >= 0 && $i <= $dias) $porDia[$i] += $delta;
    }
    $st->close();

    // últimas 40 leituras de vazão (gráfico em tempo real)
    $st = $conexao->prepare("SELECT vazao, TIMESTAMPDIFF(SECOND, data_leitura, NOW()) AS seg FROM aquaflow_leituras WHERE usuario_id = ? AND local_id = ? ORDER BY data_leitura DESC, id DESC LIMIT 40");
    $st->bind_param('ii', $uid, $localId);
    $st->execute();
    $res = $st->get_result();
    while ($l = $res->fetch_assoc()) {
        if ($segLeitura === null) { $segLeitura = (int) $l['seg']; $vazao = (float) $l['vazao']; }
        $fluxo[] = round((float) $l['vazao'], 3);
    }
    $st->close();
    $fluxo = array_reverse($fluxo);
}

$disp = $localId > 0 ? aquaDispositivo($conexao, $uid, $localId) : null;
$segContato = $localId > 0 ? aquaSegundosSemContato($conexao, $uid, $localId, $disp) : null;

$vazamentos = [];
try {
    $st = $conexao->prepare("SELECT id, ambiente, ponto, vazao, TIMESTAMPDIFF(SECOND, inicio, NOW()) AS seg FROM aquaflow_vazamentos WHERE usuario_id = ? AND local_id = ? AND ativo = 1 ORDER BY inicio DESC");
    $st->bind_param('ii', $uid, $localId);
    $st->execute();
    $res = $st->get_result();
    while ($v = $res->fetch_assoc()) {
        $vazamentos[] = ['id' => (int) $v['id'], 'ambiente' => $v['ambiente'], 'ponto' => $v['ponto'], 'vazao' => (float) $v['vazao'], 'seg' => (int) $v['seg']];
    }
    $st->close();
} catch (Throwable $e) {
}

appSaida(true, '', [
    'usuario' => ['nome' => $sessao['nome'], 'email' => $sessao['email'], 'cidade' => $sessao['cidade'] ?? ''],
    'local' => $local ? ['nome' => $local['nome'], 'tipo' => $local['tipo_imovel'] ?? ''] : null,
    'consumo_dias' => array_map(fn($v) => round($v, 2), $porDia),
    'vazao' => round($vazao, 3),
    'fluxo' => $fluxo,
    'leitura_seg' => $segLeitura,
    'online' => $segContato !== null && $segContato <= AQUA_ONLINE_SEG,
    'dispositivo' => [
        'registrado' => (bool) $disp,
        'nome' => $disp['nome'] ?? 'AquaFlow ESP32',
        'sensor' => $disp['sensor'] ?? 'Sensor de fluxo',
        'ip' => $disp['ip'] ?? null,
        'rssi' => $disp && $disp['rssi'] !== null ? (int) $disp['rssi'] : null,
        'contato_seg' => $segContato,
    ],
    'valvula' => aquaEstadoValvula($disp),
    'alertas' => $localId > 0 ? aquaAlertasInteligentes($conexao, $uid, $localId, $disp) : [],
    'vazamentos' => $vazamentos,
]);
