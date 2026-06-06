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
    require_once __DIR__ . '/../lib/MetricsService.php';

    $target = $_GET['target'] ?? 'dev';

    $dbManager = new DatabaseManager($config);
    $pdo = $dbManager->getConnection($target, $target === 'prd');

    $service = new MetricsService();
    $data = $service->collect($pdo, $dbManager->getLabel($target));

    respondJson($data);
} catch (Throwable $e) {
    respondJson([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 500);
}
