<?php
/*
=========================================================
NEX — RESPOSTAS RÁPIDAS
Tudo o que faz o Nex responder antes (ou mais rápido) que a IA:

 1) Respostas prontas      (nex_respostas_prontas.php)      ~ 0 ms
 2) Dados da conta         (consumo, gastos, vazamentos)     ~ 0 ms
 3) Ferramentas locais     (hora, data, contas)              ~ 0 ms
 4) APIs grátis, sem chave (clima, moedas, CEP, feriados,
                            Wikipédia, notícias)             ~ 0,3–1 s
 5) Corrida de IAs: chama várias IAs ao mesmo tempo
    (Groq, Cerebras, Gemini, Mistral, OpenRouter, DeepSeek,
    OpenAI) e usa a primeira que responder.               ~ 0,5–2 s
=========================================================
*/

/* ---------------------------------------------------------
   UTILIDADES
--------------------------------------------------------- */
function nexRapTexto(string $mensagem): string
{
    $t = function_exists('nexSemAcento') ? nexSemAcento($mensagem) : mb_strtolower($mensagem, 'UTF-8');
    $t = strtr($t, ['è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u', 'ü' => 'u', 'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o']);
    // tira o "Nex" do começo ("Nex, que horas são?") e do fim ("valeu, Nex"), mas mantém "oi"
    $t = preg_replace('/^(ei|hey|ok)?[\s,]*(nex|next|nexo|neks)\b[\s,!.:]*(?=\S)/u', '', trim($t));
    $t = preg_replace('/^(oi|ola|e ai|eai|opa|bom dia|boa tarde|boa noite)[\s,]+(nex|next|nexo|neks)\b[\s,!.:]*(?=\S)/u', '$1 ', $t);
    $t = preg_replace('/(?<=\S)[\s,]+(nex|next|nexo|neks)([\s!?.]*)$/u', '$2', $t);
    $t = preg_replace('/\s+/u', ' ', $t);
    return trim($t);
}

function nexRapAgora(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
}

function nexRapNumero(float $n, int $casas = 2): string
{
    $s = number_format($n, $casas, ',', '.');
    return $casas > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
}

function nexRapDataExtenso(DateTimeImmutable $d): string
{
    $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    return $dias[(int)$d->format('w')] . ', ' . (int)$d->format('j') . ' de ' . $meses[(int)$d->format('n') - 1];
}

/**
 * GET de uma API que devolve JSON (ou texto, com $json = false).
 * $cache = segundos que a resposta fica guardada (0 = não guarda).
 */
function nexRapGet(string $url, float $timeout = 4.0, bool $json = true, int $cache = 0)
{
    $arq = null;
    if ($cache > 0) {
        $pasta = __DIR__ . '/../cache_resp';
        if (!is_dir($pasta)) @mkdir($pasta, 0775, true);
        $arq = $pasta . '/api_' . md5($url) . ($json ? '.json' : '.txt');
        if (is_file($arq) && time() - filemtime($arq) < $cache) {
            $c = (string)file_get_contents($arq);
            return $json ? json_decode($c, true) : $c;
        }
    }
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT_MS => (int)($timeout * 1000),
        CURLOPT_CONNECTTIMEOUT_MS => 2500,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => ['User-Agent: NexGrapeDev/1.0 (assistente do TCC GrapeDev)', 'Accept-Language: pt-BR,pt;q=0.9'],
    ]);
    nexRapCa($ch);
    $r = curl_exec($ch);
    $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($r) || $st < 200 || $st >= 300) return null;
    if ($arq) @file_put_contents($arq, $r);
    return $json ? json_decode($r, true) : $r;
}

/** XAMPP no Windows às vezes não acha os certificados SSL: usa os do próprio XAMPP. */
function nexRapCa($ch): void
{
    if (ini_get('curl.cainfo')) return;
    foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $ca) {
        if (is_file($ca)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
            return;
        }
    }
}

/* ---------------------------------------------------------
   1) RESPOSTAS PRONTAS
--------------------------------------------------------- */
function nexRespostaPronta(string $mensagem, string $nome = ''): ?array
{
    $t = nexRapTexto($mensagem);
    if ($t === '' || str_word_count($t) > 14) return null;
    // pedidos de ação ("abre", "fecha", "toca"...) não são perguntas
    if (preg_match('/^(abr|fech|lig|deslig|toca|coloca|pesquis|procur|mostr|me leva|vai pr|entra)/', $t)) return null;

    $arquivo = __DIR__ . '/nex_respostas_prontas.php';
    if (!is_file($arquivo)) return null;
    $lista = include $arquivo;
    if (!is_array($lista)) return null;

    foreach ($lista as $item) {
        foreach ((array)($item['quando'] ?? []) as $re) {
            if (@preg_match($re, $t)) {
                $opcoes = (array)($item['respostas'] ?? []);
                if (!$opcoes) continue 2;
                $txt = $opcoes[array_rand($opcoes)];
                return [
                    'resposta' => nexRapPreencher($txt, $nome),
                    'evento' => $item['evento'] ?? 'conversa',
                    'acoes' => $item['acoes'] ?? [],
                    'fonte' => 'pronta',
                ];
            }
        }
    }
    return null;
}

function nexRapPreencher(string $txt, string $nome): string
{
    $agora = nexRapAgora();
    $h = (int)$agora->format('G');
    $saud = $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');
    $primeiro = trim(explode(' ', trim($nome))[0] ?? '');
    return strtr($txt, [
        '{, nome}' => $primeiro !== '' ? ', ' . $primeiro : '',
        '{nome}' => $primeiro,
        '{saudacao}' => $saud,
        '{hora}' => $agora->format('H:i'),
        '{data}' => nexRapDataExtenso($agora),
    ]);
}

/* ---------------------------------------------------------
   2) DADOS DA CONTA (sem IA: os números já estão na mão)
--------------------------------------------------------- */
function nexRespostaDados(string $mensagem, ?array $dados): ?array
{
    if (!$dados) return null;
    $t = nexRapTexto($mensagem);
    if (str_word_count($t) > 16) return null;
    $aq = $dados['aquaflow'] ?? null;
    $L = fn($v) => nexRapNumero((float)$v, 1) . ' litros';
    $R = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
    $r = null;

    if (preg_match('/vazament/', $t)) {
        $v = $dados['vazamentos_ativos'] ?? [];
        $r = $v
            ? 'Atenção: ' . (count($v) === 1 ? 'tem 1 vazamento ativo' : 'tem ' . count($v) . ' vazamentos ativos') . ': ' . implode('; ', array_slice($v, 0, 3)) . '. Se quiser, abra o dashboard para fechar a válvula.'
            : 'Nenhum vazamento ativo agora. Está tudo certo!';
    } elseif (!$aq && preg_match('/(consum|gast|conta de agua|sensor|vazao|litros)/', $t)) {
        $r = 'Você ainda não tem um local com sensor cadastrado. Cadastre um em "Meus locais" para eu acompanhar seu consumo.';
    } elseif ($aq && preg_match('/(sensor|esp ?32|dispositivo|online|offline)/', $t)) {
        $r = 'O sensor está ' . ($aq['sensor_online'] ? 'online' : 'offline') . '. Última leitura: ' . $aq['ultima_leitura'] . '.';
    } elseif ($aq && preg_match('/(vazao|fluxo|agua (correndo|passando)|passando agua)/', $t)) {
        $r = 'A vazão agora é de ' . nexRapNumero((float)$aq['vazao_atual_l_min'], 2) . ' litros por minuto.';
    } elseif ($aq && preg_match('/(quanto (eu )?(vou )?pag|gasto|gastando|conta de agua|valor da conta|quanto (ta|esta) a conta|dinheiro|reais)/', $t)) {
        $agora = nexRapAgora();
        $dia = max(1, (int)$agora->format('j'));
        $proj = (float)$aq['gasto_estimado_mes_reais'] / $dia * (int)$agora->format('t');
        $r = 'Seu gasto estimado no mês está em ' . $R($aq['gasto_estimado_mes_reais']) . ' (' . $L($aq['consumo_mes_litros']) . '). No ritmo atual, o mês deve fechar perto de ' . $R($proj) . '.';
    } elseif ($aq && preg_match('/(consum|gastei|usei|litros|agua)/', $t) && preg_match('/(hoje|agora)/', $t)) {
        $r = 'Hoje você já consumiu ' . $L($aq['consumo_hoje_litros']) . '.';
    } elseif ($aq && preg_match('/(consum|gastei|usei|litros)/', $t) && preg_match('/(semana|7 dias|ultimos dias)/', $t)) {
        $dias = $aq['consumo_ultimos_7_dias_litros'] ?? [];
        $tot = array_sum($dias);
        arsort($dias);
        $maior = array_key_first($dias);
        $r = 'Nos últimos 7 dias você consumiu ' . $L($tot) . ($maior ? '. O dia que mais gastou foi ' . $maior . ', com ' . $L($dias[$maior]) . '.' : '.');
    } elseif ($aq && preg_match('/(meu consumo|consumo do mes|consumi|quanto (eu )?(gastei|usei) de agua|consumo de agua)/', $t)) {
        $r = 'Neste mês você consumiu ' . $L($aq['consumo_mes_litros']) . ', com gasto estimado de ' . $R($aq['gasto_estimado_mes_reais']) . '. Hoje foram ' . $L($aq['consumo_hoje_litros']) . '.';
    } elseif (preg_match('/(meus locais|quais (sao )?(os )?(meus )?locais|local selecionado)/', $t)) {
        $loc = $dados['locais'] ?? [];
        $r = $loc ? 'Seus locais: ' . implode(', ', $loc) . '.' : 'Você ainda não cadastrou nenhum local.';
    }
    return $r ? ['resposta' => $r, 'evento' => 'dados', 'acoes' => [], 'fonte' => 'dados'] : null;
}

/* ---------------------------------------------------------
   3 e 4) FERRAMENTAS E APIS GRÁTIS
--------------------------------------------------------- */
function nexRespostaFerramentas(string $mensagem, array $opcoes = []): ?array
{
    $t = nexRapTexto($mensagem);
    if ($t === '' || str_word_count($t) > 18) return null;
    if (preg_match('/^(abr|toca|coloca|pesquis(a|e) no|procura no)/', $t)) return null;

    foreach (['nexFerHora', 'nexFerConta', 'nexFerMoeda', 'nexFerClima', 'nexFerCep', 'nexFerFeriado', 'nexFerNoticias', 'nexFerWikipedia'] as $f) {
        $r = $f($t, $mensagem, $opcoes);
        if ($r) return $r + ['evento' => 'pesquisa', 'acoes' => [], 'fontes' => []];
    }
    return null;
}

function nexFerHora(string $t): ?array
{
    $agora = nexRapAgora();
    if (preg_match('/^(que horas? (sao|e|eh)|me (diz|fala) (as|a) horas?|horas?|hora atual|qual (e )?a hora)( agora)?[\s?!.]*$/', $t)) {
        return ['resposta' => 'Agora são ' . $agora->format('H:i') . '.', 'fonte' => 'relogio'];
    }
    if (preg_match('/(que dia (e|eh) hoje|qual (e )?a data|data de hoje|hoje (e|eh) que dia|que dia da semana)/', $t)) {
        return ['resposta' => 'Hoje é ' . nexRapDataExtenso($agora) . ' de ' . $agora->format('Y') . '.', 'fonte' => 'relogio'];
    }
    if (preg_match('/(que ano (e|eh|estamos)|em que ano)/', $t)) {
        return ['resposta' => 'Estamos em ' . $agora->format('Y') . '.', 'fonte' => 'relogio'];
    }
    return null;
}

/* contas: "quanto é 25 x 4", "15% de 300", "raiz de 81" */
function nexFerConta(string $t): ?array
{
    if (preg_match('/(\d+(?:[.,]\d+)?)\s*(%|por cento)\s*de\s*(\d+(?:[.,]\d+)?)/', $t, $m)) {
        $v = (float)str_replace(',', '.', $m[1]) / 100 * (float)str_replace(',', '.', $m[3]);
        return ['resposta' => "{$m[1]}% de {$m[3]} é " . nexRapNumero($v, 4) . '.', 'fonte' => 'calculadora'];
    }
    if (preg_match('/raiz (quadrada )?de (\d+(?:[.,]\d+)?)/', $t, $m)) {
        return ['resposta' => 'A raiz quadrada de ' . $m[2] . ' é ' . nexRapNumero(sqrt((float)str_replace(',', '.', $m[2])), 4) . '.', 'fonte' => 'calculadora'];
    }
    $e = preg_replace('/^(quanto (e|eh|da|fica)|calcul[ae]|qual (e )?o resultado de|resolve|resultado de)\s*/', '', $t);
    $e = rtrim($e, " ?!.=");
    $e = strtr($e, [' mais ' => '+', ' menos ' => '-', ' vezes ' => '*', ' multiplicado por ' => '*', ' dividido por ' => '/', ' sobre ' => '/', ' elevado a ' => '^', '×' => '*', '÷' => '/', ' x ' => '*']);
    $e = preg_replace('/(\d)\s*x\s*(\d)/', '$1*$2', $e);
    $e = str_replace(' ', '', $e);
    if (!preg_match('/^[\d.,+\-*\/^()]+$/', $e) || !preg_match('/\d[+\-*\/^]\(?-?\d/', $e)) return null;
    $e = str_replace(',', '.', $e);
    $pos = 0;
    $v = nexCalcExpr($e, $pos);
    if ($v === null || $pos !== strlen($e) || !is_finite($v)) return null;
    return ['resposta' => 'Dá ' . nexRapNumero($v, 6) . '.', 'fonte' => 'calculadora'];
}

/* calculadora segura (sem eval): + - * / ^ e parênteses */
function nexCalcExpr(string $e, int &$i): ?float
{
    $v = nexCalcTermo($e, $i);
    while ($v !== null && $i < strlen($e) && ($e[$i] === '+' || $e[$i] === '-')) {
        $op = $e[$i++];
        $d = nexCalcTermo($e, $i);
        if ($d === null) return null;
        $v = $op === '+' ? $v + $d : $v - $d;
    }
    return $v;
}
function nexCalcTermo(string $e, int &$i): ?float
{
    $v = nexCalcPot($e, $i);
    while ($v !== null && $i < strlen($e) && ($e[$i] === '*' || $e[$i] === '/')) {
        $op = $e[$i++];
        $d = nexCalcPot($e, $i);
        if ($d === null || ($op === '/' && $d == 0)) return null;
        $v = $op === '*' ? $v * $d : $v / $d;
    }
    return $v;
}
function nexCalcPot(string $e, int &$i): ?float
{
    $b = nexCalcFator($e, $i);
    if ($b !== null && $i < strlen($e) && $e[$i] === '^') {
        $i++;
        $x = nexCalcPot($e, $i);
        return $x === null ? null : $b ** $x;
    }
    return $b;
}
function nexCalcFator(string $e, int &$i): ?float
{
    if ($i >= strlen($e)) return null;
    if ($e[$i] === '-') { $i++; $v = nexCalcFator($e, $i); return $v === null ? null : -$v; }
    if ($e[$i] === '(') {
        $i++;
        $v = nexCalcExpr($e, $i);
        if ($v === null || $i >= strlen($e) || $e[$i] !== ')') return null;
        $i++;
        return $v;
    }
    if (preg_match('/\G\d+(\.\d+)?/', $e, $m, 0, $i)) {
        $i += strlen($m[0]);
        return (float)$m[0];
    }
    return null;
}

/* moedas: AwesomeAPI (economia.awesomeapi.com.br), grátis e sem chave */
function nexFerMoeda(string $t): ?array
{
    $moedas = [
        'USD' => ['/\b(dolar|dolares|usd)\b/', 'dólar'],
        'EUR' => ['/\b(euro|euros)\b/', 'euro'],
        'GBP' => ['/\b(libra|libras)\b/', 'libra'],
        'ARS' => ['/\bpeso argentino|pesos argentinos\b/', 'peso argentino'],
        'JPY' => ['/\b(iene|ienes)\b/', 'iene'],
        'BTC' => ['/\b(bitcoin|bitcoins|btc)\b/', 'bitcoin'],
        'ETH' => ['/\b(ethereum|eth)\b/', 'ethereum'],
    ];
    $codigo = null;
    foreach ($moedas as $c => [$re]) {
        if (preg_match($re, $t)) { $codigo = $c; break; }
    }
    if (!$codigo) return null;
    if (!preg_match('/(cotacao|quanto|valor|preco|hoje|agora|ta |esta |em reais|converte|\d)/', $t)) return null;
    $j = nexRapGet("https://economia.awesomeapi.com.br/json/last/{$codigo}-BRL", 4, true, 60);
    $q = $j[$codigo . 'BRL'] ?? null;
    if (!$q || !isset($q['bid'])) return null;
    $bid = (float)$q['bid'];
    $nome = $moedas[$codigo][1];
    $var = isset($q['pctChange']) ? (float)$q['pctChange'] : null;
    $casas = $bid < 1 ? 4 : 2;
    $txt = "O $nome está valendo R$ " . number_format($bid, $casas, ',', '.') . ' agora';
    if ($var !== null) $txt .= ', ' . ($var >= 0 ? 'subindo ' : 'caindo ') . nexRapNumero(abs($var), 2) . '% hoje';
    $txt .= '.';
    if (preg_match('/(\d+(?:[.,]\d+)?)\s*(mil )?(dolar|dolares|euro|euros|libra|libras|bitcoin|bitcoins|iene|ienes)/', $t, $m)) {
        $qtd = (float)str_replace(',', '.', $m[1]) * (!empty($m[2]) ? 1000 : 1);
        $txt .= ' Então ' . nexRapNumero($qtd, 2) . ' ' . $m[3] . ' dá R$ ' . number_format($qtd * $bid, 2, ',', '.') . '.';
    }
    return ['resposta' => $txt, 'fonte' => 'api:awesomeapi', 'fontes' => [['titulo' => 'AwesomeAPI — cotações', 'url' => 'https://economia.awesomeapi.com.br']]];
}

/* clima: Open-Meteo, grátis e sem chave */
function nexFerClima(string $t, string $original, array $op): ?array
{
    if (!preg_match('/(clima|temperatura|previsao do tempo|vai chover|esta chovendo|ta chovendo|chuva|como (esta|ta) o tempo|faz frio|faz calor|ta (frio|calor)|esta (frio|calor)|quantos graus)/', $t)) return null;
    $cidade = '';
    if (preg_match('/.*\b(?:em|de|no|na|para|pra)\s+([a-zà-ú][a-zà-ú\s\'\-]{1,40})$/iu', trim(preg_replace('/[?!.]+$/', '', mb_strtolower($original, 'UTF-8'))), $m)) {
        $cidade = trim(preg_replace('/\b(hoje|amanha|amanhã|agora|essa semana|nesta semana|de noite|a noite|o tempo|tempo)\b/u', '', $m[1]));
    }
    if ($cidade === '' || in_array($cidade, ['hoje', 'amanhã', 'amanha', 'agora'], true)) {
        $cidade = trim((string)($op['cidade'] ?? '')) ?: 'Mococa';
    }
    $cidadeBusca = preg_replace('/\s*[-,\/]\s*[a-z]{2}$/i', '', $cidade);
    $g = nexRapGet('https://geocoding-api.open-meteo.com/v1/search?count=1&language=pt&name=' . rawurlencode(mb_strtolower($cidadeBusca, 'UTF-8')), 4, true, 30 * 86400);
    $lugar = $g['results'][0] ?? null;
    if (!$lugar) return null;
    $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . $lugar['latitude'] . '&longitude=' . $lugar['longitude'] .
        '&current=temperature_2m,apparent_temperature,relative_humidity_2m,weather_code,wind_speed_10m' .
        '&daily=temperature_2m_max,temperature_2m_min,precipitation_probability_max,weather_code&timezone=America%2FSao_Paulo&forecast_days=2';
    $w = nexRapGet($url, 4, true, 600);
    if (!$w || !isset($w['current'])) return null;
    $nomeLugar = $lugar['name'] . (!empty($lugar['admin1']) ? ', ' . $lugar['admin1'] : '');
    $amanha = (bool)preg_match('/amanha/', $t);
    $i = $amanha ? 1 : 0;
    $d = $w['daily'];
    $chuva = (int)($d['precipitation_probability_max'][$i] ?? 0);
    if ($amanha) {
        $txt = "Amanhã em $nomeLugar: " . nexClimaDescricao((int)$d['weather_code'][1]) . ', mínima de ' . round($d['temperature_2m_min'][1]) . ' e máxima de ' . round($d['temperature_2m_max'][1]) . " graus, com $chuva% de chance de chuva.";
    } else {
        $c = $w['current'];
        $txt = "Agora em $nomeLugar faz " . round($c['temperature_2m']) . ' graus (sensação de ' . round($c['apparent_temperature']) . '), ' . nexClimaDescricao((int)$c['weather_code']) .
            '. Hoje a máxima é ' . round($d['temperature_2m_max'][0]) . ' e a mínima ' . round($d['temperature_2m_min'][0]) . ", com $chuva% de chance de chuva.";
    }
    return ['resposta' => $txt, 'fonte' => 'api:open-meteo', 'fontes' => [['titulo' => 'Open-Meteo', 'url' => 'https://open-meteo.com']]];
}

function nexClimaDescricao(int $c): string
{
    if ($c === 0) return 'céu limpo';
    if ($c <= 2) return 'parcialmente nublado';
    if ($c === 3) return 'nublado';
    if ($c <= 48) return 'com neblina';
    if ($c <= 57) return 'com garoa';
    if ($c <= 67) return 'com chuva';
    if ($c <= 77) return 'com neve';
    if ($c <= 82) return 'com pancadas de chuva';
    return 'com tempestade';
}

/* CEP: ViaCEP */
function nexFerCep(string $t): ?array
{
    if (!preg_match('/\bcep\b/', $t) || !preg_match('/\b(\d{5})-?(\d{3})\b/', $t, $m)) return null;
    $j = nexRapGet("https://viacep.com.br/ws/{$m[1]}{$m[2]}/json/", 4, true, 30 * 86400);
    if (!$j || !empty($j['erro'])) {
        return ['resposta' => "Não encontrei o CEP {$m[1]}-{$m[2]}. Confere se os números estão certos?", 'fonte' => 'api:viacep'];
    }
    $partes = array_filter([$j['logradouro'] ?? '', $j['bairro'] ?? '', ($j['localidade'] ?? '') . ' - ' . ($j['uf'] ?? '')]);
    return ['resposta' => "O CEP {$m[1]}-{$m[2]} é de " . implode(', ', $partes) . '.', 'fonte' => 'api:viacep'];
}

/* feriados: BrasilAPI */
function nexFerFeriado(string $t): ?array
{
    if (!preg_match('/feriado/', $t)) return null;
    $agora = nexRapAgora();
    $hoje = $agora->format('Y-m-d');
    $lista = nexRapGet('https://brasilapi.com.br/api/feriados/v1/' . $agora->format('Y'), 4, true, 7 * 86400) ?: [];
    $passou = !array_filter($lista, fn($f) => ($f['date'] ?? '') >= $hoje);
    $prox = $passou ? (nexRapGet('https://brasilapi.com.br/api/feriados/v1/' . ((int)$agora->format('Y') + 1), 4, true, 7 * 86400) ?: []) : [];
    foreach (array_merge($lista, $prox) as $f) {
        if (($f['date'] ?? '') >= $hoje) {
            $d = new DateTimeImmutable($f['date'], new DateTimeZone('America/Sao_Paulo'));
            $faltam = (int)$agora->setTime(0, 0)->diff($d)->days;
            $quando = $faltam === 0 ? 'é hoje' : ($faltam === 1 ? 'é amanhã' : "é em $faltam dias");
            return ['resposta' => "O próximo feriado nacional é {$f['name']}, " . nexRapDataExtenso($d) . ". Ele $quando.", 'fonte' => 'api:brasilapi'];
        }
    }
    return null;
}

/* notícias: Google Notícias (RSS público) */
function nexFerNoticias(string $t): ?array
{
    if (!preg_match('/(noticias?|manchetes?|o que (esta|ta) acontecendo)/', $t)) return null;
    $assunto = '';
    if (preg_match('/noticias? (sobre|de|do|da|dos|das)\s+(.{2,40})$/', $t, $m) && !preg_match('/^(hoje|agora|do dia|de hoje)$/', trim($m[2]))) {
        $assunto = trim(preg_replace('/\b(hoje|agora)\b/', '', $m[2]));
    }
    $url = $assunto !== ''
        ? 'https://news.google.com/rss/search?hl=pt-BR&gl=BR&ceid=BR:pt-419&q=' . rawurlencode($assunto)
        : 'https://news.google.com/rss?hl=pt-BR&gl=BR&ceid=BR:pt-419';
    $xml = nexRapGet($url, 5, false, 600);
    if (!$xml) return null;
    $rss = @simplexml_load_string($xml);
    if (!$rss || empty($rss->channel->item)) return null;
    $titulos = [];
    $fontes = [];
    foreach ($rss->channel->item as $item) {
        $tit = trim(preg_replace('/\s+-\s+[^-]+$/', '', (string)$item->title));
        if ($tit === '') continue;
        $titulos[] = $tit;
        $fontes[] = ['titulo' => mb_strimwidth($tit, 0, 70, '...'), 'url' => (string)$item->link];
        if (count($titulos) >= 3) break;
    }
    if (!$titulos) return null;
    $abre = $assunto !== '' ? "Últimas notícias sobre $assunto: " : 'As principais notícias agora: ';
    return ['resposta' => $abre . implode('. ', $titulos) . '.', 'fonte' => 'api:google-noticias', 'fontes' => $fontes];
}

/* "o que é...", "quem foi...": resumo da Wikipédia */
function nexFerWikipedia(string $t): ?array
{
    if (!preg_match('/^(o que (e|eh|significa|sao|foi)|quem (foi|e|eh|era)|me (fala|explica|conta) (sobre|o que e)|o que (voce|vc) sabe sobre|significado de|definicao de)\s+(um |uma |o |a |os |as )?(.{2,60}?)[\s?!.]*$/', $t, $m)) return null;
    $termo = trim($m[count($m) - 1]);
    if ($termo === '' || str_word_count($termo) > 6) return null;
    if (preg_match('/\b(grape ?dev|aqua ?flow|nex|pet ?control|bem.?estar|kaua|voce|vc|isso|aquilo)\b/', $termo)) return null;

    $busca = nexRapGet('https://pt.wikipedia.org/w/rest.php/v1/search/title?limit=1&q=' . rawurlencode($termo), 3, true, 86400);
    $chave = $busca['pages'][0]['key'] ?? null;
    if (!$chave) return null;
    $res = nexRapGet('https://pt.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($chave), 3, true, 86400);
    if (!$res || ($res['type'] ?? '') === 'disambiguation' || empty($res['extract'])) return null;
    // o artigo achado tem que ter a ver com a pergunta
    $titulo = nexRapTexto((string)($res['title'] ?? ''));
    $bate = false;
    foreach (preg_split('/\s+/', $termo) as $palavra) {
        if (mb_strlen($palavra) >= 3 && str_contains($titulo, $palavra)) { $bate = true; break; }
    }
    if (!$bate) return null;
    $frases = preg_split('/(?<=[.!?])\s+(?=[A-ZÁÉÍÓÚÂÊÔÃÕÇ])/u', trim(preg_replace('/\s*\([^)]*\)/u', '', $res['extract'])));
    $txt = implode(' ', array_slice($frases, 0, 3));
    if (mb_strlen($txt) < 40) return null;
    $url = $res['content_urls']['desktop']['page'] ?? ('https://pt.wikipedia.org/wiki/' . rawurlencode($chave));
    return ['resposta' => $txt, 'fonte' => 'api:wikipedia', 'fontes' => [['titulo' => 'Wikipédia: ' . ($res['title'] ?? $termo), 'url' => $url]]];
}

/* ---------------------------------------------------------
   5) CORRIDA DE IAs
   Todas as IAs configuradas recebem a pergunta AO MESMO TEMPO;
   a primeira resposta boa vence e as outras são canceladas.
--------------------------------------------------------- */

/** Lista das IAs configuradas, da mais rápida para a mais lenta. */
function nexProvedoresIA(array $config): array
{
    $ok = fn($k) => ($v = trim((string)($config[$k] ?? ''))) !== '' && stripos($v, 'COLOQUE') === false;
    $sessao = fn($id, $padrao) => (string)($_SESSION['nex_modelo_' . $id] ?? '') ?: $padrao;
    $compat = [
        // id => [nome, endpoint (OpenAI-compatível), modelo padrão, aceita modo JSON]
        'groq' => ['Groq', 'https://api.groq.com/openai/v1', 'openai/gpt-oss-20b', true],
        'cerebras' => ['Cerebras', 'https://api.cerebras.ai/v1', 'gpt-oss-120b', false],
        'mistral' => ['Mistral', 'https://api.mistral.ai/v1', 'mistral-small-latest', true],
        'openrouter' => ['OpenRouter', 'https://openrouter.ai/api/v1', 'openai/gpt-oss-20b:free', false],
        'deepseek' => ['DeepSeek', 'https://api.deepseek.com/v1', 'deepseek-chat', true],
        'openai' => ['OpenAI', 'https://api.openai.com/v1', 'gpt-4o-mini', true],
    ];
    $lista = [];
    foreach ($compat as $id => [$nome, $base, $padrao, $json]) {
        if (!$ok($id . '_chave')) continue;
        $lista[] = [
            'id' => $id, 'nome' => $nome, 'tipo' => 'compat', 'base' => $base, 'json' => $json,
            'chave' => trim((string)$config[$id . '_chave']),
            'modelo' => $sessao($id, trim((string)($config[$id . '_modelo'] ?? '')) ?: $padrao),
        ];
    }
    if ($ok('gemini_chave')) {
        $g = [
            'id' => 'gemini', 'nome' => 'Gemini', 'tipo' => 'gemini',
            'chave' => trim((string)$config['gemini_chave']),
            'modelo' => (string)($_SESSION['nex_modelo_ok'] ?? '') ?: (string)($config['gemini_modelo'] ?? 'gemini-3.1-flash-lite'),
        ];
        // o Gemini entra logo depois do Groq e do Cerebras (que são os mais rápidos)
        $pos = 0;
        foreach ($lista as $k => $p) if (in_array($p['id'], ['groq', 'cerebras'], true)) $pos = $k + 1;
        array_splice($lista, $pos, 0, [$g]);
    }
    // o provedor preferido (config 'provedor') vai para a frente
    $pref = strtolower((string)($config['provedor'] ?? ''));
    usort($lista, fn($a, $b) => ($b['id'] === $pref) <=> ($a['id'] === $pref));
    $max = (int)($config['ias_ao_mesmo_tempo'] ?? 3);
    return array_slice($lista, 0, max(1, $max));
}

function nexIaRequisicao(array $p, string $sistema, array $historico, string $mensagem): array
{
    if ($p['tipo'] === 'gemini') {
        $contents = [];
        foreach ($historico as $h) {
            $contents[] = ['role' => $h['papel'] === 'nex' ? 'model' : 'user', 'parts' => [['text' => $h['texto']]]];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $mensagem]]];
        $corpo = [
            'systemInstruction' => ['parts' => [['text' => $sistema]]],
            'contents' => $contents,
            'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => 700, 'responseMimeType' => 'application/json'],
        ];
        return [
            'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($p['modelo']) . ':generateContent',
            ['Content-Type: application/json', 'x-goog-api-key: ' . $p['chave']],
            $corpo,
        ];
    }
    $msgs = [['role' => 'system', 'content' => $sistema]];
    foreach ($historico as $h) {
        $msgs[] = ['role' => $h['papel'] === 'nex' ? 'assistant' : 'user', 'content' => $h['texto']];
    }
    $msgs[] = ['role' => 'user', 'content' => $mensagem];
    $corpo = ['model' => $p['modelo'], 'messages' => $msgs, 'temperature' => 0.6, 'max_tokens' => 900];
    if ($p['json']) $corpo['response_format'] = ['type' => 'json_object'];
    if (str_contains($p['modelo'], 'gpt-oss')) $corpo['reasoning_effort'] = 'low'; // pensa pouco = responde rápido
    $cab = ['Content-Type: application/json', 'Authorization: Bearer ' . $p['chave']];
    if ($p['id'] === 'openrouter') {
        $cab[] = 'HTTP-Referer: http://localhost/grapedev';
        $cab[] = 'X-Title: Nex GrapeDev';
    }
    return [$p['base'] . '/chat/completions', $cab, $corpo];
}

function nexIaTexto(array $p, ?array $json): string
{
    if (!$json) return '';
    if ($p['tipo'] === 'gemini') {
        $t = '';
        foreach ($json['candidates'][0]['content']['parts'] ?? [] as $parte) {
            if (empty($parte['thought']) && isset($parte['text'])) $t .= $parte['text'];
        }
        return trim($t);
    }
    $t = (string)($json['choices'][0]['message']['content'] ?? '');
    return trim(preg_replace('/<think>.*?<\/think>/s', '', $t));
}

/**
 * Chama todas as IAs ao mesmo tempo. Devolve a primeira resposta válida:
 * ['texto', 'provedor', 'modelo', 'ms'] ou ['erro', 'status', 'falhas' => [...]].
 */
function nexCorridaIA(array $provedores, string $sistema, array $historico, string $mensagem, float $limite = 14.0): array
{
    if (!$provedores || !function_exists('curl_multi_init')) {
        return ['erro' => 'nenhuma IA configurada', 'status' => 0, 'falhas' => []];
    }
    $inicio = microtime(true);
    $mh = curl_multi_init();
    $handles = [];
    foreach ($provedores as $i => $p) {
        [$url, $cab, $corpo] = nexIaRequisicao($p, $sistema, $historico, $mensagem);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($corpo, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $cab,
            CURLOPT_TIMEOUT_MS => (int)($limite * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => 4000,
            CURLOPT_ENCODING => '',
        ]);
        nexRapCa($ch);
        curl_multi_add_handle($mh, $ch);
        $handles[(int)$ch] = [$ch, $p];
    }

    $vencedor = null;
    $falhas = [];
    do {
        $status = curl_multi_exec($mh, $ativos);
        while ($info = curl_multi_info_read($mh)) {
            $ch = $info['handle'];
            [, $p] = $handles[(int)$ch];
            $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $corpo = curl_multi_getcontent($ch);
            $json = is_string($corpo) ? json_decode($corpo, true) : null;
            $texto = $st === 200 ? nexIaTexto($p, $json) : '';
            if ($texto !== '') {
                $vencedor = ['texto' => $texto, 'provedor' => $p['id'], 'nome' => $p['nome'], 'modelo' => $p['modelo'], 'ms' => (int)((microtime(true) - $inicio) * 1000)];
                break 2;
            }
            $erro = curl_error($ch) ?: (string)($json['error']['message'] ?? (is_string($json['error'] ?? null) ? $json['error'] : 'HTTP ' . $st));
            $falhas[$p['id']] = ['status' => $st, 'erro' => $erro, 'provedor' => $p];
            curl_multi_remove_handle($mh, $ch);
        }
        if ($ativos) curl_multi_select($mh, 0.05);
    } while ($ativos && $status === CURLM_OK && microtime(true) - $inicio < $limite + 1);

    foreach ($handles as [$ch]) {
        @curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    if ($vencedor) return $vencedor;
    $prim = reset($falhas) ?: ['status' => 0, 'erro' => 'tempo esgotado'];
    $limiteAtingido = array_filter($falhas, fn($f) => $f['status'] === 429);
    return ['erro' => $prim['erro'], 'status' => $limiteAtingido ? 429 : $prim['status'], 'falhas' => $falhas];
}

/**
 * Se o modelo de uma IA saiu do ar (erro 404/400 de modelo), procura sozinho
 * outro modelo bom na lista da própria IA e guarda para as próximas vezes.
 */
function nexTrocarModelosQuebrados(array $falhas): array
{
    $trocados = [];
    foreach ($falhas as $id => $f) {
        $p = $f['provedor'];
        if ($p['tipo'] !== 'compat') continue;
        if (!in_array($f['status'], [400, 404, 422], true) || !preg_match('/model|not.?found|does not exist|decommission|deprecat/i', $f['erro'])) continue;
        $ch = curl_init($p['base'] . '/models');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $p['chave']]]);
        nexRapCa($ch);
        $lista = json_decode((string)curl_exec($ch), true);
        curl_close($ch);
        $ids = array_column($lista['data'] ?? [], 'id');
        $ids = array_values(array_filter($ids, fn($m) => $m !== $p['modelo'] && !preg_match('/whisper|guard|embed|tts|audio|vision|image|moderation|safeguard|ocr|transcri/i', $m)));
        if (!$ids) continue;
        $prefs = ['gpt-oss-20b', 'gpt-oss', 'llama', 'qwen', 'mistral-small', 'mistral', 'deepseek-chat', 'gpt-4o-mini', 'gpt-4.1-mini', 'mini', 'flash', ':free'];
        $novo = null;
        foreach ($prefs as $pref) {
            foreach ($ids as $m) if (stripos($m, $pref) !== false) { $novo = $m; break 2; }
        }
        $novo = $novo ?? $ids[0];
        $_SESSION['nex_modelo_' . $id] = $novo;
        $p['modelo'] = $novo;
        $trocados[] = $p;
    }
    return $trocados;
}
