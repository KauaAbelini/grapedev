<?php

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function saida(bool $ok, array $dados = [], string $msg = '', int $st = 200): void
{
    http_response_code($st);
    echo json_encode(['sucesso' => $ok, 'mensagem' => $msg] + $dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario_id'])) saida(false, [], 'Faça login para usar a IA.', 401);
$uid = (int) $_SESSION['usuario_id'];

$entrada = json_decode((string) file_get_contents('php://input'), true) ?: [];
$acao = (string) ($entrada['acao'] ?? $_GET['acao'] ?? '');

/* ---------------- banco (tabela criada sozinha, sem apagar nada) ---------------- */
function bancoConstrucoes(): mysqli
{
    require __DIR__ . '/../database/conexao.php';
    /** @var mysqli $conexao */
    $conexao->query("CREATE TABLE IF NOT EXISTS aquaflow_construcoes (
        id INT NOT NULL AUTO_INCREMENT,
        usuario_id INT NOT NULL,
        local_id INT DEFAULT NULL,
        nome VARCHAR(120) NOT NULL,
        descricao TEXT,
        ficha JSON NOT NULL,
        criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_construcoes_usuario (usuario_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $conexao;
}

/* ---------------- ficha: limites e valores válidos ---------------- */
const ESTILOS = ['moderno', 'minimalista', 'contemporaneo', 'luxuoso', 'industrial', 'classico', 'rustico'];
const TELHADOS = ['embutido', 'duas_aguas', 'quatro_aguas', 'plano'];
const TIPOS = ['casa', 'predio', 'comercial'];
const COMODOS = ['sala', 'cozinha', 'quarto', 'suite', 'banheiro', 'lavanderia', 'escritorio', 'loja', 'deposito', 'recepcao', 'gourmet', 'apartamento'];

function fichaPadrao(): array
{
    return [
        'nome' => 'Casa moderna', 'tipo' => 'casa', 'estilo' => 'moderno', 'andares' => 1,
        'largura' => 12, 'profundidade' => 14, 'cor_fachada' => '#f2f2f0', 'cor_detalhe' => '#3b3f46',
        'telhado' => 'embutido', 'fachada_vidro' => false, 'quartos' => 2, 'suites' => 1, 'banheiros' => 1,
        'garagem_vagas' => 1, 'piscina' => false, 'jardim' => true, 'varanda' => false, 'caixa_dagua' => true,
        'comodos' => [],
    ];
}

function limparFicha(array $f, ?array $base = null): array
{
    $p = $base ?: fichaPadrao();
    $int = fn($v, $min, $max, $pad) => is_numeric($v) ? max($min, min($max, (int) round((float) $v))) : $pad;
    $num = fn($v, $min, $max, $pad) => is_numeric($v) ? max($min, min($max, round((float) $v, 1))) : $pad;
    $bool = fn($v, $pad) => is_bool($v) ? $v : (is_numeric($v) ? (bool) $v : (is_string($v) ? in_array(strtolower($v), ['true', 'sim', '1'], true) : $pad));
    $cor = fn($v, $pad) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtolower($v) : $pad;
    $enum = fn($v, $lista, $pad) => in_array($v = strtolower(str_replace(['á', 'í', 'ã', 'é', 'ó', ' '], ['a', 'i', 'a', 'e', 'o', '_'], (string) $v)), $lista, true) ? $v : $pad;

    $tipo = $enum($f['tipo'] ?? null, TIPOS, $p['tipo']);
    $out = [
        'nome' => mb_substr(trim(strip_tags((string) ($f['nome'] ?? $p['nome']))) ?: $p['nome'], 0, 60),
        'tipo' => $tipo,
        'estilo' => $enum($f['estilo'] ?? null, ESTILOS, $p['estilo']),
        'andares' => $int($f['andares'] ?? null, 1, $tipo === 'casa' ? 3 : 12, $p['andares']),
        'largura' => $num($f['largura'] ?? null, 7, 40, $p['largura']),
        'profundidade' => $num($f['profundidade'] ?? null, 7, 40, $p['profundidade']),
        'cor_fachada' => $cor($f['cor_fachada'] ?? null, $p['cor_fachada']),
        'cor_detalhe' => $cor($f['cor_detalhe'] ?? null, $p['cor_detalhe']),
        'telhado' => $enum($f['telhado'] ?? null, TELHADOS, $p['telhado']),
        'fachada_vidro' => $bool($f['fachada_vidro'] ?? null, $p['fachada_vidro']),
        'quartos' => $int($f['quartos'] ?? null, 0, 8, $p['quartos']),
        'suites' => $int($f['suites'] ?? null, 0, 6, $p['suites']),
        'banheiros' => $int($f['banheiros'] ?? null, 0, 8, $p['banheiros']),
        'garagem_vagas' => $int($f['garagem_vagas'] ?? null, 0, 4, $p['garagem_vagas']),
        'piscina' => $bool($f['piscina'] ?? null, $p['piscina']),
        'jardim' => $bool($f['jardim'] ?? null, $p['jardim']),
        'varanda' => $bool($f['varanda'] ?? null, $p['varanda']),
        'caixa_dagua' => $bool($f['caixa_dagua'] ?? null, $p['caixa_dagua']),
        'comodos' => [],
    ];
    $out['suites'] = min($out['suites'], $out['quartos']);
    if ($out['andares'] < 2) $out['varanda'] = false;
    foreach (array_slice((array) ($f['comodos'] ?? []), 0, 30) as $c) {
        if (!is_array($c)) continue;
        $t = $enum($c['tipo'] ?? null, COMODOS, '');
        if ($t === '') continue;
        $out['comodos'][] = [
            'tipo' => $t,
            'nome' => mb_substr(trim(strip_tags((string) ($c['nome'] ?? ucfirst($t)))), 0, 30) ?: ucfirst($t),
            'andar' => $int($c['andar'] ?? 0, 0, $out['andares'] - 1, 0),
        ];
    }
    return $out;
}

/* ---------------- leitor de palavras-chave (funciona sem IA) ---------------- */
function semAcento(string $t): string
{
    $t = mb_strtolower($t);
    return strtr($t, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
}

function numeroPalavra(string $t): ?int
{
    $m = ['um' => 1, 'uma' => 1, 'dois' => 2, 'duas' => 2, 'tres' => 3, 'quatro' => 4, 'cinco' => 5, 'seis' => 6, 'sete' => 7, 'oito' => 8, 'dez' => 10];
    return is_numeric($t) ? (int) $t : ($m[$t] ?? null);
}

function fichaPorPalavras(string $desc, ?array $atual): array
{
    $t = semAcento($desc);
    $f = $atual ?: fichaPadrao();
    $N = '(\d+|um|uma|dois|duas|tres|quatro|cinco|seis|sete|oito|dez)';
    $tira = preg_match('/\b(tira|tirar|remove|remover|sem|retira)\b/', $t);

    if (preg_match('/\b(predio|edificio|apartamentos?)\b/', $t)) { $f['tipo'] = 'predio'; $f['andares'] = max($f['andares'], 5); $f['nome'] = 'Prédio residencial'; }
    if (preg_match('/\b(loja|comercial|escritorio|empresa|mercado|restaurante|clinica)\b/', $t) && !preg_match('/\bcasa\b/', $t)) { $f['tipo'] = 'comercial'; $f['nome'] = 'Prédio comercial'; }
    if (preg_match('/\b(terrea|um andar|1 andar)\b/', $t)) $f['andares'] = 1;
    if (preg_match('/\b(sobrado)\b/', $t)) $f['andares'] = max(2, $f['andares']);
    if (preg_match("/$N\\s*(andares|pavimentos|pisos)/", $t, $m)) $f['andares'] = numeroPalavra($m[1]) ?? $f['andares'];
    if (preg_match("/$N\\s*quartos?/", $t, $m)) $f['quartos'] = numeroPalavra($m[1]) ?? $f['quartos'];
    if (preg_match("/$N\\s*suites?/", $t, $m)) $f['suites'] = numeroPalavra($m[1]) ?? $f['suites'];
    elseif (preg_match('/\b(sendo uma suite|uma suite|com suite)\b/', $t)) $f['suites'] = max(1, $f['suites']);
    if (preg_match("/$N\\s*banheiros?/", $t, $m)) $f['banheiros'] = numeroPalavra($m[1]) ?? $f['banheiros'];
    elseif (preg_match('/(mais um|outro) banheiro/', $t)) $f['banheiros']++;
    if (preg_match("/garagem[^.]{0,20}?$N\\s*(carros|vagas)/", $t, $m) || preg_match("/$N\\s*vagas/", $t, $m)) $f['garagem_vagas'] = numeroPalavra($m[1]) ?? $f['garagem_vagas'];
    elseif (preg_match('/garagem/', $t)) $f['garagem_vagas'] = $tira ? 0 : max(1, $f['garagem_vagas']);
    foreach (['piscina', 'jardim', 'varanda' => 'varanda|sacada', 'caixa_dagua' => "caixa d.?agua|reservatorio"] as $k => $rx) {
        $campo = is_int($k) ? $rx : $k;
        if (preg_match('/\b(' . $rx . ')\b/', $t)) $f[$campo] = !$tira;
    }
    if (preg_match('/vidro|vidraca|envidracad/', $t)) $f['fachada_vidro'] = !$tira;
    foreach (ESTILOS as $e) if (str_contains($t, substr($e, 0, 7))) $f['estilo'] = $e;
    if (str_contains($t, 'luxo')) $f['estilo'] = 'luxuoso';
    if (preg_match('/telhado embutido|platibanda/', $t)) $f['telhado'] = 'embutido';
    elseif (preg_match('/duas aguas|telhado de telha|telhado colonial/', $t)) $f['telhado'] = 'duas_aguas';
    elseif (preg_match('/quatro aguas/', $t)) $f['telhado'] = 'quatro_aguas';
    elseif (preg_match('/telhado plano|laje/', $t)) $f['telhado'] = 'plano';
    if (in_array($f['estilo'], ['classico', 'rustico'], true) && !preg_match('/telhado/', $t)) $f['telhado'] = 'duas_aguas';

    $cores = ['branc' => '#f4f4f2', 'pret' => '#24262b', 'cinza' => '#9aa0a6', 'bege' => '#e6d8bf', 'azul' => '#3c6fd1', 'verde' => '#5f8f6b',
        'amarel' => '#f2cf63', 'vermelh' => '#b9473f', 'marrom' => '#7a5536', 'madeira' => '#9a6a43', 'terracota' => '#c0643c', 'rosa' => '#e8a4b4'];
    if (preg_match('/(fachada|cor|pinta|parede)[^.]{0,25}?(branc|pret|cinza|bege|azul|verde|amarel|vermelh|marrom|madeira|terracota|rosa)/', $t, $m)) $f['cor_fachada'] = $cores[$m[2]];
    elseif (preg_match('/\b(casa|predio)\s+(branc|pret|cinza|bege|azul|verde|amarel|vermelh|rosa)/', $t, $m)) $f['cor_fachada'] = $cores[$m[2]];
    if (preg_match('/(maior|grande|ampla)/', $t) && !$atual) { $f['largura'] = 16; $f['profundidade'] = 18; }
    if (preg_match('/(\d{2,3})\s*m(2|²|etros quadrados)/', $t, $m)) {
        $area = (int) $m[1] / max(1, $f['andares']);
        $f['largura'] = round(sqrt($area * 0.85), 1); $f['profundidade'] = round($area / max(1, $f['largura']), 1);
    }
    if (!$atual) {
        $f['nome'] = ($f['tipo'] === 'casa' ? ($f['andares'] > 1 ? 'Sobrado ' : 'Casa ') : '') . ($f['tipo'] === 'casa' ? $f['estilo'] : $f['nome']);
    }
    return $f;
}

/* ---------------- IA: pede a ficha às IAs do Nex ---------------- */
function fichaPorIA(string $desc, ?array $atual): ?array
{
    require_once __DIR__ . '/../nex/api/nex_rapido.php';
    $config = [];
    if (is_file(__DIR__ . '/../nex/api/nex_chave.php')) {
        $c = include __DIR__ . '/../nex/api/nex_chave.php';
        if (is_array($c)) $config = $c;
    }
    $provs = nexProvedoresIA($config);
    if (!$provs) return null;

    $esquema = '{"nome":"texto curto","tipo":"casa|predio|comercial","estilo":"' . implode('|', ESTILOS) . '","andares":1,'
        . '"largura":12,"profundidade":14,"cor_fachada":"#rrggbb","cor_detalhe":"#rrggbb","telhado":"' . implode('|', TELHADOS) . '",'
        . '"fachada_vidro":false,"quartos":2,"suites":1,"banheiros":1,"garagem_vagas":1,"piscina":false,"jardim":true,"varanda":false,'
        . '"caixa_dagua":true,"comodos":[{"tipo":"' . implode('|', COMODOS) . '","nome":"Sala de estar","andar":0}],"resposta":"frase curta e simpática em pt-BR"}';
    $sistema = "Você é um arquiteto virtual do AquaFlow. Converta o pedido do usuário numa FICHA em JSON para gerar um modelo 3D. "
        . "Responda SOMENTE com um objeto JSON neste formato (medidas em metros, largura e profundidade do prédio entre 7 e 40):\n$esquema\n"
        . "Regras: 'comodos' lista os ambientes de cada andar (andar 0 = térreo) de forma coerente com quartos, suítes e banheiros; "
        . "casa tem no máximo 3 andares; 'varanda' só existe com 2+ andares; escolha cores que combinem com o estilo; "
        . "se o pedido for uma ALTERAÇÃO, mantenha tudo da ficha atual e mude só o que foi pedido. "
        . "'resposta' explica em uma frase o que foi feito, no tom descontraído do Nex.";
    $msg = $atual
        ? "FICHA ATUAL:\n" . json_encode($atual, JSON_UNESCAPED_UNICODE) . "\n\nALTERAÇÃO PEDIDA: " . $desc
        : "PEDIDO: " . $desc;

    $r = nexCorridaIA($provs, $sistema, [], $msg, 20.0);
    if (empty($r['texto'])) return null;
    $txt = $r['texto'];
    if (preg_match('/\{.*\}/s', $txt, $m)) $txt = $m[0];
    $j = json_decode($txt, true);
    if (!is_array($j)) return null;
    $j['_ia'] = $r['nome'] ?? $r['provedor'] ?? 'IA';
    return $j;
}

/* ---------------- ações ---------------- */
if ($acao === 'gerar') {
    $desc = trim((string) ($entrada['descricao'] ?? ''));
    if (mb_strlen($desc) < 3) saida(false, [], 'Descreva o imóvel que você quer.', 422);
    $desc = mb_substr($desc, 0, 1200);
    $atual = is_array($entrada['ficha'] ?? null) ? limparFicha($entrada['ficha']) : null;
    session_write_close(); // a IA pode demorar: não trava o resto do site

    $ia = null;
    try { $ia = fichaPorIA($desc, $atual); } catch (Throwable $e) { $ia = null; }
    if ($ia) {
        $ficha = limparFicha($ia, $atual);
        $resposta = mb_substr(trim((string) ($ia['resposta'] ?? '')), 0, 240) ?: 'Prontinho! Dá uma olhada no modelo.';
        saida(true, ['ficha' => $ficha, 'resposta' => $resposta, 'fonte' => $ia['_ia']]);
    }
    $ficha = limparFicha(fichaPorPalavras($desc, $atual), $atual);
    saida(true, [
        'ficha' => $ficha,
        'resposta' => $atual ? 'Feito! Apliquei a mudança no modelo.' : 'Montei o modelo com base no que você descreveu.',
        'fonte' => 'palavras-chave (nenhuma IA respondeu agora)',
    ]);
}

if ($acao === 'salvar') {
    if (!is_array($entrada['ficha'] ?? null)) saida(false, [], 'Nada para salvar.', 422);
    $ficha = limparFicha($entrada['ficha']);
    $json = json_encode($ficha, JSON_UNESCAPED_UNICODE);
    $desc = mb_substr(trim((string) ($entrada['descricao'] ?? '')), 0, 2000);
    $id = (int) ($entrada['id'] ?? 0);
    $db = bancoConstrucoes();
    if ($id > 0) {
        $st = $db->prepare('UPDATE aquaflow_construcoes SET nome = ?, ficha = ?, descricao = ? WHERE id = ? AND usuario_id = ?');
        $st->bind_param('sssii', $ficha['nome'], $json, $desc, $id, $uid);
        $st->execute();
        if ($st->affected_rows < 0) saida(false, [], 'Não consegui salvar.', 500);
    } else {
        $st = $db->prepare('INSERT INTO aquaflow_construcoes (usuario_id, nome, ficha, descricao) VALUES (?, ?, ?, ?)');
        $st->bind_param('isss', $uid, $ficha['nome'], $json, $desc);
        $st->execute();
        $id = (int) $db->insert_id;
    }
    saida(true, ['id' => $id], 'Modelo salvo!');
}

if ($acao === 'vazamentos') {
    // vazamentos ATIVOS do usuário (os mesmos do 3D e do dashboard) para o Raio-X
    require __DIR__ . '/../database/conexao.php';
    /** @var mysqli $conexao */
    $lista = [];
    try {
        $st = $conexao->prepare('SELECT ambiente, ponto, vazao, DATE_FORMAT(inicio, "%d/%m %H:%i") AS desde FROM aquaflow_vazamentos WHERE usuario_id = ? AND ativo = 1 ORDER BY inicio DESC LIMIT 20');
        $st->bind_param('i', $uid);
        $st->execute();
        $lista = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Throwable $e) {
        $lista = [];
    }
    saida(true, ['vazamentos' => $lista]);
}

if ($acao === 'listar') {
    $db = bancoConstrucoes();
    $st = $db->prepare('SELECT id, nome, DATE_FORMAT(atualizado_em, "%d/%m %H:%i") AS quando FROM aquaflow_construcoes WHERE usuario_id = ? ORDER BY atualizado_em DESC LIMIT 30');
    $st->bind_param('i', $uid);
    $st->execute();
    saida(true, ['modelos' => $st->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

if ($acao === 'abrir' || $acao === 'excluir') {
    $id = (int) ($_GET['id'] ?? $entrada['id'] ?? 0);
    $db = bancoConstrucoes();
    if ($acao === 'excluir') {
        $st = $db->prepare('DELETE FROM aquaflow_construcoes WHERE id = ? AND usuario_id = ?');
        $st->bind_param('ii', $id, $uid);
        $st->execute();
        saida(true, [], 'Modelo excluído.');
    }
    $st = $db->prepare('SELECT id, nome, ficha, descricao FROM aquaflow_construcoes WHERE id = ? AND usuario_id = ?');
    $st->bind_param('ii', $id, $uid);
    $st->execute();
    $l = $st->get_result()->fetch_assoc();
    if (!$l) saida(false, [], 'Modelo não encontrado.', 404);
    saida(true, ['id' => (int) $l['id'], 'ficha' => limparFicha(json_decode($l['ficha'], true) ?: []), 'descricao' => $l['descricao']]);
}

saida(false, [], 'Ação desconhecida.', 400);
