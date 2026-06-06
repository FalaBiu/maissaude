<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    try {
        if ($action === 'novo_codigo') {
            $stmt = $pdo->query("SELECT MAX(CD_FORNECEDOR) + 1 as novo_codigo FROM CAD_FORNECEDOR");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo $result['novo_codigo'] ?? 1;
            exit();
        }

        if ($action === 'buscar' && isset($_GET['cd_fornecedor'])) {
            $stmt = $pdo->prepare("SELECT * FROM CAD_FORNECEDOR WHERE CD_FORNECEDOR = ?");
            $stmt->execute([$_GET['cd_fornecedor']]);
            $fornecedor = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($fornecedor) {
                echo json_encode($fornecedor);
            } else {
                echo json_encode(['error' => 'Fornecedor não encontrado.']);
            }
            exit();
        }

        if ($action === 'buscar_lista') {
            $limit = 20;
            if (isset($_GET['nome'])) {
                $stmt = $pdo->prepare("SELECT CD_FORNECEDOR, NOME, CNPJ FROM CAD_FORNECEDOR WHERE NOME LIKE ? LIMIT $limit");
                $stmt->execute(['%' . $_GET['nome'] . '%']);
            } elseif (isset($_GET['cnpj'])) {
                // Remove caracteres não numéricos para busca flexível, se necessário, ou busca exata
                $cnpj = preg_replace('/[^0-9]/', '', $_GET['cnpj']);
                $stmt = $pdo->prepare("SELECT CD_FORNECEDOR, NOME, CNPJ FROM CAD_FORNECEDOR WHERE CNPJ LIKE ? LIMIT $limit");
                $stmt->execute(['%' . $cnpj . '%']);
            } else {
                echo json_encode([]);
                exit();
            }
            
            $fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($fornecedores);
            exit();
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Erro no banco de dados: ' . $e->getMessage()]);
        exit();
    }
}

if ($method === 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    try {
        if ($acao === 'salvar') {
            $cd_fornecedor = $_POST['cd_fornecedor'] ?? null;
            $nome = $_POST['nome'];
            $nome_fantasia = $_POST['nome_fantasia'] ?? null;
            $cnpj = preg_replace('/[^0-9]/', '', $_POST['cnpj']); // Salva apenas números
            $endereco = $_POST['endereco'] ?? null;
            $bairro = $_POST['bairro'] ?? null;
            $cidade = $_POST['cidade'] ?? null;
            $uf = $_POST['uf'] ?? null;
            $telefone = $_POST['telefone'] ?? null;
            $atividade = $_POST['atividade'] ?? null;
            $dt_cadastro = date('Y-m-d H:i:s');

            // Se cd_fornecedor não for vazio, é uma atualização
            if (!empty($cd_fornecedor)) {
                $stmt = $pdo->prepare(
                    "UPDATE CAD_FORNECEDOR SET NOME = ?, NOME_FANTASIA = ?, CNPJ = ?, ENDERECO = ?, BAIRRO = ?, CIDADE = ?, UF = ?, TELEFONE = ?, ATIVIDADE = ? WHERE CD_FORNECEDOR = ?"
                );
                $stmt->execute([$nome, $nome_fantasia, $cnpj, $endereco, $bairro, $cidade, $uf, $telefone, $atividade, $cd_fornecedor]);
                echo json_encode(['success' => true, 'message' => 'Fornecedor atualizado com sucesso!', 'cd_fornecedor' => $cd_fornecedor]);
            } 
            // Senão, é uma inserção
            else {
                // Pega o próximo código
                $stmt = $pdo->query("SELECT MAX(CD_FORNECEDOR) + 1 as novo_codigo FROM CAD_FORNECEDOR");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $novo_codigo = $result['novo_codigo'] ?? 1;

                $stmt = $pdo->prepare(
                    "INSERT INTO CAD_FORNECEDOR (CD_FORNECEDOR, NOME, NOME_FANTASIA, CNPJ, ENDERECO, BAIRRO, CIDADE, UF, TELEFONE, ATIVIDADE, DT_CADASTRO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$novo_codigo, $nome, $nome_fantasia, $cnpj, $endereco, $bairro, $cidade, $uf, $telefone, $atividade, $dt_cadastro]);
                echo json_encode(['success' => true, 'message' => 'Fornecedor salvo com sucesso!', 'cd_fornecedor' => $novo_codigo]);
            }
            exit();
        }

        if ($acao === 'excluir') {
            $cd_fornecedor = $_POST['cd_fornecedor'];
            if (empty($cd_fornecedor)) {
                echo json_encode(['success' => false, 'message' => 'Código do fornecedor não fornecido.']);
                exit();
            }

            // Aqui você pode adicionar verificações de integridade referencial se houver tabelas vinculadas (ex: notas de entrada)
            // Como não foram especificadas tabelas filhas, segue a exclusão direta.
            
            $stmt = $pdo->prepare("DELETE FROM CAD_FORNECEDOR WHERE CD_FORNECEDOR = ?");
            if ($stmt->execute([$cd_fornecedor])) {
                if ($stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Fornecedor excluído com sucesso.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Nenhum fornecedor encontrado com o código fornecido.']);
                }
            } else {
                 echo json_encode(['success' => false, 'message' => 'Erro ao excluir o fornecedor.']);
            }
            exit();
        }
    } catch (PDOException $e) {
        // Trata erros de violação de chave única (CNPJ duplicado) ou FK
        if ($e->getCode() == '23000') {
             // Verifica se é erro de chave duplicada no CNPJ
             if (strpos($e->getMessage(), 'UK_FORN_CNPJ') !== false) {
                 echo json_encode(['success' => false, 'message' => 'Este CNPJ já está cadastrado para outro fornecedor.']);
             } else {
                 echo json_encode(['success' => false, 'message' => 'Não é possível excluir. O fornecedor pode estar em uso no sistema.']);
             }
        } else {
             echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
        }
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
?>