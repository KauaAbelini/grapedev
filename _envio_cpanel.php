<?php
// Arquivo temporário: deixa o cPanel (aberto no navegador) puxar a foto e o index
// direto do XAMPP para subir no servidor. Pode apagar depois.
header('Access-Control-Allow-Origin: https://cpanel.grapedev.com.br');
header('Access-Control-Allow-Private-Network: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { exit; }
$arquivos = [
    'foto'  => 'storage/images/foto_em_grupo.png',
    'index' => 'index.html',
    'app'   => 'backend/api/app.php',
    'ui'    => 'public/css/grapedev-ui.css',
    'painel'=> 'public/js/aquaflow-painel.js',
    'leitura'=> 'backend/api/receber_leitura.php',
    'nexchat'=> 'backend/nex/api/nex_chat.php',
    'nexhtml'=> 'public/pages/nex.html',
    'nexmusica'=> 'public/js/nex-musica.js',
];
$f = $arquivos[$_GET['f'] ?? ''] ?? null;
if (!$f) { http_response_code(404); exit; }
header('Content-Type: application/octet-stream');
header('Cache-Control: no-store');
readfile(__DIR__ . '/' . $f);
