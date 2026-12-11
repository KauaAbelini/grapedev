<?php
/*
=========================================================
CONFIGURAÇÃO DE E-MAIL — copie este arquivo para
"email_config.php" (na mesma pasta) e preencha.

GMAIL (mais fácil):
 1. Ative a verificação em duas etapas na conta Google.
 2. Acesse https://myaccount.google.com/apppasswords
 3. Crie uma "senha de app" (ex.: GrapeDev) e cole abaixo
    (as 16 letras, sem espaços).

O arquivo email_config.php está no .gitignore para a
senha não ir para o GitHub.
=========================================================
*/
return [
    'host'      => 'smtp.gmail.com',
    'porta'     => 465,
    'seguranca' => 'ssl',            // 465 = 'ssl'  |  587 = 'tls'
    'usuario'   => 'seuemail@gmail.com',
    'senha'     => 'COLOQUE_A_SENHA_DE_APP_AQUI',
    'remetente' => 'seuemail@gmail.com',
    'nome'      => 'GrapeDev',

    // Em localhost, se o e-mail não puder ser enviado, o link de
    // recuperação aparece na tela (para testes e apresentação).
    'modo_dev'  => true,

    // Endereço do site usado nos links do e-mail.
    // Vazio = detecta sozinho (ex.: http://localhost/grapedev)
    'url_base'  => '',
];
