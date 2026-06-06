<?php
header('Content-Type: application/json; charset=utf-8');

function respondJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        echo '{"ok":false,"error":"Falha ao serializar resposta JSON."}';
        return;
    }
    echo $json;
}

try {
    $config = require __DIR__ . '/../config/app.php';
    require_once __DIR__ . '/../lib/DatabaseManager.php';
    require_once __DIR__ . '/../lib/DumpService.php';

    $dbManager = new DatabaseManager($config);
    $service = new DumpService($dbManager, $config);

    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET' && $action === 'last') {
        respondJson([
            'ok' => true,
            'last_dump' => $service->getLastDumpInfo(),
        ]);
        exit;
    }

    if ($method === 'POST' && $action === 'run') {
        $confirmWithoutBackup = isset($_POST['confirm_without_backup'])
            && in_array((string)$_POST['confirm_without_backup'], ['1', 'true', 'yes'], true);

        $result = $service->executePrdToDevDump($confirmWithoutBackup);
        respondJson($result);
        exit;
    }

    respondJson([
        'ok' => false,
        'error' => 'Acao invalida.',
    ], 400);
} catch (Throwable $e) {
    respondJson([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 500);
}
