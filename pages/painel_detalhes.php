<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');
date_default_timezone_set('America/Sao_Paulo');

// Parâmetros
$cd_unidade = $_SESSION['cd_unidade'] ?? null;
$dias = isset($_GET['dias']) ? (int)$_GET['dias'] : 0;

// Validação
if (!$cd_unidade) {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'Sessão da unidade inválida.']);
    exit();
}

if (!in_array($dias, [30, 60, 90])) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Intervalo de dias inválido.']);
    exit();
}

try {
    // Query para buscar os detalhes dos produtos a vencer
    $sql = "SELECT
                p.NOME as nome_produto,
                l.IDENTIFICADOR_LOTE as lote,
                DATE_FORMAT(l.DT_VALIDADE, '%d/%m/%Y') as validade,
                fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) as saldo
            FROM CAD_LOTE l
            JOIN CAD_PRO p ON l.CD_PRODUTO = p.CD_PRODUTO
            WHERE l.DT_VALIDADE BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            AND fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0
            ORDER BY l.DT_VALIDADE ASC";

    $stmt = $pdo->prepare($sql);
    
    // A função fn_calcular_saldo_atual é chamada duas vezes, então o cd_unidade é necessário duas vezes
    $stmt->execute([$cd_unidade, $dias, $cd_unidade]);
    
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($resultados);

} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    error_log("Erro em painel_detalhes.php: " . $e->getMessage());
    echo json_encode(['error' => 'Ocorreu um erro no servidor ao buscar os dados.']);
}
?>