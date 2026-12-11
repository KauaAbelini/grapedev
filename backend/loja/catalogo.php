<?php
/*
=========================================================
CATÁLOGO OFICIAL DA LOJA GRAPEDEV
Fonte única de nomes e preços. O carrinho e o checkout
sempre recalculam o total a partir daqui (o navegador
nunca define preço).

Para mudar um preço, altere só "preco" (em centavos).
"nomes" = como o produto aparece escrito nas páginas.
=========================================================
*/

const LOJA_FRETE_CENTAVOS = 1990;        // frete para itens físicos
const LOJA_FRETE_GRATIS_ACIMA = 30000;   // frete grátis acima de R$ 300,00
const LOJA_PIX_DESCONTO = 0.05;          // 5% de desconto no Pix
const LOJA_MAX_PARCELAS = 6;             // crédito sem juros

function lojaCatalogo(): array
{
    return [
        // ---------------- AquaFlow (físicos) ----------------
        'AQF-SENSOR'   => ['nome' => 'Smart Sensor',        'nomes' => ['Smart Sensor'],                  'projeto' => 'AquaFlow', 'preco' => 14990, 'fisico' => true,  'img' => 'images/aquaflow_smart_sensor.png'],
        'AQF-METER'    => ['nome' => 'Digital Meter',       'nomes' => ['Digital Meter', 'Medidor digital'], 'projeto' => 'AquaFlow', 'preco' => 22990, 'fisico' => true,  'img' => 'images/aquaflow_digital_meter.png'],
        'AQF-VALVE'    => ['nome' => 'Smart Valve',         'nomes' => ['Smart Valve', 'Válvula inteligente'], 'projeto' => 'AquaFlow', 'preco' => 29990, 'fisico' => true,  'img' => 'images/aquaflow_smart_valve.png'],
        'AQF-LEAK'     => ['nome' => 'Leak Guard',          'nomes' => ['Leak Guard', 'Alerta de vazamento'], 'projeto' => 'AquaFlow', 'preco' => 17990, 'fisico' => true,  'img' => 'images/aquaflow_leak_guard.png'],
        'AQF-GATEWAY'  => ['nome' => 'Gateway',             'nomes' => ['Gateway'],                       'projeto' => 'AquaFlow', 'preco' => 24990, 'fisico' => true,  'img' => 'images/aquaflow_gateway.png'],
        'AQF-POWER'    => ['nome' => 'Power Backup',        'nomes' => ['Power Backup'],                  'projeto' => 'AquaFlow', 'preco' => 19990, 'fisico' => true,  'img' => 'images/aquaflow_power_backup.png'],
        'AQF-CTRL'     => ['nome' => 'Smart Controller',    'nomes' => ['Smart Controller'],              'projeto' => 'AquaFlow', 'preco' => 27990, 'fisico' => true,  'img' => 'images/aquaflow_smart_controller.png'],
        'AQF-ANALYTICS'=> ['nome' => 'Analytics Dashboard', 'nomes' => ['Analytics Dashboard', 'AquaFlow Dashboard'], 'projeto' => 'AquaFlow', 'preco' => 9990, 'fisico' => false, 'img' => 'images/aquaflow_analytics_dashboard.png'],
        // ---------------- Bem-Estar Academy (licenças) ----------------
        'BEM-STUDENT'  => ['nome' => 'Student Manager',     'nomes' => ['Student Manager'],               'projeto' => 'Bem-Estar Academy', 'preco' => 8990,  'fisico' => false, 'img' => 'images/bemestar_logo.png'],
        'BEM-SCHEDULE' => ['nome' => 'Smart Schedule',      'nomes' => ['Smart Schedule'],                'projeto' => 'Bem-Estar Academy', 'preco' => 12990, 'fisico' => false, 'img' => 'images/bemestar_logo.png'],
        'BEM-DASH'     => ['nome' => 'Gym Dashboard',       'nomes' => ['Gym Dashboard'],                 'projeto' => 'Bem-Estar Academy', 'preco' => 9990,  'fisico' => false, 'img' => 'images/bemestar_logo.png'],
        // ---------------- PetControl (licenças) ----------------
        'PET-MANAGER'  => ['nome' => 'Pet Manager',         'nomes' => ['Pet Manager'],                   'projeto' => 'PetControl', 'preco' => 7990,  'fisico' => false, 'img' => 'images/petcontrol_logo.png'],
        'PET-BOOKING'  => ['nome' => 'Smart Booking',       'nomes' => ['Smart Booking'],                 'projeto' => 'PetControl', 'preco' => 9990,  'fisico' => false, 'img' => 'images/petcontrol_logo.png'],
        'PET-DASH'     => ['nome' => 'Pet Dashboard',       'nomes' => ['Pet Dashboard'],                 'projeto' => 'PetControl', 'preco' => 11990, 'fisico' => false, 'img' => 'images/petcontrol_logo.png'],
    ];
}

function lojaReais(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

/**
 * Recalcula o carrinho com os preços oficiais.
 * @param array $itens [['sku'=>..., 'qtd'=>...], ...]
 */
function lojaCalcular(array $itens, string $metodo = ''): array
{
    $cat = lojaCatalogo();
    $linhas = [];
    $subtotal = 0;
    $temFisico = false;
    foreach ($itens as $it) {
        $sku = strtoupper(trim((string) ($it['sku'] ?? '')));
        $qtd = (int) ($it['qtd'] ?? 0);
        if (!isset($cat[$sku]) || $qtd < 1) continue;
        $qtd = min($qtd, 20);
        $p = $cat[$sku];
        if (!$p['fisico']) $qtd = min($qtd, 5);  // licenças: até 5 por pedido
        $total = $p['preco'] * $qtd;
        $subtotal += $total;
        $temFisico = $temFisico || $p['fisico'];
        $linhas[] = ['sku' => $sku, 'nome' => $p['nome'], 'projeto' => $p['projeto'], 'preco' => $p['preco'], 'qtd' => $qtd, 'total' => $total, 'fisico' => $p['fisico'], 'img' => $p['img']];
    }
    $frete = ($temFisico && $subtotal < LOJA_FRETE_GRATIS_ACIMA) ? LOJA_FRETE_CENTAVOS : 0;
    $desconto = $metodo === 'pix' ? (int) round($subtotal * LOJA_PIX_DESCONTO) : 0;
    return [
        'itens' => $linhas,
        'subtotal' => $subtotal,
        'frete' => $frete,
        'desconto' => $desconto,
        'total' => max(0, $subtotal + $frete - $desconto),
        'tem_fisico' => $temFisico,
        'falta_frete_gratis' => $temFisico && $frete > 0 ? LOJA_FRETE_GRATIS_ACIMA - $subtotal : 0,
    ];
}
