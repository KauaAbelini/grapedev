<?php
/*
=========================================================
NEX — CÉREBRO
Recebe a mensagem, conversa com a IA (Gemini ou OpenAI),
lê os dados do dashboard do usuário logado e devolve
a resposta + as ações que a página deve executar.

POST  { "mensagem": "abre o dashboard" }
GET   ?status=1   → diagnóstico (chave configurada? logado?)
GET   ?limpar=1   → apaga o histórico da conversa
=========================================================
*/

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../auth/auth.php';
iniciarSessao();

function nexResponder(array $dados, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------------------------------------------------------
   CONFIGURAÇÃO (a chave fica em nex_chave.php, fora do git)
--------------------------------------------------------- */
$config = [
    'provedor' => 'gemini',
    'gemini_chave' => '',
    'gemini_modelo' => 'gemini-3.1-flash-lite',
    'openai_chave' => '',
    'openai_modelo' => 'gpt-4o-mini',
];
if (is_file(__DIR__ . '/nex_chave.php')) {
    $arquivo = include __DIR__ . '/nex_chave.php';
    if (is_array($arquivo)) {
        $config = array_merge($config, $arquivo);
    }
}
$provedor = strtolower(trim((string)$config['provedor']));
$chave = trim((string)($provedor === 'openai' ? $config['openai_chave'] : $config['gemini_chave']));
$chaveOk = $chave !== '' && stripos($chave, 'COLOQUE') === false;

// Segunda IA (reserva): se a principal falhar ou atingir o limite, o Nex tenta a outra.
$provedorReserva = $provedor === 'openai' ? 'gemini' : 'openai';
$chaveReserva = trim((string)($provedorReserva === 'openai' ? $config['openai_chave'] : $config['gemini_chave']));
$reservaOk = $chaveReserva !== '' && stripos($chaveReserva, 'COLOQUE') === false;
if (!$chaveOk && $reservaOk) {
    // só a reserva está configurada: ela vira a principal
    [$provedor, $chave, $chaveOk, $reservaOk] = [$provedorReserva, $chaveReserva, true, false];
}

/* Cache de respostas: perguntas iguais no início da conversa respondem na hora. */
const NEX_CACHE_SEG = 6 * 3600;
function nexCacheArquivo(string $mensagem): string
{
    $norm = preg_replace('/[^a-z0-9 ]/', '', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $mensagem) ?: $mensagem));
    $norm = trim(preg_replace('/\s+/', ' ', preg_replace('/^(nex|ei nex|oi nex)\s*/', '', $norm)));
    $pasta = __DIR__ . '/../cache_resp';
    if (!is_dir($pasta)) @mkdir($pasta, 0775, true);
    // por usuário: respostas podem citar o nome de quem perguntou
    return $pasta . '/' . md5(($_SESSION['usuario_id'] ?? 0) . '|' . $norm) . '.json';
}

$logado = isset($_SESSION['usuario_id']);

/* Respostas rápidas, APIs grátis e corrida de IAs (nex_rapido.php) */
require_once __DIR__ . '/nex_rapido.php';
$nexInicio = microtime(true);
$provsIA = nexProvedoresIA($config);
$chaveGemini = trim((string)$config['gemini_chave']);
$chaveGeminiOk = $chaveGemini !== '' && stripos($chaveGemini, 'COLOQUE') === false;
$chaveOk = $chaveOk || (bool)$provsIA;   // qualquer IA configurada já serve

/* ---------------------------------------------------------
   PÁGINAS QUE O NEX SABE ABRIR
--------------------------------------------------------- */
// pasta do site: "/grapedev" no XAMPP e "" no grapedev.com.br (descobre sozinho)
$BASE = rtrim((string)preg_replace('#/backend/nex/api/[^/]*$#', '', (string)($_SERVER['SCRIPT_NAME'] ?? '/grapedev/backend/nex/api/nex_chat.php')), '/');
$PAGINAS = [
    'inicio' => ['Início', "$BASE/public/pages/home.php"],
    'projetos' => ['AquaFlow', "$BASE/public/pages/aquaflow.html"], // a página de projetos saiu do site
    'aquaflow' => ['AquaFlow', "$BASE/public/pages/aquaflow.html"],
    'produtos_aquaflow' => ['Produtos AquaFlow', "$BASE/public/pages/produtosaquaflow.html"],
    'cidade_3d' => ['Cidade 3D', "$BASE/public/pages/cidade_3d.html"],
    'construtor_ia' => ['Construtor 3D com IA', "$BASE/public/3d/construtor_ia.php"],
    'casa_3d' => ['Meu local em 3D', "$BASE/public/3d/3d.php"],
    'catalogo' => ['Catálogo', "$BASE/public/pages/catalogo.html"],
    'bemestar' => ['Bem-Estar Academy', "$BASE/public/pages/bemestar.html"],
    'produtos_bemestar' => ['Produtos Bem-Estar', "$BASE/public/pages/produtosbemestar.html"],
    'petcontrol' => ['PetControl', "$BASE/public/pages/petcontrol.html"],
    'produtos_petcontrol' => ['Produtos PetControl', "$BASE/public/pages/produtospetcontrol.html"],
    'sobre' => ['Sobre nós', "$BASE/public/pages/sobre_nos.html"],
    'contato' => ['Contato', "$BASE/public/pages/contato.html"],
    'cartao' => ['Cartão de visita', "$BASE/public/pages/cartao.html"],
    'dashboard' => ['Dashboard', "$BASE/backend/dashboard/dashboard.php"],
    'consumo' => ['Consumo', "$BASE/backend/dashboard/consumo.php"],
    'gastos' => ['Gastos', "$BASE/backend/dashboard/gastos.php"],
    'historico' => ['Histórico', "$BASE/backend/dashboard/historico.php"],
    'alertas' => ['Alertas', "$BASE/backend/dashboard/alertas.php"],
    'dispositivos' => ['Dispositivos', "$BASE/backend/dashboard/dispositivos.php"],
    'notificacoes' => ['Notificações', "$BASE/backend/dashboard/notificacoes.php"],
    'configuracoes' => ['Configurações', "$BASE/backend/dashboard/configuracoes.php"],
    'locais' => ['Meus locais', "$BASE/backend/locais/locais.php"],
    'adicionar_local' => ['Adicionar local', "$BASE/backend/locais/adicionar_local.php"],
    // volta pro Nex depois de entrar (caminho absoluto: "../../" no endereço é bloqueado pelo firewall da hospedagem)
    'login' => ['Login', "$BASE/backend/auth/login.php?redirect=" . rawurlencode("$BASE/public/pages/nex.html?logou=1")],
    'cadastro' => ['Criar conta', "$BASE/backend/auth/cadastro.php"],
    'sair' => ['Sair da conta', "$BASE/backend/dashboard/logout.php"],
    'carrinho' => ['Carrinho', "$BASE/backend/loja/checkout.php"],
    'pedidos' => ['Meus pedidos', "$BASE/backend/loja/pedidos.php"],
    'esqueci_senha' => ['Recuperar senha', "$BASE/backend/auth/esqueci_senha.php"],
];
$PAGINAS_PRIVADAS = ['construtor_ia', 'casa_3d', 'carrinho', 'pedidos', 'dashboard', 'consumo', 'gastos', 'historico', 'alertas', 'dispositivos', 'notificacoes', 'configuracoes', 'locais', 'adicionar_local'];

/* ---------------------------------------------------------
   DIAGNÓSTICO E LIMPEZA
--------------------------------------------------------- */
if (isset($_GET['status'])) {
    nexResponder([
        'sucesso' => true,
        'ia_configurada' => $chaveOk,
        'provedor' => $provedor,
        'modelo' => $provedor === 'openai' ? $config['openai_modelo'] : ($_SESSION['nex_modelo_ok'] ?? $config['gemini_modelo']),
        'curl' => function_exists('curl_init'),
        'ias_na_corrida' => array_map(fn($p) => $p['nome'] . ' (' . $p['modelo'] . ')', $provsIA),
        'logado' => $logado,
        'usuario' => $logado ? ($_SESSION['usuario_nome'] ?? '') : null,
    ]);
}
if (isset($_GET['teste_youtube'])) {
    $id = nexPrimeiroVideoYoutube((string)$_GET['teste_youtube']);
    nexResponder(['sucesso' => true, 'video' => $id, 'diag' => $GLOBALS['nexYoutubeDiag'] ?? null]);
}
if (isset($_GET['limpar'])) {
    $_SESSION['nex_historico'] = [];
    nexResponder(['sucesso' => true]);
}

/* ---------------------------------------------------------
   MENSAGEM
--------------------------------------------------------- */
$entrada = json_decode((string)file_get_contents('php://input'), true);
$mensagem = trim((string)($entrada['mensagem'] ?? $entrada['message'] ?? ''));
if ($mensagem === '') {
    nexResponder(['sucesso' => false, 'erro' => 'Mensagem vazia.'], 400);
}
$modoCliente = (string)($entrada['modo'] ?? '');
if (mb_strlen($mensagem) > 4000) {
    $mensagem = mb_substr($mensagem, 0, 4000);
}

/* ---------------------------------------------------------
   DADOS DO USUÁRIO (só se estiver logado)
--------------------------------------------------------- */
$dadosUsuario = null;
$erroDados = null;
if ($logado && ((($modoCliente ?: nexIntencao($mensagem)) === 'dados') || preg_match('/dashboard|painel|conta|consumo|gast|vazament|sensor|local|agua|água/iu', $mensagem))) {
    try {
        require_once __DIR__ . '/../../database/conexao.php';
        require_once __DIR__ . '/../../locais/local_contexto.php';
        require_once __DIR__ . '/nex_dados.php';
        $dadosUsuario = nexDadosDoUsuario($conexao, (int)$_SESSION['usuario_id']);
    } catch (Throwable $e) {
        error_log('Nex: erro ao ler dados do usuário: ' . $e->getMessage());
        $erroDados = 'não foi possível ler os dados do banco agora';
    }
}

/* ---------------------------------------------------------
   AÇÕES: transforma o pedido da IA em links seguros
--------------------------------------------------------- */
function nexResolverAcoes(array $acoes, array $PAGINAS, string $contexto = ''): array
{
    $querVideo = (bool)preg_match('/v[ií]deos?|youtube|m[uú]sica|clipe|tocar|assistir/iu', $contexto);
    $saida = [];
    foreach (array_slice($acoes, 0, 4) as $a) {
        $tipo = $a['tipo'] ?? '';
        if ($tipo === 'abrir_pagina') {
            $p = $a['pagina'] ?? '';
            if (isset($PAGINAS[$p])) {
                $saida[] = ['tipo' => 'abrir', 'url' => $PAGINAS[$p][1], 'rotulo' => $PAGINAS[$p][0], 'pagina' => $p];
            }
        } elseif ($tipo === 'abrir_url') {
            $url = trim((string)($a['url'] ?? ''));
            if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                $url = 'https://' . $url;
            }
            if (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url)) {
                $host = parse_url($url, PHP_URL_HOST) ?: $url;
                $saida[] = ['tipo' => 'abrir', 'url' => $url, 'rotulo' => $host];
            }
        } elseif ($tipo === 'musica') {
            $termo = trim((string)($a['termo'] ?? ''));
            $videos = $termo !== '' ? nexBuscarMusicas($termo) : [];
            if ($videos) {
                $saida[] = ['tipo' => 'musica', 'videos' => $videos, 'termo' => $termo];
            }
        } elseif ($tipo === 'pesquisar') {
            $termo = trim((string)($a['termo'] ?? ''));
            if ($termo !== '') {
                $site = strtolower((string)($a['site'] ?? ''));
                if ($site === '' || ($site === 'google' && $querVideo)) {
                    $site = $querVideo ? 'youtube' : 'google';
                }
                $sites = [
                    'youtube' => 'https://www.youtube.com/results?search_query=',
                    'maps' => 'https://www.google.com/maps/search/',
                    'wikipedia' => 'https://pt.wikipedia.org/w/index.php?search=',
                    'google' => 'https://www.google.com/search?q=',
                ];
                $base = $sites[$site] ?? $sites['google'];
                $item = ['tipo' => 'abrir', 'url' => $base . rawurlencode($termo), 'rotulo' => 'Pesquisa: ' . $termo];
                // YouTube: acha o primeiro vídeo para tocar dentro da própria página do Nex
                if ($site === 'youtube') {
                    $video = nexPrimeiroVideoYoutube($termo);
                    if ($video) {
                        $item['embed'] = 'https://www.youtube.com/embed/' . $video . '?autoplay=1&rel=0';
                        $item['rotulo'] = 'YouTube: ' . $termo;
                    }
                }
                $saida[] = $item;
            }
        }
    }
    return $saida;
}

/** Busca no YouTube e devolve o id do primeiro vídeo (ou null). */
function nexPrimeiroVideoYoutube(string $termo): ?string
{
    if (!function_exists('curl_init')) return null;
    $buffer = '';
    $id = null;
    $ch = curl_init('https://www.youtube.com/results?hl=pt-BR&search_query=' . rawurlencode($termo));
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => ['Accept-Language: pt-BR,pt;q=0.9', 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36'],
        // a página é grande: para de baixar assim que achar o primeiro vídeo
        CURLOPT_WRITEFUNCTION => function ($c, $parte) use (&$buffer, &$id) {
            $buffer .= $parte;
            if (preg_match('/"videoId":"([A-Za-z0-9_-]{11})"/', $buffer, $m)) {
                $id = $m[1];
                return -1;
            }
            if (strlen($buffer) > 3000000) return -1;
            return strlen($parte);
        },
    ]);
    if (!ini_get('curl.cainfo')) {
        foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $ca) {
            if (is_file($ca)) { curl_setopt($ch, CURLOPT_CAINFO, $ca); break; }
        }
    }
    curl_exec($ch);
    $GLOBALS['nexYoutubeDiag'] = ['erro' => curl_error($ch), 'bytes' => strlen($buffer)];
    curl_close($ch);
    return $id;
}

/* ---------------------------------------------------------
   MÚSICA: o Nex toca só o áudio do YouTube, sem abrir nada
--------------------------------------------------------- */

/** Busca no YouTube e devolve até $max vídeos [id, titulo]. */
function nexBuscarMusicas(string $termo, int $max = 6): array
{
    if (!function_exists('curl_init')) return [];
    $buffer = '';
    $lista = [];
    $ch = curl_init('https://www.youtube.com/results?hl=pt-BR&gl=BR&search_query=' . rawurlencode($termo));
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => ['Accept-Language: pt-BR,pt;q=0.9', 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36'],
        CURLOPT_WRITEFUNCTION => function ($c, $parte) use (&$buffer, &$lista, $max) {
            $buffer .= $parte;
            if (preg_match_all('/"videoRenderer":\{"videoId":"([A-Za-z0-9_-]{11})".{0,4000}?"title":\{"runs":\[\{"text":"((?:[^"\\\\]|\\\\.)*)"/s', $buffer, $mm, PREG_SET_ORDER)) {
                $lista = [];
                foreach ($mm as $m) {
                    $titulo = json_decode('"' . $m[2] . '"');
                    $lista[$m[1]] = is_string($titulo) ? $titulo : '';
                }
                if (count($lista) >= $max) return -1;
            }
            if (strlen($buffer) > 2500000) return -1;
            return strlen($parte);
        },
    ]);
    if (!ini_get('curl.cainfo')) {
        foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $ca) {
            if (is_file($ca)) { curl_setopt($ch, CURLOPT_CAINFO, $ca); break; }
        }
    }
    curl_exec($ch);
    curl_close($ch);
    $saida = [];
    foreach (array_slice($lista, 0, $max, true) as $id => $titulo) {
        $saida[] = ['id' => $id, 'titulo' => $titulo];
    }
    if (!$saida) {
        // plano B: o buscador antigo (só o id)
        $id = nexPrimeiroVideoYoutube($termo);
        if ($id) $saida[] = ['id' => $id, 'titulo' => $termo];
    }
    return $saida;
}

/**
 * Entende pedidos de música: "toca Coldplay", "coloca uma música do Matuê",
 * "pausa a música", "próxima", "para a música", "aumenta o volume".
 * Devolve null quando a frase não é sobre música.
 */
function nexComandoMusica(string $mensagem): ?array
{
    $t = trim(nexSemAcento($mensagem));
    $t = preg_replace('/^(ei |hey |ok |oi )?(nex|next)[\s,!.:]*/u', '', $t);
    $t = trim(preg_replace('/[!.?]+$/u', '', $t));
    $temMusica = (bool)preg_match('/\b(musica|musicas|som|cancao|playlist|faixa)\b/u', $t);
    $curta = count(preg_split('/\s+/', $t)) <= 4;

    // controles do player
    if (preg_match('/^(pausa|pause|pausar|da (um )?pause)\b/u', $t) && ($temMusica || $curta)) return ['tipo' => 'musica_controle', 'comando' => 'pausar'];
    if (preg_match('/^(para|parar|pare|desliga|desligar|tira|tirar|chega de)\b/u', $t) && $temMusica) return ['tipo' => 'musica_controle', 'comando' => 'parar'];
    if (preg_match('/^(continua|continuar|continue|despausa|volta a tocar|retoma|solta)\b/u', $t) && ($temMusica || $curta)) return ['tipo' => 'musica_controle', 'comando' => 'continuar'];
    if ((preg_match('/^(proxima|pula|pular)\b/u', $t) && ($temMusica || $curta)) || (preg_match('/^(passa|troca|outra)\b/u', $t) && $temMusica)) return ['tipo' => 'musica_controle', 'comando' => 'proxima'];
    if (preg_match('/\b(aumenta|sobe|mais alto)\b/u', $t) && preg_match('/volume|som|musica|mais alto/u', $t)) return ['tipo' => 'musica_controle', 'comando' => 'mais_alto'];
    if (preg_match('/\b(abaixa|diminui|baixa|mais baixo)\b/u', $t) && preg_match('/volume|som|musica|mais baixo/u', $t)) return ['tipo' => 'musica_controle', 'comando' => 'mais_baixo'];

    // tocar
    $verboForte = '(toca|toque|tocar|play|quero ouvir|bota pra tocar|coloca pra tocar|poe pra tocar|reproduz|reproduza|reproduzir)';
    $verboFraco = '(coloca|coloque|colocar|bota|bote|botar|poe|ponha)';
    $termo = null;
    if (preg_match('/^' . $verboForte . '\b\s*(.*)$/u', $t, $m)) {
        $termo = $m[2];
    } elseif (preg_match('/^' . $verboFraco . '\b\s*(.*)$/u', $t, $m) && $temMusica) {
        $termo = $m[2];
    } elseif (preg_match('/^(me )?(da|de) (um )?play\b\s*(.*)$/u', $t, $m)) {
        $termo = $m[4];
    }
    if ($termo !== null) $termo = preg_replace('/^(em|no|na|nos|nas)\s+/u', '', trim($termo));
    if ($termo === null) return null;

    $termo = trim(preg_replace('/^(a |o |as |os |uma |um |umas |uns )?(musica|musicas|som|cancao|playlist|faixa)?\s*(d[aeo]s? |de )?/u', '', $termo));
    $termo = trim(preg_replace('/\s*(pra mim|para mim|no youtube|ai|por favor|pfv|pf)$/u', '', $termo));
    if ($termo === '' || preg_match('/^(alguma( coisa)?|qualquer( uma| coisa)?|algo|uma boa|boa|legal)$/u', $termo)) {
        $termo = 'musicas mais tocadas brasil';
    }
    // pega o texto original (com acentos) para a busca, quando der
    return ['tipo' => 'musica', 'termo' => $termo];
}

/* ---------------------------------------------------------
   PLANO B: entende comandos simples mesmo sem IA
--------------------------------------------------------- */
function nexSemAcento(string $t): string
{
    $t = mb_strtolower($t, 'UTF-8');
    return strtr($t, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
}

function nexComandoLocal(string $mensagem): ?array
{
    $t = nexSemAcento($mensagem);
    if (!preg_match('/\b(abr[ea]|abrir|abri|mostr[ae]|mostrar|v[aá]i? para|ir para|entra[r]? n[oa]|me leva|leva pr[oa]|leva para|vai pr[oa]|acessar|acessa|quero ver)\b/u', $t)
        && !preg_match('/\b(login|logar|entrar na (minha )?conta|sair da (minha )?conta|deslogar)\b/u', $t)) {
        return null;
    }
    $mapa = [
        'dashboard' => '/dashboard|painel/',
        'consumo' => '/\bconsumo\b/',
        'gastos' => '/\bgastos?\b/',
        'historico' => '/historico/',
        'alertas' => '/alertas?\b/',
        'dispositivos' => '/dispositivos?/',
        'notificacoes' => '/notifica/',
        'esqueci_senha' => '/esqueci (a |minha )?senha|recuperar (a |minha )?senha/',
        'carrinho' => '/carrinho|finalizar (a )?compra|checkout/',
        'pedidos' => '/(meus )?pedidos|minhas compras|historico de compras/',
        'configuracoes' => '/configura|perfil|senha/',
        'adicionar_local' => '/adicionar local|novo local/',
        'locais' => '/\blocais\b|meus locais/',
        'produtos_aquaflow' => '/produtos? (do )?aquaflow/',
        'produtos_bemestar' => '/produtos? (do )?bem.?estar/',
        'produtos_petcontrol' => '/produtos? (do )?pet ?control/',
        'construtor_ia' => '/construtor|criar (uma |minha )?casa|montar (uma |minha )?casa|projetar (uma |minha )?casa/',
        'casa_3d' => '/(minha |meu )(casa|local|imovel|empresa) (em )?3d|planta 3d/',
        'cidade_3d' => '/cidade|city|3d/',
        'catalogo' => '/catalogo/',
        'aquaflow' => '/aquaflow/',
        'bemestar' => '/bem.?estar|academia/',
        'petcontrol' => '/pet ?control|pet shop/',
        'projetos' => '/projetos/',
        'sobre' => '/sobre|equipe/',
        'contato' => '/contato/',
        'cartao' => '/cartao/',
        'cadastro' => '/cadastr|criar conta/',
        'sair' => '/sair da (minha )?conta|deslogar|logout/',
        'login' => '/login|logar|entrar na (minha )?conta/',
        'inicio' => '/inicio|home|pagina inicial/',
    ];
    foreach ($mapa as $pagina => $re) {
        if (preg_match($re, $t)) {
            return ['tipo' => 'abrir_pagina', 'pagina' => $pagina];
        }
    }
    if (preg_match('/\b(abr[ea]|abrir|abri|acessa[r]?|entra[r]? n[oa])\s+(o |a )?(site )?(do |da )?([a-z0-9\-]+(\.[a-z0-9\-]+)+)/', $t, $m)) {
        return ['tipo' => 'abrir_url', 'url' => $m[5]];
    }
    if (preg_match('/\b(youtube|google|gmail|instagram|whatsapp|github|netflix|spotify|chatgpt|gemini|wikipedia|twitter|tiktok|facebook|linkedin)\b/', $t, $m)) {
        $sites = ['youtube' => 'youtube.com', 'google' => 'google.com', 'gmail' => 'mail.google.com', 'instagram' => 'instagram.com', 'whatsapp' => 'web.whatsapp.com', 'github' => 'github.com', 'netflix' => 'netflix.com', 'spotify' => 'open.spotify.com', 'chatgpt' => 'chatgpt.com', 'gemini' => 'gemini.google.com', 'wikipedia' => 'pt.wikipedia.org', 'twitter' => 'x.com', 'tiktok' => 'tiktok.com', 'facebook' => 'facebook.com', 'linkedin' => 'linkedin.com'];
        return ['tipo' => 'abrir_url', 'url' => 'https://' . $sites[$m[1]]];
    }
    return null;
}


/* ---------------------------------------------------------
   INTENÇÃO (decide o "evento" animado e o tipo de resposta)
--------------------------------------------------------- */
function nexIntencao(string $mensagem): string
{
    $t = nexSemAcento($mensagem);
    if (preg_match('/^(oi+|ola|e ai|eai|opa|bom dia|boa tarde|boa noite|tudo bem|tudo bom|obrigad|valeu|tchau|ate mais|kk+|haha|rs+|blz|beleza)\b/u', $t) || preg_match('/\b(piada|me (faz|faca) rir|como (voce|vc) esta|quem e voce|quem (voce|vc) e)\b/u', $t)) {
        return 'conversa';
    }
    if (preg_match('/\b(consumo|gast(o|ei|ando)|agua|vazament|sensor|leitura|litros?|meu dashboard|minha conta|meus locais|meu local|conta de agua|economi)/u', $t)) {
        return 'dados';
    }
    // perguntas sobre a GrapeDev / o próprio Nex: ele já sabe, não precisa pesquisar
    if (preg_match('/\b(grape ?dev|aqua ?flow|petcontrol|pet control|bem.?estar|nex|kaua|abelini|rafael|vitoria|guilherme|marcelo|equipe|criador|te criou|te fez|te programou|desenvolveu (voce|vc)|tcc)\b/u', $t)) {
        return 'pensando';
    }
    if (preg_match('/\b(pesquis|procur|busca|noticia|hoje|agora|atual|ultim[oa]s?|preco|cotacao|dolar|clima|previsao|temperatura|quem (e|foi|ganhou|venceu)|quando (e|foi|sera|vai)|onde fica|lancamento|resultado|placar|jogo d[oa]|20[2-3][0-9])/u', $t)) {
        return 'pesquisa';
    }
    if (preg_match('/^(abr|abre|abrir|abra|mostr|me leva|leva|vai pr|ir pr|entra|acess|toca|coloca|pesquisa no youtube)/u', $t)) {
        return 'acao';
    }
    return 'pensando';
}

/* ---------------------------------------------------------
   INSTRUÇÕES DO NEX
--------------------------------------------------------- */
$listaPaginas = '';
foreach ($PAGINAS as $k => $v) {
    $listaPaginas .= "- $k: {$v[0]}" . (in_array($k, $PAGINAS_PRIVADAS, true) ? ' (precisa estar logado)' : '') . "\n";
}
$agora = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y H:i');

$intencao = in_array($modoCliente, ['pesquisa', 'dados', 'acao', 'conversa', 'pensando'], true) ? $modoCliente : nexIntencao($mensagem);
$precisaDados = $intencao === 'dados' || preg_match('/dashboard|painel|conta|consumo|gast|vazament|sensor|local/iu', $mensagem);

if ($logado && $dadosUsuario && $precisaDados) {
    $contextoUsuario = "O usuário ESTÁ LOGADO. Dados atuais da conta e do dashboard (use para responder perguntas sobre consumo, gastos, vazamentos, sensores e locais):\n" .
        json_encode($dadosUsuario, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} elseif ($logado && $dadosUsuario) {
    $contextoUsuario = 'O usuário está logado como ' . ($_SESSION['usuario_nome'] ?? 'usuário') . '. Se ele perguntar sobre consumo, gastos, vazamentos ou sensores, diga que vai consultar o dashboard.';
} elseif ($logado) {
    $contextoUsuario = 'O usuário está logado como ' . ($_SESSION['usuario_nome'] ?? 'usuário') . ', mas ' . ($erroDados ?? 'os dados não puderam ser lidos') . '.';
} else {
    $contextoUsuario = 'O usuário NÃO está logado. Se ele pedir dados da conta/dashboard ou pedir para entrar na conta, explique que precisa fazer login e use a ação abrir_pagina com pagina "login". Você nunca pede nem recebe senhas: o login é feito pela própria pessoa na tela de login.';
}

$conhecimento = '';
if (is_file(__DIR__ . '/nex_conhecimento.php')) {
    $c = include __DIR__ . '/nex_conhecimento.php';
    if (is_string($c)) $conhecimento = $c;
}

$sistema = <<<TXT
Você é o Nex, o assistente virtual da GrapeDev, com personalidade futurista no estilo JARVIS: inteligente, simpático, direto e prestativo.
Responda sempre em português do Brasil. Suas respostas podem ser lidas em voz alta, então use frases naturais e evite markdown pesado (sem tabelas; listas curtas são ok). Não use emojis.
Você responde QUALQUER pergunta, como um assistente de IA completo (ChatGPT/Gemini): explique, ajude com código, estudos, ideias, cálculos, textos etc.
Seja breve por padrão (até 4 frases) e aprofunde só quando pedirem.

SOBRE A GRAPEDEV: empresa de tecnologia (projeto de TCC) com os projetos AquaFlow, Bem-Estar Academy, PetControl e a AquaFlow City 3D. Seu criador é o Kauã Abelini.
$conhecimento

AÇÕES: você controla o navegador do usuário devolvendo ações no campo "acoes".
- abrir_pagina: abre uma página do site. Use "pagina" com uma destas chaves:
$listaPaginas
- abrir_url: abre qualquer site externo dentro da própria página do Nex (ele continua ouvindo). Use "url" (ex.: https://www.youtube.com).
- pesquisar: pesquisa algo. Use "termo" e "site" (google, youtube, maps ou wikipedia).
- musica: toca uma música só no áudio, sem abrir nada. Use "termo" com o nome da música/artista. Use SEMPRE esta ação (e não pesquisar) quando pedirem para tocar ou ouvir música.
Só inclua ações quando o usuário pedir para abrir, mostrar, ir, entrar, acessar, pesquisar ou tocar algo. Para conversa normal, "acoes" deve ser uma lista vazia.
Se o usuário pedir uma página que precisa de login e ele não estiver logado, abra a página "login".
Quando abrir algo, diga em uma frase curta o que está abrindo. Nunca diga que fez algo que não está nas ações.

CONTA DO USUÁRIO:
$contextoUsuario

Data e hora atual: $agora.
Classifique também o "evento" da sua resposta: "conversa" (papo leve), "dados" (informações da conta/dashboard), "acao" (abrir algo), "pesquisa" (fatos atuais) ou "pensando" (explicações, ideias, código, cálculos).
Responda SOMENTE com JSON no formato: {"resposta": "texto", "evento": "pensando", "acoes": [ {"tipo": "...", "pagina": "...", "url": "...", "termo": "...", "site": "..."} ]}
TXT;

/* ---------------------------------------------------------
   CHAMADAS HTTP
--------------------------------------------------------- */
function nexHttp(string $url, array $headers, ?array $corpo, int $timeout = 9): array
{
    if (!function_exists('curl_init')) {
        return [0, null, 'A extensão cURL do PHP está desativada (ative "extension=curl" no php.ini do XAMPP).'];
    }
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
    ];
    if ($corpo !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($corpo, JSON_UNESCAPED_UNICODE);
    }
    // XAMPP no Windows às vezes não acha os certificados SSL; usa o pacote do próprio XAMPP se existir.
    if (!ini_get('curl.cainfo')) {
        foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $ca) {
            if (is_file($ca)) {
                $opts[CURLOPT_CAINFO] = $ca;
                break;
            }
        }
    }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $erro = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$status, $resp === false ? null : json_decode($resp, true), $erro ?: null];
}

function nexEscolherModeloGemini(string $chave): ?string
{
    [$st, $json] = nexHttp('https://generativelanguage.googleapis.com/v1beta/models?pageSize=200', ['x-goog-api-key: ' . $chave], null, 15);
    if ($st !== 200 || empty($json['models'])) {
        return null;
    }
    $candidatos = [];
    foreach ($json['models'] as $m) {
        $nome = str_replace('models/', '', $m['name'] ?? '');
        $metodos = $m['supportedGenerationMethods'] ?? [];
        if (!in_array('generateContent', $metodos, true)) continue;
        if (!str_contains($nome, 'flash')) continue;
        if (preg_match('/tts|image|live|audio|embed|exp|thinking|robotics|computer/', $nome)) continue;
        preg_match('/gemini-(\d+(?:\.\d+)?)/', $nome, $v);
        $versao = isset($v[1]) ? (float)$v[1] : 0;
        $pontos = $versao * 10 - (str_contains($nome, 'lite') ? 3 : 0) - (str_contains($nome, 'preview') ? 1 : 0);
        $candidatos[$nome] = $pontos;
    }
    if (!$candidatos) return null;
    arsort($candidatos);
    return array_key_first($candidatos);
}

function nexChamarGemini(string $chave, string $modelo, string $sistema, array $historico, string $mensagem): array
{
    $contents = [];
    foreach ($historico as $h) {
        $contents[] = ['role' => $h['papel'] === 'nex' ? 'model' : 'user', 'parts' => [['text' => $h['texto']]]];
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $mensagem]]];

    $corpo = [
        'systemInstruction' => ['parts' => [['text' => $sistema]]],
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.7,
            'responseMimeType' => 'application/json',
            'responseSchema' => [
                'type' => 'OBJECT',
                'properties' => [
                    'resposta' => ['type' => 'STRING'],
                    'evento' => ['type' => 'STRING'],
                    'acoes' => [
                        'type' => 'ARRAY',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'tipo' => ['type' => 'STRING'],
                                'pagina' => ['type' => 'STRING'],
                                'url' => ['type' => 'STRING'],
                                'termo' => ['type' => 'STRING'],
                                'site' => ['type' => 'STRING'],
                            ],
                            'required' => ['tipo'],
                        ],
                    ],
                ],
                'required' => ['resposta', 'acoes'],
            ],
        ],
    ];
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';
    [$st, $json, $erro] = nexHttp($url, ['Content-Type: application/json', 'x-goog-api-key: ' . $chave], $corpo);
    if ($erro) return ['erro' => $erro, 'status' => $st];
    if ($st !== 200) {
        return ['erro' => $json['error']['message'] ?? ('HTTP ' . $st), 'status' => $st];
    }
    $texto = '';
    foreach ($json['candidates'][0]['content']['parts'] ?? [] as $p) {
        if (empty($p['thought']) && isset($p['text'])) $texto .= $p['text'];
    }
    return ['texto' => $texto, 'status' => 200];
}


function nexPesquisarGemini(string $chave, string $modelo, string $mensagem, array $historico): array
{
    $contents = [];
    foreach (array_slice($historico, -4) as $h) {
        $contents[] = ['role' => $h['papel'] === 'nex' ? 'model' : 'user', 'parts' => [['text' => $h['texto']]]];
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $mensagem]]];
    $hoje = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y');
    $corpo = [
        'systemInstruction' => ['parts' => [['text' => "Você é o Nex, assistente da GrapeDev. Pesquise na web e responda em português do Brasil, em no máximo 4 frases naturais (vão ser lidas em voz alta), sem markdown e sem links. Hoje é $hoje."]]],
        'contents' => $contents,
        'tools' => [['google_search' => (object)[]]],
        'generationConfig' => ['temperature' => 0.4],
    ];
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';
    [$st, $json, $erro] = nexHttp($url, ['Content-Type: application/json', 'x-goog-api-key: ' . $chave], $corpo, 15);
    if ($erro || $st !== 200) {
        return ['erro' => $erro ?: ($json['error']['message'] ?? 'HTTP ' . $st), 'status' => $st];
    }
    $texto = '';
    foreach ($json['candidates'][0]['content']['parts'] ?? [] as $p) {
        if (empty($p['thought']) && isset($p['text'])) $texto .= $p['text'];
    }
    $fontes = [];
    foreach ($json['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [] as $c) {
        if (!empty($c['web']['uri'])) {
            $titulo = $c['web']['title'] ?? parse_url($c['web']['uri'], PHP_URL_HOST);
            $fontes[$titulo] = ['titulo' => $titulo, 'url' => $c['web']['uri']];
        }
    }
    $texto = trim(preg_replace('/\*\*|__|\[\d+\]/', '', $texto));
    return $texto !== '' ? ['texto' => $texto, 'fontes' => array_values(array_slice($fontes, 0, 4)), 'status' => 200] : ['erro' => 'resposta vazia', 'status' => 200];
}

function nexChamarOpenAI(string $chave, string $modelo, string $sistema, array $historico, string $mensagem): array
{
    $msgs = [['role' => 'system', 'content' => $sistema]];
    foreach ($historico as $h) {
        $msgs[] = ['role' => $h['papel'] === 'nex' ? 'assistant' : 'user', 'content' => $h['texto']];
    }
    $msgs[] = ['role' => 'user', 'content' => $mensagem];
    [$st, $json, $erro] = nexHttp('https://api.openai.com/v1/chat/completions', ['Content-Type: application/json', 'Authorization: Bearer ' . $chave], [
        'model' => $modelo,
        'messages' => $msgs,
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.7,
    ]);
    if ($erro) return ['erro' => $erro, 'status' => $st];
    if ($st !== 200) return ['erro' => $json['error']['message'] ?? ('HTTP ' . $st), 'status' => $st];
    return ['texto' => $json['choices'][0]['message']['content'] ?? '', 'status' => 200];
}

function nexMensagemDeErro(array $r): string
{
    $st = $r['status'] ?? 0;
    $e = (string)($r['erro'] ?? '');
    if ($st === 400 && stripos($e, 'API key') !== false || $st === 401 || $st === 403) {
        return 'Minha chave de acesso à IA foi recusada. Confira a chave no arquivo nex_chave.php.';
    }
    if ($st === 429) {
        return 'Recebi perguntas demais em pouco tempo e o limite gratuito da IA foi atingido. Espere um minutinho e tente de novo.';
    }
    if ($st === 503 || stripos($e, 'timed out') !== false) {
        return 'Os servidores da IA do Google estão sobrecarregados agora. Tente de novo em alguns instantes.';
    }
    if (stripos($e, 'SSL') !== false || stripos($e, 'certificate') !== false) {
        return 'Não consegui me conectar com segurança à IA (problema de certificado SSL no XAMPP).';
    }
    if ($st === 0) {
        return 'Não consegui me conectar à internet para falar com a IA. Detalhe: ' . $e;
    }
    return 'Tive um problema ao falar com a IA (' . $e . ').';
}

/* ---------------------------------------------------------
   CONVERSA
--------------------------------------------------------- */
$historico = $_SESSION['nex_historico'] ?? [];

// MÚSICA: responde na hora, sem IA, e a página toca só o áudio (nada abre)
$pedidoMusica = nexComandoMusica($mensagem);
if ($pedidoMusica) {
    session_write_close();
    if ($pedidoMusica['tipo'] === 'musica') {
        $videos = nexBuscarMusicas($pedidoMusica['termo']);
        if ($videos) {
            $nome = $videos[0]['titulo'] !== '' ? $videos[0]['titulo'] : $pedidoMusica['termo'];
            $respMusica = 'Tocando ' . $nome . '.';
            $acoesMusica = [['tipo' => 'musica', 'videos' => $videos, 'termo' => $pedidoMusica['termo']]];
        } else {
            $respMusica = 'Não consegui achar essa música agora. Tenta falar o nome de outro jeito.';
            $acoesMusica = [];
        }
    } else {
        $falas = ['pausar' => 'Música pausada.', 'continuar' => 'Voltando a tocar.', 'parar' => 'Parei a música.', 'proxima' => 'Próxima.', 'mais_alto' => 'Aumentei o volume.', 'mais_baixo' => 'Abaixei o volume.'];
        $respMusica = $falas[$pedidoMusica['comando']] ?? 'Ok.';
        $acoesMusica = [$pedidoMusica];
    }
    nexResponder([
        'sucesso' => true,
        'resposta' => $respMusica,
        'evento' => 'acao',
        'fontes' => [],
        'painel' => null,
        'acoes' => $acoesMusica,
        'logado' => $logado,
        'usuario' => $logado ? ($_SESSION['usuario_nome'] ?? '') : null,
        'ia_configurada' => $chaveOk,
        'fonte' => 'musica',
        'ia' => null,
        'tempo_ms' => (int)((microtime(true) - $nexInicio) * 1000),
    ]);
}

$comandoLocal = nexComandoLocal($mensagem);

$resposta = null;
$acoes = [];
$aviso = null;
$evento = $intencao;
$fontes = [];

// Atalho: comando simples ("abre o dashboard") responde na hora, sem esperar a IA.
$comandoSimples = $comandoLocal && !str_contains($mensagem, '?') && count(preg_split('/\s+/', trim($mensagem))) <= 8;
if ($comandoSimples) {
    $evento = 'acao';
}

// A partir daqui só tem rede pela frente: libera a sessão para não travar
// outros pedidos (a voz, por exemplo). Ela é reaberta no fim para salvar o histórico.
session_write_close();

// RESPOSTAS RÁPIDAS: prontas -> dados da conta -> hora/contas/APIs grátis. Sem IA.
$fonte = null;
$rapida = false;
if (!$comandoSimples && !$comandoLocal) {
    $rap = nexRespostaPronta($mensagem, $logado ? (string)($_SESSION['usuario_nome'] ?? '') : '')
        ?? nexRespostaDados($mensagem, $dadosUsuario)
        ?? nexRespostaFerramentas($mensagem, ['cidade' => trim((string)($dadosUsuario['cidade'] ?? '')) ?: (string)($config['cidade_padrao'] ?? 'Mococa')]);
    if ($rap) {
        $resposta = $rap['resposta'];
        $evento = $rap['evento'] ?? $evento;
        $acoes = $rap['acoes'] ?? [];
        $fontes = $rap['fontes'] ?? [];
        $fonte = $rap['fonte'] ?? 'rapida';
        $rapida = true;
    }
}

// Pesquisa de verdade na internet (Google) quando a pergunta precisa de informação atual.
// Se a chave não tiver cota para a busca (comum no plano grátis), o Nex lembra e não tenta de novo.
$buscaIndisponivel = !empty($_SESSION['nex_sem_busca']) && (time() - (int)$_SESSION['nex_sem_busca']) < 3600;
if ($resposta === null && $chaveGeminiOk && !$comandoSimples && $intencao === 'pesquisa' && !$buscaIndisponivel) {
    $rp = nexPesquisarGemini($chaveGemini, $_SESSION['nex_modelo_ok'] ?? 'gemini-3.1-flash-lite', $mensagem, $historico);
    if (isset($rp['texto'])) {
        $resposta = $rp['texto'];
        $fontes = $rp['fontes'];
        $fonte = 'ia:gemini-busca';
    } elseif (in_array($rp['status'] ?? 0, [429, 400, 403], true)) {
        $_SESSION['nex_sem_busca'] = time();
        $buscaIndisponivel = true;
    }
}

if ($resposta === null && ($buscaIndisponivel || !$chaveGeminiOk)) {
    $sistema .= "\n\nIMPORTANTE: agora você NÃO tem acesso à internet. Nunca invente valores atuais (cotações, preços, clima, placares, notícias de hoje, resultados recentes). " .
        "Para esse tipo de pergunta, diga em uma frase que não tem o dado em tempo real e que vai abrir a pesquisa, e inclua a ação pesquisar com o termo. " .
        "Para fatos que não mudam (história, ciência, definições), responda normalmente.";
}

// Resposta guardada (só para perguntas de conversa no começo, sem dados pessoais)
$podeCache = !$comandoSimples && empty($historico) && in_array($intencao, ['conversa', 'pensando'], true) && mb_strlen($mensagem) <= 160;
if ($podeCache && $resposta === null) {
    $arqCache = nexCacheArquivo($mensagem);
    if (is_file($arqCache) && time() - filemtime($arqCache) < NEX_CACHE_SEG) {
        $c = json_decode((string)file_get_contents($arqCache), true);
        if (is_array($c) && !empty($c['resposta'])) {
            $resposta = $c['resposta'];
            $acoes = is_array($c['acoes'] ?? null) ? $c['acoes'] : [];
        }
    }
}

if ($chaveOk && !$comandoSimples && $resposta === null) {
    $histCurto = array_slice($historico, -8);   // menos texto = resposta mais rápida

    // CORRIDA: todas as IAs configuradas ao mesmo tempo, a primeira que responder vence.
    $r = nexCorridaIA($provsIA, $sistema, $histCurto, $mensagem);

    // Algum modelo saiu do ar? Troca sozinho por outro da mesma IA e tenta de novo.
    if (!isset($r['texto']) && !empty($r['falhas'])) {
        $trocados = nexTrocarModelosQuebrados($r['falhas']);
        if ($trocados) {
            $r2 = nexCorridaIA($trocados, $sistema, $histCurto, $mensagem);
            if (isset($r2['texto'])) $r = $r2;
        }
    }
    if (isset($r['texto']) && ($r['provedor'] ?? '') === 'gemini') {
        $_SESSION['nex_modelo_ok'] = $r['modelo'];
    }

    // Último recurso: a fila antiga de modelos do Gemini, um por vez.
    if (!isset($r['texto']) && $chaveGeminiOk) {
        $fila = array_values(array_unique(array_filter([
            'gemini-3.1-flash-lite',
            (string)$config['gemini_modelo'],
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-3.8-flash',
        ])));
        $viuLimite = ($r['status'] ?? 0) === 429;
        $inicio = microtime(true);
        foreach ($fila as $modelo) {
            if (microtime(true) - $inicio > 12) break;
            if ($modelo === ($_SESSION['nex_modelo_ok'] ?? '')) continue; // já tentou na corrida
            $rg = nexChamarGemini($chaveGemini, $modelo, $sistema, $histCurto, $mensagem);
            if (isset($rg['texto'])) {
                $_SESSION['nex_modelo_ok'] = $modelo;
                $r = $rg + ['provedor' => 'gemini', 'nome' => 'Gemini', 'modelo' => $modelo];
                break;
            }
            $st = $rg['status'] ?? 0;
            if ($st === 429) $viuLimite = true;
            if (in_array($st, [401, 403], true) || ($st === 400 && stripos((string)($rg['erro'] ?? ''), 'API key') !== false)) break;
        }
        if (!isset($r['texto']) && $viuLimite) {
            $r = ['erro' => 'limite', 'status' => 429];
        }
    }
    if (isset($r['texto'])) {
        $fonte = 'ia:' . ($r['provedor'] ?? 'gemini');
    }

    if (isset($r['texto'])) {
        $texto = trim($r['texto']);
        $texto = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $texto);
        $json = json_decode($texto, true);
        if (is_array($json) && isset($json['resposta'])) {
            $resposta = trim((string)$json['resposta']);
            $acoes = is_array($json['acoes'] ?? null) ? $json['acoes'] : [];
            if (in_array($json['evento'] ?? '', ['pesquisa', 'dados', 'acao', 'conversa', 'pensando'], true)) {
                $evento = $json['evento'];
            }
        } else {
            $resposta = $texto;
        }
        if ($podeCache && $resposta !== '' && !$rapida) {
            @file_put_contents(nexCacheArquivo($mensagem), json_encode(['resposta' => $resposta, 'acoes' => $acoes], JSON_UNESCAPED_UNICODE));
        }
    } else {
        error_log('Nex: erro da IA: ' . ($r['erro'] ?? ''));
        $aviso = nexMensagemDeErro($r);
    }
}

// Sem busca ao vivo: para perguntas sobre algo do momento, abre a pesquisa no Google junto.
if (!$rapida && $intencao === 'pesquisa' && !$fontes && !$acoes && $resposta !== null && $aviso === null
    && preg_match('/hoje|agora|atual|cota[cç][aã]o|pre[cç]o|d[oó]lar|clima|previs[aã]o|temperatura|placar|not[ií]cia|resultado/iu', $mensagem)) {
    $acoes[] = ['tipo' => 'pesquisar', 'termo' => $mensagem, 'site' => 'google'];
    if (!preg_match('/pesquisa|google/iu', $resposta)) {
        $resposta = rtrim($resposta) . ' Abri uma pesquisa no Google com a informação atualizada.';
    }
}

// Garante que comandos claros ("abre o dashboard") funcionem mesmo se a IA esquecer a ação.
if ($comandoLocal && !$acoes) {
    $acoes = [$comandoLocal];
}

$acoesProntas = nexResolverAcoes($acoes, $PAGINAS, $mensagem . ' ' . (string)$resposta);

$precisaLogin = false;
// Ações em páginas privadas sem login → manda para o login.
foreach ($acoesProntas as &$a) {
    if (!$logado && isset($a['pagina']) && in_array($a['pagina'], $PAGINAS_PRIVADAS, true)) {
        // entra e volta para a tela normal do Nex, com o atalho "Meu dashboard" à vista
        $a = ['tipo' => 'abrir', 'url' => $PAGINAS['login'][1], 'rotulo' => 'Login', 'pagina' => 'login'];
        $precisaLogin = true;
    }
    if (($a['pagina'] ?? '') === 'login' && $logado) {
        $a = ['tipo' => 'abrir', 'url' => $PAGINAS['dashboard'][1], 'rotulo' => 'Dashboard', 'pagina' => 'dashboard'];
    }
    // Tudo abre dentro da própria página do Nex (nex-ilha.js), em tela cheia,
    // e ele continua ouvindo pela ilha no topo.
    $a['interna'] = isset($a['pagina']);
}
unset($a);

if ($resposta === null || $resposta === '') {
    if ($acoesProntas) {
        $resposta = $precisaLogin ? '' : 'Abrindo ' . $acoesProntas[0]['rotulo'] . '.';
        if (!$chaveOk) {
            $resposta .= ' (Ainda estou sem a chave da IA, então por enquanto só consigo executar comandos de abrir páginas.)';
        }
    } elseif (!$chaveOk) {
        $resposta = 'Ainda estou sem a minha chave de inteligência artificial, então não consigo conversar livremente. ' .
            'Peça para colocarem a chave no arquivo backend/nex/api/nex_chave.php. Enquanto isso, posso abrir páginas: diga, por exemplo, "abre o dashboard".';
    } else {
        $resposta = $aviso ?? 'Desculpe, não consegui pensar em uma resposta agora.';
    }
} elseif ($aviso) {
    $resposta = $aviso;
}
if (!empty($precisaLogin)) {
    $resposta = trim($resposta . ' Para isso você precisa entrar na sua conta, então abri a tela de login. Depois de entrar, você volta para cá.');
}




// reabre a sessão (fechada durante as chamadas de rede) e salva o que mudou
$nexGuardar = array_filter($_SESSION ?? [], fn($k) => str_starts_with((string)$k, 'nex_'), ARRAY_FILTER_USE_KEY);
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
foreach ($nexGuardar as $k => $v) $_SESSION[$k] = $v;

$historico[] = ['papel' => 'usuario', 'texto' => $mensagem];
$historico[] = ['papel' => 'nex', 'texto' => $resposta];
$_SESSION['nex_historico'] = array_slice($historico, -12);

if ($acoesProntas && $intencao !== 'pesquisa') {
    $evento = 'acao';
}
$painel = null;
if ($dadosUsuario && isset($dadosUsuario['aquaflow']) && ($evento === 'dados' || $intencao === 'dados')) {
    $aq = $dadosUsuario['aquaflow'];
    $painel = [
        ['rotulo' => 'Consumo no mês', 'valor' => number_format((float)$aq['consumo_mes_litros'], 1, ',', '.') . ' L', 'icone' => 'bi-droplet-half'],
        ['rotulo' => 'Gasto estimado', 'valor' => 'R$ ' . number_format((float)$aq['gasto_estimado_mes_reais'], 2, ',', '.'), 'icone' => 'bi-cash-coin'],
        ['rotulo' => 'Vazamentos ativos', 'valor' => (string)count($dadosUsuario['vazamentos_ativos'] ?? []), 'icone' => 'bi-exclamation-triangle'],
        ['rotulo' => 'Sensor', 'valor' => $aq['sensor_online'] ? 'Online' : 'Offline', 'icone' => 'bi-broadcast'],
    ];
    $evento = 'dados';
}

nexResponder([
    'sucesso' => true,
    // sem emojis na resposta (nem escrita, nem falada)
    'resposta' => trim((string)preg_replace('/\s*[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{2B55}\x{FE0F}\x{200D}]+/u', '', (string)$resposta)),
    'evento' => $aviso ? 'erro' : $evento,
    'fontes' => $fontes,
    'painel' => $painel,
    'acoes' => $acoesProntas,
    'logado' => $logado,
    'usuario' => $logado ? ($_SESSION['usuario_nome'] ?? '') : null,
    'ia_configurada' => $chaveOk,
    'fonte' => $fonte,                       // pronta, dados, relogio, calculadora, api:..., ia:groq...
    'ia' => isset($r['nome']) ? $r['nome'] . ' · ' . ($r['modelo'] ?? '') : null,
    'tempo_ms' => (int)((microtime(true) - $nexInicio) * 1000),
]);
