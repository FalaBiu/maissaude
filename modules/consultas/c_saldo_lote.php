<?php
session_start();
require_once '../../config/db.php';

date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['cd_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Sessão expirada']);
    exit();
}

$cd_usuario = $_SESSION['cd_usuario'];
$action = $_GET['action'] ?? '';

try {
    // Listar unidades que o usuário tem permissão
    if ($action === 'listar_unidades') {
        $stmt = $pdo->prepare("SELECT u.CD_UNIDADE, u.DESCRICAO 
                               FROM UNIDADE u 
                               JOIN USUARIO_UNIDADE uu ON u.CD_UNIDADE = uu.CD_UNIDADE 
                               WHERE uu.CD_USUARIO = ?");
        $stmt->execute([$cd_usuario]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

    // Busca de produtos para o filtro
    if ($action === 'buscar_produto') {
        $termo = $_GET['termo'] ?? '';
        $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE NOME LIKE ? LIMIT 50");
        $stmt->execute(["%$termo%"]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

    // Consulta de saldo detalhada por lote
    if ($action === 'consultar_lotes') {
        $unidade = (int)$_GET['unidade'];
        $cd_produto = (int)$_GET['cd_produto'];

        // SQL que traz apenas lotes com movimentação e calcula saldo
        $sql = "SELECT 
                    l.IDENTIFICADOR_LOTE,
                    DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') AS VALIDADE,
                    l.DT_VALIDADE AS VALIDADE_ORIGINAL,
                    f.NOME AS FORNECEDOR,
                    fn_calcular_saldo_atual(:prod, :unid, l.CD_LOTE) AS SALDO
                FROM CAD_LOTE l
                JOIN CAD_FORNECEDOR f ON l.CD_FORNECEDOR = f.CD_FORNECEDOR
                WHERE l.CD_PRODUTO = :prod
                HAVING SALDO > 0
                ORDER BY VALIDADE_ORIGINAL ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['prod' => $cd_produto, 'unid' => $unidade]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit();
}