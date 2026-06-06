<?php
session_start();
require_once '../../config/db.php'; // Conexão com o banco de dados

// Função para registrar logs de debug
function debug_log($message) {
    error_log($message, 3, '../../logs/debug.log'); 
}

debug_log("Iniciando o processamento do login...\n");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cd_usuario = $_POST['cd_usuario']; 
    $senha = $_POST['senha'];
    $cd_unidade = $_POST['cd_unidade'];

    debug_log("Código do usuário: $cd_usuario\n");

    // AJUSTE NO SQL: Buscando a nova coluna 'nivel_acesso'
    $sql = "SELECT cd_usuario, nome, senha, nivel_acesso FROM USUARIOS WHERE cd_usuario = ?";
    debug_log("Executando SQL: $sql\n");
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_usuario]); 
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        debug_log("Usuário encontrado: " . print_r($usuario, true) . "\n");
    } else {
        debug_log("Usuário não encontrado.\n");
    }

    // Verificar se o usuário foi encontrado e a senha é válida
    if ($usuario && ($senha === $usuario['senha'] || password_verify($senha, $usuario['senha']))) {
        session_regenerate_id(true);
        
        // Buscar a descrição da unidade
        $sql = "SELECT DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cd_unidade]);
        $unidade = $stmt->fetch(PDO::FETCH_ASSOC);

        // Credenciais válidas, iniciar sessão
        $_SESSION['cd_usuario'] = $usuario['cd_usuario'];
        $_SESSION['usuario'] = $usuario['nome'];
        
        // AJUSTE NA SESSÃO: Agora gravando a letra (A, G, D, O) que vem do banco
        $_SESSION['nivel_acesso'] = $usuario['nivel_acesso']; 
        
        $_SESSION['cd_unidade'] = $cd_unidade; 
        $_SESSION['descricao_unidade'] = $unidade['DESCRICAO']; 
        $_SESSION['last_activity'] = time();

        debug_log("Sessão iniciada para o usuário: " . $_SESSION['usuario'] . "\n");
        $_SESSION['last_activity'] = time();
        header('Location: ../../index.php');
        exit();
    } else {
        $error = urlencode("Usuário ou senha inválidos!");
        debug_log("Credenciais inválidas. Redirecionando de volta para a página de login.\n");
        header("Location: view_login.php?error=$error");
        exit();
    }
}

// Buscar unidades associadas ao usuário (AJAX)
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['cd_usuario'])) {
    $cd_usuario = $_GET['cd_usuario'];

    $sql = "SELECT u.CD_UNIDADE, u.DESCRICAO FROM UNIDADE u
            JOIN USUARIO_UNIDADE uu ON u.CD_UNIDADE = uu.CD_UNIDADE
            WHERE uu.CD_USUARIO = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_usuario]);
    $unidades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($unidades);
    exit();
}
?>