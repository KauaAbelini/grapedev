<?php

function iniciarSessao(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function destinoSeguro(
    ?string $destino,
    string $padrao = '../dashboard/dashboard.php'
): string {

    $destino = trim((string)$destino);

    if (
        $destino === '' ||
        preg_match('/[\r\n]/', $destino)
    ) {
        return $padrao;
    }

    // nada de sites externos ("http://...", "//site")
    if (preg_match('#^(https?:)?//#i', $destino) || preg_match('#^[a-z][a-z0-9+.-]*:#i', $destino) || str_contains($destino, '\\')) {
        return $padrao;
    }

    // caminho absoluto dentro do próprio site vale (ex.: /grapedev/backend/dashboard/dashboard.php no XAMPP
    // ou /backend/dashboard/dashboard.php no grapedev.com.br). Sites externos já foram barrados acima.

    return $destino;
}

function exigirLogin(): void
{
    iniciarSessao();

    if (!isset($_SESSION['usuario_id'])) {

        header(
            'Location: /grapedev/backend/auth/login.php'
        );

        exit;
    }
}

?>
