<?php
session_start();

// Função para registrar logs de debug
function debug_log($message) {
    error_log($message, 3, '../../logs/debug.log'); 
}

debug_log("Iniciando o logout...\n");

// Destruir a sessão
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
debug_log("Sessão destruída.\n");

// Redirecionar para página de login
header('Location: view_login.php');
debug_log("Redirecionando para a página de login.\n");
exit();
?>