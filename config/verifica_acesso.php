<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// TIMEOUT: Verificar inatividade de 15 minutos
if (isset($_SESSION['cd_usuario'])) {
    $timeout = 15 * 60; // 15 minutos em segundos
    $agora = time();
    $ultima_atividade = isset($_SESSION['last_activity']) ? $_SESSION['last_activity'] : $agora;
    
    if (($agora - $ultima_atividade) > $timeout) {
        // Sessão expirada - destruir e redirecionar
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
        header('Location: ../../modules/usuarios/view_login.php?error=' . urlencode('Sessao expirada por inatividade.'));
        exit();
    }
    
    // Atualizar último acesso
    $_SESSION['last_activity'] = $agora;
}

// 1. Se não estiver logado, redireciona para o login
if (!isset($_SESSION['cd_usuario'])) {
    header('Location: ../../modules/usuarios/view_login.php');
    exit();
}

/**
 * Exibe uma tela de erro estilizada e interrompe a execução
 */
function verificaAcesso($niveis_permitidos) {
    if (!in_array($_SESSION['nivel_acesso'], $niveis_permitidos)) {
        echo '
        <!DOCTYPE html>
        <html lang="pt-br">
        <head>
            <meta charset="UTF-8">
            <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
            <title>Acesso Restrito</title>
            <style>
                body { background-color: #f8f9fa; }
                .error-card { max-width: 450px; border: none; border-radius: 15px; }
                .icon-box { width: 80px; height: 80px; background: #fff5f5; color: #e3342f; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 2.5rem; font-weight: bold; border: 2px solid #fbd5d5; }
            </style>
        </head>
        <body>
            <div class="container vh-100 d-flex justify-content-center align-items-center">
                <div class="card error-card shadow-lg">
                    <div class="card-body text-center p-5">
                        <div class="icon-box">!</div>
                        <h4 class="text-dark font-weight-bold">Acesso Restrito</h4>
                        <p class="text-muted mb-0">Você não tem permissão para acessar este recurso com o seu nível de usuário atual.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>';
        exit();
    }
}