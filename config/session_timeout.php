<?php

if (!defined('MS_SESSION_TIMEOUT_SECONDS')) {
    define('MS_SESSION_TIMEOUT_SECONDS', 15 * 60);
}

if (!function_exists('ms_limpar_sessao')) {
    function ms_limpar_sessao(): void
    {
        $_SESSION = [];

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

        session_destroy();
    }
}

if (!function_exists('ms_enforce_session_timeout')) {
    function ms_enforce_session_timeout(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return true;
        }

        if (!isset($_SESSION['cd_usuario'])) {
            return true;
        }

        $agora = time();
        $ultimaAtividade = isset($_SESSION['last_activity']) ? (int)$_SESSION['last_activity'] : $agora;

        if (($agora - $ultimaAtividade) > MS_SESSION_TIMEOUT_SECONDS) {
            ms_limpar_sessao();
            return false;
        }

        $_SESSION['last_activity'] = $agora;
        return true;
    }
}
