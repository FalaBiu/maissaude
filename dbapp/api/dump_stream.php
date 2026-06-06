<?php
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Accel-Buffering: no');

@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', '0');
@set_time_limit(0);

while (ob_get_level() > 0) {
    @ob_end_flush();
}
ob_implicit_flush(true);

function sendEvent(string $event, array $payload): void
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = '{"ok":false,"error":"Falha ao serializar evento."}';
    }

    echo "event: {$event}\n";
    echo "data: {$json}\n\n";
    @ob_flush();
    flush();
}

try {
    $config = require __DIR__ . '/../config/app.php';
    require_once __DIR__ . '/../lib/DatabaseManager.php';
    require_once __DIR__ . '/../lib/DumpService.php';

    $action = $_GET['action'] ?? '';
    if ($action !== 'run') {
        sendEvent('error', ['ok' => false, 'error' => 'Acao invalida.']);
        exit;
    }

    $confirmWithoutBackup = isset($_GET['confirm_without_backup'])
        && in_array((string)$_GET['confirm_without_backup'], ['1', 'true', 'yes'], true);

    sendEvent('progress', [
        'type' => 'started',
        'at' => date('Y-m-d H:i:s'),
        'message' => 'Execucao iniciada.',
    ]);

    $dbManager = new DatabaseManager($config);
    $service = new DumpService($dbManager, $config);

    $result = $service->executePrdToDevDump(
        $confirmWithoutBackup,
        function (array $payload): void {
            sendEvent('progress', $payload);
        }
    );

    sendEvent('result', $result);
} catch (Throwable $e) {
    sendEvent('error', [
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
}
