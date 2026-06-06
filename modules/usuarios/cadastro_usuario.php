<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../../config/db.php'; 

// Desativar a exibição de erros no ambiente de produção
ini_set('display_errors', 0);
error_reporting(0);

if (!$pdo) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Erro ao conectar com o banco de dados.']);
    exit;
}

function validarDadosUsuario($dados) {
    $erros = [];
    if (empty($dados['nome'])) $erros[] = 'O nome é obrigatório.';
    if (empty($dados['email']) || !filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'O email é obrigatório e deve ser válido.';
    }
    if (empty($dados['senha'])) $erros[] = 'A senha é obrigatória.';
    
    // Validação do Nível de Acesso
    $niveis_validos = ['O', 'G', 'D', 'A'];
    if (empty($dados['nivel_acesso']) || !in_array($dados['nivel_acesso'], $niveis_validos)) {
        $erros[] = 'Nível de acesso inválido.';
    }

    return $erros;
}

function validarTelefone($telefone) {
    $pattern = '/^\d{2}-\d{5}-\d{4}$/';
    return preg_match($pattern, $telefone);
}

// Função de inserção - ADICIONADO NIVEL_ACESSO
function inserirUsuario($dados) {
    global $pdo;
    $sql = "INSERT INTO USUARIOS (NOME, EMAIL, SENHA, TELEFONE, STATUS, OBSERVACOES, NIVEL_ACESSO)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $dados['nome'],
        $dados['email'],
        $dados['senha'],
        $dados['telefone'],
        $dados['status'],
        $dados['observacoes'],
        $dados['nivel_acesso']
    ]);
}

// Função de atualização - ADICIONADO NIVEL_ACESSO
function atualizarUsuario($dados) {
    global $pdo;
    $sql = "UPDATE USUARIOS SET NOME = ?, EMAIL = ?, SENHA = ?, TELEFONE = ?, STATUS = ?, OBSERVACOES = ?, NIVEL_ACESSO = ?
            WHERE CD_USUARIO = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $dados['nome'],
        $dados['email'],
        $dados['senha'],
        $dados['telefone'],
        $dados['status'],
        $dados['observacoes'],
        $dados['nivel_acesso'],
        $dados['cd_usuario']
    ]);
}

// Função de busca (Tabela) - ADICIONADO NIVEL_ACESSO na listagem
if (isset($_GET['action']) && $_GET['action'] == 'buscar') {
    $nome = $_GET['nome'];
    $sql = "SELECT CD_USUARIO, NOME, EMAIL, TELEFONE, STATUS, NIVEL_ACESSO
            FROM USUARIOS WHERE NOME LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$nome%"]);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($usuarios) {
        foreach ($usuarios as $usuario) {
            echo "<tr>
                    <td><input type='radio' name='usuarioSelecionado' value='{$usuario['CD_USUARIO']}'> {$usuario['NOME']}</td>
                    <td>{$usuario['EMAIL']}</td>
                    <td>{$usuario['NIVEL_ACESSO']}</td>
                    <td>{$usuario['STATUS']}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='4'>Nenhum usuário encontrado</td></tr>";
    }
    exit;
}

// Função de carregar (Para edição) - ADICIONADO NIVEL_ACESSO no JSON
if (isset($_GET['action']) && $_GET['action'] == 'carregar') {
    $cd_usuario = $_GET['id'];
    $sql = "SELECT CD_USUARIO, NOME, EMAIL, SENHA, TELEFONE, STATUS, OBSERVACOES, NIVEL_ACESSO
            FROM USUARIOS WHERE CD_USUARIO = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_usuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    if ($usuario) {
        echo json_encode($usuario);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Usuário não encontrado.']);
    }
    exit;
}

// Lógica de salvar ou editar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'cd_usuario' => $_POST['cd_usuario'] ?? null,
        'nome' => $_POST['nome'],
        'email' => $_POST['email'],
        'senha' => $_POST['senha'],
        'telefone' => $_POST['telefone'],
        'status' => $_POST['status'],
        'observacoes' => $_POST['observacoes'],
        'nivel_acesso' => $_POST['nivel_acesso'] // CAPTURADO DO SELECT
    ];

    if (!validarTelefone($dados['telefone'])) {
        echo json_encode(['status' => 'error', 'message' => 'Telefone inválido.']);
        exit;
    }

    $erros = validarDadosUsuario($dados);

    if (empty($erros)) {
        if ($dados['cd_usuario']) {
            if (atualizarUsuario($dados)) {
                header('Location: view_cadastro_usuario.php?update_success=true');
                exit;
            }
        } else {
            if (inserirUsuario($dados)) {
                header('Location: view_cadastro_usuario.php?success=true');
                exit;
            }
        }
    }
    exit;
}
?>