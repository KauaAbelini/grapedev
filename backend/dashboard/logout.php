
<?php

session_start();

// Limpa a sessão
$_SESSION = [];

// Remove o cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destrói a sessão
session_destroy();

// Vai para o login
header('Location: /grapedev/backend/auth/login.php');
exit;
