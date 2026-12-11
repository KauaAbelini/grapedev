<?php
/*
=========================================================
NEX — VOZ (IA do Google, voz masculina natural)
POST { "texto": "Olá!", "voz": "Charon" }  →  áudio WAV
Guarda as falas em cache para economizar o limite gratuito.
=========================================================
*/

$config = ['gemini_chave' => ''];
if (is_file(__DIR__ . '/nex_chave.php')) {
    $arq = include __DIR__ . '/nex_chave.php';
    if (is_array($arq)) $config = array_merge($config, $arq);
}
$chave = trim((string)$config['gemini_chave']);

function vozErro(string $msg, int $st = 503): void
{
    http_response_code($st);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['sucesso' => false, 'erro' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chave === '' || stripos($chave, 'COLOQUE') !== false) vozErro('sem chave');
if (!function_exists('curl_init')) vozErro('sem curl');

$entrada = json_decode((string)file_get_contents('php://input'), true);
$texto = trim((string)($entrada['texto'] ?? ''));
if ($texto === '') vozErro('texto vazio', 400);
$texto = mb_substr($texto, 0, 700);

// vozes masculinas do Google
$VOZES = ['Charon', 'Orus', 'Iapetus', 'Puck', 'Fenrir', 'Algenib', 'Alnilam', 'Schedar', 'Umbriel', 'Achird', 'Sadachbia', 'Zubenelgenubi'];
$voz = (string)($entrada['voz'] ?? 'Charon');
if (!in_array($voz, $VOZES, true)) $voz = 'Charon';

/* ---------- cache ---------- */
$pastaCache = __DIR__ . '/../cache_voz';
if (!is_dir($pastaCache)) @mkdir($pastaCache, 0775, true);
// v2: as falas antigas tinham a instrução de estilo lida em voz alta, então não são reaproveitadas
$arquivoCache = $pastaCache . '/' . md5('v2|' . $voz . '|' . $texto) . '.wav';
if (is_file($arquivoCache)) {
    header('Content-Type: audio/wav');
    header('Cache-Control: private, max-age=86400');
    header('X-Nex-Cache: 1');
    readfile($arquivoCache);
    exit;
}

/* ---------- PCM → WAV (caso o Google mande áudio cru) ---------- */
function vozWav(string $pcm, int $taxa = 24000): string
{
    $tam = strlen($pcm);
    return 'RIFF' . pack('V', 36 + $tam) . 'WAVE' . 'fmt ' . pack('VvvVVvv', 16, 1, 1, $taxa, $taxa * 2, 2, 16) . 'data' . pack('V', $tam) . $pcm;
}

// Só o texto da fala: qualquer instrução junto ("leia em português...") acabava sendo falada pelo Nex.
$corpo = [
    'contents' => [['parts' => [['text' => $texto]]]],
    'generationConfig' => [
        'responseModalities' => ['AUDIO'],
        'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $voz]]],
    ],
];

$inicio = microtime(true);
$ultimoErro = 'falhou';
foreach (['gemini-3.8-flash-tts', 'gemini-3.8-flash-lite-tts', 'gemini-3.1-flash-tts-preview'] as $modelo) {
    if (microtime(true) - $inicio > 14) break;
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . $modelo . ':generateContent');
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($corpo, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $chave],
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 8,
    ];
    if (!ini_get('curl.cainfo')) {
        foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $ca) {
            if (is_file($ca)) { $opts[CURLOPT_CAINFO] = $ca; break; }
        }
    }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $st = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode((string)$resp, true);
    $dados = $json['candidates'][0]['content']['parts'][0]['inlineData'] ?? null;
    if ($st === 200 && $dados && !empty($dados['data'])) {
        $bin = base64_decode($dados['data']);
        $mime = strtolower((string)($dados['mimeType'] ?? ''));
        if (!str_contains($mime, 'wav')) {
            $taxa = preg_match('/rate=(\d+)/', $mime, $m) ? (int)$m[1] : 24000;
            $bin = vozWav($bin, $taxa);
        }
        @file_put_contents($arquivoCache, $bin);
        header('Content-Type: audio/wav');
        header('Cache-Control: private, max-age=86400');
        echo $bin;
        exit;
    }
    $ultimoErro = $st === 429 ? 'limite' : ('HTTP ' . $st);
    if ($st === 429 || $st === 401 || $st === 403) break;
}
vozErro($ultimoErro, $ultimoErro === 'limite' ? 429 : 503);
