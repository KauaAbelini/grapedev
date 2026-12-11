<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../database/conexao.php';
require_once __DIR__ . '/catalogo.php';

iniciarSessao();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /grapedev/backend/auth/login.php?redirect=' . urlencode('../loja/pedidos.php'));
    exit;
}
$uid = (int) $_SESSION['usuario_id'];
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

$pedidos = [];
try {
    $existe = $conexao->query("SHOW TABLES LIKE 'pedidos'")->num_rows > 0;
    if ($existe) {
        // Pix vencidos viram "expirado"
        $conexao->query("UPDATE pedidos SET status = 'expirado' WHERE status = 'aguardando' AND metodo = 'pix' AND pix_expira < NOW()");
        $st = $conexao->prepare("SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY criado_em DESC, id DESC LIMIT 50");
        $st->bind_param('i', $uid);
        $st->execute();
        $res = $st->get_result();
        while ($p = $res->fetch_assoc()) {
            $p['itens'] = [];
            $pedidos[(int) $p['id']] = $p;
        }
        $st->close();
        if ($pedidos) {
            $ids = implode(',', array_map('intval', array_keys($pedidos)));
            $r = $conexao->query("SELECT * FROM pedido_itens WHERE pedido_id IN ($ids) ORDER BY id");
            while ($i = $r->fetch_assoc()) {
                $pedidos[(int) $i['pedido_id']]['itens'][] = $i;
            }
        }
    }
} catch (Throwable $e) {
    error_log('pedidos: ' . $e->getMessage());
}

$rotulos = [
    'pago' => ['Pago', 'ok', 'bi-check-circle-fill'],
    'aguardando' => ['Aguardando pagamento', 'esp', 'bi-hourglass-split'],
    'recusado' => ['Recusado', 'ruim', 'bi-x-circle-fill'],
    'expirado' => ['Pix expirado', 'ruim', 'bi-clock-history'],
];
$metodos = ['pix' => 'Pix', 'credito' => 'Crédito', 'debito' => 'Débito'];
$totalGasto = array_sum(array_map(fn($p) => $p['status'] === 'pago' ? (int) $p['total'] : 0, $pedidos));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meus pedidos · GrapeDev</title>
<link rel="icon" href="/grapedev/storage/images/icone_uva_sem_fundo.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Nunito:wght@500;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="/grapedev/public/css/auth.css">
<style>
  body { overflow-y: auto; }
  .pd { position: relative; z-index: 1; max-width: 920px; margin: 0 auto; padding: 28px 22px 60px; }
  .pd-topo { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
  .pd h1 { font: 400 clamp(46px, 6vw, 72px)/0.95 var(--display); }
  .pd h1 span { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .pd-resumo { display: flex; gap: 12px; flex-wrap: wrap; margin: 14px 0 24px; }
  .pd-resumo div { padding: 12px 16px; border-radius: 14px; background: var(--card); border: 1px solid var(--borda); }
  .pd-resumo small { display: block; color: var(--mudo); font-size: 12px; }
  .pd-resumo b { font: 400 28px var(--display); }
  .pd-card { margin-bottom: 14px; border-radius: 20px; background: var(--card); border: 1px solid var(--borda); overflow: hidden; }
  .pd-card summary { display: grid; grid-template-columns: 1fr auto auto; gap: 14px; align-items: center; padding: 18px 20px; cursor: pointer; list-style: none; }
  .pd-card summary::-webkit-details-marker { display: none; }
  .pd-card summary strong { font: 700 15px var(--mono); letter-spacing: 0.06em; }
  .pd-card summary small { display: block; color: var(--mudo); font-size: 12.5px; margin-top: 3px; }
  .pd-card summary .valor { font: 400 26px var(--display); }
  .pd-status { display: inline-flex; gap: 6px; align-items: center; padding: 5px 11px; border-radius: 999px; font-size: 12px; font-weight: 800; white-space: nowrap; }
  .pd-status.ok { background: rgba(74, 222, 128, 0.12); color: #4ade80; }
  .pd-status.esp { background: rgba(250, 204, 21, 0.12); color: #facc15; }
  .pd-status.ruim { background: rgba(248, 113, 113, 0.12); color: #f87171; }
  .pd-corpo { padding: 0 20px 18px; border-top: 1px solid var(--borda); }
  .pd-corpo table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
  .pd-corpo td { padding: 8px 0; border-bottom: 1px solid rgba(168, 85, 247, 0.1); }
  .pd-corpo td:last-child { text-align: right; }
  .pd-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin-top: 14px; color: var(--mudo); font-size: 13px; }
  .pd-meta b { display: block; color: var(--txt); }
  .pd-vazio { padding: 50px 20px; text-align: center; border-radius: 22px; background: var(--card); border: 1px solid var(--borda); }
  .pd-vazio i { font-size: 52px; color: var(--roxo); }
  @media (max-width: 560px) { .pd-card summary { grid-template-columns: 1fr auto; } .pd-card summary .valor { grid-column: 1 / -1; } }
</style>
</head>
<body>
<div class="au-grade" aria-hidden="true"></div>
<main class="pd">
  <div class="pd-topo">
    <a class="au-marca" href="/grapedev/public/pages/home.php"><img src="/grapedev/storage/images/icone_uva_sem_fundo.png" alt="" style="width:34px;height:34px">GRAPEDEV</a>
    <a class="au-voltar" href="/grapedev/public/pages/produtosaquaflow.html"><i class="bi bi-bag"></i> Ir à loja</a>
  </div>
  <h1>MEUS <span>PEDIDOS</span></h1>

  <?php if (!$pedidos): ?>
    <div class="pd-vazio" style="margin-top:24px">
      <i class="bi bi-receipt"></i>
      <h2 style="margin:10px 0 6px;font-family:var(--tech);font-size:18px">NENHUM PEDIDO AINDA</h2>
      <p class="au-sub">Quando você comprar algo, o histórico aparece aqui.</p>
      <a class="au-botao" style="display:inline-grid;place-items:center;width:auto;padding:0 26px;text-decoration:none" href="/grapedev/public/pages/produtosaquaflow.html">CONHECER OS PRODUTOS</a>
    </div>
  <?php else: ?>
    <div class="pd-resumo">
      <div><small>Pedidos</small><b><?= count($pedidos) ?></b></div>
      <div><small>Total pago</small><b><?= h(lojaReais($totalGasto)) ?></b></div>
    </div>
    <?php foreach ($pedidos as $p):
        [$rot, $cls, $ic] = $rotulos[$p['status']] ?? [$p['status'], 'esp', 'bi-info-circle'];
        $qtd = array_sum(array_map(fn($i) => (int) $i['qtd'], $p['itens'])); ?>
      <details class="pd-card">
        <summary>
          <div><strong><?= h($p['codigo']) ?></strong><small><?= h(date('d/m/Y H:i', strtotime($p['criado_em']))) ?> · <?= $qtd ?> <?= $qtd === 1 ? 'item' : 'itens' ?> · <?= h($metodos[$p['metodo']] ?? $p['metodo']) ?></small></div>
          <span class="pd-status <?= $cls ?>"><i class="bi <?= $ic ?>"></i> <?= h($rot) ?></span>
          <span class="valor"><?= h(lojaReais((int) $p['total'])) ?></span>
        </summary>
        <div class="pd-corpo">
          <table>
            <?php foreach ($p['itens'] as $i): ?>
              <tr><td><?= (int) $i['qtd'] ?>× <?= h($i['nome']) ?></td><td><?= h(lojaReais((int) $i['preco'] * (int) $i['qtd'])) ?></td></tr>
            <?php endforeach; ?>
            <tr><td>Frete</td><td><?= (int) $p['frete'] ? h(lojaReais((int) $p['frete'])) : 'Grátis / digital' ?></td></tr>
            <?php if ((int) $p['desconto']): ?><tr><td>Desconto Pix</td><td>− <?= h(lojaReais((int) $p['desconto'])) ?></td></tr><?php endif; ?>
          </table>
          <div class="pd-meta">
            <div>Pagamento<b><?= h($metodos[$p['metodo']] ?? '') ?><?= $p['cartao_final'] ? ' · ' . h($p['cartao_bandeira']) . ' •••• ' . h($p['cartao_final']) : '' ?><?= (int) $p['parcelas'] > 1 ? ' · ' . (int) $p['parcelas'] . 'x' : '' ?></b></div>
            <?php if ($p['pago_em']): ?><div>Pago em<b><?= h(date('d/m/Y H:i', strtotime($p['pago_em']))) ?></b></div><?php endif; ?>
            <?php if ($p['entrega_endereco']): ?><div>Entrega<b><?= h($p['entrega_endereco']) ?></b></div><?php endif; ?>
          </div>
        </div>
      </details>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
</body>
</html>
