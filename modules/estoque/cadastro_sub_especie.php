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

        if ($action === 'buscar' && isset($_GET['cd_sub_especie'])) {
            $sql = "SELECT sub.*, esp.DESCRICAO AS DESCRICAO_ESPECIE 
                    FROM SUB_ESPECIE sub
                    JOIN ESPECIE esp ON sub.CD_ESPECIE = esp.CD_ESPECIE
                    WHERE sub.CD_SUB_ESPECIE = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$_GET['cd_sub_especie']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($result ?: ['error' => 'Sub-espécie não encontrada.']);
        }

        elseif ($action === 'buscar_lista' && isset($_GET['descricao'])) { // Alterado para buscar_lista
            $cd_especie = $_GET['cd_especie'] ?? '';
            $sql = "SELECT S.CD_SUB_ESPECIE, S.DESCRICAO, S.CD_ESPECIE, E.DESCRICAO AS DESCRICAO_ESPECIE
                    FROM SUB_ESPECIE S
                    LEFT JOIN ESPECIE E ON E.CD_ESPECIE = S.CD_ESPECIE
                    WHERE S.DESCRICAO LIKE ?";

            $params = ['%' . $_GET['descricao'] . '%'];
            if ($cd_especie !== '') {
                $sql .= " AND S.CD_ESPECIE = ?";
                $params[] = $cd_especie;
            }

            $sql .= " ORDER BY S.DESCRICAO ASC LIMIT 20";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }
    }

    elseif ($method === 'POST') {
        $acao = $_POST['acao'] ?? '';

        if ($acao === 'salvar') {
            $cd_sub_especie = $_POST['cd_sub_especie'] ?? null;
            $descricao = mb_strtoupper(trim($_POST['descricao'] ?? ''), 'UTF-8');
            $cd_especie = $_POST['cd_especie'] ?? null;

            if (empty($descricao) || !isset($cd_especie) || $cd_especie === '') {
                throw new Exception("A descrição e a espécie são obrigatórias.");
            }

            // Verifica duplicidade
            $sqlCheck = "SELECT CD_SUB_ESPECIE FROM SUB_ESPECIE WHERE DESCRICAO = ? AND (? IS NULL OR CD_SUB_ESPECIE != ?)";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([$descricao, $cd_sub_especie, $cd_sub_especie]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Já existe uma sub-espécie com esta descrição.");
            }

            if (!empty($cd_sub_especie)) {
                // ATUALIZAR
                $stmt = $pdo->prepare("UPDATE SUB_ESPECIE SET DESCRICAO = ?, CD_ESPECIE = ? WHERE CD_SUB_ESPECIE = ?");
                $stmt->execute([$descricao, $cd_especie, $cd_sub_especie]);
                echo json_encode(['success' => true, 'message' => 'Sub-espécie atualizada com sucesso!', 'cd_sub_especie' => $cd_sub_especie]);
            } else {
                // INSERIR
                $stmt = $pdo->prepare("INSERT INTO SUB_ESPECIE (DESCRICAO, CD_ESPECIE) VALUES (?, ?)");
                $stmt->execute([$descricao, $cd_especie]);
                $novo_id = $pdo->lastInsertId();
                echo json_encode(['success' => true, 'message' => 'Sub-espécie cadastrada com sucesso!', 'cd_sub_especie' => $novo_id]);
            }
        }

        elseif ($acao === 'excluir') {
            $cd_sub_especie = $_POST['cd_sub_especie'] ?? null;
            if (empty($cd_sub_especie)) {
                throw new Exception("Código da sub-espécie não fornecido.");
            }

            // Aqui você poderia adicionar uma verificação se a sub-espécie está em uso antes de excluir
            // Ex: SELECT 1 FROM cad_produto WHERE CD_SUB_ESPECIE = ?

            $stmt = $pdo->prepare("DELETE FROM SUB_ESPECIE WHERE CD_SUB_ESPECIE = ?");
            $stmt->execute([$cd_sub_especie]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Sub-espécie excluída com sucesso.']);
            } else {
                throw new Exception("Nenhuma sub-espécie encontrada com o código fornecido.");
            }
        }
    }
} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
         echo json_encode(['success' => false, 'message' => 'Não é possível excluir. A sub-espécie está em uso em outras partes do sistema.']);
    } else {
         echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>