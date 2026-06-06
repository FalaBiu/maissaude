<?php
session_start();
require_once '../../config/db.php';

// Função para registrar logs de debug
function debug_log($message) {
    error_log($message, 3, '../../logs/debug_alterar_senha.log'); 
}

if (!$pdo) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Erro ao conectar com o banco de dados.']);
    exit;
}

$cd_usuario = $_SESSION['cd_usuario'] ?? null;

debug_log("Alterar senha - CD_USUARIO: $cd_usuario\n");

if (!$cd_usuario) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Usuário não logado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'alterar_senha') {
        $nova_senha = $_POST['nova_senha'] ?? '';
        $confirmar_senha = $_POST['confirmar_senha'] ?? '';

        if (empty($nova_senha) || empty($confirmar_senha)) {
            echo json_encode(['status' => 'error', 'message' => 'Preencha todos os campos.']);
            exit;
        }

        if ($nova_senha !== $confirmar_senha) {
            echo json_encode(['status' => 'error', 'message' => 'As senhas digitadas não são iguais.']);
            exit;
        }

        // Hash da nova senha
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        debug_log("Nova senha hash: $senha_hash\n");

        $sql = "UPDATE USUARIOS SET SENHA = ? WHERE CD_USUARIO = ?";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([$senha_hash, $cd_usuario]);
        debug_log("Update result: " . ($result ? 'true' : 'false') . "\n");

        if ($result) {
            echo json_encode(['status' => 'success', 'message' => 'Senha alterada com sucesso.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao alterar a senha.']);
        }
        exit;
    }
}

header('Content-Type: application/json');
echo json_encode(['status' => 'error', 'message' => 'Ação inválida.']);
?>