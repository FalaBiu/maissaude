<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit();
}

$cd_usuario = $_SESSION['cd_usuario'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];

    try {
        if ($action === 'novo_codigo') {
            $stmt = $pdo->query("SELECT MAX(CD_PRODUTO) + 1 as novo_codigo FROM CAD_PRO");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo $result['novo_codigo'] ?? 1;
            exit();
        }

        if ($action === 'buscar' && isset($_GET['cd_produto'])) {
            $stmt = $pdo->prepare("SELECT * FROM CAD_PRO WHERE CD_PRODUTO = ?");
            $stmt->execute([$_GET['cd_produto']]);
            $produto = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($produto) {
                // Verifica se o produto tem movimentação de entrada ou saída
                $stmt_ent = $pdo->prepare("SELECT 1 FROM IT_ENT_PRO WHERE CD_PRODUTO = ? LIMIT 1");
                $stmt_ent->execute([$_GET['cd_produto']]);
                $mov_ent = $stmt_ent->fetch();

                $stmt_sai = $pdo->prepare("SELECT 1 FROM IT_SAI_PRO WHERE CD_PRODUTO = ? LIMIT 1");
                $stmt_sai->execute([$_GET['cd_produto']]);
                $mov_sai = $stmt_sai->fetch();

                // Adiciona uma flag ao resultado
                $produto['has_movimento'] = ($mov_ent || $mov_sai) ? true : false;

                echo json_encode($produto);
            } else {
                echo json_encode(['error' => 'Produto não encontrado.']);
            }
            exit();
        }

        if ($action === 'buscar_lista' && isset($_GET['nome'])) {
            $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE NOME LIKE ? LIMIT 20");
            $stmt->execute(['%' . $_GET['nome'] . '%']);
            $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($produtos);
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
            $cd_produto = $_POST['cd_produto'] ?? null;
            $nome = $_POST['nome'];
            $uni_con = $_POST['uni_con'];
            $custo = $_POST['custo'];
            $sn_paciente = $_POST['sn_paciente'];
            $sn_consumo = $_POST['sn_consumo'];
            $data = date('Y-m-d H:i:s');
            $ano = date('Y');
            $mes = date('m');

            // Se cd_produto não for vazio, é uma atualização
            if (!empty($cd_produto)) {
                $stmt = $pdo->prepare(
                    "UPDATE CAD_PRO SET NOME = ?, UNI_CON = ?, CUSTO = ?, SN_PACIENTE = ?, SN_CONSUMO = ? WHERE CD_PRODUTO = ?"
                );
                $stmt->execute([$nome, $uni_con, $custo, $sn_paciente, $sn_consumo, $cd_produto]);
                echo json_encode(['success' => true, 'message' => 'Cadastro atualizado com sucesso!', 'cd_produto' => $cd_produto]);
            } 
            // Senão, é uma inserção
            else {
                $stmt = $pdo->query("SELECT MAX(CD_PRODUTO) + 1 as novo_codigo FROM CAD_PRO");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $novo_codigo = $result['novo_codigo'] ?? 1;
                $stmt = $pdo->prepare(
                    "INSERT INTO CAD_PRO (CD_PRODUTO, NOME, UNI_CON, CUSTO, DATA, ANO, MES, SN_PACIENTE, SN_CONSUMO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$novo_codigo, $nome, $uni_con, $custo, $data, $ano, $mes, $sn_paciente, $sn_consumo]);
                echo json_encode(['success' => true, 'message' => 'Cadastro salvo com sucesso!', 'cd_produto' => $novo_codigo]);
            }
            exit();
        }

        if ($acao === 'excluir') {
            $cd_produto = $_POST['cd_produto'];
            if (empty($cd_produto)) {
                echo json_encode(['success' => false, 'message' => 'Código do produto não fornecido.']);
                exit();
            }

            // VERIFICAÇÃO DE INTEGRIDADE REFERENCIAL
            // Verifica se o produto está em uso em tabelas de movimentação
            $stmtCheckEnt = $pdo->prepare("SELECT 1 FROM IT_ENT_PRO WHERE CD_PRODUTO = ? LIMIT 1");
            $stmtCheckEnt->execute([$cd_produto]);

            $stmtCheckSai = $pdo->prepare("SELECT 1 FROM IT_SAI_PRO WHERE CD_PRODUTO = ? LIMIT 1");
            $stmtCheckSai->execute([$cd_produto]);

            if ($stmtCheckEnt->fetch() || $stmtCheckSai->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Não é possível excluir. O produto já possui movimentações de entrada ou saída.']);
                exit();
            }

            $stmt = $pdo->prepare("DELETE FROM CAD_PRO WHERE CD_PRODUTO = ?");
            if ($stmt->execute([$cd_produto])) {
                if ($stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Produto excluído com sucesso.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Nenhum produto encontrado com o código fornecido.']);
                }
            } else {
                 echo json_encode(['success' => false, 'message' => 'Erro ao excluir o produto.']);
            }
            exit();
        }
    } catch (PDOException $e) {
        // Trata erros de violação de chave estrangeira, etc.
        if ($e->getCode() == '23000') {
             echo json_encode(['success' => false, 'message' => 'Não é possível excluir. O produto está em uso em outras partes do sistema.']);
        } else {
             echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
        }
        exit();
    }
}

echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
?>