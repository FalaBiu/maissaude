<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/session_timeout.php';

if (!isset($_SESSION['cd_usuario'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => 'Sessao expirada', 'expired' => true]);
    exit();
}

if (!ms_enforce_session_timeout()) {
    http_response_code(440);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => 'Sessao expirada por inatividade', 'expired' => true]);
    exit();
}
