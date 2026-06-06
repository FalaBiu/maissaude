<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/session_timeout.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($_SESSION['cd_usuario'])) {
    http_response_code(401);
    echo json_encode([
        'active' => false,
        'redirect' => '/dev_maissaude/modules/usuarios/view_login.php'
    ]);
    exit();
}

if (!ms_enforce_session_timeout()) {
    http_response_code(440);
    echo json_encode([
        'active' => false,
        'expired' => true,
        'redirect' => '/dev_maissaude/modules/usuarios/view_login.php?expired=1'
    ]);
    exit();
}

echo json_encode([
    'active' => true,
    'timeout_seconds' => MS_SESSION_TIMEOUT_SECONDS,
    'last_activity' => $_SESSION['last_activity'] ?? time()
]);
