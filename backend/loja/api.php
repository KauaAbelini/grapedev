<?php
/*
=========================================================
LOJA GRAPEDEV — API
GET  ?acao=catalogo                    -> produtos e preços oficiais
POST {acao:"calcular", itens, metodo}  -> totais recalculados
POST {acao:"criar_pedido", ...}        -> cria pedido (logado)
POST {acao:"pagar_cartao", ...}        -> autoriza cartão (simulado)
POST {acao:"simular_pix", pedido}      -> confirma Pix (simulado)
GET  ?acao=status&pedido=CODIGO        -> status do pedido

MODO DEMONSTRAÇÃO: nenhum dinheiro é cobrado. O número completo
do cartão NUNCA é enviado ao servidor — só a bandeira e os 4
últimos dígitos ficam no pedido. Para cobrar de verdade, troque
as funções "simuladas" por um gateway (Mercado Pago, PagSeguro…).
=========================================================
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

ob_start();
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/catalogo.php';
ob_end_clean();

iniciarSessao();

function lojaSaida(bool $ok, string $msg = '', array $dados = [], int $st = 200): void
{
    http_response_code($st);
    echo json_encode(['sucesso' => $ok, 'mensagem' => $msg, 'dados' => $dados], JSON_UNESCAPED_UNICODE);
    exit;
}

function lojaTabelas(mysqli $c): void
{
    $c->query("
        CREATE TABLE IF NOT EXISTS pedidos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(16) NOT NULL,
            usuario_id INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'aguardando',
            metodo VARCHAR(10) NOT NULL,
            parcelas TINYINT NOT NULL DEFAULT 1,
            subtotal INT NOT NULL,
            frete INT NOT NULL DEFAULT 0,
            desconto INT NOT NULL DEFAULT 0,
            total INT NOT NULL,
            cartao_bandeira VARCHAR(20) NULL,
            cartao_final CHAR(4) NULL,
            pix_txid VARCHAR(40) NULL,
            pix_expira DATETIME NULL,
            entrega_nome VARCHAR(120) NULL,
            entrega_endereco VARCHAR(255) NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            pago_em DATETIME NULL,
            UNIQUE KEY uk_codigo (codigo),
            INDEX idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $c->query("
        CREATE TABLE IF NOT EXISTS pedido_itens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pedido_id INT NOT NULL,
            sku VARCHAR(20) NOT NULL,
            nome VARCHAR(120) NOT NULL,
            preco INT NOT NULL,
            qtd INT NOT NULL,
            INDEX idx_pedido (pedido_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function lojaPedido(mysqli $c, string $codigo, int $uid): ?array
{
    $st = $c->prepare("SELECT *, TIMESTAMPDIFF(SECOND, NOW(), pix_expira) AS pix_resta FROM pedidos WHERE codigo = ? AND usuario_id = ? LIMIT 1");
    $st->bind_param('si', $codigo, $uid);
    $st->execute();
    $p = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$p) return null;
    // Pix vencido sem pagamento -> expirado
    if ($p['status'] === 'aguardando' && $p['metodo'] === 'pix' && $p['pix_resta'] !== null && (int) $p['pix_resta'] <= 0) {
        $st = $c->prepare("UPDATE pedidos SET status = 'expirado' WHERE id = ? AND status = 'aguardando'");
        $id = (int) $p['id'];
        $st->bind_param('i', $id);
        $st->execute();
        $st->close();
        $p['status'] = 'expirado';
    }
    return $p;
}

function lojaResumoPedido(array $p): array
{
    return [
        'codigo' => $p['codigo'],
        'status' => $p['status'],
        'metodo' => $p['metodo'],
        'parcelas' => (int) $p['parcelas'],
        'total' => (int) $p['total'],
        'total_txt' => lojaReais((int) $p['total']),
        'cartao' => $p['cartao_final'] ? ($p['cartao_bandeira'] . ' •••• ' . $p['cartao_final']) : null,
        'pix_txid' => $p['pix_txid'],
        'pix_resta' => $p['pix_resta'] !== null ? max(0, (int) $p['pix_resta']) : null,
    ];
}

/** "Copia e cola" de DEMONSTRAÇÃO (não é um Pix pagável). */
function lojaPixDemo(string $txid, int $total): string
{
    return 'GRAPEDEV-PIX-DEMONSTRACAO|pedido=' . $txid . '|valor=' . number_format($total / 100, 2, '.', '') . '|nao-pague-este-codigo';
}

$metodoHttp = $_SERVER['REQUEST_METHOD'];
$acao = $metodoHttp === 'GET' ? (string) ($_GET['acao'] ?? '') : '';
$d = [];
if ($metodoHttp === 'POST') {
    // o app manda os dados por backend/api/app.php (acao "loja")
    $d = $GLOBALS['LOJA_ENTRADA'] ?? (json_decode(file_get_contents('php://input'), true) ?: []);
    $acao = (string) ($d['acao'] ?? '');
}

if (empty($_SESSION['csrf_loja'])) {
    $_SESSION['csrf_loja'] = bin2hex(random_bytes(32));
}

/* ---------- públicos ---------- */
if ($acao === 'catalogo') {
    $lista = [];
    foreach (lojaCatalogo() as $sku => $p) {
        $lista[] = ['sku' => $sku, 'nome' => $p['nome'], 'nomes' => $p['nomes'], 'projeto' => $p['projeto'], 'preco' => $p['preco'], 'preco_txt' => lojaReais($p['preco']), 'fisico' => $p['fisico'], 'img' => $p['img']];
    }
    lojaSaida(true, '', [
        'produtos' => $lista,
        'logado' => isset($_SESSION['usuario_id']),
        // o carrinho do navegador é separado por conta (loja.js usa este id)
        'usuario' => (int) ($_SESSION['usuario_id'] ?? 0),
        'csrf' => $_SESSION['csrf_loja'],
        'regras' => ['frete' => LOJA_FRETE_CENTAVOS, 'frete_gratis_acima' => LOJA_FRETE_GRATIS_ACIMA, 'pix_desconto' => LOJA_PIX_DESCONTO, 'max_parcelas' => LOJA_MAX_PARCELAS],
    ]);
}

if ($acao === 'calcular') {
    lojaSaida(true, '', lojaCalcular((array) ($d['itens'] ?? []), (string) ($d['metodo'] ?? '')));
}

/* ---------- daqui em diante: precisa de login ---------- */
if (!isset($_SESSION['usuario_id'])) {
    lojaSaida(false, 'Entre na sua conta para finalizar a compra.', [], 401);
}
$uid = (int) $_SESSION['usuario_id'];

try {
    lojaTabelas($conexao);
} catch (Throwable $e) {
    error_log('loja: ' . $e->getMessage());
    lojaSaida(false, 'Erro ao preparar a loja.', [], 500);
}

if ($acao === 'status') {
    $p = lojaPedido($conexao, (string) ($_GET['pedido'] ?? ''), $uid);
    if (!$p) lojaSaida(false, 'Pedido não encontrado.', [], 404);
    lojaSaida(true, '', lojaResumoPedido($p));
}

if ($metodoHttp !== 'POST') {
    lojaSaida(false, 'Método não permitido.', [], 405);
}
if (!hash_equals($_SESSION['csrf_loja'], (string) ($d['csrf'] ?? ''))) {
    lojaSaida(false, 'Sessão expirada. Atualize a página.', [], 403);
}

/* ---------- criar pedido ---------- */
if ($acao === 'criar_pedido') {
    $metodo = (string) ($d['metodo'] ?? '');
    if (!in_array($metodo, ['pix', 'credito', 'debito'], true)) {
        lojaSaida(false, 'Escolha a forma de pagamento.', [], 422);
    }
    $calc = lojaCalcular((array) ($d['itens'] ?? []), $metodo);
    if (!$calc['itens']) {
        lojaSaida(false, 'Seu carrinho está vazio.', [], 422);
    }
    $parcelas = $metodo === 'credito' ? max(1, min(LOJA_MAX_PARCELAS, (int) ($d['parcelas'] ?? 1))) : 1;

    $entregaNome = trim((string) ($d['entrega']['nome'] ?? $_SESSION['usuario_nome'] ?? ''));
    $entregaEnd = trim((string) ($d['entrega']['endereco'] ?? ''));
    if ($calc['tem_fisico'] && mb_strlen($entregaEnd) < 10) {
        lojaSaida(false, 'Informe o endereço de entrega completo.', [], 422);
    }
    $entregaNome = mb_substr($entregaNome, 0, 120);
    $entregaEnd = mb_substr($entregaEnd, 0, 255);

    $codigo = 'GD' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
    $txid = $metodo === 'pix' ? strtoupper(bin2hex(random_bytes(12))) : null;

    $conexao->begin_transaction();
    try {
        $st = $conexao->prepare("
            INSERT INTO pedidos (codigo, usuario_id, status, metodo, parcelas, subtotal, frete, desconto, total, pix_txid, pix_expira, entrega_nome, entrega_endereco)
            VALUES (?, ?, 'aguardando', ?, ?, ?, ?, ?, ?, ?, IF(? = 'pix', NOW() + INTERVAL 15 MINUTE, NULL), ?, ?)
        ");
        $st->bind_param('sisiiiiissss', $codigo, $uid, $metodo, $parcelas, $calc['subtotal'], $calc['frete'], $calc['desconto'], $calc['total'], $txid, $metodo, $entregaNome, $entregaEnd);
        $st->execute();
        $pedidoId = $conexao->insert_id;
        $st->close();

        $st = $conexao->prepare("INSERT INTO pedido_itens (pedido_id, sku, nome, preco, qtd) VALUES (?, ?, ?, ?, ?)");
        foreach ($calc['itens'] as $it) {
            $st->bind_param('issii', $pedidoId, $it['sku'], $it['nome'], $it['preco'], $it['qtd']);
            $st->execute();
        }
        $st->close();
        $conexao->commit();
    } catch (Throwable $e) {
        $conexao->rollback();
        error_log('loja pedido: ' . $e->getMessage());
        lojaSaida(false, 'Não foi possível criar o pedido.', [], 500);
    }

    $p = lojaPedido($conexao, $codigo, $uid);
    $resumo = lojaResumoPedido($p);
    if ($metodo === 'pix') {
        $resumo['pix_copia_cola'] = lojaPixDemo($txid, $calc['total']);
    }
    lojaSaida(true, 'Pedido criado.', $resumo);
}

/* ---------- pagar com cartão (SIMULADO) ---------- */
if ($acao === 'pagar_cartao') {
    $p = lojaPedido($conexao, (string) ($d['pedido'] ?? ''), $uid);
    if (!$p || !in_array($p['metodo'], ['credito', 'debito'], true)) lojaSaida(false, 'Pedido inválido.', [], 404);
    if ($p['status'] !== 'aguardando') lojaSaida(false, 'Este pedido já foi processado.', lojaResumoPedido($p), 409);

    $final = preg_replace('/\D/', '', (string) ($d['final'] ?? ''));
    $bandeira = preg_replace('/[^A-Za-z ]/', '', (string) ($d['bandeira'] ?? ''));
    if (strlen($final) !== 4 || $bandeira === '') lojaSaida(false, 'Dados do cartão inválidos.', [], 422);

    // Simulação do "banco": cartões de teste terminados em 0002 são recusados.
    $aprovado = $final !== '0002';
    $novo = $aprovado ? 'pago' : 'recusado';
    $st = $conexao->prepare("UPDATE pedidos SET status = ?, cartao_final = ?, cartao_bandeira = ?, pago_em = IF(? = 'pago', NOW(), NULL) WHERE id = ? AND status = 'aguardando'");
    $id = (int) $p['id'];
    $st->bind_param('ssssi', $novo, $final, $bandeira, $novo, $id);
    $st->execute();
    $st->close();
    $p = lojaPedido($conexao, $p['codigo'], $uid);
    lojaSaida($aprovado, $aprovado ? 'Pagamento aprovado!' : 'Pagamento recusado pelo banco. Tente outro cartão.', lojaResumoPedido($p), $aprovado ? 200 : 402);
}

/* ---------- confirmar Pix (SIMULADO) ---------- */
if ($acao === 'simular_pix') {
    $p = lojaPedido($conexao, (string) ($d['pedido'] ?? ''), $uid);
    if (!$p || $p['metodo'] !== 'pix') lojaSaida(false, 'Pedido inválido.', [], 404);
    if ($p['status'] === 'aguardando') {
        $st = $conexao->prepare("UPDATE pedidos SET status = 'pago', pago_em = NOW() WHERE id = ? AND status = 'aguardando'");
        $id = (int) $p['id'];
        $st->bind_param('i', $id);
        $st->execute();
        $st->close();
        $p = lojaPedido($conexao, $p['codigo'], $uid);
    }
    lojaSaida($p['status'] === 'pago', $p['status'] === 'pago' ? 'Pix recebido!' : 'Este Pix expirou.', lojaResumoPedido($p));
}

lojaSaida(false, 'Ação desconhecida.', [], 400);
