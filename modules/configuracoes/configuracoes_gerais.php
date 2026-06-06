<?php
session_start();
require_once '../../config/db.php';
require_once '../../config/verifica_acesso.php';

// Apenas admins podem alterar configurações
try {
    $nivelUsuario = strtoupper(trim((string)($_SESSION['nivel_acesso'] ?? '')));
    if ($nivelUsuario !== 'A') {
        throw new Exception('Acesso negado. Apenas administradores podem alterar configurações.');
    }
} catch (Exception $e) {
    http_response_code(403);
    echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'salvar_timeout') {
        $timeout = isset($_POST['timeout']) ? (int)$_POST['timeout'] : null;

        // Validações
        if ($timeout === null || $timeout < 1 || $timeout > 1440) {
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Valor de timeout inválido. Intervalo permitido: 1-1440 minutos'
            ]);
            exit();
        }

        try {
            $config_file = '../../config/settings.json';
            
            // Ler configuração existente
            $config = [];
            if (file_exists($config_file)) {
                $content = file_get_contents($config_file);
                $config = json_decode($content, true) ?? [];
            }

            // Atualizar timeout
            $config['session_timeout_minutes'] = $timeout;
            $config['version'] = '1.0';
            $config['last_updated'] = date('Y-m-d H:i:s');
            $config['updated_by'] = $_SESSION['usuario'] ?? 'Sistema';

            // Salvar arquivo
            if (file_put_contents($config_file, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false) {
                // Log de auditoria (opcional)
                error_log(
                    date('[Y-m-d H:i:s] ') . "Configuração de timeout alterada para {$timeout} minutos por {$_SESSION['usuario']}\n",
                    3,
                    '../../logs/configuracoes.log'
                );

                echo json_encode([
                    'sucesso' => true,
                    'mensagem' => 'Timeout salvo com sucesso!'
                ]);
            } else {
                throw new Exception('Falha ao escrever arquivo de configuração');
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Erro ao salvar configuração: ' . $e->getMessage()
            ]);
        }
    } else {
        http_response_code(400);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Ação inválida'
        ]);
    }
} else {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Requisição inválida'
    ]);
}
?>
