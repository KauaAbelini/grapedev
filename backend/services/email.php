<?php
/*
=========================================================
ENVIO DE E-MAIL (SMTP) — sem bibliotecas externas
Funciona com Gmail, Outlook, Hostinger etc.

Configure em backend/services/email_config.php
(copie de email_config.exemplo.php).

Uso:
    require_once __DIR__ . '/email.php';
    [$ok, $erro] = enviarEmail('pessoa@x.com', 'Assunto', $html, $texto);
=========================================================
*/

function configEmail(): array
{
    $padrao = [
        'host'        => 'smtp.gmail.com',
        'porta'       => 465,          // 465 = SSL, 587 = STARTTLS
        'seguranca'   => 'ssl',        // 'ssl' ou 'tls'
        'usuario'     => '',
        'senha'       => '',           // no Gmail: "senha de app" de 16 letras
        'remetente'   => '',
        'nome'        => 'GrapeDev',
        'modo_dev'    => true,         // em localhost, mostra o link na tela se o e-mail não sair
        'url_base'    => '',           // ex.: http://localhost/grapedev (vazio = detecta sozinho)
    ];
    $arquivo = __DIR__ . '/email_config.php';
    if (is_file($arquivo)) {
        $cfg = include $arquivo;
        if (is_array($cfg)) {
            $padrao = array_merge($padrao, $cfg);
        }
    }
    if ($padrao['remetente'] === '') {
        $padrao['remetente'] = $padrao['usuario'];
    }
    return $padrao;
}

function emailConfigurado(): bool
{
    $c = configEmail();
    return $c['usuario'] !== '' && $c['senha'] !== '' && stripos($c['senha'], 'COLOQUE') === false;
}

/** Endereço base do site (para montar links nos e-mails). */
function urlBaseSite(): string
{
    $c = configEmail();
    if ($c['url_base'] !== '') {
        return rtrim($c['url_base'], '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . '/grapedev';
}

/** Acesso pelo próprio computador (XAMPP local)? */
function acessoLocal(): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return in_array($ip, ['127.0.0.1', '::1'], true);
}

/**
 * @return array{0: bool, 1: string}  [enviado, mensagem de erro]
 */
function enviarEmail(string $para, string $assunto, string $html, string $texto = ''): array
{
    if (!emailConfigurado()) {
        return [false, 'SMTP não configurado (backend/services/email_config.php).'];
    }
    $c = configEmail();
    $texto = $texto !== '' ? $texto : trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));

    $prefixo = $c['seguranca'] === 'ssl' ? 'ssl://' : 'tcp://';
    $contexto = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $sock = @stream_socket_client($prefixo . $c['host'] . ':' . (int) $c['porta'], $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $contexto);
    if (!$sock) {
        return [false, "Não conectou ao SMTP: $errstr"];
    }
    stream_set_timeout($sock, 15);

    $ler = function () use ($sock): string {
        $resp = '';
        while (($linha = fgets($sock, 515)) !== false) {
            $resp .= $linha;
            if (isset($linha[3]) && $linha[3] === ' ') break;
        }
        return $resp;
    };
    $cmd = function (string $linha, array $esperado) use ($sock, $ler): string {
        fwrite($sock, $linha . "\r\n");
        $r = $ler();
        if (!in_array((int) substr($r, 0, 3), $esperado, true)) {
            throw new RuntimeException(trim($r));
        }
        return $r;
    };

    try {
        $ler();
        $dominio = gethostname() ?: 'localhost';
        $cmd("EHLO $dominio", [250]);
        if ($c['seguranca'] === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Falha ao iniciar TLS.');
            }
            $cmd("EHLO $dominio", [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($c['usuario']), [334]);
        $cmd(base64_encode($c['senha']), [235]);
        $cmd('MAIL FROM:<' . $c['remetente'] . '>', [250]);
        $cmd('RCPT TO:<' . $para . '>', [250, 251]);
        $cmd('DATA', [354]);

        $limite = 'gd_' . bin2hex(random_bytes(8));
        $cab = [
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode($c['nome']) . '?= <' . $c['remetente'] . '>',
            'To: <' . $para . '>',
            'Subject: =?UTF-8?B?' . base64_encode($assunto) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $dominio . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $limite . '"',
        ];
        $corpo = implode("\r\n", $cab) . "\r\n\r\n"
            . "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto))
            . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--$limite--\r\n";
        // linhas iniciadas por "." precisam ser duplicadas no protocolo SMTP
        $corpo = preg_replace('/^\./m', '..', $corpo);
        $cmd($corpo . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($sock);
        return [true, ''];
    } catch (Throwable $e) {
        @fclose($sock);
        error_log('E-mail não enviado: ' . $e->getMessage());
        return [false, $e->getMessage()];
    }
}

/** Modelo visual dos e-mails da GrapeDev. */
function modeloEmail(string $titulo, string $conteudoHtml): string
{
    $t = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    return <<<HTML
<!doctype html><html lang="pt-BR"><body style="margin:0;background:#0b0618;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0b0618;padding:32px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#140a2b;border:1px solid #3b1f6e;border-radius:18px;overflow:hidden;">
<tr><td style="background:linear-gradient(120deg,#7c3aed,#a855f7);padding:22px 28px;color:#fff;font-size:22px;font-weight:bold;letter-spacing:2px;">GRAPEDEV</td></tr>
<tr><td style="padding:28px;color:#e9e3f7;font-size:15px;line-height:1.6;">
<h1 style="margin:0 0 14px;font-size:20px;color:#fff;">$t</h1>
$conteudoHtml
</td></tr>
<tr><td style="padding:16px 28px;border-top:1px solid #2a1650;color:#8f84ad;font-size:12px;">Você recebeu este e-mail porque alguém usou este endereço no site da GrapeDev. Se não foi você, é só ignorar.</td></tr>
</table></td></tr></table></body></html>
HTML;
}
