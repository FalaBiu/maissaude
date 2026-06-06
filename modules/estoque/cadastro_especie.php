<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'buscar' && isset($_GET['cd_especie'])) {
            $stmt = $pdo->prepare("SELECT * FROM ESPECIE WHERE CD_ESPECIE = ?");
            $stmt->execute([$_GET['cd_especie']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($result ?: ['error' => 'Espécie não encontrada.']);
        }

        elseif ($action === 'buscar_lista' && isset($_GET['descricao'])) {
            $stmt = $pdo->prepare("SELECT CD_ESPECIE, DESCRICAO FROM ESPECIE WHERE DESCRICAO LIKE ? LIMIT 20");
            $stmt->execute(['%' . $_GET['descricao'] . '%']);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }

        elseif ($action === 'listar_todas') {
            $stmt = $pdo->prepare("SELECT CD_ESPECIE, DESCRICAO FROM ESPECIE ORDER BY CD_ESPECIE ASC");
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }
    }

    elseif ($method === 'POST') {
        $acao = $_POST['acao'] ?? '';

        if ($acao === 'salvar') {
            $cd_especie = $_POST['cd_especie'] ?? null;
            $descricao = mb_strtoupper(trim($_POST['descricao'] ?? ''), 'UTF-8');

            if (empty($descricao)) {
                throw new Exception("A descrição é obrigatória.");
            }

            // Verifica duplicidade
            $sqlCheck = "SELECT CD_ESPECIE FROM ESPECIE WHERE DESCRICAO = ? AND (? IS NULL OR CD_ESPECIE != ?)";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([$descricao, $cd_especie, $cd_especie]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Já existe uma espécie com esta descrição.");
            }

            if (!empty($cd_especie)) {
                // ATUALIZAR
                $stmt = $pdo->prepare("UPDATE ESPECIE SET DESCRICAO = ? WHERE CD_ESPECIE = ?");
                $stmt->execute([$descricao, $cd_especie]);
                echo json_encode(['success' => true, 'message' => 'Espécie atualizada com sucesso!', 'cd_especie' => $cd_especie]);
            } else {
                // INSERIR
                $stmt = $pdo->prepare("INSERT INTO ESPECIE (DESCRICAO) VALUES (?)");
                $stmt->execute([$descricao]);
                $novo_id = $pdo->lastInsertId();
                echo json_encode(['success' => true, 'message' => 'Espécie cadastrada com sucesso!', 'cd_especie' => $novo_id]);
            }
        }

        elseif ($acao === 'excluir') {
            $cd_especie = $_POST['cd_especie'] ?? null;
            if (empty($cd_especie)) {
                throw new Exception("Código da espécie não fornecido.");
            }

            // Inicia transação
            $pdo->beginTransaction();

            // Verifica se a espécie está sendo usada em cad_sub_especie
            $stmtCheck = $pdo->prepare("SELECT 1 FROM SUB_ESPECIE WHERE CD_ESPECIE = ? LIMIT 1");
            $stmtCheck->execute([$cd_especie]);
            if ($stmtCheck->fetch()) {
                $pdo->rollBack();
                throw new Exception("Não é possível excluir. Esta espécie está associada a uma ou mais sub-espécies.");
            }

            $stmt = $pdo->prepare("DELETE FROM ESPECIE WHERE CD_ESPECIE = ?");
            $stmt->execute([$cd_especie]);

            if ($stmt->rowCount() > 0) {
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Espécie excluída com sucesso.']);
            } else {
                $pdo->rollBack();
                throw new Exception("Nenhuma espécie encontrada com o código fornecido.");
            }
        }
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Trata erros de violação de chave estrangeira, etc.
    if ($e->getCode() == '23000') {
         echo json_encode(['success' => false, 'message' => 'Não é possível excluir. A espécie está em uso em outras partes do sistema.']);
    } else {
         echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>